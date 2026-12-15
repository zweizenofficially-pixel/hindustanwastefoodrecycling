<?php

namespace App\Models;

use CodeIgniter\Model;

/** Shared settings for the three enquiry tables (collection, industrial, contact). */
abstract class EnquiryModel extends Model
{
    public const STATUSES = ['new', 'contacted', 'qualified', 'converted', 'lost', 'spam'];

    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    protected const COMMON_FIELDS = [
        'reference_no', 'status', 'assigned_to', 'source_page', 'utm_source', 'utm_medium', 'utm_campaign',
        'submission_hash', 'ip_address', 'user_agent', 'email_status', 'email_error',
    ];

    /** Short code used in reference numbers, e.g. HWFR-COL-2612-00042. */
    abstract public function referenceCode(): string;
}
