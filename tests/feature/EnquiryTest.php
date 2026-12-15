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
            'reference_no' => $json['reference'], 'mobile' => '9830012345', 'email' => 'kitchen@example.com', 'status' => 'new', 'email_status' => 'pending',
        ]);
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
}
