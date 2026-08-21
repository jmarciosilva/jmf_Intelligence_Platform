<?php

namespace Jmf\Core\Tenancy\Infrastructure\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Jmf\Core\Tenancy\Application\TenantContext;

/** @phpstan-ignore-next-line trait.unused - Used by models in future phases */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenantId = TenantContext::tenantId();
            $builder->where($builder->getModel()->getTable().'.tenant_id', $tenantId);
        });

        static::creating(function (Model $model) {
            $model->setAttribute('tenant_id', TenantContext::tenantId());
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('tenant_id')) {
                $contextTenantId = TenantContext::tenantId();
                $newTenantId = $model->getAttribute('tenant_id');

                if ($newTenantId !== $contextTenantId) {
                    throw new \LogicException('Cannot update tenant_id');
                }

                $model->setAttribute('tenant_id', $contextTenantId);
            }
        });
    }

    public function getTenantId(): int
    {
        return $this->getAttribute('tenant_id');
    }
}
