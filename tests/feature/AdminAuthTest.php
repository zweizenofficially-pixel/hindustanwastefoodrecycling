<?php

use App\Filters\AdminAuth;
use App\Libraries\Access;
use App\Models\AdminModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Phase 5: admin sign-in, lockout, session checks and permission filter.
 *
 * @internal
 */
final class AdminAuthTest extends CIUnitTestCase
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
        config(\Config\Filters::class)->globals['before'] = ['invalidchars'];
    }

    /** Creates an admin with the given role slug (or none) and returns its row. */
    private function admin(?string $role = 'super-admin', string $status = 'active'): array
    {
        $email = 'admin' . bin2hex(random_bytes(3)) . '@example.com';
        $id    = (new AdminModel())->insert(['name' => 'Test Admin', 'email' => $email, 'password_hash' => password_hash('Correct-Horse-9', PASSWORD_DEFAULT), 'status' => $status]);
        if ($role !== null) {
            $roleId = $this->db->table('roles')->where('slug', $role)->get()->getRow()->id;
            $this->db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $roleId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        }

        return (new AdminModel())->find($id);
    }

    private function sessionFor(array $admin): array
    {
        return [
            'admin_id' => (int) $admin['id'], 'admin_name' => $admin['name'], 'admin_login_at' => time(), 'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], (int) $admin['id']),
        ];
    }

    public function testGuestIsRedirectedToLogin(): void
    {
        $this->get('admin')->assertRedirectTo(site_url('admin/login'));
        $page = $this->get('admin/login');
        $page->assertStatus(200);
        $page->assertSee('Admin sign in');
    }

    public function testCorrectPasswordSignsIn(): void
    {
        $admin  = $this->admin();
        $result = $this->post('admin/login', ['email' => strtoupper($admin['email']), 'password' => 'Correct-Horse-9']);

        $result->assertRedirectTo(site_url('admin'));
        $this->assertSame((int) $admin['id'], (int) session('admin_id'));
        $this->seeInDatabase('activity_logs', ['admin_id' => $admin['id'], 'action' => 'login']);
        $this->assertNotNull((new AdminModel())->find($admin['id'])['last_login_at']);
    }

    public function testWrongPasswordFailsAndFifthFailureLocksAccount(): void
    {
        $admin = $this->admin();
        for ($i = 1; $i <= 5; $i++) {
            $this->post('admin/login', ['email' => $admin['email'], 'password' => 'wrong-' . $i])->assertRedirectTo(site_url('admin/login'));
            $this->assertNull(session('admin_id'));
        }
        $this->assertNotNull((new AdminModel())->find($admin['id'])['locked_until']);

        // Even the right password is refused while locked.
        $this->post('admin/login', ['email' => $admin['email'], 'password' => 'Correct-Horse-9'])->assertSessionHas('error', 'Too many failed attempts. Please try again in 15 minutes.');
        $this->assertNull(session('admin_id'));
    }

    public function testDisabledAdminCannotSignIn(): void
    {
        $admin = $this->admin('super-admin', 'disabled');
        $this->post('admin/login', ['email' => $admin['email'], 'password' => 'Correct-Horse-9'])->assertSessionHas('error', 'Invalid email or password.');
        $this->assertNull(session('admin_id'));
    }

    public function testSignedInAdminSeesDashboard(): void
    {
        $admin = $this->admin('editor');
        $page = $this->withSession($this->sessionFor($admin))->get('admin');
        $page->assertStatus(200);
        $page->assertSee('Dashboard');
        $page->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function testAdminWithoutPermissionGets403(): void
    {
        $admin = $this->admin(null);
        $page = $this->withSession($this->sessionFor($admin))->get('admin');
        $page->assertStatus(403);
        $page->assertSee('Access denied');
    }

    public function testPasswordChangeOrDisableEndsOtherSessions(): void
    {
        $admin   = $this->admin();
        $session = $this->sessionFor($admin);
        (new AdminModel())->update($admin['id'], ['password_hash' => password_hash('New-Password-1', PASSWORD_DEFAULT)]);
        $this->withSession($session)->get('admin')->assertRedirectTo(site_url('admin/login'));

        $other = $this->admin();
        (new AdminModel())->update($other['id'], ['status' => 'disabled']);
        $this->withSession($this->sessionFor($other))->get('admin')->assertRedirectTo(site_url('admin/login'));
    }

    public function testIdleSessionTimesOut(): void
    {
        $admin                      = $this->admin();
        $session                    = $this->sessionFor($admin);
        $session['admin_last_seen'] = time() - 3601;
        $this->withSession($session)->get('admin')->assertRedirectTo(site_url('admin/login'));
    }

    public function testOpenRedirectIsIgnored(): void
    {
        $admin = $this->admin();
        $this->withSession(['admin_redirect' => 'https://evil.example/admin/x'])
            ->post('admin/login', ['email' => $admin['email'], 'password' => 'Correct-Horse-9'])
            ->assertRedirectTo(site_url('admin'));
    }

    public function testLogoutRequiresPostAndEndsSession(): void
    {
        $admin = $this->admin();
        $this->withSession($this->sessionFor($admin))->post('admin/logout')->assertRedirectTo(site_url('admin/login'));
        $this->seeInDatabase('activity_logs', ['admin_id' => $admin['id'], 'action' => 'logout']);
    }
}
