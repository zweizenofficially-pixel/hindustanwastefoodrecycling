<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Phase 8: structured data, sitemap, robots and the settings-driven analytics loader.
 *
 * @internal
 */
final class SeoTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = \App\Database\Seeds\DatabaseSeeder::class;
    protected $seedOnce    = true;

    protected function setUp(): void
    {
        parent::setUp();
        service('settings')->flush();
    }

    private function setting(string $key, string $value): void
    {
        $this->db->table('website_settings')->where('key', $key)->update(['value' => $value]);
        service('settings')->flush();
    }

    /** @return array<string, array> JSON-LD blocks on a page, by @type */
    private function schema(string $url): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get($url)->response()->getBody(), $m);
        $out = [];
        foreach ($m[1] as $json) {
            $block = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $out[$block['@type']] = $block;
        }

        return $out;
    }

    private function post(string $slug, string $status, string $publishedAt, ?int $categoryId = null): void
    {
        $this->db->table('blog_posts')->insert(['title' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug, 'excerpt' => 'Excerpt', 'content' => '<p>Body</p>',
            'status' => $status, 'published_at' => $publishedAt, 'category_id' => $categoryId, 'created_at' => $publishedAt, 'updated_at' => $publishedAt]);
    }

    public function testOrganizationUsesOnlyConfiguredDetails(): void
    {
        $org = $this->schema('/')['Organization'];
        $this->assertSame('Hindustan Waste Food Recycling', $org['name']);
        $this->assertArrayNotHasKey('address', $org); // address not provided yet: nothing invented
        $this->assertArrayNotHasKey('sameAs', $org);
        $this->assertSame(['West Bengal', 'India'], array_column($org['areaServed'], 'name'));
        $this->assertArrayHasKey('WebSite', $this->schema('/'));

        $this->setting('address', '1 Test Road, Kolkata 700001');
        $this->setting('linkedin_url', 'https://www.linkedin.com/company/example');
        $org = $this->schema('/')['Organization'];
        $this->assertSame('1 Test Road, Kolkata 700001', $org['address']['streetAddress']);
        $this->assertSame(['https://www.linkedin.com/company/example'], $org['sameAs']);
    }

    public function testServiceAndBreadcrumbOnServicePagesOnly(): void
    {
        $page = $this->schema('food-waste-collection');
        $this->assertSame('Commercial food waste collection', $page['Service']['name']);
        $this->assertSame(site_url() . '#organization', $page['Service']['provider']['@id']);
        $this->assertSame('BreadcrumbList', $page['BreadcrumbList']['@type']);
        $this->assertArrayNotHasKey('Service', $this->schema('organic-fertilizer-agriculture'));
        $this->assertArrayNotHasKey('Service', $this->schema('/'));
    }

    public function testArticleOnPublishedPost(): void
    {
        $this->post('biogas-basics', 'published', date('Y-m-d H:i:s', strtotime('-1 day')));
        $article = $this->schema('knowledge-centre/biogas-basics')['Article'];
        $this->assertSame('Biogas basics', $article['headline']);
        $this->assertSame(site_url('knowledge-centre/biogas-basics'), $article['mainEntityOfPage']);
        $this->assertNotFalse(DateTime::createFromFormat(DATE_ATOM, $article['datePublished']));
    }

    public function testSitemapListsOnlyLiveContent(): void
    {
        $this->db->table('blog_categories')->insert(['name' => 'Guides', 'slug' => 'guides', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $this->db->table('blog_categories')->insert(['name' => 'Empty', 'slug' => 'empty-cat', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $cat = (int) $this->db->table('blog_categories')->where('slug', 'guides')->get()->getRow()->id;
        $this->post('live-post', 'published', date('Y-m-d H:i:s', strtotime('-1 hour')), $cat);
        $this->post('draft-post', 'draft', date('Y-m-d H:i:s', strtotime('-1 hour')), $cat);
        $this->post('future-post', 'published', date('Y-m-d H:i:s', strtotime('+2 days')), $cat);
        $this->db->table('website_pages')->where('slug', 'about-us')->update(['status' => 'draft']);

        $result = $this->get('sitemap.xml');
        $result->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml  = simplexml_load_string($result->response()->getBody());
        $locs = [];
        foreach ($xml->url as $u) {
            $locs[] = (string) $u->loc;
        }

        $this->assertContains(site_url(''), $locs);
        $this->assertContains(site_url('contact-us'), $locs);
        $this->assertContains(site_url('knowledge-centre'), $locs);
        $this->assertContains(site_url('knowledge-centre/live-post'), $locs);
        $this->assertContains(site_url('knowledge-centre/category/guides'), $locs);
        $this->assertNotContains(site_url('about-us'), $locs);
        $this->assertNotContains(site_url('knowledge-centre/draft-post'), $locs);
        $this->assertNotContains(site_url('knowledge-centre/future-post'), $locs);
        $this->assertNotContains(site_url('knowledge-centre/category/empty-cat'), $locs);
        $this->assertNotContains(site_url('style-guide'), $locs);
    }

    public function testRobotsBlocksEverythingOutsideProduction(): void
    {
        $result = $this->get('robots.txt');
        $result->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertSame("User-agent: *\nDisallow: /\n", $result->response()->getBody());
    }

    public function testAnalyticsLoadOnlyWhenConfigured(): void
    {
        $page = $this->get('/');
        $page->assertDontSee('googletagmanager.com', null, false);

        $this->setting('ga4_id', 'G-TEST12345');
        $page = $this->get('/');
        $page->assertSee('gtag/js?id=G-TEST12345', null, false);
        $page->assertSee("window.hwfrAnalytics='ga4'", null, false);

        $this->setting('gtm_id', 'GTM-ABC1234');
        $page = $this->get('/');
        $page->assertSee("'dataLayer','GTM-ABC1234'", null, false);
        $page->assertSee('ns.html?id=GTM-ABC1234', null, false);
        $page->assertDontSee('gtag/js', null, false); // GTM takes over; GA4 is configured inside GTM

        $this->setting('gtm_id', '<script>x</script>');
        $this->setting('ga4_id', '');
        $page = $this->get('/');
        $page->assertDontSee('googletagmanager.com', null, false); // malformed IDs are ignored, never printed
    }
}
