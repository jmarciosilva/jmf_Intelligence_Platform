<?php

namespace Jmf\Core\Application\Actions;

use Jmf\Core\Domain\Events\TenantSuspended;
use Jmf\Core\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Infrastructure\Models\Tenant;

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
