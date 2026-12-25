<?php

use App\Models\AttachmentModel;
use Tests\Support\ApiTestCase;

/** The most important tests in Iris: nobody can reach another person's data. */
final class PrivacyTest extends ApiTestCase
{
    private array $ana;
    private array $ben;
    private array $admin;
    private int $recordId;
    private int $scanId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ana      = $this->makeUser('ana@example.com');
        $this->ben      = $this->makeUser('ben@example.com');
        $this->admin    = $this->makeUser('admin@example.com', 'admin');
        $this->recordId = $this->data($this->api($this->ana, 'POST', 'records', $this->visit(['clinic' => 'ANAS-CLINIC'])))['record']['id'];

        $path = $this->ana['id'] . '/' . str_repeat('a', 32) . '.pdf';
        $temp = tempnam(sys_get_temp_dir(), 'scan');
        file_put_contents($temp, '%PDF-1.4 ANAS-SCAN');
        service('storage')->save($path, $temp);
        $this->scanId = (int) (new AttachmentModel())->insert([
            'record_id' => $this->recordId, 'original_name' => 'rx.pdf', 'stored_path' => $path,
            'mime_type' => 'application/pdf', 'size' => 18,
        ]);
    }

    public function testTheOwnerCanReachEverything(): void
    {
        $this->api($this->ana, 'GET', "records/{$this->recordId}")->assertStatus(200);
        $scan = $this->api($this->ana, 'GET', "attachments/{$this->scanId}");
        $scan->assertStatus(200);
        $this->assertStringContainsString('ANAS-SCAN', $scan->response()->getBody());
        $this->assertStringContainsString('ANAS-CLINIC', $this->api($this->ana, 'GET', 'export/csv')->response()->getBody());
    }

    public function testOtherUsersAndAdminsGetNotFound(): void
    {
        foreach ([$this->ben, $this->admin] as $stranger) {
            $id = $this->recordId;
            $this->api($stranger, 'GET', "records/{$id}")->assertStatus(404);
            $this->api($stranger, 'PUT', "records/{$id}", $this->visit())->assertStatus(404);
            $this->api($stranger, 'DELETE', "records/{$id}")->assertStatus(404);
            $this->api($stranger, 'POST', "records/{$id}/attachments")->assertStatus(404);
            $this->api($stranger, 'GET', "attachments/{$this->scanId}")->assertStatus(404);
            $this->api($stranger, 'DELETE', "attachments/{$this->scanId}")->assertStatus(404);
            $this->api($stranger, 'GET', "export/pdf?record={$id}")->assertStatus(404);
            $this->assertSame([], $this->data($this->api($stranger, 'GET', 'records'))['records']);
            $this->assertStringNotContainsString('ANAS-CLINIC', $this->api($stranger, 'GET', 'export/csv')->response()->getBody());
        }

        $this->api($this->ana, 'GET', "records/{$this->recordId}")->assertStatus(200);
    }

    public function testAStrangerCannotRestoreADeletedVisit(): void
    {
        $this->api($this->ana, 'DELETE', "records/{$this->recordId}")->assertStatus(200);
        $this->api($this->ben, 'POST', "records/{$this->recordId}/restore")->assertStatus(404);
        $this->api($this->ana, 'GET', "attachments/{$this->scanId}")->assertStatus(404);
        $this->api($this->ana, 'POST', "records/{$this->recordId}/restore")->assertStatus(200);
    }

    public function testLoggedOutVisitorsGetNothing(): void
    {
        foreach (['records', "records/{$this->recordId}", "attachments/{$this->scanId}", 'export/csv', 'export/pdf', 'admin/users', 'admin/invitations'] as $path) {
            $this->api(null, 'GET', $path)->assertStatus(401);
        }
    }

    public function testASentUserIdIsIgnored(): void
    {
        $this->api($this->ben, 'POST', 'records', $this->visit(['user_id' => $this->ana['id']]))->assertStatus(201);
        $this->assertCount(1, $this->data($this->api($this->ana, 'GET', 'records'))['records']);
    }
}
