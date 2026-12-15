<?php

namespace App\Models;

use CodeIgniter\Model;

class EnquiryNoteModel extends Model
{
    protected $table          = 'enquiry_notes';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['enquiry_type', 'enquiry_id', 'admin_id', 'note'];

    protected $validationRules = [
        'enquiry_type' => 'required|in_list[collection,industrial,contact]',
        'enquiry_id'   => 'required|is_natural_no_zero',
        'note'         => 'required|max_length[5000]',
    ];
}
