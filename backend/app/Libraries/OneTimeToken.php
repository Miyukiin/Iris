<?php

namespace App\Libraries;

/**
 * Tokens for invitation and password-reset links.
 *
 * The link contains the token; the database only stores its hash. If the
 * database ever leaked, nobody could rebuild a working link from it.
 *
 * Plain SHA-256 is right here, unlike for passwords. Passwords need a slow hash
 * because people pick guessable ones. This token is 256 random bits, so guessing
 * is hopeless at any speed.
 */
class OneTimeToken
{
    /** @return array{token: string, hash: string, expires_at: string} */
    public static function create(): array
    {
        $token = bin2hex(random_bytes(32));

        return [
            'token'      => $token,
            'hash'       => self::hash($token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + config('Iris')->linkLifetimeHours * 3600),
        ];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
