<?php

namespace Jmf\Core\Tenancy\Application\Actions;

use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;

class ArchiveTenantAction
{
    public function execute(Tenant $tenant): Tenant
    {
        if ($tenant->status === TenantStatus::Archived) {
            return $tenant;
        }

        $tenant->update([
            'status' => TenantStatus::Archived,
        ]);

        return $tenant->refresh();
    }
}
