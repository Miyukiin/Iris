<?php

namespace App\Models;

use CodeIgniter\Model;

/** Do not use directly in a controller: go through App\\Libraries\\VisionRecords, which checks the owner. */
class EyewearModel extends Model
{
    protected $table          = 'eyewear';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'record_id', 'type', 'brand_model', 'purchase_date', 'shop', 'cost',
    ];
}
