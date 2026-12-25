<?php

use App\Models\AttachmentModel;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ApiTestCase;

/** iris:purge is the only code that really erases health data, so it must hit exactly the right rows. */
final class PurgeTest extends ApiTestCase
{
    private array $ana;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->ana = $this->makeUser('ana@example.com');
    }

    protected function tearDown(): void
    {
        CLI::resetInputOutput();

        foreach ($this->files as $path) {
            service('storage')->delete($path);
        }

        parent::tearDown();
    }

    public function testOnlyVisitsDeletedLongAgoAreErased(): void
    {
        $ben    = $this->makeUser('ben@example.com', 'user', false);
        $old    = $this->addVisit($this->ana);
        $recent = $this->addVisit($this->ana);
        $kept   = $this->addVisit($this->ana);
        $this->markDeleted('records', $old['id'], 40);
        $this->markDeleted('records', $recent['id'], 20);

        // Deactivated accounts are included. Ben cannot call the API, so move a visit to him.
        $bens = $this->addVisit($this->ana);
        $this->db->table('records')->where('id', $bens['id'])->update(['user_id' => $ben['id']]);
        $this->markDeleted('records', $bens['id'], 40);

        $output = $this->purge('--days 30', 'erase');

        $this->assertStringContainsString('2 visits', $output);
        $this->assertStringNotContainsString('@example.com', $output);

        foreach ([$old, $bens] as $visit) {
            $this->assertSame(0, $this->countRows('records', ['id' => $visit['id']]));
            $this->assertFileDoesNotExist($this->diskPath($visit['path']));

            foreach (['prescription_lines', 'eyewear', 'attachments'] as $table) {
                $this->assertSame(0, $this->countRows($table, ['record_id' => $visit['id']]), $table);
            }
        }

        foreach ([$recent, $kept] as $visit) {
            $this->assertSame(1, $this->countRows('records', ['id' => $visit['id']]));
            $this->assertSame(2, $this->countRows('prescription_lines', ['record_id' => $visit['id']]));
            $this->assertFileExists($this->diskPath($visit['path']));
        }
    }

    public function testOldPartsOfAVisitThatStillExistsAreErased(): void
    {
        $visit = $this->addVisit($this->ana);
        $this->api($this->ana, 'PUT', "records/{$visit['id']}", $this->visit(['clinic' => 'Edited']))->assertStatus(200);
        $this->assertSame(4, $this->countRows('prescription_lines', []));
        $this->db->table('prescription_lines')->where('deleted_at IS NOT NULL')->update(['deleted_at' => $this->daysAgo(40)]);
        $this->markDeleted('attachments', $visit['scan'], 40);

        $this->purge('--days 30', 'erase');

        $record = $this->data($this->api($this->ana, 'GET', "records/{$visit['id']}"))['record'];
        $this->assertCount(2, $record['prescriptions']);
        $this->assertSame(2, $this->countRows('prescription_lines', []));
        $this->assertSame(0, $this->countRows('attachments', []));
        $this->assertFileDoesNotExist($this->diskPath($visit['path']));
    }

    public function testNothingIsErasedWithoutConfirmation(): void
    {
        $visit = $this->addVisit($this->ana);
        $this->markDeleted('records', $visit['id'], 100);

        $this->assertStringContainsString('Nothing was erased', $this->purge('', 'yes'));
        $this->assertSame(1, $this->countRows('records', []));
        $this->assertFileExists($this->diskPath($visit['path']));
    }

    public function testTheDefaultIsNinetyDays(): void
    {
        $this->markDeleted('records', $this->addVisit($this->ana)['id'], 80);
        $this->assertStringContainsString('Nothing was deleted more than 90 days ago', $this->purge(''));
    }

    public static function badOptions(): iterable
    {
        yield 'zero' => ['--days 0'];
        yield 'no number' => ['--days'];
        yield 'words' => ['--days soon'];
        yield 'typing mistake' => ['--day 200'];
    }

    #[DataProvider('badOptions')]
    public function testBadOptionsEraseNothing(string $options): void
    {
        $this->markDeleted('records', $this->addVisit($this->ana)['id'], 300);
        $this->purge($options, 'erase');
        $this->assertSame(1, $this->countRows('records', []));
    }

    /** Runs the command, answers its question, and returns what it printed. */
    private function purge(string $options, string $answer = ''): string
    {
        $io = new MockInputOutput();
        $io->setInputs([$answer]);
        CLI::setInputOutput($io);
        command(trim("iris:purge {$options}"));

        return $io->getOutput();
    }

    /** @return array{id: int, scan: int, path: string} */
    private function addVisit(array $user): array
    {
        $id   = $this->data($this->api($user, 'POST', 'records', $this->visit()))['record']['id'];
        $path = $user['id'] . '/' . bin2hex(random_bytes(16)) . '.pdf';
        $temp = tempnam(sys_get_temp_dir(), 'scan');
        file_put_contents($temp, '%PDF-1.4');
        service('storage')->save($path, $temp);
        $this->files[] = $path;

        $scan = (int) (new AttachmentModel())->insert([
            'record_id' => $id, 'original_name' => 'rx.pdf', 'stored_path' => $path, 'mime_type' => 'application/pdf', 'size' => 8,
        ]);

        return ['id' => $id, 'scan' => $scan, 'path' => $path];
    }

    private function markDeleted(string $table, int $id, int $days): void
    {
        $this->db->table($table)->where('id', $id)->update(['deleted_at' => $this->daysAgo($days)]);
    }

    private function daysAgo(int $days): string
    {
        return gmdate('Y-m-d H:i:s', time() - $days * DAY);
    }

    private function countRows(string $table, array $where): int
    {
        return $this->db->table($table)->where($where)->countAllResults();
    }

    private function diskPath(string $path): string
    {
        return config('Iris')->uploadPath . '/' . $path;
    }
}
