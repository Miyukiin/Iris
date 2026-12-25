<?php

namespace App\Libraries;

use App\Models\UserModel;

/**
 * Knows who is logged in. Get it anywhere with service('auth').
 *
 * The browser only holds a random session ID in a cookie that JavaScript cannot
 * read. Everything else stays on the server.
 */
class Auth
{
    private ?array $user = null;

    /**
     * Works out who is making this request. Called by the auth filters.
     *
     * The user is re-read from the database every time, so deactivating someone
     * takes effect on their very next click.
     */
    public function resolve(): ?array
    {
        $this->user = null;
        $id         = session()->get('user_id');

        if ($id === null) {
            return null;
        }

        $user = (new UserModel())->find((int) $id);

        if ($user === null || ! $user['is_active']
            || ! hash_equals($this->fingerprint($user), (string) session()->get('fingerprint'))) {
            return null;
        }

        return $this->user = $user;
    }

    public function user(): array
    {
        return $this->user ?? $this->resolve() ?? throw new \LogicException('No user: is the auth filter missing on this route?');
    }

    public function id(): int
    {
        return (int) $this->user()['id'];
    }

    public function login(array $user): void
    {
        // A fresh session ID on login defeats "session fixation", where an
        // attacker plants a session ID they already know in your browser.
        session()->regenerate(true);
        session()->set(['user_id' => (int) $user['id'], 'fingerprint' => $this->fingerprint($user)]);
        $this->user = $user;
    }

    public function logout(): void
    {
        $this->user = null;
        session()->remove(['user_id', 'fingerprint']);
        session()->regenerate(true);
    }

    /**
     * A value that changes when the password changes. Because each session
     * remembers the old one, changing your password logs out every other device.
     */
    private function fingerprint(array $user): string
    {
        return hash('sha256', $user['id'] . '|' . $user['password_hash']);
    }

    /** What we send to the browser about a user. Never the password hash. */
    public static function publicView(array $user): array
    {
        return [
            'id'           => (int) $user['id'],
            'email'        => $user['email'],
            'display_name' => $user['display_name'],
            'role'         => $user['role'],
        ];
    }
}
