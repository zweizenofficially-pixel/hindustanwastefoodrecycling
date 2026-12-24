<?php
/**
 * Organization + WebSite structured data, built only from Settings (empty settings are left out,
 * nothing is invented). Pages add their own blocks through $seo['schema'].
 */
$org = array_filter([
    '@context'   => 'https://schema.org',
    '@type'      => 'Organization',
    '@id'        => site_url() . '#organization',
    'name'       => setting('company_name'),
    'legalName'  => setting('legal_name') ?: null,
    'url'        => site_url(),
    'logo'       => base_url('assets/images/brand/logo-full.png'),
    'telephone'  => setting('phone') ?: null,
    'email'      => setting('email') ?: null,
    'address'    => setting('address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'IN'] : null,
    'areaServed' => setting('service_areas') ? array_map(static fn ($a) => ['@type' => 'AdministrativeArea', 'name' => trim($a)], preg_split('/,|\band across\b/', setting('service_areas'))) : null,
    'sameAs'     => array_values(array_filter(array_map(static fn ($k) => setting($k), ['facebook_url', 'instagram_url', 'linkedin_url', 'youtube_url', 'x_url']))) ?: null,
]);
echo json_ld($org);
echo json_ld(['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => site_url() . '#website', 'name' => setting('company_name'), 'url' => site_url(), 'inLanguage' => 'en-IN', 'publisher' => ['@id' => site_url() . '#organization']]);
foreach ($seo['schema'] ?? [] as $block) {
    echo json_ld(['@context' => 'https://schema.org'] + $block);
}
