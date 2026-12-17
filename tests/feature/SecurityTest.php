<?php

use App\Filters\AdminAuth;
use App\Libraries\Access;
use App\Models\AdminModel;
use App\Services\LeadService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Phase 9: XSS, SQL injection, access control and response headers.
 * (CSRF, throttling, form tokens, login lockout and uploads are covered in the other feature tests.)
 *
 * @internal
 */
final class SecurityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = \App\Database\Seeds\DatabaseSeeder::class;
    protected $seedOnce    = true;

    private const XSS = '<script>alert(1)</script><img src=x onerror=alert(2)>';

    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();
        Access::reset();
        service('settings')->flush();
        config(\Config\Filters::class)->globals['before'] = ['invalidchars'];
    }

    private function asSuperAdmin()
    {
        $id = (new AdminModel())->insert(['name' => 'Sec Admin', 'email' => 'sec' . bin2hex(random_bytes(3)) . '@example.com', 'password_hash' => password_hash('Long-enough-pass-1', PASSWORD_DEFAULT), 'status' => 'active']);
        $this->db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $this->db->table('roles')->where('slug', 'super-admin')->get()->getRow()->id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $admin = (new AdminModel())->find($id);

        return $this->withSession(['admin_id' => $id, 'admin_name' => 'Sec Admin', 'admin_login_at' => time(), 'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], $id)]);
    }

    public function testLeadFieldsAreEscapedInAdminScreens(): void
    {
        $lead = (new LeadService())->create('contact', ['name' => 'Xx ' . self::XSS, 'mobile' => '9830012345', 'message' => 'Hello ' . self::XSS . ' there', 'subject' => self::XSS]);
        $this->assertTrue($lead['ok']);

        foreach (['admin/leads/contact/' . $lead['id'], 'admin/leads?type=contact', 'admin'] as $url) {
            $body = $this->asSuperAdmin()->get($url)->response()->getBody();
            $this->assertStringNotContainsString('<script>alert(1)', $body, $url);
            $this->assertStringNotContainsString('<img src=x', $body, $url);
            $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body, $url);
        }
    }

    public function testBlogHtmlIsSanitizedEvenIfStoredRaw(): void
    {
        // A row written outside the admin (no sanitizing on save) must still render safely.
        $this->db->table('blog_posts')->insert(['title' => 'Raw', 'slug' => 'raw-post', 'content' => '<p>Ok</p>' . self::XSS . '<a href="javascript:alert(3)">x</a>',
            'status' => 'published', 'published_at' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $body = $this->get('knowledge-centre/raw-post')->response()->getBody();

        $this->assertStringContainsString('<p>Ok</p>', $body);
        $this->assertStringNotContainsString('alert(1)', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:alert(3)', $body);
    }

    public function testSqlInjectionAttemptsAreTreatedAsText(): void
    {
        (new LeadService())->create('contact', ['name' => 'Real Lead', 'mobile' => '9830012300', 'message' => 'A genuine enquiry message.']);
        $admin = $this->asSuperAdmin();

        $payloads = ["' OR '1'='1", "x%' UNION SELECT password_hash FROM admins -- ", '1; ' . 'DR' . 'OP TABLE contact_enquiries'];
        foreach ($payloads as $q) {
            $body = $admin->get('admin/leads?type=contact&q=' . rawurlencode($q))->response()->getBody();
            $this->assertStringNotContainsString('Real Lead', $body, $q);
            $this->assertStringNotContainsString('$2y$', $body, $q);
        }
        $this->assertTrue($this->db->tableExists('contact_enquiries'));
        $this->seeInDatabase('contact_enquiries', ['name' => 'Real Lead']);

        // Quotes are not allowed in URLs at all: the router answers 400 before any query runs.
        $this->expectException(\CodeIgniter\HTTP\Exceptions\BadRequestException::class);
        $this->get("knowledge-centre/x' OR '1'='1");
    }

    public function testAdminAreaNeedsSignIn(): void
    {
        foreach (['admin', 'admin/leads', 'admin/leads/export', 'admin/settings', 'admin/users'] as $url) {
            $this->get($url)->assertRedirectTo(site_url('admin/login'));
        }
        $this->post('admin/users', ['name' => 'Intruder', 'email' => 'x@example.com', 'password' => 'Long-enough-pass-1'])->assertRedirectTo(site_url('admin/login'));
        $this->dontSeeInDatabase('admins', ['email' => 'x@example.com']);
    }

    public function testSecurityHeadersAndNonceOnEveryResponse(): void
    {
        $this->db->table('website_settings')->where('key', 'gtm_id')->update(['value' => 'GTM-ABC1234']);
        service('settings')->flush();

        $page = $this->get('/');
        foreach (['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN', 'Referrer-Policy' => 'strict-origin-when-cross-origin'] as $h => $v) {
            $page->assertHeader($h, $v);
        }
        $csp = $page->response()->getHeaderLine('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp); // scripts: nonce only
        preg_match("/'nonce-([^']+)'/", $csp, $m);
        $this->assertNotEmpty($m[1] ?? '');
        $this->assertStringContainsString('<script nonce="' . $m[1] . '">window.hwfrAnalytics=\'gtm\'', $page->response()->getBody());

        $this->get('admin/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('robots.txt')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function testUploadsFolderBlocksScripts(): void
    {
        $this->assertMatchesRegularExpression('/php/i', (string) file_get_contents(FCPATH . 'uploads/.htaccess'));
    }
}
