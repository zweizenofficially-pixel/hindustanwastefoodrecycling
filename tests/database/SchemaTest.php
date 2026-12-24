<?php

use App\Models\AdminModel;
use App\Models\CollectionEnquiryModel;
use App\Models\PageModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Phase 2 schema checks: migrations, seeders, constraints and model rules.
 *
 * @internal
 */
final class SchemaTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = \App\Database\Seeds\DatabaseSeeder::class;

    public function testSeedersCreateRolesSettingsAndPages(): void
    {
        $this->assertSame(4, $this->db->table('roles')->countAllResults());
        $super = $this->db->table('roles')->where('slug', 'super-admin')->get()->getRowArray();
        $this->assertSame(14, $this->db->table('role_permissions')->where('role_id', $super['id'])->countAllResults());
        $this->seeInDatabase('website_settings', ['key' => 'whatsapp_number', 'value' => '918100071725']);
        $this->seeInDatabase('website_settings', ['key' => 'service_areas', 'value' => 'West Bengal and across India']);
        $this->assertSame(9, $this->db->table('website_pages')->countAllResults());
        $this->assertSame(0, $this->db->table('admins')->countAllResults(), 'no admin without admin.email');
    }

    public function testSeedersAreIdempotent(): void
    {
        $this->seed(\App\Database\Seeds\DatabaseSeeder::class);
        $this->assertSame(4, $this->db->table('roles')->countAllResults());
        $this->assertSame(9, $this->db->table('website_pages')->countAllResults());
    }

    public function testEnquiryReferenceIsUniqueAndSoftDeletes(): void
    {
        $model = new CollectionEnquiryModel();
        $id    = $model->insert($this->lead('HWFR-COL-2612-00001'));
        $this->assertIsInt($id);
        $this->assertSame('COL', $model->referenceCode());

        $model->delete($id);
        $this->assertNull($model->find($id));
        $this->assertNotNull($model->withDeleted()->find($id));

        $this->expectException(DatabaseException::class);
        $model->insert($this->lead('HWFR-COL-2612-00001'));
    }

    public function testDeletingAdminUnassignsLeads(): void
    {
        $adminId = (new AdminModel())->insert(['name' => 'Test', 'email' => 'test@example.com', 'password_hash' => 'x', 'status' => 'active']);
        $leadId  = (new CollectionEnquiryModel())->insert($this->lead('HWFR-COL-2612-00002') + ['assigned_to' => $adminId]);

        $this->assertIsInt($adminId, 'admin insert');
        $this->assertIsInt($leadId, 'lead insert');
        (new AdminModel())->delete($adminId, true);
        $this->assertNull($this->db->table('collection_enquiries')->where('id', $leadId)->get()->getRow()->assigned_to);
    }

    public function testPageStatusIsValidated(): void
    {
        $model = new PageModel();
        $this->assertFalse($model->insert(['slug' => 'x', 'title' => 'X', 'status' => 'live']));
        $this->assertArrayHasKey('status', $model->errors());
    }

    private function lead(string $ref): array
    {
        return [
            'reference_no' => $ref, 'name' => 'Test Kitchen', 'mobile' => '9000000000', 'establishment_type' => 'restaurant',
            'address' => 'Test address', 'daily_quantity' => '25-100kg', 'waste_type' => 'cooked', 'collection_frequency' => 'daily',
            'submission_hash' => hash('sha256', $ref),
        ];
    }
}
