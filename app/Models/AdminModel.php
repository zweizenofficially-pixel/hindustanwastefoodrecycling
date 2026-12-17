<?php

namespace App\Models;

use CodeIgniter\Model;

class AdminModel extends Model
{
    protected $table          = 'admins';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = ['name', 'email', 'password_hash', 'status', 'last_login_at', 'last_login_ip', 'failed_logins', 'locked_until', 'password_changed_at', 'totp_secret', 'totp_enabled', 'recovery_codes', 'totp_last_step'];

    protected $validationRules = [
        'id'     => 'permit_empty|is_natural_no_zero',
        'name'   => 'required|max_length[120]',
        'email'  => 'required|valid_email|max_length[190]|is_unique[admins.email,id,{id}]',
        'status' => 'permit_empty|in_list[active,disabled]',
    ];
}
