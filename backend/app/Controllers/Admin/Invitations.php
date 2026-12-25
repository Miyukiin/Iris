<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\OneTimeToken;
use App\Models\InvitationModel;
use App\Models\UserModel;

class Invitations extends BaseController
{
    /** Invitations that are still waiting for an answer. */
    public function index()
    {
        $open = (new InvitationModel())
            ->where('accepted_at', null)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->findAll();

        return $this->json(['invitations' => array_map(static fn (array $i): array => [
            'id'         => (int) $i['id'],
            'email'      => $i['email'],
            'label'      => $i['label'],
            'expires_at' => $i['expires_at'] . 'Z',
        ], $open)]);
    }

    public function create()
    {
        $email = mb_strtolower(trim($this->inputString('email')));
        $label = mb_substr(trim($this->inputString('label')), 0, 100);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            return $this->fail('Check the form.', 422, ['email' => 'Enter a valid email address.']);
        }

        if ((new UserModel())->withDeleted()->where('email', $email)->first() !== null) {
            return $this->fail('Check the form.', 422, ['email' => 'There is already an account with this email.']);
        }

        $invitations = new InvitationModel();
        $invitations->where('email', $email)->where('accepted_at', null)->delete(); // Older links stop working.

        $token = OneTimeToken::create();
        $invitations->insert([
            'invited_by' => service('auth')->id(),
            'email'      => $email,
            'label'      => $label === '' ? null : $label,
            'token_hash' => $token['hash'],
            'expires_at' => $token['expires_at'],
        ]);

        return $this->json(['token' => $token['token'], 'expires_at' => $token['expires_at'] . 'Z'], 201);
    }

    /** Withdraw an invitation. */
    public function delete(string $id)
    {
        $invitations = new InvitationModel();

        if ($invitations->where('accepted_at', null)->find((int) $id) === null) {
            return $this->notFound();
        }

        $invitations->delete((int) $id);

        return $this->json(['message' => 'Withdrawn.']);
    }
}
