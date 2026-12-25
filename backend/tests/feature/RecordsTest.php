<?php

use Tests\Support\ApiTestCase;

final class RecordsTest extends ApiTestCase
{
    public function testAVisitCanBeSavedChangedDeletedAndRestored(): void
    {
        $user   = $this->makeUser('ana@example.com');
        $record = $this->data($this->api($user, 'POST', 'records', $this->visit()))['record'];

        $this->assertSame(-2.25, $record['prescriptions'][0]['sphere']);
        $this->assertSame(90, $record['prescriptions'][0]['axis']);
        $this->assertEquals(3500, $record['eyewear'][0]['cost']);

        $changed = $this->visit(['clinic' => 'Elsewhere', 'eyewear' => []]);
        unset($changed['prescriptions'][1]);
        $record = $this->data($this->api($user, 'PUT', "records/{$record['id']}", $changed))['record'];
        $this->assertSame('Elsewhere', $record['clinic']);
        $this->assertCount(1, $record['prescriptions']);
        $this->assertSame([], $record['eyewear']);

        $this->api($user, 'DELETE', "records/{$record['id']}")->assertStatus(200);
        $this->api($user, 'GET', "records/{$record['id']}")->assertStatus(404);
        $this->seeInDatabase('records', ['id' => $record['id']]); // Soft delete: the row is still there.
        $restored = $this->data($this->api($user, 'POST', "records/{$record['id']}/restore"))['record'];
        $this->assertCount(1, $restored['prescriptions']);
    }

    public function testNewestVisitComesFirst(): void
    {
        $user = $this->makeUser('ana@example.com');

        foreach (['2020-01-01', '2024-01-01', '2022-01-01'] as $date) {
            $this->api($user, 'POST', 'records', $this->visit(['visit_date' => $date]))->assertStatus(201);
        }

        $dates = array_column($this->data($this->api($user, 'GET', 'records'))['records'], 'visit_date');
        $this->assertSame(['2024-01-01', '2022-01-01', '2020-01-01'], $dates);
    }

    public function testInvalidVisitsAreNotSaved(): void
    {
        $user = $this->makeUser('ana@example.com');
        $bad  = $this->visit();
        $bad['prescriptions'][0]['sphere'] = '-2.30';

        $response = $this->api($user, 'POST', 'records', $bad);
        $response->assertStatus(422);
        $this->assertArrayHasKey('prescriptions.glasses.OD.sphere', $this->data($response)['errors']);
        $this->assertSame(0, $this->db->table('records')->countAllResults());
    }

    public function testExports(): void
    {
        $user = $this->makeUser('ana@example.com');
        $this->api($user, 'POST', 'records', $this->visit(['clinic' => '=HYPERLINK("bad")', 'notes' => '<b>Muñoz</b>']));

        $csv = $this->api($user, 'GET', 'export/csv')->response()->getBody();
        $this->assertSame(3, substr_count($csv, "\n")); // Heading plus two eyes.
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('-2.25', $csv);

        $pdf = $this->api($user, 'GET', 'export/pdf')->response()->getBody();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }
}
