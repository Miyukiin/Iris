<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * docker compose exec backend php spark iris:create-admin
 *
 * Creating an admin needs access to the computer Iris runs on. There is no way
 * to do it through the website, which is exactly the point.
 */
class CreateAdmin extends BaseCommand
{
    use PromptsForPassword;

    protected $group       = 'Iris';
    protected $name        = 'iris:create-admin';
    protected $description = 'Creates an administrator account.';

    public function run(array $params)
    {
        $users = new UserModel();
        $email = mb_strtolower(trim(CLI::prompt('Email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            CLI::error('That is not a valid email address.');

            return EXIT_ERROR;
        }

        if ($users->withDeleted()->where('email', $email)->first() !== null) {
            CLI::error('An account with this email already exists. To change its password: php spark iris:set-password');

            return EXIT_ERROR;
        }

        $name = trim(CLI::prompt('Your name'));

        $users->insert([
            'email'         => $email,
            'display_name'  => $name === '' ? $email : mb_substr($name, 0, 100),
            'password_hash' => password_hash($this->askPassword(), PASSWORD_DEFAULT),
            'role'          => 'admin',
            'is_active'     => 1,
        ]);

        CLI::write('Administrator created. You can log in now.', 'green');

        return EXIT_SUCCESS;
    }
}
