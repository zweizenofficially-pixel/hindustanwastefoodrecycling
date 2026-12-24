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

    /** Choice lists shared by the enquiry forms (Phase 7) and server-side validation. */
    public array $establishmentTypes = ['Restaurant', 'Hotel', 'Marriage hall or banquet', 'Catering company', 'Hospital', 'Educational institution', 'Corporate office or canteen', 'Food processing industry', 'Market or retail', 'Commercial establishment', 'Residential society', 'Other'];

    public array $industries = ['Food manufacturing', 'Hotel group', 'Hospital or healthcare', 'Institution or campus', 'Catering', 'Retail or market', 'Other'];

    public array $wasteTypes = ['Discarded fruits', 'Discarded vegetables', 'Fruit and vegetable waste', 'Wet food waste', 'Dry food waste', 'Leftover cooked food', 'Kitchen preparation waste', 'Mixed food waste', 'Other'];

    public array $dailyQuantities = ['Under 25 kg', '25 to 100 kg', '100 to 500 kg', '500 kg to 1 tonne', 'Over 1 tonne', 'Not sure'];

    public array $collectionFrequencies = ['Daily', 'Alternate days', 'Twice a week', 'Weekly', 'Not sure'];
}
