<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\OneTimeToken;
use App\Models\PasswordResetModel;
use App\Models\UserModel;

/** Account management. Shows accounts only, never anybody's health records. */
class Users extends BaseController
{
    public function index()
    {
        $users = (new UserModel())->orderBy('created_at')->findAll();

        return $this->json(['users' => array_map(self::view(...), $users)]);
    }

    /** Switch an account on or off. */
    public function update(string $id)
    {
        $active = $this->input()['is_active'] ?? null;
        $model  = new UserModel();

        if ($model->find((int) $id) === null) {
            return $this->notFound();
        }

        if (! is_bool($active)) {
            return $this->fail('Send is_active as true or false.', 422);
        }

        if ((int) $id === service('auth')->id()) {
            return $this->fail('You cannot deactivate yourself.', 422);
        }

        $model->update((int) $id, ['is_active' => (int) $active]);

        return $this->json(['user' => self::view($model->find((int) $id))]);
    }

    /**
     * Makes a one-time password-reset link. The token is shown to the admin
     * once, here, and cannot be looked up again.
     */
    public function resetLink(string $id)
    {
        $user = (new UserModel())->find((int) $id);

        if ($user === null) {
            return $this->notFound();
        }

        if (! $user['is_active']) {
            return $this->fail('Reactivate this account first.', 422);
        }

        $resets = new PasswordResetModel();
        $resets->where('user_id', $user['id'])->where('used_at', null)->delete(); // Older links stop working.

        $token = OneTimeToken::create();
        $resets->insert([
            'user_id'    => $user['id'],
            'created_by' => service('auth')->id(),
            'token_hash' => $token['hash'],
            'expires_at' => $token['expires_at'],
        ]);

        return $this->json(['token' => $token['token'], 'expires_at' => $token['expires_at'] . 'Z'], 201);
    }

    private static function view(array $u): array
    {
        return [
            'id'            => (int) $u['id'],
            'email'         => $u['email'],
            'display_name'  => $u['display_name'],
            'role'          => $u['role'],
            'is_active'     => (bool) $u['is_active'],
            'last_login_at' => $u['last_login_at'] === null ? null : $u['last_login_at'] . 'Z',
        ];
    }
}
