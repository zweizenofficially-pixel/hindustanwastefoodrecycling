<?php

namespace App\Models;

use CodeIgniter\Model;

class ClickEventModel extends Model
{
    protected $table          = 'click_events';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['type', 'page', 'created_at'];

    protected $validationRules = ['type' => 'required|in_list[whatsapp,phone,email]'];
}
