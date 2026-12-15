<?php

namespace App\Models;

class ContactEnquiryModel extends EnquiryModel
{
    protected $table = 'contact_enquiries';

    public function __construct(...$args)
    {
        $this->allowedFields = array_merge(['name', 'mobile', 'email', 'subject', 'message'], self::COMMON_FIELDS);
        parent::__construct(...$args);
    }

    public function referenceCode(): string
    {
        return 'CON';
    }
}
