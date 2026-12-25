<?php

namespace App\Controllers;

use App\Libraries\Auth as AuthService;
use App\Libraries\OneTimeToken;
use App\Libraries\PasswordRules;
use App\Models\InvitationModel;
use App\Models\PasswordResetModel;
use App\Models\UserModel;

/**
 * The public side of invitation and password-reset links.
 *
 * Wrong, expired, used and withdrawn links all get the same answer, so nobody
 * can learn anything by trying tokens.
 */
class OneTimeLinks extends BaseController
{
    private const INVALID = 'This link is not valid any more. Ask your administrator for a new one.';

    public function checkInvitation()
    {
        if ($blocked = $this->limited()) {
            return $blocked;
        }

        $invitation = $this->openInvitation();

        return $invitation === null
            ? $this->fail(self::INVALID, 404)
            : $this->json(['email' => $invitation['email']]);
    }

    public function acceptInvitation()
    {
        if ($blocked = $this->limited()) {
            return $blocked;
        }

        $invitation = $this->openInvitation();

        if ($invitation === null) {
            return $this->fail(self::INVALID, 404);
        }

        $name     = trim($this->inputString('display_name'));
        $password = $this->inputString('password');
        $errors   = array_filter([
            'display_name' => $name === '' || mb_strlen($name) > 100 ? 'Enter a name of at most 100 characters.' : null,
            'password'     => PasswordRules::problem($password),
        ]);

        if ($errors !== []) {
            return $this->fail('Check the form.', 422, $errors);
        }

        $users = new UserModel();

        if (! $this->claim('invitations', 'accepted_at', (int) $invitation['id'])
            || $users->withDeleted()->where('email', $invitation['email'])->first() !== null) {
            return $this->fail(self::INVALID, 404);
        }

        $id = $users->insert([
            'email'         => $invitation['email'],
            'display_name'  => $name,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'user', // Invitations never create administrators.
            'is_active'     => 1,
        ]);

        $user = $users->find($id);
        service('auth')->login($user);

        return $this->json(['user' => AuthService::publicView($user)], 201);
    }

    public function checkReset()
    {
        if ($blocked = $this->limited()) {
            return $blocked;
        }

        $reset = $this->openReset();

        return $reset === null
            ? $this->fail(self::INVALID, 404)
            : $this->json(['email' => (new UserModel())->find($reset['user_id'])['email']]);
    }

    public function completeReset()
    {
        if ($blocked = $this->limited()) {
            return $blocked;
        }

        $reset = $this->openReset();

        if ($reset === null) {
            return $this->fail(self::INVALID, 404);
        }

        $password = $this->inputString('password');

        if ($problem = PasswordRules::problem($password)) {
            return $this->fail('Check the form.', 422, ['password' => $problem]);
        }

        if (! $this->claim('password_resets', 'used_at', (int) $reset['id'])) {
            return $this->fail(self::INVALID, 404);
        }

        (new UserModel())->update($reset['user_id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);

        return $this->json(['message' => 'Password changed. You can log in now.']);
    }

    private function openInvitation(): ?array
    {
        return (new InvitationModel())
            ->where('token_hash', OneTimeToken::hash($this->inputString('token')))
            ->where('accepted_at', null)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->first();
    }

    private function openReset(): ?array
    {
        $reset = (new PasswordResetModel())
            ->where('token_hash', OneTimeToken::hash($this->inputString('token')))
            ->where('used_at', null)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->first();

        // A deactivated person must not get back in through an old link.
        $user = $reset === null ? null : (new UserModel())->find($reset['user_id']);

        return $user !== null && $user['is_active'] ? $reset : null;
    }

    /**
     * Marks a link as used. The database does "only if still unused" and the
     * update as one step, so of two simultaneous clicks exactly one can win.
     */
    private function claim(string $table, string $column, int $id): bool
    {
        $db = db_connect();
        $db->table($table)->where('id', $id)->where($column, null)->update([$column => gmdate('Y-m-d H:i:s')]);

        return $db->affectedRows() === 1;
    }

    private function limited()
    {
        return $this->tooMany('link-' . $this->request->getIPAddress(), 30);
    }
}
