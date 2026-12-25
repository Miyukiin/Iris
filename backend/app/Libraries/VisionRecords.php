<?php

namespace App\Libraries;

use App\Models\AttachmentModel;
use App\Models\EyewearModel;
use App\Models\PrescriptionLineModel;
use App\Models\RecordModel;

/**
 * THE one place that reads and writes health records.
 *
 * You cannot create this object without saying whose records you want, and
 * every query below is limited to that user. That is the privacy rule of Iris:
 * a controller cannot forget the check, because it has no other way in.
 *
 * Someone else's record gives null, which controllers turn into a 404. We do
 * not answer "403 forbidden" because that would confirm the record exists.
 */
class VisionRecords
{
    public function __construct(private readonly int $userId)
    {
    }

    /** All visits, newest first, each with its lines, eyewear and scans. */
    public function all(): array
    {
        $records = $this->mine()->orderBy('visit_date', 'DESC')->orderBy('id', 'DESC')->findAll();

        return $this->withChildren($records);
    }

    public function find(int $id): ?array
    {
        $record = $this->mine()->where('id', $id)->first();

        return $record === null ? null : $this->withChildren([$record])[0];
    }

    /** @param array $data already checked by RecordValidator */
    public function create(array $data): array
    {
        $id = $this->inTransaction(function () use ($data): int {
            $id = (int) (new RecordModel())->insert(['user_id' => $this->userId] + $data['record']);
            $this->insertChildren($id, $data);

            return $id;
        });

        return $this->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        if ($this->find($id) === null) {
            return null;
        }

        $this->inTransaction(function () use ($id, $data): void {
            (new RecordModel())->update($id, $data['record']);

            // Simplest correct approach: retire the old lines and add the new
            // ones. Soft deletes mean the previous version is still in the table.
            (new PrescriptionLineModel())->where('record_id', $id)->delete();
            (new EyewearModel())->where('record_id', $id)->delete();
            $this->insertChildren($id, $data);
        });

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        if ($this->find($id) === null) {
            return false;
        }

        // The lines, eyewear and scans can only be reached through the visit,
        // so hiding the visit hides them all, and restoring brings them back.
        return (new RecordModel())->delete($id);
    }

    public function restore(int $id): ?array
    {
        $record = $this->mine()->onlyDeleted()->where('id', $id)->first();

        if ($record === null) {
            return null;
        }

        db_connect()->table('records')->where(['id' => $id, 'user_id' => $this->userId])->update(['deleted_at' => null]);

        return $this->find($id);
    }

    /** Includes stored_path, so use it on the server only. */
    public function findAttachment(int $id): ?array
    {
        return (new AttachmentModel())
            ->select('attachments.*')
            ->join('records', 'records.id = attachments.record_id')
            ->where('records.user_id', $this->userId)
            ->where('records.deleted_at', null)
            ->where('attachments.id', $id)
            ->first();
    }

    public function addAttachment(int $recordId, array $file): ?array
    {
        if ($this->find($recordId) === null) {
            return null;
        }

        $model = new AttachmentModel();
        $id    = $model->insert(['record_id' => $recordId] + $file);

        return self::attachmentView($model->find($id));
    }

    public function deleteAttachment(int $id): bool
    {
        // The file stays on disk until iris:purge erases it.
        return $this->findAttachment($id) !== null && (new AttachmentModel())->delete($id);
    }

    /**
     * Counts what purge() would erase, per table.
     *
     * @param string $cutoff UTC, such as "2026-01-31 00:00:00"
     *
     * @return array<string, int>
     */
    public function countPurgeable(string $cutoff): array
    {
        return array_map(count(...), $this->purgeable($cutoff));
    }

    /**
     * Erases everything this user deleted before $cutoff. There is no undo.
     * Only the iris:purge command calls this. The website cannot.
     *
     * @return array<string, int> what was erased, per table
     */
    public function purge(string $cutoff): array
    {
        $rows = $this->purgeable($cutoff);

        // Files first. If this stops halfway, the rows still say which files
        // are left, so running it again finishes the job. The other way round
        // would leave scans on disk that nothing points to any more.
        foreach ($rows['attachments'] as $attachment) {
            service('storage')->delete($attachment['stored_path']);
        }

        $this->inTransaction(static function () use ($rows): void {
            foreach ($rows as $table => $found) {
                if ($found !== []) {
                    db_connect()->table($table)->whereIn('id', array_column($found, 'id'))->delete();
                }
            }
        });

        return array_map(count(...), $rows);
    }

    /**
     * The rows deleted before $cutoff. Children come before visits, because the
     * foreign keys refuse to remove a visit that still has children.
     *
     * @return array<string, list<array>>
     */
    private function purgeable(string $cutoff): array
    {
        $db   = db_connect();
        $rows = [];

        foreach (['attachments', 'eyewear', 'prescription_lines'] as $table) {
            // Two reasons to go: the visit was deleted, or only this row was.
            // Editing a visit also retires its old lines and eyewear.
            $rows[$table] = $db->table($table)
                ->select("{$table}.*")
                ->join('records', "records.id = {$table}.record_id")
                ->where('records.user_id', $this->userId)
                ->groupStart()
                ->where('records.deleted_at <', $cutoff)
                ->orWhere("{$table}.deleted_at <", $cutoff)
                ->groupEnd()
                ->get()->getResultArray();
        }

        $rows['records'] = $db->table('records')
            ->where('user_id', $this->userId)
            ->where('deleted_at <', $cutoff)
            ->get()->getResultArray();

        return $rows;
    }

    /** The starting point of every record query: only this user's rows. */
    private function mine(): RecordModel
    {
        return (new RecordModel())->where('user_id', $this->userId);
    }

    /** A transaction means: all of these writes happen, or none of them do. */
    private function inTransaction(callable $work): mixed
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $result = $work();
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        return $result;
    }

    private function insertChildren(int $recordId, array $data): void
    {
        foreach ($data['prescriptions'] as $line) {
            (new PrescriptionLineModel())->insert(['record_id' => $recordId] + $line);
        }

        foreach ($data['eyewear'] as $item) {
            (new EyewearModel())->insert(['record_id' => $recordId] + $item);
        }
    }

    /**
     * Fetches all children with three queries in total, however many visits
     * there are. Querying inside a loop instead is the classic "N+1" slowdown.
     */
    private function withChildren(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $ids   = array_column($records, 'id');
        $group = static function (array $rows, callable $view): array {
            $grouped = [];

            foreach ($rows as $row) {
                $grouped[$row['record_id']][] = $view($row);
            }

            return $grouped;
        };

        $lines = $group(
            (new PrescriptionLineModel())->whereIn('record_id', $ids)->orderBy('lens_type')->orderBy('eye')->findAll(),
            self::lineView(...),
        );
        $eyewear     = $group((new EyewearModel())->whereIn('record_id', $ids)->orderBy('id')->findAll(), self::eyewearView(...));
        $attachments = $group((new AttachmentModel())->whereIn('record_id', $ids)->orderBy('id')->findAll(), self::attachmentView(...));

        return array_map(static fn (array $r): array => [
            'id'            => (int) $r['id'],
            'visit_date'    => $r['visit_date'],
            'clinic'        => $r['clinic'],
            'doctor'        => $r['doctor'],
            'notes'         => $r['notes'],
            'next_exam_due' => $r['next_exam_due'],
            'prescriptions' => $lines[$r['id']] ?? [],
            'eyewear'       => $eyewear[$r['id']] ?? [],
            'attachments'   => $attachments[$r['id']] ?? [],
        ], $records);
    }

    // The *View methods choose exactly which columns leave the server.

    private static function lineView(array $l): array
    {
        $number = static fn (?string $v): ?float => $v === null ? null : (float) $v;

        return [
            'lens_type'  => $l['lens_type'],
            'eye'        => $l['eye'],
            'sphere'     => $number($l['sphere']),
            'cylinder'   => $number($l['cylinder']),
            'axis'       => $l['axis'] === null ? null : (int) $l['axis'],
            'add_power'  => $number($l['add_power']),
            'prism'      => $number($l['prism']),
            'base'       => $l['base'],
            'pd'         => $number($l['pd']),
            'base_curve' => $number($l['base_curve']),
            'diameter'   => $number($l['diameter']),
            'brand'      => $l['brand'],
        ];
    }

    private static function eyewearView(array $e): array
    {
        return [
            'type'          => $e['type'],
            'brand_model'   => $e['brand_model'],
            'purchase_date' => $e['purchase_date'],
            'shop'          => $e['shop'],
            'cost'          => $e['cost'] === null ? null : (float) $e['cost'],
        ];
    }

    private static function attachmentView(array $a): array
    {
        return [
            'id'            => (int) $a['id'],
            'original_name' => $a['original_name'],
            'mime_type'     => $a['mime_type'],
            'size'          => (int) $a['size'],
        ];
    }
}
