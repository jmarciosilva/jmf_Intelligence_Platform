<?php

namespace Jmf\Core\Tenancy\Application;

use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;

class TenantResolver
{
    public function resolveBySlug(string $slug): ?Tenant
    {
        return Tenant::findBySlug($slug);
    }

    public function resolveById(int $tenantId): ?Tenant
    {
        return Tenant::find($tenantId);
    }

    public function assertExists(int $tenantId): Tenant
    {
        $tenant = $this->resolveById($tenantId);

        if (! $tenant) {
            throw new \DomainException("Tenant {$tenantId} not found.");
        }

        return $tenant;
    }
}
