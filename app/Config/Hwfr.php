<?php

namespace Config;

use App\Models\CollectionEnquiryModel;
use App\Models\ContactEnquiryModel;
use App\Models\IndustrialEnquiryModel;
use CodeIgniter\Config\BaseConfig;

/** Application constants for Hindustan Waste Food Recycling. Business details live in website_settings. */
class Hwfr extends BaseConfig
{
    /** Prefix for lead reference numbers: HWFR-COL-2612-00042. */
    public string $referencePrefix = 'HWFR';

    /** Enquiry type => model class. */
    public array $enquiryModels = [
        'collection' => CollectionEnquiryModel::class,
        'industrial' => IndustrialEnquiryModel::class,
        'contact'    => ContactEnquiryModel::class,
    ];

    /** Seconds within which an identical submission is treated as a duplicate. */
    public int $duplicateWindow = 86400;

    /** Upload limits for the media library. */
    public int $maxUploadKb = 5120;

    public array $uploadExtensions = ['jpg', 'jpeg', 'png', 'webp'];
}
