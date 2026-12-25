<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * docker compose exec backend php spark iris:set-password
 *
 * The way back in if you, the administrator, forget your own password.
 */
class SetPassword extends BaseCommand
{
    use PromptsForPassword;

    protected $group       = 'Iris';
    protected $name        = 'iris:set-password';
    protected $description = 'Sets a new password for an existing account.';

    public function run(array $params)
    {
        $users = new UserModel();
        $user  = $users->where('email', mb_strtolower(trim(CLI::prompt('Email'))))->first();

        if ($user === null) {
            CLI::error('There is no account with that email.');

            return EXIT_ERROR;
        }

        $users->update($user['id'], ['password_hash' => password_hash($this->askPassword(), PASSWORD_DEFAULT)]);
        CLI::write('Password changed. Every device has been logged out.', 'green');

        return EXIT_SUCCESS;
    }
}
