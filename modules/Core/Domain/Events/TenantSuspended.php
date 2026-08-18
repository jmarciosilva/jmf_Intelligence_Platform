<?php

namespace Jmf\Core\Domain\Events;

class TenantSuspended
{
    public function __construct(
        public int $tenantId,
        public string $slug,
    ) {}
}
