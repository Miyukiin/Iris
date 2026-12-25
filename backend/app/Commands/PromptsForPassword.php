<?php

namespace App\Commands;

use App\Libraries\PasswordRules;
use CodeIgniter\CLI\CLI;

trait PromptsForPassword
{
    private function askPassword(): string
    {
        while (true) {
            $password = $this->askHidden('Password');

            if ($problem = PasswordRules::problem($password)) {
                CLI::error($problem);
            } elseif ($password !== $this->askHidden('Same password again')) {
                CLI::error('Those did not match. Try once more.');
            } else {
                return $password;
            }
        }
    }

    /** Reads a line without showing it on screen. */
    private function askHidden(string $question): string
    {
        CLI::print($question . ' (hidden while you type): ');
        $isTerminal = posix_isatty(0);

        if ($isTerminal) {
            shell_exec('stty -echo');
        }

        try {
            $line = fgets(STDIN);
        } finally {
            if ($isTerminal) {
                shell_exec('stty echo');
            }
            CLI::newLine();
        }

        if ($line === false) {
            CLI::error('No input. Run this command in an interactive terminal.');

            exit(1);
        }

        return rtrim($line, "\r\n");
    }
}
