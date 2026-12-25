<?php

use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\ApiTestCase;

/** Logging in, invitations, password resets and the admin area. */
final class AccountsTest extends ApiTestCase
{
    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeUser('admin@example.com', 'admin');
    }

    private function invite(string $email = 'new@example.com'): string
    {
        return $this->data($this->api($this->admin, 'POST', 'admin/invitations', ['email' => $email]))['token'];
    }

    private function accept(string $token)
    {
        return $this->api(null, 'POST', 'invitations/accept', ['token' => $token, 'display_name' => 'New', 'password' => self::PASSWORD]);
    }

    public function testLogin(): void
    {
        $good = $this->api(null, 'POST', 'auth/login', ['email' => ' Admin@Example.com ', 'password' => self::PASSWORD]);
        $good->assertStatus(200);
        $this->assertStringNotContainsString('password', $good->response()->getBody());
        $this->api(null, 'POST', 'auth/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertStatus(401);
        $this->api(null, 'POST', 'auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertStatus(401);
        $this->api(null, 'POST', 'auth/login', ['email' => ['x'], 'password' => ['y']])->assertStatus(401);
    }

    public function testLoginIsRateLimited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->api(null, 'POST', 'auth/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertStatus(401);
        }
        $this->api(null, 'POST', 'auth/login', ['email' => 'admin@example.com', 'password' => self::PASSWORD])->assertStatus(429);
    }

    public function testChangesNeedTheClientHeader(): void
    {
        $this->withHeaders([])->withBodyFormat('json')->call('POST', 'api/auth/login', [])->assertStatus(403);
    }

    public function testThereIsNoRegistration(): void
    {
        foreach (['register', 'auth/register', 'signup', 'users'] as $path) {
            try {
                $this->api(null, 'POST', $path)->assertStatus(404);
            } catch (PageNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testInvitationWorksOnce(): void
    {
        $token = $this->invite();
        $this->dontSeeInDatabase('invitations', ['token_hash' => $token]);
        $this->api(null, 'POST', 'invitations/check', ['token' => $token])->assertStatus(200);

        $accepted = $this->accept($token);
        $accepted->assertStatus(201);
        $this->assertSame('user', $this->data($accepted)['user']['role']);

        $this->accept($token)->assertStatus(404);
        $this->api(null, 'POST', 'invitations/check', ['token' => $token])->assertStatus(404);
    }

    public function testBadInvitationsAreRejected(): void
    {
        $token = $this->invite();
        $this->accept(strrev($token))->assertStatus(404);
        $this->accept('')->assertStatus(404);

        // A newer invitation for the same address replaces the older one.
        $newer = $this->invite();
        $this->accept($token)->assertStatus(404);

        $this->db->table('invitations')->update(['expires_at' => '2020-01-01 00:00:00']);
        $this->accept($newer)->assertStatus(404);
        $this->dontSeeInDatabase('users', ['email' => 'new@example.com']);
    }

    public function testWithdrawnInvitationIsRejected(): void
    {
        $token = $this->invite();
        $id    = $this->data($this->api($this->admin, 'GET', 'admin/invitations'))['invitations'][0]['id'];
        $this->api($this->admin, 'DELETE', "admin/invitations/{$id}")->assertStatus(200);
        $this->accept($token)->assertStatus(404);
    }

    public function testPasswordResetWorksOnceAndEndsOldSessions(): void
    {
        $user  = $this->makeUser('user@example.com');
        $token = $this->data($this->api($this->admin, 'POST', "admin/users/{$user['id']}/reset-link"))['token'];
        $body  = ['token' => $token, 'password' => 'a brand new password'];

        $this->api($user, 'GET', 'records')->assertStatus(200);
        $this->api(null, 'POST', 'password-resets/complete', $body)->assertStatus(200);
        $this->api(null, 'POST', 'password-resets/complete', $body)->assertStatus(404);
        $this->api($user, 'GET', 'records')->assertStatus(401); // Still holding the old session.
        $this->api(null, 'POST', 'auth/login', ['email' => 'user@example.com', 'password' => 'a brand new password'])->assertStatus(200);
    }

    public function testDeactivatingLocksSomeoneOutImmediately(): void
    {
        $user  = $this->makeUser('user@example.com');
        $token = $this->data($this->api($this->admin, 'POST', "admin/users/{$user['id']}/reset-link"))['token'];

        $this->api($this->admin, 'PATCH', "admin/users/{$user['id']}", ['is_active' => false])->assertStatus(200);
        $this->api($user, 'GET', 'records')->assertStatus(401);
        $this->api(null, 'POST', 'auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])->assertStatus(403);
        $this->api(null, 'POST', 'password-resets/complete', ['token' => $token, 'password' => 'a brand new password'])->assertStatus(404);
        $this->api($this->admin, 'PATCH', "admin/users/{$this->admin['id']}", ['is_active' => false])->assertStatus(422);
    }

    public function testOnlyAdminsReachTheAdminArea(): void
    {
        $user = $this->makeUser('user@example.com');

        foreach ([['GET', 'users'], ['PATCH', 'users/1'], ['POST', 'users/1/reset-link'], ['GET', 'invitations'], ['POST', 'invitations'], ['DELETE', 'invitations/1']] as [$method, $path]) {
            $this->api($user, $method, "admin/{$path}")->assertStatus(403);
        }
    }

    public function testChangePassword(): void
    {
        $this->api($this->admin, 'POST', 'auth/password', ['current_password' => 'wrong', 'new_password' => 'long enough now'])->assertStatus(422);
        $this->api($this->admin, 'POST', 'auth/password', ['current_password' => self::PASSWORD, 'new_password' => 'short'])->assertStatus(422);
        $this->api($this->admin, 'POST', 'auth/password', ['current_password' => self::PASSWORD, 'new_password' => 'long enough now'])->assertStatus(200);
    }
}
