<?php

use App\Libraries\FormGuard;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Phase 5: public enquiry endpoints (validation, spam guard, duplicates, reference numbers, throttle, CSRF).
 *
 * @internal
 */
final class EnquiryTest extends CIUnitTestCase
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
        cache()->clean(); // rate-limit counters
        if ($this->name() !== 'testMissingCsrfTokenIsRejected') {
            config(\Config\Filters::class)->globals['before'] = ['invalidchars'];
        }
    }

    private function collection(array $override = []): array
    {
        return $override + [
            'name' => 'Test Kitchen Manager', 'mobile' => '+91 98300-12345', 'email' => 'Kitchen@Example.com',
            'establishment_type' => 'Restaurant', 'address' => '12 Park Street, Kolkata 700016',
            'daily_quantity' => '25 to 100 kg', 'waste_type' => 'Mixed food waste', 'collection_frequency' => 'Daily',
            'message' => 'Unique ' . bin2hex(random_bytes(4)),
        ];
    }

    private function send(string $type, array $data, ?string $token = null)
    {
        return $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'X-Form-Token'     => $token ?? FormGuard::token(time() - 10),
        ])->post('enquiry/' . $type, $data);
    }

    public function testValidCollectionEnquiryIsSavedWithReference(): void
    {
        $result = $this->send('collection', $this->collection());

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true);
        $this->assertTrue($json['ok']);
        $this->assertMatchesRegularExpression('/^HWFR-COL-\d{4}-\d{5}$/', $json['reference']);
        $this->seeInDatabase('collection_enquiries', [
            'reference_no' => $json['reference'], 'mobile' => '9830012345', 'email' => 'kitchen@example.com', 'status' => 'new', 'email_status' => 'failed',
        ]);
        // No SMTP in the test settings: the lead is kept and the reason is recorded on it.
        $this->seeInDatabase('collection_enquiries', ['reference_no' => $json['reference'], 'email_error' => 'SMTP is not configured (Settings → Email).']);
    }

    public function testIndustrialAndContactEnquiries(): void
    {
        $ind = $this->send('industrial', [
            'company_name' => 'Test Foods Pvt Ltd', 'contact_person' => 'A Tester', 'mobile' => '9123456780', 'email' => 'ops@example.com',
            'industry' => 'Food manufacturing', 'location' => 'Kolkata', 'daily_quantity' => 'Over 1 tonne', 'waste_type' => 'Kitchen preparation waste',
        ]);
        $ind->assertStatus(200);
        $this->assertStringStartsWith('HWFR-IND-', json_decode($ind->getJSON(), true)['reference']);

        $con = $this->send('contact', ['name' => 'A Visitor', 'mobile' => '07012345678', 'message' => 'Please call me about collection.']);
        $con->assertStatus(200);
        $this->assertStringStartsWith('HWFR-CON-', json_decode($con->getJSON(), true)['reference']);
        $this->seeInDatabase('contact_enquiries', ['mobile' => '7012345678']);
    }

    public function testInvalidInputReturnsFieldErrorsAndSavesNothing(): void
    {
        $before = $this->db->table('collection_enquiries')->countAllResults();
        $result = $this->send('collection', $this->collection(['mobile' => '12345', 'waste_type' => 'Plutonium', 'address' => '']));

        $result->assertStatus(422);
        $errors = json_decode($result->getJSON(), true)['fieldErrors'];
        $this->assertArrayHasKey('mobile', $errors);
        $this->assertArrayHasKey('waste_type', $errors);
        $this->assertArrayHasKey('address', $errors);
        $this->assertSame($before, $this->db->table('collection_enquiries')->countAllResults());
    }

    public function testDuplicateSubmissionReturnsSameReference(): void
    {
        $data   = $this->collection();
        $first  = json_decode($this->send('collection', $data)->getJSON(), true);
        $second = json_decode($this->send('collection', $data)->getJSON(), true);

        $this->assertTrue($second['ok']);
        $this->assertTrue($second['duplicate']);
        $this->assertSame($first['reference'], $second['reference']);
        $this->assertSame(1, $this->db->table('collection_enquiries')->where('message', $data['message'])->countAllResults());
    }

    public function testMissingOrFreshFormTokenIsRejected(): void
    {
        $this->send('contact', ['name' => 'Bot', 'mobile' => '9830012345', 'message' => 'spam spam spam'], 'nonsense')->assertStatus(400);
        $this->send('contact', ['name' => 'Bot', 'mobile' => '9830012345', 'message' => 'spam spam spam'], FormGuard::token())->assertStatus(400);
        $this->dontSeeInDatabase('contact_enquiries', ['name' => 'Bot']);
    }

    public function testThrottleAfterFiveSubmissions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->send('contact', ['name' => 'Rate Tester', 'mobile' => '9830012345', 'message' => 'Message number ' . $i . ' here'])->assertStatus(200);
        }
        $this->send('contact', ['name' => 'Rate Tester', 'mobile' => '9830012345', 'message' => 'Message number 6 here'])->assertStatus(429);
    }

    public function testJsonBodyIsAccepted(): void
    {
        $result = $this->withBodyFormat('json')->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Form-Token' => FormGuard::token(time() - 10)])
            ->post('enquiry/contact', ['name' => 'Json Sender', 'mobile' => '9830012345', 'message' => 'Sent as a JSON body.']);
        $result->assertStatus(200);
        $this->seeInDatabase('contact_enquiries', ['name' => 'Json Sender']);
    }

    public function testUnknownTypeIsNotRouted(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->send('payroll', []);
    }

    public function testMissingCsrfTokenIsRejected(): void
    {
        $this->send('contact', ['name' => 'No Token', 'mobile' => '9830012345', 'message' => 'Hello without a token'])->assertStatus(403);
        $this->dontSeeInDatabase('contact_enquiries', ['name' => 'No Token']);
    }

    // ---- Phase 7 ----

    public function testHoneypotRejectsAndSavesNothing(): void
    {
        $result = $this->send('contact', ['name' => 'Bot', 'mobile' => '9830012345', 'message' => 'Buy cheap things now', 'website' => 'http://spam.example']);

        $result->assertStatus(400);
        $this->assertFalse(json_decode($result->getJSON(), true)['ok']);
        $this->dontSeeInDatabase('contact_enquiries', ['name' => 'Bot']);
    }

    public function testNotifyEmailsTheTeamAndMarksTheLeadSent(): void
    {
        $saved  = (new \App\Services\LeadService())->create('collection', $this->collection(['name' => 'Asha <b>Das</b>']));
        $mailer = new class () extends \App\Libraries\Mailer {
            public array $sent = [];

            public function send($to, string $subject, string $html, ?string $replyTo = null): bool
            {
                $this->sent[] = compact('to', 'subject', 'html', 'replyTo');

                return true;
            }
        };

        $this->assertTrue((new \App\Services\LeadService())->notify('collection', $saved['id'], $mailer));
        $mail = $mailer->sent[0];
        $this->assertSame('zns@gmail.com', $mail['to']); // seeded "Send new enquiries to"
        $this->assertStringContainsString($saved['reference'], $mail['subject']);
        $this->assertStringContainsString('Asha &lt;b&gt;Das&lt;/b&gt;', $mail['html']);
        $this->assertStringContainsString('admin/leads/collection/' . $saved['id'], $mail['html']);
        $this->assertSame('kitchen@example.com', $mail['replyTo']);
        $this->seeInDatabase('collection_enquiries', ['id' => $saved['id'], 'email_status' => 'sent', 'email_error' => null]);
    }

    public function testDuplicateIsNotEmailedAgain(): void
    {
        $data = $this->collection();
        $ref  = json_decode($this->send('collection', $data)->getJSON(), true)['reference'];
        $this->db->table('collection_enquiries')->where('reference_no', $ref)->update(['email_status' => 'sent', 'email_error' => null]);

        $again = json_decode($this->send('collection', $data)->getJSON(), true);
        $this->assertTrue($again['duplicate']);
        $this->seeInDatabase('collection_enquiries', ['reference_no' => $ref, 'email_status' => 'sent']);
    }

    public function testPlainFormPostRedirectsWithFlashForThatForm(): void
    {
        $result = $this->post('enquiry/contact', ['name' => 'No Script', 'mobile' => '9830012399', 'message' => 'Posting without JavaScript.', 'form_token' => FormGuard::token(time() - 10)]);

        $result->assertRedirect();
        $result->assertSessionHas('form_type', 'contact');
        $this->assertStringContainsString('reference number is HWFR-CON-', (string) session('success'));
    }

    public function testFormsRenderWithHoneypotAndChoices(): void
    {
        $page = $this->get('food-waste-collection');
        $page->assertSee('data-enquiry="collection"', null, false);
        $page->assertSee('name="website"', null, false);
        $page->assertSee('<option>Twice a week</option>', null, false);
        $this->get('industrial-commercial-partnerships')->assertSee('name="company_name"', null, false);
        $this->get('contact-us')->assertSee('action="' . site_url('enquiry/contact') . '"', null, false);
    }

    public function testClickTrackingStoresOnlyTypeAndPath(): void
    {
        $this->post('track/click', ['type' => 'whatsapp', 'page' => '/contact-us?name=secret'])->assertStatus(204);
        $this->post('track/click', ['type' => 'fax', 'page' => '/'])->assertStatus(204);

        $this->seeInDatabase('click_events', ['type' => 'whatsapp', 'page' => '/contact-us']);
        $this->dontSeeInDatabase('click_events', ['type' => 'fax']);
    }
}
