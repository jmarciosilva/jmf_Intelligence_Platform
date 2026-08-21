<?php

namespace Tests\Feature\Tenancy;

use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use Tests\TestCase;

class CreateTenantCommandTest extends TestCase
{
    public function test_create_tenant_command_creates_tenant(): void
    {
        $this->artisan('jmf:tenant:create', [
            'slug' => 'command-test',
            'name' => 'Command Test Tenant',
        ])
            ->assertExitCode(0);

        $this->assertDatabaseHas('tenants', [
            'slug' => 'command-test',
            'name' => 'Command Test Tenant',
        ]);
    }

    public function test_create_tenant_command_with_custom_settings(): void
    {
        $settings = json_encode([
            'timezone' => 'America/New_York',
            'currency' => 'USD',
        ]);

        $this->artisan('jmf:tenant:create', [
            'slug' => 'settings-test',
            'name' => 'Settings Test',
            '--settings' => $settings,
        ])
            ->assertExitCode(0);

        $tenant = Tenant::where('slug', 'settings-test')->first();
        $this->assertEquals('America/New_York', $tenant->settings['timezone']);
        $this->assertEquals('USD', $tenant->settings['currency']);
    }

    public function test_create_tenant_command_rejects_invalid_json(): void
    {
        $this->artisan('jmf:tenant:create', [
            'slug' => 'invalid-json',
            'name' => 'Invalid JSON',
            '--settings' => '{invalid json}',
        ])
            ->assertExitCode(1);
    }

    public function test_create_tenant_command_idempotent(): void
    {
        $this->artisan('jmf:tenant:create', [
            'slug' => 'idempotent-cmd',
            'name' => 'Idempotent Command',
        ])->assertExitCode(0);

        $this->artisan('jmf:tenant:create', [
            'slug' => 'idempotent-cmd',
            'name' => 'Different Name',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('tenants', [
            'slug' => 'idempotent-cmd',
            'name' => 'Idempotent Command',
        ]);
    }
}
