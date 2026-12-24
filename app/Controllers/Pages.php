<?php

namespace App\Controllers;

use App\Libraries\Sections;
use App\Models\PageModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Public marketing pages. SEO, sections and design overrides come from website_pages (edited in Admin > Pages). */
class Pages extends BaseController
{
    /** Slugs that have a page view; anything else is a 404. */
    public const SLUGS = [
        'home', 'about-us', 'food-waste-collection', 'food-waste-to-biogas',
        'organic-fertilizer-agriculture', 'industrial-commercial-partnerships', 'gallery', 'contact-us',
    ];

    /** Pages edited with the section builder in Admin > Pages (the Knowledge Centre shows its articles between its sections). */
    public const BUILDER = [...self::SLUGS, 'knowledge-centre'];

    /**
     * Pages that describe a confirmed service get Service structured data. The organic fertilizer page
     * is left out until it is confirmed whether digestate/fertilizer is offered (see DEVELOPMENT_ROADMAP.md).
     */
    private const SERVICES = [
        'food-waste-collection'              => 'Commercial food waste collection',
        'food-waste-to-biogas'               => 'Food waste to biogas processing',
        'industrial-commercial-partnerships' => 'Industrial and commercial food waste partnerships',
    ];

    public function home(): string
    {
        return $this->show('home');
    }

    public function show(string $slug): string
    {
        if (! in_array($slug, self::SLUGS, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $page = (new PageModel())->where(['slug' => $slug, 'status' => 'published'])->first();
        if ($page === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $seo = self::seo($page, $slug === 'home' ? '' : $slug);
        if (isset(self::SERVICES[$slug])) {
            $seo['schema'][] = array_filter([
                '@type'       => 'Service',
                'name'        => self::SERVICES[$slug],
                'description' => $seo['description'] ?: null,
                'url'         => $seo['canonical'],
                'provider'    => ['@id' => site_url() . '#organization'],
                'areaServed'  => setting('service_areas') ?: null,
            ]);
        }

        return view('pages/sections', [
            'page'     => $page,
            'seo'      => $seo,
            'sections' => Sections::decode($page['sections_json'] ?? null),
            'design'   => json_decode((string) ($page['design_json'] ?? ''), true) ?: [],
        ]);
    }

    public static function seo(array $page, string $path): array
    {
        return [
            'title'       => $page['meta_title'] ?: $page['title'],
            'description' => $page['meta_description'] ?? '',
            'canonical'   => site_url($path),
            'image'       => empty($page['og_image_id']) ? null : ((new \App\Models\MediaModel())->find($page['og_image_id'])['path'] ?? null),
        ];
    }
}
