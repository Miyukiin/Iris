<?php

namespace App\Models;

use CodeIgniter\Model;

/** Do not use directly in a controller: go through App\\Libraries\\VisionRecords, which checks the owner. */
class AttachmentModel extends Model
{
    protected $table          = 'attachments';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'record_id', 'original_name', 'stored_path', 'mime_type', 'size',
    ];
}
