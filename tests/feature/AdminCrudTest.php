<?php

use App\Filters\AdminAuth;
use App\Libraries\Access;
use App\Libraries\HtmlSanitizer;
use App\Models\AdminModel;
use App\Models\MediaModel;
use App\Services\LeadService;
use App\Services\MediaService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Libraries\FakeUpload;

/**
 * Phase 6: admin screens, permissions per role and create/edit/delete actions.
 *
 * @internal
 */
final class AdminCrudTest extends CIUnitTestCase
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
    }

    private function admin(string $role = 'super-admin'): array
    {
        $id     = (new AdminModel())->insert(['name' => ucfirst($role) . ' User', 'email' => $role . bin2hex(random_bytes(3)) . '@example.com', 'password_hash' => password_hash('Correct-Horse-9', PASSWORD_DEFAULT), 'status' => 'active']);
        $roleId = $this->db->table('roles')->where('slug', $role)->get()->getRow()->id;
        $this->db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $roleId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        return (new AdminModel())->find($id);
    }

    private function as(array $admin)
    {
        Access::reset();

        return $this->withSession([
            'admin_id' => (int) $admin['id'], 'admin_name' => $admin['name'], 'admin_login_at' => time(), 'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], (int) $admin['id']),
        ]);
    }

    private function lead(array $override = []): array
    {
        return (new LeadService())->create('collection', $override + [
            'name' => 'Lead Person', 'mobile' => '9830012345', 'establishment_type' => 'Hotel', 'address' => '1 Test Road, Kolkata 700001',
            'daily_quantity' => 'Under 25 kg', 'waste_type' => 'Mixed food waste', 'collection_frequency' => 'Weekly', 'message' => 'm' . bin2hex(random_bytes(4)),
        ]);
    }

    public function testEveryAdminScreenLoadsForSuperAdmin(): void
    {
        $lead = $this->lead();
        $boss = $this->admin();
        foreach (['admin', 'admin/leads', 'admin/leads?type=industrial&status=new&q=x&from=2026-01-01', 'admin/leads/collection/' . $lead['id'], 'admin/pages', 'admin/pages/1/edit', 'admin/pages/2/edit', 'admin/theme', 'admin/menus',
            'admin/media', 'admin/posts', 'admin/posts/new', 'admin/categories', 'admin/settings', 'admin/users', 'admin/users/new', 'admin/roles', 'admin/activity', 'admin/profile',
            'admin/settings/contact', 'admin/settings/seo', 'admin/settings/smtp', 'admin/settings/notifications', 'admin/settings/chat', 'admin/settings/security',
            'admin/profile/2fa', 'admin/security', 'admin/security/events', 'admin/security/events?severity=high&from=2026-01-01', 'admin/security/bans', 'admin/security/emails'] as $url) {
            $result = $this->as($boss)->get($url);
            $this->assertSame(200, $result->response()->getStatusCode(), $url);
        }
    }

    public function testRolesOnlyReachTheirSections(): void
    {
        $sales  = $this->admin('sales');
        $editor = $this->admin('editor');
        foreach (['admin/settings', 'admin/users', 'admin/posts', 'admin/media', 'admin/leads/export', 'admin/security', 'admin/security/events'] as $url) {
            $this->assertSame(403, $this->as($sales)->get($url)->response()->getStatusCode(), 'sales ' . $url);
        }
        foreach (['admin/leads', 'admin/settings', 'admin/users'] as $url) {
            $this->assertSame(403, $this->as($editor)->get($url)->response()->getStatusCode(), 'editor ' . $url);
        }
        $this->assertSame(200, $this->as($sales)->get('admin/leads')->response()->getStatusCode());
        $this->assertSame(200, $this->as($editor)->get('admin/posts')->response()->getStatusCode());
        // Sales may update but not delete leads.
        $lead = $this->lead();
        $this->assertSame(403, $this->as($sales)->post('admin/leads/collection/' . $lead['id'] . '/delete')->response()->getStatusCode());
        $this->seeInDatabase('collection_enquiries', ['id' => $lead['id'], 'deleted_at' => null]);
    }

    public function testLeadWorkflow(): void
    {
        $lead  = $this->lead();
        $sales = $this->admin('sales');
        $url   = 'admin/leads/collection/' . $lead['id'];

        $this->as($sales)->post($url . '/update', ['status' => 'contacted', 'assigned_to' => $sales['id']])->assertRedirectTo(site_url($url));
        $this->seeInDatabase('collection_enquiries', ['id' => $lead['id'], 'status' => 'contacted', 'assigned_to' => $sales['id']]);
        $this->seeInDatabase('activity_logs', ['action' => 'lead_status', 'subject_type' => 'enquiry_collection', 'subject_id' => $lead['id']]);

        $this->as($sales)->post($url . '/update', ['status' => 'won-the-lottery', 'assigned_to' => ''])->assertSessionHas('error');
        $this->seeInDatabase('collection_enquiries', ['id' => $lead['id'], 'status' => 'contacted']);

        $this->as($sales)->post($url . '/notes', ['note' => 'Called, site visit on Monday.']);
        $this->seeInDatabase('enquiry_notes', ['enquiry_type' => 'collection', 'enquiry_id' => $lead['id'], 'admin_id' => $sales['id']]);

        $this->as($sales)->post($url . '/followups', ['due_at' => date('Y-m-d\TH:i', strtotime('+1 day')), 'note' => 'Send pricing']);
        $followup = $this->db->table('enquiry_followups')->where('enquiry_id', $lead['id'])->get()->getRowArray();
        $this->assertSame('pending', $followup['status']);

        $dash = $this->as($sales)->get('admin');
        $dash->assertSee('Send pricing');
        $dash->assertSee($lead['reference']);

        $this->as($sales)->post('admin/followups/' . $followup['id'], ['status' => 'done']);
        $this->seeInDatabase('enquiry_followups', ['id' => $followup['id'], 'status' => 'done']);

        $this->as($this->admin())->post($url . '/delete')->assertRedirectTo(site_url('admin/leads?type=collection'));
        $this->assertNotNull($this->db->table('collection_enquiries')->where('id', $lead['id'])->get()->getRow()->deleted_at);
    }

    public function testCsvExportIsExcelSafe(): void
    {
        $this->lead(['name' => '=HYPERLINK("http://evil")', 'organization' => 'Safe Org']);
        $result = $this->as($this->admin())->get('admin/leads/export?type=collection');
        $body   = $result->response()->getBody();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Safe Org', $body);
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringNotContainsString(',=HYPERLINK', $body);
    }

    public function testPageBuilderSavesSectionsAndDesign(): void
    {
        $boss = $this->admin();
        $id   = $this->db->table('website_pages')->where('slug', 'about-us')->get()->getRow()->id;
        $this->as($boss)->post('admin/pages/' . $id, [
            'builder' => '1', 'title' => 'About Us', 'meta_title' => 'About HWFR', 'meta_description' => 'Desc', 'status' => 'published',
            'sections' => [
                'a1' => ['type' => 'hero', 'visible' => '1', 'title' => 'Our Story So Far', 'text' => 'Intro <b>bold</b>', 'btn1_link' => 'javascript:alert(1)'],
                'a2' => ['type' => 'rich_text', 'visible' => '1', 'title' => 'Extra block', 'body' => "Line one\n\n<script>x()</script>Line two", 'bg_color' => '#ff0000'],
                'a3' => ['type' => 'faq', 'visible' => '0', 'title' => 'Hidden FAQ', 'items' => ['r0' => ['q' => 'Q?', 'a' => 'A.']]],
                'a4' => ['type' => 'nope', 'title' => 'Unknown type'],
            ],
            'design_heading_font' => 'poppins', 'design_primary' => '#123456', 'design_accent' => 'red;}body{x',
        ])->assertRedirectTo(site_url('admin/pages/' . $id . '/edit'));

        $row = $this->db->table('website_pages')->where('id', $id)->get()->getRowArray();
        $this->assertSame('Our Story So Far', $row['h1']);
        $this->assertCount(3, json_decode($row['sections_json'], true));
        $this->assertSame(['heading_font' => 'poppins', 'primary' => '#123456'], json_decode($row['design_json'], true));

        $page = $this->get('about-us');
        $page->assertSee('Our Story So Far');
        $page->assertSee('Intro &lt;b&gt;bold&lt;/b&gt;', null, false);
        $page->assertSee('Extra block');
        $page->assertSee('--sec-bg:#ff0000', null, false);
        $page->assertDontSee('Hidden FAQ');
        $page->assertDontSee('<script>x()', null, false);
        $page->assertDontSee('javascript:alert', null, false);
        $page->assertSee('family=Poppins', null, false);
        $page->assertSee('#123456', null, false);
        $page->assertSee('<title>About HWFR</title>', null, false);

        // A post without the builder flag must not wipe sections; home stays published.
        $home = $this->db->table('website_pages')->where('slug', 'home')->get()->getRow();
        $this->as($boss)->post('admin/pages/' . $home->id, ['title' => 'Home', 'status' => 'draft']);
        $this->seeInDatabase('website_pages', ['slug' => 'home', 'status' => 'published', 'sections_json' => $home->sections_json]);
    }

    public function testThemeAndMenusChangePublicSite(): void
    {
        $boss = $this->admin();
        $this->as($boss)->post('admin/theme', ['theme_h1_font' => 'playfair-display', 'theme_h1_size' => '52', 'theme_h1_color' => '#111111', 'theme_c_primary' => '#0a5c36', 'theme_body_size' => '1rem;}x{', 'theme_btn_radius' => 'pill'])
            ->assertRedirect();
        $this->assertSame('', (string) setting('theme_body_size', ''));
        $this->as($boss)->post('admin/theme', ['theme_h1_font' => 'playfair-display', 'theme_h1_size' => '52', 'theme_h1_color' => '#111111', 'theme_c_primary' => '#0a5c36'])
            ->assertRedirectTo(site_url('admin/theme'));
        service('settings')->flush();

        $this->as($boss)->post('admin/menus', [
            'menu_header' => ['r0' => ['label' => 'Our Plant', 'link' => 'food-waste-to-biogas', 'new_tab' => '0'], 'r1' => ['label' => 'Bad', 'link' => 'javascript:alert(1)']],
            'header_cta_label' => 'Book a pickup', 'header_cta_link' => 'contact-us', 'topbar_show' => '0', 'topbar_text' => '',
            'footer_col1_title' => 'Explore', 'menu_footer_1' => ['r0' => ['label' => 'Home', 'link' => '/']],
            'footer_col2_title' => '', 'menu_footer_2' => [], 'footer_bottom_text' => 'Proudly in {service_areas}',
        ])->assertRedirectTo(site_url('admin/menus'));
        service('settings')->flush();

        $page = $this->get('/');
        $page->assertSee('family=Playfair+Display', null, false);
        $page->assertSee('font-size:52px', null, false);
        $page->assertSee('#0a5c36', null, false);
        $page->assertSee('Our Plant');
        $page->assertSee('Book a pickup');
        $page->assertSee('Explore');
        $page->assertSee('Proudly in');
        $page->assertDontSee('javascript:alert', null, false);
        $page->assertDontSee('class="topbar', null, false);

        $this->as($boss)->post('admin/theme', ['reset' => '1'])->assertRedirectTo(site_url('admin/theme'));
        $this->dontSeeInDatabase('website_settings', ['key' => 'theme_h1_font']);
    }

    public function testPostsCategoriesAndPublishPermission(): void
    {
        $editor = $this->admin('editor');
        $this->as($editor)->post('admin/categories', ['name' => 'Guides', 'slug' => '']);
        $catId = $this->db->table('blog_categories')->where('slug', 'guides')->get()->getRow()->id;

        $this->as($editor)->post('admin/posts', ['title' => 'How Biogas Works', 'content' => '<p onclick="x()">Hello</p><script>alert(1)</script><a href="javascript:alert(1)">bad</a>', 'category_id' => $catId, 'status' => 'published']);
        $post = $this->db->table('blog_posts')->where('slug', 'how-biogas-works')->get()->getRowArray();
        $this->assertSame('published', $post['status']);
        $this->assertSame('<p>Hello</p><a>bad</a>', $post['content']);
        $this->get('knowledge-centre/how-biogas-works')->assertStatus(200);

        // Take blog.publish away from the Editor role: new posts stay drafts.
        $editorRole = $this->db->table('roles')->where('slug', 'editor')->get()->getRow()->id;
        $keep       = array_column($this->db->table('permissions')->whereIn('slug', ['dashboard.view', 'cms.edit', 'media.manage', 'blog.edit'])->get()->getResultArray(), 'id');
        $this->as($this->admin())->post('admin/roles/' . $editorRole, ['permissions' => $keep]);
        $this->as($editor)->post('admin/posts', ['title' => 'Draft Only', 'content' => '<p>x</p>', 'status' => 'published']);
        $this->seeInDatabase('blog_posts', ['slug' => 'draft-only', 'status' => 'draft']);
        try {
            $this->get('knowledge-centre/draft-only');
            $this->fail('A draft post was public.');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
            $this->addToAssertionCount(1);
        }

        $this->as($editor)->post('admin/categories/' . $catId . '/delete');
        $this->dontSeeInDatabase('blog_categories', ['id' => $catId]);
        $this->seeInDatabase('blog_posts', ['slug' => 'how-biogas-works', 'category_id' => null]);
    }

    public function testSettingsValidationAndEncryptedSecret(): void
    {
        $boss = $this->admin();
        $base = array_column($this->db->table('website_settings')->get()->getResultArray(), 'value', 'key');
        $post = array_intersect_key($base, \App\Controllers\Admin\Settings::FIELDS);
        unset($post['smtp_pass']);

        $this->as($boss)->post('admin/settings', ['ga4_id' => 'UA-123'] + $post)->assertSessionHas('errors');

        $this->as($boss)->post('admin/settings', ['address' => '7 Test Lane, Kolkata', 'smtp_pass' => 'S3cret-pass'] + $post)->assertSessionHas('success', 'Settings saved.');
        $stored = $this->db->table('website_settings')->where('key', 'smtp_pass')->get()->getRow()->value;
        $this->assertStringNotContainsString('S3cret', $stored);
        service('settings')->flush();
        $this->assertSame('S3cret-pass', service('settings')->secret('smtp_pass'));
        $this->assertSame('7 Test Lane, Kolkata', setting('address'));

        $this->as($boss)->post('admin/settings', $post); // empty password keeps the saved one
        service('settings')->flush();
        $this->assertSame('S3cret-pass', service('settings')->secret('smtp_pass'));
        $this->assertStringNotContainsString('S3cret', $this->as($boss)->get('admin/settings')->response()->getBody());
    }

    public function testUserManagementGuards(): void
    {
        $boss = $this->admin();
        $role = $this->db->table('roles')->where('slug', 'sales')->get()->getRow()->id;
        $this->as($boss)->post('admin/users', ['name' => 'New Sales', 'email' => 'NewSales@Example.com', 'password' => 'short', 'password_confirm' => 'short', 'roles' => [$role], 'status' => 'active'])->assertSessionHas('errors');
        $this->as($boss)->post('admin/users', ['name' => 'New Sales', 'email' => 'NewSales@Example.com', 'password' => 'Long-enough-1', 'password_confirm' => 'Long-enough-1', 'roles' => [$role], 'status' => 'active']);
        $new = $this->db->table('admins')->where('email', 'newsales@example.com')->get()->getRowArray();
        $this->assertNotNull($new);
        $this->assertTrue(password_verify('Long-enough-1', $new['password_hash']));

        // Cannot disable yourself; cannot delete yourself.
        $super = $this->db->table('roles')->where('slug', 'super-admin')->get()->getRow()->id;
        $this->as($boss)->post('admin/users/' . $boss['id'], ['name' => $boss['name'], 'email' => $boss['email'], 'roles' => [$super], 'status' => 'disabled']);
        $this->seeInDatabase('admins', ['id' => $boss['id'], 'status' => 'active']);
        $this->as($boss)->post('admin/users/' . $boss['id'] . '/delete')->assertSessionHas('error');
        $this->seeInDatabase('admins', ['id' => $boss['id'], 'deleted_at' => null]);

        $this->as($boss)->post('admin/users/' . $new['id'], ['name' => 'Renamed Sales', 'email' => $new['email'], 'roles' => [$role, $super], 'status' => 'disabled'])->assertSessionHas('success');
        $this->seeInDatabase('admins', ['id' => $new['id'], 'name' => 'Renamed Sales', 'status' => 'disabled']);
        $this->assertSame(2, $this->db->table('admin_role_assignments')->where('admin_id', $new['id'])->countAllResults());

        $this->as($boss)->post('admin/users/' . $new['id'] . '/delete');
        $this->assertNotNull($this->db->table('admins')->where('id', $new['id'])->get()->getRow()->deleted_at);
    }

    public function testProfilePasswordChangeNeedsCurrentPassword(): void
    {
        $me = $this->admin('editor');
        $this->as($me)->post('admin/profile', ['name' => 'Renamed', 'current_password' => 'wrong', 'new_password' => 'Another-pass-1', 'new_password_confirm' => 'Another-pass-1'])->assertSessionHas('errors');
        $this->as($me)->post('admin/profile', ['name' => 'Renamed', 'current_password' => 'Correct-Horse-9', 'new_password' => 'Another-pass-1', 'new_password_confirm' => 'Another-pass-1'])->assertSessionHas('success');
        $row = (new AdminModel())->find($me['id']);
        $this->assertSame('Renamed', $row['name']);
        $this->assertTrue(password_verify('Another-pass-1', $row['password_hash']));
    }

    public function testMediaServiceValidatesAndReencodes(): void
    {
        $png = tempnam(sys_get_temp_dir(), 'img');
        $img = imagecreatetruecolor(40, 30);
        imagepng($img, $png);
        $row = (new MediaService())->upload(new FakeUpload($png, 'photo.png', 'image/png', filesize($png), UPLOAD_ERR_OK), 'Test bins', null);
        $this->assertFileExists(FCPATH . $row['path']);
        $this->assertFileExists(FCPATH . $row['webp_path']);
        $this->assertSame(40, (int) $row['width']);
        $this->assertSame('Test bins', $row['alt_text']);

        $fake = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($fake, '<?php echo 1;');
        try {
            (new MediaService())->upload(new FakeUpload($fake, 'shell.php.png', 'image/png', filesize($fake), UPLOAD_ERR_OK), '', null);
            $this->fail('A PHP file disguised as PNG was accepted.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('JPG, PNG and WebP', $e->getMessage());
        }

        (new MediaService())->delete((int) $row['id']);
        $this->assertFileDoesNotExist(FCPATH . $row['path']);
        $this->assertNull((new MediaModel())->find($row['id']));
    }

    public function testSanitizerKeepsSafeMarkup(): void
    {
        $this->assertSame('<h2>T</h2><ul><li>a</li></ul><a href="https://example.org" rel="noopener nofollow">x</a>',
            HtmlSanitizer::clean('<h2 style="color:red">T</h2><ul><li>a</li></ul><a href="https://example.org" target="_blank">x</a>'));
        $this->assertSame('<p>ok</p>', HtmlSanitizer::clean('<p>ok</p><img src="javascript:alert(1)"><iframe src="x"></iframe>'));
        $this->assertSame('<p>keep text</p>', HtmlSanitizer::clean('<p><span class="x">keep text</span></p>'));
    }
}
