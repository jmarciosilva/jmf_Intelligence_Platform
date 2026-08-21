<?php

namespace Tests\Feature\Tenancy;

use Jmf\Core\Tenancy\Application\Actions\ArchiveTenantAction;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;
use Jmf\Core\Tenancy\Application\Actions\SuspendTenantAction;
use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Tests\TestCase;

class SuspendAndArchiveTenantTest extends TestCase
{
    public function test_suspend_tenant_changes_status(): void
    {
        $createAction = new CreateTenantAction;
        $suspendAction = new SuspendTenantAction;

        $tenant = $createAction->execute('suspend-'.uniqid(), 'Suspend Test');
        $this->assertEquals(TenantStatus::Active, $tenant->status);

        $suspended = $suspendAction->execute($tenant);
        $this->assertEquals(TenantStatus::Suspended, $suspended->status);
    }

    public function test_suspend_tenant_persists_status(): void
    {
        $createAction = new CreateTenantAction;
        $suspendAction = new SuspendTenantAction;

        $tenant = $createAction->execute('suspend-status-'.uniqid(), 'Suspend Status Test');
        $suspended = $suspendAction->execute($tenant);

        $this->assertDatabaseHas('tenants', [
            'id' => $suspended->id,
            'status' => 'suspended',
        ]);
    }

    public function test_suspend_tenant_idempotent(): void
    {
        $createAction = new CreateTenantAction;
        $suspendAction = new SuspendTenantAction;

        $tenant = $createAction->execute('suspend-idemp-'.uniqid(), 'Suspend Idempotent');
        $suspended1 = $suspendAction->execute($tenant);
        $suspended2 = $suspendAction->execute($suspended1);

        $this->assertEquals(TenantStatus::Suspended, $suspended2->status);
    }

    public function test_archive_tenant_changes_status(): void
    {
        $createAction = new CreateTenantAction;
        $archiveAction = new ArchiveTenantAction;

        $tenant = $createAction->execute('archive-'.uniqid(), 'Archive Test');
        $this->assertEquals(TenantStatus::Active, $tenant->status);

        $archived = $archiveAction->execute($tenant);
        $this->assertEquals(TenantStatus::Archived, $archived->status);
    }

    public function test_archive_tenant_idempotent(): void
    {
        $createAction = new CreateTenantAction;
        $archiveAction = new ArchiveTenantAction;

        $tenant = $createAction->execute('archive-idemp-'.uniqid(), 'Archive Idempotent');
        $archived1 = $archiveAction->execute($tenant);
        $archived2 = $archiveAction->execute($archived1);

        $this->assertEquals(TenantStatus::Archived, $archived2->status);
    }

    public function test_can_transition_from_active_to_suspended_to_archived(): void
    {
        $createAction = new CreateTenantAction;
        $suspendAction = new SuspendTenantAction;
        $archiveAction = new ArchiveTenantAction;

        $tenant = $createAction->execute('transition-'.uniqid(), 'Transition Test');
        $this->assertEquals(TenantStatus::Active, $tenant->status);

        $suspended = $suspendAction->execute($tenant);
        $this->assertEquals(TenantStatus::Suspended, $suspended->status);

        $archived = $archiveAction->execute($suspended);
        $this->assertEquals(TenantStatus::Archived, $archived->status);
    }
}
