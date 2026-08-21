<?php

namespace Jmf\Core\Tenancy\Infrastructure\Enums;

enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function isSuspended(): bool
    {
        return $this === self::Suspended;
    }

    public function isArchived(): bool
    {
        return $this === self::Archived;
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }
}
