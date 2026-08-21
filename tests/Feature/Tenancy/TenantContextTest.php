<?php

namespace Tests\Feature\Tenancy;

use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Domain\TenantContextMissingException;
use Tests\TestCase;

class TenantContextTest extends TestCase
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

    public function test_tenant_context_can_be_set(): void
    {
        TenantContext::set(1);
        $this->assertTrue(TenantContext::isSet());
        $this->assertEquals(1, TenantContext::tenantId());
    }

    public function test_tenant_context_throws_when_not_set(): void
    {
        $this->expectException(TenantContextMissingException::class);
        TenantContext::tenantId();
    }

    public function test_tenant_context_is_immutable(): void
    {
        TenantContext::set(1);

        $this->expectException(\LogicException::class);
        TenantContext::set(2);
    }

    public function test_tenant_context_same_value_allowed(): void
    {
        TenantContext::set(1);
        TenantContext::set(1);
        $this->assertEquals(1, TenantContext::tenantId());
    }

    public function test_tenant_context_can_be_reset(): void
    {
        TenantContext::set(1);
        $this->assertTrue(TenantContext::isSet());

        TenantContext::reset();
        $this->assertFalse(TenantContext::isSet());

        $this->expectException(TenantContextMissingException::class);
        TenantContext::tenantId();
    }

    public function test_tenant_context_reset_allows_setting_new_value(): void
    {
        TenantContext::set(1);
        TenantContext::reset();
        TenantContext::set(2);

        $this->assertEquals(2, TenantContext::tenantId());
    }
}
