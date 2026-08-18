<?php

namespace Jmf\Core\Application\Actions;

use Jmf\Core\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Infrastructure\Models\Tenant;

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
