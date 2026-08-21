<?php

namespace Jmf\Core\Tenancy\Domain;

use RuntimeException;

class TenantContextMissingException extends RuntimeException
{
    public static function operationRequiresContext(): self
    {
        return new self(
            'Multi-tenant operation attempted without TenantContext established. '.
            'Every database operation on tenant-scoped data requires TenantContext to be set first. '.
            'This is a security boundary — queries must never execute without knowing the active tenant.'
        );
    }
}
