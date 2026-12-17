<?php

use App\Filters\AdminAuth;
use App\Libraries\Access;
use App\Libraries\IpRange;
use App\Libraries\SecurityLog;
use App\Libraries\Totp;
use App\Libraries\Waf;
use App\Models\AdminModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Security Center: firewall rules, attack log, automatic and manual IP blocks, admin IP lockout guard,
 * two-factor sign-in, tabbed settings and the new page sections.
 *
 * @internal
 */
final class SecurityCenterTest extends CIUnitTestCase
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
        cache()->clean();
        Access::reset();
        service('settings')->flush();
        config(\Config\Filters::class)->globals['before'] = ['invalidchars'];
        foreach (['security_events', 'blocked_ips', 'security_ip_rules'] as $t) {
            $this->db->table($t)->emptyTable();
        }
    }

    private function admin(): array
    {
        $id = (new AdminModel())->insert(['name' => 'Sec Boss', 'email' => 'boss' . bin2hex(random_bytes(3)) . '@example.com', 'password_hash' => password_hash('Correct-Horse-9', PASSWORD_DEFAULT), 'status' => 'active']);
        $this->db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $this->db->table('roles')->where('slug', 'super-admin')->get()->getRow()->id, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        return (new AdminModel())->find($id);
    }

    private function as(array $a, array $extra = [])
    {
        Access::reset();

        return $this->withSession($extra + ['admin_id' => (int) $a['id'], 'admin_name' => $a['name'], 'admin_login_at' => time(), 'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($a['password_hash'], (int) $a['id'])]);
    }

    private function setSetting(string $key, string $value): void
    {
        $this->db->table('website_settings')->where('key', $key)->update(['value' => $value]);
        service('settings')->flush();
        SecurityLog::flushLists();
    }

    public function testIpRangeAndWafRules(): void
    {
        $this->assertTrue(IpRange::matches('203.0.113.9', '203.0.113.0/24'));
        $this->assertFalse(IpRange::matches('203.0.114.9', '203.0.113.0/24'));
        $this->assertFalse(IpRange::isValidRule('not-an-ip'));
        $this->assertTrue(IpRange::isLoopback('::1'));

        $this->assertSame('sqli', Waf::scan("1' UNION SELECT password FROM admins--", ['input'])['category'] ?? null);
        $this->assertSame('xss', Waf::scan('<script>alert(1)</script>', ['input'])['category'] ?? null);
        $this->assertNull(Waf::scan('Restaurant food waste, 50 kg per day. Call 9830012345 (select a time).', ['input']));
    }

    public function testFirewallBlocksAndLogsAttacks(): void
    {
        $this->get('wp-login.php')->assertStatus(403);
        $this->get('about-us?id=1%20union%20select%201,2')->assertStatus(403);
        $this->get('about-us')->assertStatus(200);

        $this->seeInDatabase('security_events', ['category' => 'probe', 'action' => 'blocked']);
        $this->seeInDatabase('security_events', ['category' => 'sqli', 'action' => 'blocked']);
    }

    public function testMonitorModeLogsWithoutBlocking(): void
    {
        $this->setSetting('waf_mode', 'monitor');
        $this->get('about-us?id=1%20union%20select%201,2')->assertStatus(200);
        $this->seeInDatabase('security_events', ['category' => 'sqli', 'action' => 'logged']);
    }

    public function testRepeatAttackerIsBlockedAutomaticallyAndManualUnblockWorks(): void
    {
        $ip = '198.51.100.7';
        for ($i = 0; $i < 3; $i++) {
            SecurityLog::record('sqli', 'test-rule', 'high', 10, 'x', 'query:id', ['ip' => $ip, 'throttle' => 0]);
        }
        $this->seeInDatabase('blocked_ips', ['ip' => $ip, 'source' => 'auto']);
        $this->assertNotNull(SecurityLog::activeBan($ip));

        $boss = $this->admin();
        $ban  = $this->db->table('blocked_ips')->where('ip', $ip)->get()->getRow();
        $this->as($boss)->post('admin/security/bans/' . $ban->id . '/unban')->assertRedirectTo(site_url('admin/security/bans'));
        SecurityLog::flushLists();
        $this->assertNull(SecurityLog::activeBan($ip));

        // Manual block, and the loopback guard.
        $this->as($boss)->post('admin/security/bans', ['ip' => '192.0.2.44', 'minutes' => '60', 'reason' => 'test']);
        $this->seeInDatabase('blocked_ips', ['ip' => '192.0.2.44', 'source' => 'manual']);
        $this->as($boss)->post('admin/security/bans', ['ip' => '127.0.0.1', 'minutes' => '60']);
        $this->dontSeeInDatabase('blocked_ips', ['ip' => '127.0.0.1']);

        // Deny rules must be valid and not too broad.
        $this->as($boss)->post('admin/security/rules', ['ip_or_cidr' => '10.0.0.0/4', 'type' => 'deny']);
        $this->as($boss)->post('admin/security/rules', ['ip_or_cidr' => 'nonsense', 'type' => 'deny']);
        $this->assertSame(0, $this->db->table('security_ip_rules')->countAllResults());
        $this->as($boss)->post('admin/security/rules', ['ip_or_cidr' => '203.0.113.0/24', 'type' => 'allow', 'note' => 'office']);
        $this->seeInDatabase('security_ip_rules', ['ip_or_cidr' => '203.0.113.0/24', 'type' => 'allow']);
    }

    public function testCsvExportIsExcelSafe(): void
    {
        SecurityLog::record('xss', 'test', 'high', 10, '=HYPERLINK("http://x")', 'query:q', ['ip' => '192.0.2.9', 'throttle' => 0, 'no_autoban' => true]);
        $body = $this->as($this->admin())->get('admin/security/events/export')->response()->getBody();
        $this->assertStringContainsString("'=HYPERLINK", $body);
    }

    public function testAdminIpListCannotLockOutTheCurrentAdmin(): void
    {
        $boss = $this->admin();
        $this->as($boss)->post('admin/settings/security', ['admin_ip_allowlist' => '203.0.113.5'] + $this->securityPost())->assertSessionHas('errors');
        service('settings')->flush();
        $this->assertSame('', (string) setting('admin_ip_allowlist'));

        $this->as($boss)->post('admin/settings/security', ['admin_ip_allowlist' => 'bad value'] + $this->securityPost())->assertSessionHas('errors');
        $this->as($boss)->post('admin/settings/security', ['autoban_high_threshold' => '5'] + $this->securityPost())->assertSessionHas('success', 'Settings saved.');
        service('settings')->flush();
        $this->assertSame('5', setting('autoban_high_threshold'));
    }

    private function securityPost(): array
    {
        $out = [];
        foreach (\App\Controllers\Admin\Settings::FIELDS as $k => [$tab]) {
            if ($tab === 'security') {
                $out[$k] = (string) setting($k, '');
            }
        }

        return $out;
    }

    public function testTwoFactorSignIn(): void
    {
        $boss   = $this->admin();
        $secret = Totp::generateSecret();
        $codes  = Totp::recoveryCodes();
        (new AdminModel())->update($boss['id'], ['totp_secret' => Totp::encrypt($secret), 'totp_enabled' => 1, 'recovery_codes' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes))]);

        $this->post('admin/login', ['email' => $boss['email'], 'password' => 'Correct-Horse-9'])->assertRedirectTo(site_url('admin/login/2fa'));
        $this->assertNull(session('admin_id'));

        $this->withSession()->post('admin/login/2fa', ['code' => '000000'])->assertRedirectTo(site_url('admin/login/2fa'));
        $this->assertNull(session('admin_id'));
        $this->seeInDatabase('security_events', ['rule' => 'admin-2fa-failed']);

        $this->withSession()->post('admin/login/2fa', ['code' => Totp::code($secret)]);
        $this->assertSame((int) $boss['id'], session('admin_id'));

        // A recovery code works once.
        $this->withSession([])->post('admin/login', ['email' => $boss['email'], 'password' => 'Correct-Horse-9']);
        $this->withSession()->post('admin/login/2fa', ['code' => $codes[0]]);
        $this->assertSame((int) $boss['id'], session('admin_id'));
        $this->assertCount(7, json_decode((new AdminModel())->find($boss['id'])['recovery_codes'], true));
    }

    public function testEnableTwoFactorFromProfile(): void
    {
        $boss   = $this->admin();
        $secret = Totp::generateSecret();
        $this->as($boss, ['totp_setup' => ['secret' => $secret, 'at' => time()]])->post('admin/profile/2fa/enable', ['code' => Totp::code($secret)]);
        $row = (new AdminModel())->find($boss['id']);
        $this->assertSame('1', (string) $row['totp_enabled']);
        $this->assertStringNotContainsString($secret, (string) $row['totp_secret']);
    }

    public function testFailedSignInsAreLogged(): void
    {
        $this->post('admin/login', ['email' => 'nobody@example.com', 'password' => 'wrong-pass']);
        $this->seeInDatabase('security_events', ['category' => 'bruteforce', 'rule' => 'admin-login-failed']);
        $this->assertStringNotContainsString('nobody@', (string) $this->db->table('security_events')->get()->getRow()->payload_excerpt);
    }

    public function testNewSectionsStayHiddenUntilFilledIn(): void
    {
        $page     = $this->db->table('website_pages')->where('slug', 'about-us')->get()->getRow();
        $sections = json_decode((string) $page->sections_json, true) ?: [];
        $sections[] = ['title' => 'What customers say'] + \App\Libraries\Sections::blank('testimonials');
        $sections[] = ['title' => 'Follow us'] + \App\Libraries\Sections::blank('social');
        $this->db->table('website_pages')->where('id', $page->id)->update(['sections_json' => json_encode($sections)]);
        cache()->clean();

        $body = $this->get('about-us')->response()->getBody();
        $this->assertStringNotContainsString('What customers say', $body); // empty testimonials are not rendered
        $this->assertStringContainsString('social-connect', $body);         // WhatsApp is configured, so the social section shows

        $t = count($sections) - 2;
        $sections[$t]['items'] = [['quote' => 'Reliable pickups every morning.', 'name' => 'Test Person', 'role' => '', 'organization' => 'Test Hotel', 'photo' => '']];
        $this->db->table('website_pages')->where('id', $page->id)->update(['sections_json' => json_encode($sections)]);
        cache()->clean();
        $this->assertStringContainsString('Reliable pickups every morning.', $this->get('about-us')->response()->getBody());
    }
}
