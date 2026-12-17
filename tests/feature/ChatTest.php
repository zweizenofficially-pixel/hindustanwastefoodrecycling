<?php

use App\Filters\AdminAuth;
use App\Libraries\Access;
use App\Libraries\FormGuard;
use App\Models\AdminModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Live chat: visitor start/send/poll with token ownership, admin inbox reply, permissions, convert to lead,
 * home page figures from settings.
 *
 * @internal
 */
final class ChatTest extends CIUnitTestCase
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

    private function start(array $data = [])
    {
        $res = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Form-Token' => FormGuard::token(time() - 10)])
            ->post('chat/start', $data + ['name' => 'Chat Visitor', 'mobile' => '+91 98300 11111', 'message' => 'Do you collect from hotels?', 'source_page' => '/']);

        return json_decode($res->getJSON(), true) + ['_status' => $res->response()->getStatusCode()];
    }

    private function asAdmin(string $role)
    {
        $id     = (new AdminModel())->insert(['name' => 'Agent ' . $role, 'email' => $role . bin2hex(random_bytes(3)) . '@example.com', 'password_hash' => password_hash('Correct-Horse-9', PASSWORD_DEFAULT), 'status' => 'active']);
        $roleId = $this->db->table('roles')->where('slug', $role)->get()->getRow()->id;
        $this->db->table('admin_role_assignments')->insert(['admin_id' => $id, 'role_id' => $roleId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $admin = (new AdminModel())->find($id);
        Access::reset();

        return $this->withSession([
            'admin_id' => (int) $id, 'admin_name' => $admin['name'], 'admin_login_at' => time(), 'admin_last_seen' => time(),
            AdminAuth::PW_KEY => AdminAuth::fingerprint($admin['password_hash'], (int) $id),
        ]);
    }

    public function testVisitorStartsChatsAndOnlyTheTokenGivesAccess(): void
    {
        $chat = $this->start();
        $this->assertTrue($chat['ok']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $chat['token']);
        $this->assertSame('Do you collect from hotels?', $chat['messages'][0]['body']);
        $this->seeInDatabase('chat_conversations', ['visitor_mobile' => '9830011111', 'unread_admin' => 1, 'token_hash' => hash('sha256', $chat['token'])]);

        // The firewall refuses script injection before it reaches the chat.
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Chat-Token' => $chat['token']])->post('chat/send', ['body' => '<script>alert(1)</script> 40 kg'])->assertStatus(403);
        $this->db->table('blocked_ips')->emptyTable();
        $send = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Chat-Token' => $chat['token']])->post('chat/send', ['body' => '<b>About</b> 40 kg']);
        $send->assertStatus(200);
        $this->seeInDatabase('chat_conversations', ['visitor_mobile' => '9830011111', 'unread_admin' => 2]);

        $poll = $this->withHeaders(['X-Chat-Token' => $chat['token']])->get('chat/messages?after=0');
        $this->assertCount(2, json_decode($poll->getJSON(), true)['messages']);

        // Wrong or missing token: no access, and the widget is told to reset.
        $this->withHeaders(['X-Chat-Token' => str_repeat('a', 48)])->get('chat/messages')->assertStatus(404);
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('chat/send', ['body' => 'hi'])->assertStatus(404);
    }

    public function testStartValidatesAndGuards(): void
    {
        $bad = $this->start(['mobile' => '12345', 'message' => '']);
        $this->assertSame(422, $bad['_status']);
        $this->assertArrayHasKey('mobile', $bad['fieldErrors']);
        $this->assertArrayHasKey('message', $bad['fieldErrors']);

        $bot = $this->start(['website' => 'http://spam.example']);
        $this->assertSame(400, $bot['_status']);

        $res = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('chat/start', ['name' => 'A B', 'mobile' => '9830011111', 'message' => 'hi']);
        $res->assertStatus(400); // no form token
    }

    public function testAdminRepliesAndVisitorReceives(): void
    {
        $chat = $this->start(['mobile' => '9830022222']);
        $id   = (int) $this->db->table('chat_conversations')->where('visitor_mobile', '9830022222')->get()->getRow()->id;

        $this->asAdmin('sales')->get('admin/chats')->assertSee('Chat Visitor');
        $this->asAdmin('sales')->get('admin/chats/' . $id)->assertStatus(200);
        $this->seeInDatabase('chat_conversations', ['id' => $id, 'unread_admin' => 0]);

        $reply = $this->asAdmin('sales')->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('admin/chats/' . $id . '/reply', ['body' => 'Yes, we do. When can we call?']);
        $this->assertTrue(json_decode($reply->getJSON(), true)['ok']);

        $poll = json_decode($this->withHeaders(['X-Chat-Token' => $chat['token']])->get('chat/messages?after=' . $chat['messages'][0]['id'] . '&read=1')->getJSON(), true);
        $this->assertSame('Yes, we do. When can we call?', $poll['messages'][0]['body']);
        $this->assertSame('Team', $poll['messages'][0]['name']);
        $this->seeInDatabase('chat_conversations', ['id' => $id, 'unread_visitor' => 0]);

        $this->asAdmin('sales')->post('admin/chats/' . $id . '/update', ['status' => 'closed', 'assigned_to' => ''])->assertRedirect();
        $this->seeInDatabase('chat_conversations', ['id' => $id, 'status' => 'closed']);
    }

    public function testEditorCannotOpenChatsAndChatBecomesLead(): void
    {
        $this->start(['mobile' => '9830033333']);
        $id = (int) $this->db->table('chat_conversations')->where('visitor_mobile', '9830033333')->get()->getRow()->id;

        $this->asAdmin('editor')->get('admin/chats')->assertStatus(403);

        $this->asAdmin('manager')->post('admin/chats/' . $id . '/lead')->assertRedirect();
        $this->seeInDatabase('contact_enquiries', ['mobile' => '9830033333', 'subject' => 'Live chat #' . $id]);
        $lead = $this->db->table('contact_enquiries')->where('mobile', '9830033333')->get()->getRow();
        $this->seeInDatabase('chat_conversations', ['id' => $id, 'lead_type' => 'contact', 'lead_id' => $lead->id]);
        $this->assertStringContainsString('Do you collect from hotels?', $lead->message);
    }

    public function testHomeFiguresOnlyAppearWhenFilledIn(): void
    {
        $this->get('/')->assertDontSee('stats-band');

        // Figures now live in the home page's "stats" section (Admin > Pages > Home).
        $sections = json_decode($this->db->table('website_pages')->where('slug', 'home')->get()->getRow()->sections_json, true);
        foreach ($sections as &$s) {
            if ($s['type'] === 'stats') {
                $s['items'][0] = ['value' => '500+', 'label' => 'Test figure'];
            }
        }
        unset($s);
        $this->db->table('website_pages')->where('slug', 'home')->update(['sections_json' => json_encode($sections)]);
        cache()->clean();

        $home = $this->get('/');
        $home->assertSee('data-count="500"', null);
        $home->assertSee('Test figure');
    }

    public function testChatCanBeSwitchedOff(): void
    {
        $this->db->table('website_settings')->where('key', 'chat_enabled')->update(['value' => '0']);
        service('settings')->flush();
        cache()->clean();

        $this->get('/')->assertDontSee('data-chat-toggle');
        $this->assertSame(404, $this->start()['_status']);
    }
}
