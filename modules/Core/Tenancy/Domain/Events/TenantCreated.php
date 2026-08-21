<?php

namespace Jmf\Core\Tenancy\Domain\Events;

class TenantCreated
{
    public function __construct(
        public int $tenantId,
        public string $uuid,
        public string $slug,
        public string $name,
    ) {}
}
