<?php

namespace Jmf\Core\Application;

use Jmf\Core\Domain\TenantContextMissingException;

class TenantContext
{
    private static ?int $tenantId = null;

    private static bool $isSet = false;

    public static function set(int $tenantId): void
    {
        if (self::$isSet && self::$tenantId !== $tenantId) {
            throw new \LogicException(
                'TenantContext already set to tenant '.self::$tenantId.
                '. Cannot change to tenant '.$tenantId.' in the same request/job context. '.
                'Context must be established exactly once and remain immutable.'
            );
        }

        self::$tenantId = $tenantId;
        self::$isSet = true;
    }

    public static function tenantId(): int
    {
        if (! self::$isSet || self::$tenantId === null) {
            throw TenantContextMissingException::operationRequiresContext();
        }

        return self::$tenantId;
    }

    public static function isSet(): bool
    {
        return self::$isSet;
    }

    public static function reset(): void
    {
        self::$tenantId = null;
        self::$isSet = false;
    }
}
