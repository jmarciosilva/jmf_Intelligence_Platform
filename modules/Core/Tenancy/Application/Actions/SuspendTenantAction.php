<?php

namespace Jmf\Core\Tenancy\Application\Actions;

use Jmf\Core\Tenancy\Domain\Events\TenantSuspended;
use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;

class SuspendTenantAction
{
    public function execute(Tenant $tenant): Tenant
    {
        if ($tenant->status === TenantStatus::Suspended) {
            return $tenant;
        }

        $tenant->update([
            'status' => TenantStatus::Suspended,
        ]);

        event(new TenantSuspended(
            tenantId: $tenant->id,
            slug: $tenant->slug,
        ));

        return $tenant->refresh();
    }
}
