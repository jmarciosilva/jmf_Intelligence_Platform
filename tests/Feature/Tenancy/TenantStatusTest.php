<?php

namespace Tests\Feature\Tenancy;

use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Tests\TestCase;

class TenantStatusTest extends TestCase
{
    public function test_tenant_status_has_active_value(): void
    {
        $this->assertEquals('active', TenantStatus::Active->value);
    }

    public function test_tenant_status_has_suspended_value(): void
    {
        $this->assertEquals('suspended', TenantStatus::Suspended->value);
    }

    public function test_tenant_status_has_archived_value(): void
    {
        $this->assertEquals('archived', TenantStatus::Archived->value);
    }

    public function test_tenant_status_is_active(): void
    {
        $this->assertTrue(TenantStatus::Active->isActive());
        $this->assertFalse(TenantStatus::Suspended->isActive());
        $this->assertFalse(TenantStatus::Archived->isActive());
    }

    public function test_tenant_status_is_suspended(): void
    {
        $this->assertFalse(TenantStatus::Active->isSuspended());
        $this->assertTrue(TenantStatus::Suspended->isSuspended());
        $this->assertFalse(TenantStatus::Archived->isSuspended());
    }

    public function test_tenant_status_is_archived(): void
    {
        $this->assertFalse(TenantStatus::Active->isArchived());
        $this->assertFalse(TenantStatus::Suspended->isArchived());
        $this->assertTrue(TenantStatus::Archived->isArchived());
    }
}
