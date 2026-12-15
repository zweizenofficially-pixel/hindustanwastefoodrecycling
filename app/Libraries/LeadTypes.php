<?php

namespace App\Libraries;

use App\Models\EnquiryModel;
use Config\Hwfr;

/** Per-type labels and fields for the admin lead screens. */
class LeadTypes
{
    public const LABELS = ['collection' => 'Food waste collection', 'industrial' => 'Industrial partnership', 'contact' => 'General contact'];

    /** Detail fields per type: column => label. */
    public const FIELDS = [
        'collection' => [
            'name' => 'Name', 'mobile' => 'Mobile', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'organization' => 'Organisation',
            'establishment_type' => 'Establishment type', 'address' => 'Address', 'daily_quantity' => 'Daily quantity',
            'waste_type' => 'Waste type', 'collection_frequency' => 'Collection frequency', 'message' => 'Message',
        ],
        'industrial' => [
            'company_name' => 'Company', 'contact_person' => 'Contact person', 'mobile' => 'Mobile', 'email' => 'Email',
            'industry' => 'Industry', 'location' => 'Location', 'daily_quantity' => 'Daily quantity', 'waste_type' => 'Waste type',
            'requirements' => 'Requirements',
        ],
        'contact' => ['name' => 'Name', 'mobile' => 'Mobile', 'email' => 'Email', 'subject' => 'Subject', 'message' => 'Message'],
    ];

    /** Column used as the lead's display name in lists. */
    public const NAME = ['collection' => 'name', 'industrial' => 'contact_person', 'contact' => 'name'];

    /** Column searched besides name/mobile/email/reference. */
    public const ORG = ['collection' => 'organization', 'industrial' => 'company_name', 'contact' => 'subject'];

    public static function valid(string $type): bool
    {
        return isset(self::LABELS[$type]);
    }

    public static function model(string $type): EnquiryModel
    {
        return model(config(Hwfr::class)->enquiryModels[$type], false);
    }
}
