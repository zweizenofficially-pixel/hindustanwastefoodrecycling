<?php

namespace App\Models;

class IndustrialEnquiryModel extends EnquiryModel
{
    protected $table = 'industrial_enquiries';

    public function __construct(...$args)
    {
        $this->allowedFields = array_merge(['company_name', 'contact_person', 'mobile', 'email', 'industry', 'location', 'daily_quantity', 'waste_type', 'requirements'], self::COMMON_FIELDS);
        parent::__construct(...$args);
    }

    public function referenceCode(): string
    {
        return 'IND';
    }
}
