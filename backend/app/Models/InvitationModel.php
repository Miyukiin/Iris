<?php

namespace App\Models;

use CodeIgniter\Model;

class InvitationModel extends Model
{
    protected $table          = 'invitations';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'invited_by', 'email', 'label', 'token_hash', 'expires_at', 'accepted_at',
    ];
}
