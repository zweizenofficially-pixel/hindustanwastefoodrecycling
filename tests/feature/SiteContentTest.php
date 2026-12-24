<?php

use App\Controllers\Pages;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/** Slider, gallery, content rules and the content refresh migration. @internal */
final class SiteContentTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = \App\Database\Seeds\DatabaseSeeder::class;
    protected $seedOnce    = true;

    private function html(string $url): string
    {
        return (string) $this->get($url)->response()->getBody();
    }

    public function testHomeSliderHasFiveSlidesWithDifferentPhotosAndOneH1(): void
    {
        $html = $this->html('/');
        $this->assertSame(5, substr_count($html, 'aria-roledescription="slide"'));
        preg_match_all('#<picture class="slide-photo">.*?<img src="([^"]+)" alt="([^"]+)"#s', $html, $m);
        $this->assertCount(5, array_unique($m[1]));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Why choose Hindustan Waste Food Recycling?', $html);
        $this->assertStringContainsString('data-bs-slide="next"', $html);
    }

    public function testEveryPageHasOneH1SeoTextsAndWorkingPhotos(): void
    {
        $titles = [];
        foreach (Pages::BUILDER as $slug) {
            $html = $this->html($slug === 'home' ? '/' : $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertStringNotContainsString('media-fallback', $html, $slug); // a photo file is missing
            $this->assertDoesNotMatchRegularExpression('/<img[^>]*(assets|uploads)[^>]*alt=""/', $html, $slug);
            $this->assertSame(1, preg_match('#<title>(.+?)</title>#', $html, $t), $slug);
            $this->assertSame(1, preg_match('#<meta name="description" content="(.{70,165})">#', $html), $slug);
            $titles[] = $t[1];
        }
        $this->assertSame($titles, array_unique($titles));
    }

    /** The business neither buys food waste nor pays for it, and collection is not advertised as free. */
    public function testNoBuyingSellingOrFreeWording(): void
    {
        $urls = array_merge(Pages::BUILDER, array_map(static fn ($r) => 'knowledge-centre/' . $r['slug'], $this->db->table('blog_posts')->get()->getResultArray()));
        $this->assertGreaterThan(count(Pages::BUILDER), count($urls));
        foreach ($urls as $url) {
            $text = html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', ' ', $this->html($url === 'home' ? '/' : $url))));
            $this->assertDoesNotMatchRegularExpression('/\b(free|buy|buying|sell|selling|sold|purchase|pay|paid|payment|money|earn|earning|income)\b/i', $text, $url);
        }
    }

    public function testGalleryHasCategoriesCreditsAndDisclaimer(): void
    {
        $html = $this->html('gallery');
        $this->assertStringContainsString('data-filter="Biogas plants"', $html);
        $this->assertStringContainsString('do not show the premises', $html);
        $this->assertSame(substr_count($html, 'data-lightbox data-caption'), substr_count($html, 'class="gallery-credit'));
        $this->assertStringContainsString(site_url('gallery'), $this->html('sitemap.xml'));
    }

    public function testRefreshMigrationKeepsAdminEdits(): void
    {
        $edited = '[{"type":"rich_text","visible":"1","title":"Edited by admin","body":""}]';
        $this->db->table('website_pages')->where('slug', 'about-us')->update(['sections_json' => $edited, 'meta_title' => 'My title']);
        $this->db->table('website_settings')->where('key', 'whatsapp_message')->update(['value' => 'My message']);
        $posts = $this->db->table('blog_posts')->countAllResults();

        require_once APPPATH . 'Database/Migrations/2026-12-23-100001_RefreshSiteContent.php';
        (new \App\Database\Migrations\RefreshSiteContent(\Config\Database::forge($this->db)))->up();

        $this->seeInDatabase('website_pages', ['slug' => 'about-us', 'sections_json' => $edited, 'meta_title' => 'My title']);
        $this->seeInDatabase('website_settings', ['key' => 'whatsapp_message', 'value' => 'My message']);
        $this->assertSame($posts, $this->db->table('blog_posts')->countAllResults());
    }
}
