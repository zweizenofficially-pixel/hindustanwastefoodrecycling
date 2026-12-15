<?php

namespace App\Models;

class CollectionEnquiryModel extends EnquiryModel
{
    protected $table = 'collection_enquiries';

    public function __construct(...$args)
    {
        $this->allowedFields = array_merge(['name', 'mobile', 'whatsapp', 'email', 'organization', 'establishment_type', 'address', 'daily_quantity', 'waste_type', 'collection_frequency', 'message'], self::COMMON_FIELDS);
        parent::__construct(...$args);
    }

    public function referenceCode(): string
    {
        return 'COL';
    }
}
