<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table          = 'activity_logs';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['admin_id', 'action', 'subject_type', 'subject_id', 'description', 'ip_address', 'created_at'];
}
