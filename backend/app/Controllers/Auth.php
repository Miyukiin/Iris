<?php

namespace App\Controllers;

use App\Libraries\Auth as AuthService;
use App\Libraries\PasswordRules;
use App\Models\UserModel;

class Auth extends BaseController
{
    /** The React app asks this first: is someone already logged in? */
    public function me()
    {
        $user = service('auth')->resolve();

        return $this->json(['user' => $user === null ? null : AuthService::publicView($user)]);
    }

    public function login()
    {
        $email    = mb_strtolower(trim($this->inputString('email')));
        $password = $this->inputString('password');

        // Two limits: one per visitor, and a looser one per account in case an
        // attacker spreads the guesses over many addresses.
        $blocked = $this->tooMany('login-ip-' . $this->request->getIPAddress(), 10)
            ?? $this->tooMany('login-email-' . $email, 30);

        if ($blocked !== null) {
            return $blocked;
        }

        $users = new UserModel();
        $user  = $users->where('email', $email)->first();

        // Check a password even when the account does not exist. Otherwise the
        // faster answer would tell an attacker which addresses have accounts.
        $hash = $user['password_hash'] ?? password_hash('no such user', PASSWORD_DEFAULT);

        if (! password_verify($password, $hash) || $user === null) {
            return $this->fail('That email and password do not match.', 401);
        }

        if (! $user['is_active']) {
            return $this->fail('This account is deactivated. Ask your administrator.', 403);
        }

        $users->update($user['id'], ['last_login_at' => gmdate('Y-m-d H:i:s')]);
        service('auth')->login($user);

        return $this->json(['user' => AuthService::publicView($user)]);
    }

    public function logout()
    {
        service('auth')->logout();

        return $this->json(['user' => null]);
    }

    public function changePassword()
    {
        $user = service('auth')->user();

        if ($blocked = $this->tooMany('password-' . $user['id'], 10)) {
            return $blocked;
        }

        if (! password_verify($this->inputString('current_password'), $user['password_hash'])) {
            return $this->fail('Check the form.', 422, ['current_password' => 'This is not your current password.']);
        }

        $new = $this->inputString('new_password');

        if ($problem = PasswordRules::problem($new)) {
            return $this->fail('Check the form.', 422, ['new_password' => $problem]);
        }

        $users = new UserModel();
        $users->update($user['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);

        // Log in again with the new password. All other sessions stop working.
        service('auth')->login($users->find($user['id']));

        return $this->json(['message' => 'Password changed.']);
    }
}
