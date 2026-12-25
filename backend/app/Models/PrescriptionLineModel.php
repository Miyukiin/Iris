<?php

namespace App\Models;

use CodeIgniter\Model;

/** Do not use directly in a controller: go through App\\Libraries\\VisionRecords, which checks the owner. */
class PrescriptionLineModel extends Model
{
    protected $table          = 'prescription_lines';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'record_id', 'lens_type', 'eye', 'sphere', 'cylinder', 'axis', 'add_power',
        'prism', 'base', 'pd', 'base_curve', 'diameter', 'brand',
    ];
}
