<?php

namespace App\Libraries;

class PasswordRules
{
    /** Returns a message when the password is not acceptable, or null when it is. */
    public static function problem(mixed $password): ?string
    {
        $config = config('Iris');

        if (! is_string($password) || mb_strlen($password) < $config->minPasswordLength) {
            return "Use at least {$config->minPasswordLength} characters.";
        }

        if (strlen($password) > $config->maxPasswordBytes) {
            return "Use at most {$config->maxPasswordBytes} characters.";
        }

        return null;
    }
}
