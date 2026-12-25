<?php

namespace Tests\Support;

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;

/** Helpers for tests that call the API the way a browser would. */
abstract class ApiTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected const PASSWORD = 'correct horse battery';

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('throttler'); // Forget the rate limits of the previous test.
    }

    protected function makeUser(string $email, string $role = 'user', bool $active = true): array
    {
        $users = new UserModel();
        $id    = $users->insert([
            'email'        => $email, 'display_name' => $email, 'role' => $role, 'is_active' => (int) $active,
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]),
        ]);

        return $users->find($id);
    }

    /** Sends a request as $user, or as a logged-out visitor when null. */
    protected function api(?array $user, string $method, string $path, array $body = []): TestResponse
    {
        $session = $user === null ? [] : [
            'user_id'     => (int) $user['id'],
            'fingerprint' => hash('sha256', $user['id'] . '|' . $user['password_hash']),
        ];

        return $this->withSession($session)
            ->withHeaders(['X-Requested-With' => 'iris'])
            ->withBodyFormat('json')
            ->call($method, 'api/' . $path, $body);
    }

    protected function data(TestResponse $response): array
    {
        return json_decode((string) $response->response()->getBody(), true) ?? [];
    }

    protected function visit(array $changes = []): array
    {
        return $changes + [
            'visit_date'    => '2025-03-10',
            'clinic'        => 'Test Clinic',
            'prescriptions' => [
                ['lens_type' => 'glasses', 'eye' => 'OD', 'sphere' => '-2.25', 'cylinder' => '-0.50', 'axis' => '90'],
                ['lens_type' => 'glasses', 'eye' => 'OS', 'sphere' => '-2.00'],
            ],
            'eyewear' => [['type' => 'glasses', 'brand_model' => 'Round frame', 'cost' => '3500']],
        ];
    }
}
