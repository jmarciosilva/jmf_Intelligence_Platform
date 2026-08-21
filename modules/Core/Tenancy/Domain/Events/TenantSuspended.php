<?php

namespace Jmf\Core\Tenancy\Domain\Events;

class TenantSuspended
{
    public function __construct(
        public int $tenantId,
        public string $slug,
    ) {}
}
