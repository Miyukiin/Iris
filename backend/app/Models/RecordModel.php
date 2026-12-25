<?php

namespace App\Models;

use CodeIgniter\Model;

/** Do not use directly in a controller: go through App\\Libraries\\VisionRecords, which checks the owner. */
class RecordModel extends Model
{
    protected $table          = 'records';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'user_id', 'visit_date', 'clinic', 'doctor', 'notes', 'next_exam_due',
    ];
}
