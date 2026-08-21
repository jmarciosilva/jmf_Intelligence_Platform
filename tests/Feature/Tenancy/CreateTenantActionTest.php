<?php

namespace Tests\Feature\Tenancy;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;
use Jmf\Core\Tenancy\Domain\Events\TenantCreated;
use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use Tests\TestCase;

class CreateTenantActionTest extends TestCase
{
    public function test_create_tenant_creates_with_default_settings(): void
    {
        $action = new CreateTenantAction;

        $tenant = $action->execute('test-tenant', 'Test Tenant');

        $this->assertInstanceOf(Tenant::class, $tenant);
        $this->assertEquals('test-tenant', $tenant->slug);
        $this->assertEquals('Test Tenant', $tenant->name);
        $this->assertEquals(TenantStatus::Active, $tenant->status);
        $this->assertTrue(Str::isUuid((string) $tenant->uuid));
        $this->assertEquals(180, $tenant->event_retention_days);

        $this->assertIsArray($tenant->settings);
        $this->assertEquals('America/Sao_Paulo', $tenant->settings['timezone']);
        $this->assertEquals('BRL', $tenant->settings['currency']);
        $this->assertEquals('pt-BR', $tenant->settings['locale']);
    }

    public function test_create_tenant_is_idempotent_by_slug(): void
    {
        $action = new CreateTenantAction;

        $tenant1 = $action->execute('idempotent-test', 'Tenant 1');
        $tenant2 = $action->execute('idempotent-test', 'Tenant 2');

        $this->assertEquals($tenant1->id, $tenant2->id);
        $this->assertEquals($tenant1->uuid, $tenant2->uuid);
        $this->assertEquals('Tenant 1', $tenant1->name);
    }

    public function test_create_tenant_persists_custom_settings(): void
    {
        $action = new CreateTenantAction;
        $customSettings = [
            'timezone' => 'America/New_York',
            'currency' => 'USD',
        ];

        $tenant = $action->execute('custom-settings', 'Custom', $customSettings);

        $this->assertEquals('America/New_York', $tenant->settings['timezone']);
        $this->assertEquals('USD', $tenant->settings['currency']);
        $this->assertEquals('pt-BR', $tenant->settings['locale']);
    }

    public function test_create_tenant_persists_with_transaction(): void
    {
        $action = new CreateTenantAction;

        $tenant = $action->execute('transaction-test', 'Transaction Test');

        $this->assertNotNull($tenant->id);
        $this->assertDatabaseHas('tenants', [
            'slug' => 'transaction-test',
        ]);
    }

    public function test_create_tenant_rollback_via_action_on_event_failure(): void
    {
        $action = new CreateTenantAction;
        $slug = 'rollback-action-'.uniqid();

        $this->assertDatabaseMissing('tenants', ['slug' => $slug]);

        Event::listen(TenantCreated::class, function () {
            throw new \Exception('Simulated event listener failure inside transaction');
        });

        try {
            $action->execute($slug, 'Rollback Test');
            $this->fail('Expected exception to be thrown');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Simulated event listener failure', $e->getMessage());
        }

        $this->assertDatabaseMissing('tenants', ['slug' => $slug]);
    }
}
