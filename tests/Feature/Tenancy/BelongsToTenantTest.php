<?php

namespace Tests\Feature\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Jmf\Core\Application\Actions\CreateTenantAction;
use Jmf\Core\Application\TenantContext;
use Jmf\Core\Domain\TenantContextMissingException;
use Jmf\Core\Infrastructure\Traits\BelongsToTenant;
use Tests\TestCase;

class TestMultiTenantModel extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_test_fixtures';

    protected $fillable = ['tenant_id', 'name'];

    public $timestamps = false;
}

class BelongsToTenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TenantContext::reset();
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
        parent::tearDown();
    }

    protected function createTestTable(): void
    {
        \DB::statement('
            CREATE TABLE IF NOT EXISTS tenant_test_fixtures (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(255),
                FOREIGN KEY (tenant_id) REFERENCES tenants(id),
                KEY ix_test_tenant (tenant_id)
            )
        ');
    }

    protected function dropTestTable(): void
    {
        \DB::statement('DROP TABLE IF EXISTS tenant_test_fixtures');
    }

    public function test_model_fails_without_tenant_context(): void
    {
        $this->createTestTable();

        try {
            $this->expectException(TenantContextMissingException::class);
            TestMultiTenantModel::all();
        } finally {
            $this->dropTestTable();
        }
    }

    public function test_model_auto_fills_tenant_id(): void
    {
        $this->createTestTable();

        try {
            $createAction = new CreateTenantAction;
            $tenant = $createAction->execute('autofill-test', 'Autofill Test');

            TenantContext::set($tenant->id);

            $fixture = TestMultiTenantModel::create(['name' => 'Test Fixture']);

            $this->assertEquals($tenant->id, $fixture->tenant_id);
        } finally {
            $this->dropTestTable();
        }
    }

    public function test_model_applies_global_scope(): void
    {
        $this->createTestTable();

        try {
            $createAction = new CreateTenantAction;
            $tenant1 = $createAction->execute('scope-test-1', 'Scope Test 1');
            $tenant2 = $createAction->execute('scope-test-2', 'Scope Test 2');

            TenantContext::set($tenant1->id);
            TestMultiTenantModel::create(['name' => 'Tenant1 Fixture']);

            TenantContext::reset();
            TenantContext::set($tenant2->id);
            TestMultiTenantModel::create(['name' => 'Tenant2 Fixture']);

            TenantContext::reset();
            TenantContext::set($tenant1->id);
            $fixtures = TestMultiTenantModel::all();

            $this->assertCount(1, $fixtures);
            $this->assertEquals('Tenant1 Fixture', $fixtures[0]->name);

            TenantContext::reset();
            TenantContext::set($tenant2->id);
            $fixtures = TestMultiTenantModel::all();

            $this->assertCount(1, $fixtures);
            $this->assertEquals('Tenant2 Fixture', $fixtures[0]->name);
        } finally {
            $this->dropTestTable();
        }
    }

    public function test_removing_global_scope_demonstrates_vulnerability(): void
    {
        $this->createTestTable();

        try {
            $createAction = new CreateTenantAction;
            $tenant1 = $createAction->execute('vuln-test-1', 'Vuln Test 1');
            $tenant2 = $createAction->execute('vuln-test-2', 'Vuln Test 2');

            TenantContext::set($tenant1->id);
            TestMultiTenantModel::create(['name' => 'Tenant1 Data']);

            TenantContext::reset();
            TenantContext::set($tenant2->id);
            TestMultiTenantModel::create(['name' => 'Tenant2 Data']);

            TenantContext::reset();
            TenantContext::set($tenant1->id);

            $withScope = TestMultiTenantModel::all();
            $this->assertCount(1, $withScope);

            $allRecords = \DB::table('tenant_test_fixtures')->get();
            $this->assertCount(2, $allRecords);
        } finally {
            $this->dropTestTable();
        }
    }

    public function test_tenant_id_protection_on_create(): void
    {
        $this->createTestTable();

        try {
            $createAction = new CreateTenantAction;
            $tenant1 = $createAction->execute('protect-'.uniqid(), 'Protect Test 1');
            $tenant2 = $createAction->execute('protect-'.uniqid(), 'Protect Test 2');

            TenantContext::set($tenant1->id);

            $fixture = TestMultiTenantModel::create([
                'name' => 'Test Fixture',
                'tenant_id' => $tenant2->id,
            ]);

            $this->assertEquals($tenant1->id, $fixture->tenant_id);
            $this->assertNotEquals($tenant2->id, $fixture->tenant_id);
        } finally {
            $this->dropTestTable();
        }
    }

    public function test_tenant_id_protection_on_update(): void
    {
        $this->createTestTable();

        try {
            $createAction = new CreateTenantAction;
            $tenant1 = $createAction->execute('update-protect-'.uniqid(), 'Update Protect Test 1');
            $tenant2 = $createAction->execute('update-protect-'.uniqid(), 'Update Protect Test 2');

            TenantContext::set($tenant1->id);
            $fixture = TestMultiTenantModel::create(['name' => 'Original Fixture']);
            $originalTenantId = $fixture->tenant_id;

            $this->assertEquals($tenant1->id, $originalTenantId);

            TenantContext::reset();
            TenantContext::set($tenant1->id);

            $this->expectException(\LogicException::class);
            $this->expectExceptionMessage('Cannot update tenant_id');

            $fixture->tenant_id = $tenant2->id;
            $fixture->save();
        } finally {
            $this->dropTestTable();
        }
    }
}
