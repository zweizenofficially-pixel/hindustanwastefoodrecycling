<?php

namespace App\Models;

use CodeIgniter\Model;

class EnquiryFollowupModel extends Model
{
    protected $table          = 'enquiry_followups';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['enquiry_type', 'enquiry_id', 'admin_id', 'due_at', 'note', 'status', 'completed_at'];

    protected $validationRules = [
        'enquiry_type' => 'required|in_list[collection,industrial,contact]',
        'enquiry_id'   => 'required|is_natural_no_zero',
        'due_at'       => 'required|valid_date',
        'status'       => 'permit_empty|in_list[pending,done,cancelled]',
    ];
}
