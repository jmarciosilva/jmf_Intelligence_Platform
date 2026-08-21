<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Jmf\Core\Tenancy\Infrastructure\Traits\BelongsToTenant;

/**
 * Model multi-tenant mínimo, usado para exercitar o global scope de
 * BelongsToTenant enquanto nenhuma entidade de produto multi-tenant existe
 * (a primeira é `Application`, em F1.4).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 */
class TenantScopedFixture extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_scoped_fixtures';

    protected $fillable = ['tenant_id', 'name'];

    public $timestamps = false;
}
