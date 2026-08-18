<?php

namespace Jmf\Core\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Jmf\Core\Infrastructure\Enums\TenantStatus;

/**
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $name
 * @property TenantStatus $status
 * @property array<string, mixed> $settings
 * @property string $identity_salt
 * @property int $event_retention_days
 */
class Tenant extends Model
{
    protected $table = 'tenants';

    protected $fillable = [
        'uuid',
        'slug',
        'name',
        'status',
        'settings',
        'identity_salt',
        'event_retention_days',
    ];

    protected $casts = [
        'status' => TenantStatus::class,
        'settings' => 'json',
        'event_retention_days' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s.u',
        'updated_at' => 'datetime:Y-m-d H:i:s.u',
    ];

    public function isSuspended(): bool
    {
        return $this->status->isSuspended();
    }

    public function isArchived(): bool
    {
        return $this->status->isArchived();
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }
}
