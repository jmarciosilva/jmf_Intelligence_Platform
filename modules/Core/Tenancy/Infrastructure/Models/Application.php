<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationEnvironment;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationStatus;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationType;
use Jmf\Core\Tenancy\Infrastructure\Traits\BelongsToTenant;
use LogicException;

/**
 * Origem declarada de todo dado ingerido (`ARCHITECTURE §12`, `GLOSSARY §2.1`).
 *
 * Quatro papéis: origem de dados, namespace de `external_id`, escopo de
 * credencial e fronteira de sandbox. Esta subfase (F1.4-B) entrega **apenas** a
 * representação — nenhum caso de uso, evento ou comando; a criação orquestrada
 * é F1.4-C.
 *
 * É o **primeiro model de produção** a usar `BelongsToTenant`. Até aqui o trait
 * só existia sob fixture de teste; daqui em diante o isolamento multi-tenant da
 * plataforma passa a depender dele em código real.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tenant_id
 * @property string $slug
 * @property string $name
 * @property ApplicationType $type
 * @property ApplicationEnvironment $environment
 * @property ApplicationStatus $status
 * @property array<string, mixed> $settings
 */
class Application extends Model
{
    use BelongsToTenant;

    protected $table = 'applications';

    /**
     * `uuid` e `tenant_id` estão deliberadamente FORA daqui.
     *
     * Os dois são identidade, não entrada: `uuid` é o identificador público
     * (`§6.1`) e `tenant_id` é o dono do registro. Aceitar qualquer um deles por
     * mass assignment permitiria a um payload externo plantar identidade ou
     * trocar propriedade — e é o `BelongsToTenant` que preenche `tenant_id` a
     * partir do contexto autenticado, nunca do corpo (`§6.3`).
     *
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'type',
        'environment',
        'status',
        'settings',
    ];

    protected $casts = [
        'type' => ApplicationType::class,
        'environment' => ApplicationEnvironment::class,
        'status' => ApplicationStatus::class,
        'settings' => 'json',
        'created_at' => 'datetime:Y-m-d H:i:s.u',
        'updated_at' => 'datetime:Y-m-d H:i:s.u',
    ];

    /**
     * Nenhum `$hidden`: não há campo sensível nesta entidade.
     *
     * O `Tenant` esconde `identity_salt` porque é material criptográfico. Aqui
     * `slug`, `name`, `type`, `environment` e `status` são configuração do
     * próprio tenant, e `settings` não tem contrato de chaves (**G3**). Criar
     * `$hidden` vazio "por padrão" esconderia a ausência de decisão.
     */
    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            // UUID v7 (`§6.1.1`): ordenado no tempo, o que preserva a localidade
            // do índice único, e não enumerável. O precedente `Str::uuid()` (v4)
            // do CreateTenantAction está registrado como TD-22 e NÃO é copiado.
            if ((string) $application->getAttributeValue('uuid') === '') {
                $application->setAttribute('uuid', (string) Str::uuid7());
            }
        });

        // O identificador público é imutável. `§6.1` o define como o valor
        // exposto como `id` na API; trocá-lo repontaria em silêncio toda
        // referência externa já entregue, e o registro passaria a ser outro
        // recurso sem que nada acusasse. A fonte não diz isto literalmente —
        // é invariante derivada da natureza do campo, no mesmo espírito da
        // imutabilidade de `identity_salt` fixada na F1.3.1.
        static::updating(function (self $application): void {
            if ($application->isDirty('uuid')) {
                throw new LogicException(
                    'Cannot update uuid: o identificador publico e imutavel. '.
                    'Troca-lo repontaria toda referencia externa ja entregue.'
                );
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isPaused(): bool
    {
        return $this->status->isPaused();
    }

    public function isSandbox(): bool
    {
        return $this->environment->isSandbox();
    }

    public function isProduction(): bool
    {
        return $this->environment->isProduction();
    }
}
