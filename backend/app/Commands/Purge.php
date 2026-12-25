<?php

namespace App\Commands;

use App\Libraries\VisionRecords;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * docker compose exec backend php spark iris:purge
 *
 * Permanently erases deleted visits and scans. It shows totals only, never
 * whose data it is, and does nothing until you type "erase".
 */
class Purge extends BaseCommand
{
    private const LABELS = [
        'records'            => 'visits',
        'prescription_lines' => 'prescription lines',
        'eyewear'            => 'eyewear items',
        'attachments'        => 'scans, with their files',
    ];

    protected $group       = 'Iris';
    protected $name        = 'iris:purge';
    protected $description = 'Permanently erases health data that was deleted long ago.';
    protected $usage       = 'iris:purge [--days 90]';
    protected $options     = ['--days' => 'Erase what was deleted more than this many days ago.'];

    public function run(array $params)
    {
        // A mistyped option must never fall back to the default without a word.
        $unknown = array_diff(array_keys($params), ['days']);
        $days    = array_key_exists('days', $params) ? $params['days'] : config('Iris')->purgeAfterDays;
        $days    = filter_var($days, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 36500]]);

        if ($unknown !== [] || $days === false) {
            CLI::error('Use it like this: php spark iris:purge --days 90');

            return EXIT_ERROR;
        }

        $cutoff = gmdate('Y-m-d H:i:s', time() - $days * DAY);
        $counts = $this->total(static fn (VisionRecords $records): array => $records->countPurgeable($cutoff));

        if (array_sum($counts) === 0) {
            CLI::write("Nothing was deleted more than {$days} days ago.");

            return EXIT_SUCCESS;
        }

        CLI::write("Deleted more than {$days} days ago, including old versions of edited visits:");
        $this->show($counts);
        CLI::write('Erasing cannot be undone. Older backups keep a copy until they are removed.', 'yellow');

        if (trim(CLI::prompt('Type "erase" to continue')) !== 'erase') {
            CLI::write('Nothing was erased.');

            return EXIT_SUCCESS;
        }

        $erased = $this->total(static fn (VisionRecords $records): array => $records->purge($cutoff));
        CLI::write('Erased:', 'green');
        $this->show($erased);

        return EXIT_SUCCESS;
    }

    /** Runs $work for every account, deactivated ones too, and adds up the counts. */
    private function total(callable $work): array
    {
        $total = array_fill_keys(array_keys(self::LABELS), 0);

        foreach ((new UserModel())->withDeleted()->findColumn('id') ?? [] as $userId) {
            foreach ($work(new VisionRecords((int) $userId)) as $table => $count) {
                $total[$table] += $count;
            }
        }

        return $total;
    }

    private function show(array $counts): void
    {
        foreach (self::LABELS as $table => $label) {
            CLI::write("  {$counts[$table]} {$label}");
        }
    }
}
