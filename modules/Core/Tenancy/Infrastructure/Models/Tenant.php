<?php

namespace Jmf\Core\Tenancy\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use LogicException;

/**
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $name
 * @property TenantStatus $status
 * @property array<string, mixed> $settings
 * @property string $identity_salt bytes crus, já decifrados pelo cast
 * @property int $event_retention_days
 */
class Tenant extends Model
{
    /**
     * Tamanho do sal de identidade, em bytes crus.
     *
     * 32 bytes = paridade com `JMF_IDENTITY_PEPPER` (`SYSTEM_DESIGN §39.5`, "32 bytes
     * base64") e com a saída `BINARY(32)` do HMAC-SHA256 de `§35.3`. Aumentar não
     * acrescenta segurança: o HMAC reduz qualquer chave maior que seu bloco de 64
     * bytes a um digest de 32 — o valor anterior, de 255 bytes, gastava espaço sem
     * ganho e não cabia cifrado na coluna. Ver **D-26** no ROADMAP.
     */
    public const int IDENTITY_SALT_BYTES = 32;

    protected $table = 'tenants';

    /**
     * `identity_salt` está deliberadamente FORA daqui.
     *
     * É material criptográfico gerado pela plataforma, nunca informado por quem
     * chama: mantê-lo fora do mass assignment é o que garante que um payload
     * externo não consiga plantar um sal escolhido pelo atacante — o que
     * permitiria correlacionar titulares entre tenants, exatamente o que o sal
     * por tenant existe para impedir (`SYSTEM_DESIGN §35.3`).
     *
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'slug',
        'name',
        'status',
        'settings',
        'event_retention_days',
    ];

    /**
     * Nunca serializado. `toArray()` e `toJson()` filtram por `$hidden` ANTES de
     * aplicar casts, então o valor sequer chega a ser decifrado ao serializar.
     *
     * @var list<string>
     */
    protected $hidden = [
        'identity_salt',
    ];

    protected $casts = [
        'status' => TenantStatus::class,
        'settings' => 'json',
        // Cifra autenticada do Laravel com APP_KEY (`SYSTEM_DESIGN §35.3`).
        // A coluna guarda o envelope cifrado; em memória o atributo é o byte cru.
        // Um dump do banco, sozinho, não entrega o sal.
        'identity_salt' => 'encrypted',
        'event_retention_days' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s.u',
        'updated_at' => 'datetime:Y-m-d H:i:s.u',
    ];

    protected static function booted(): void
    {
        // Invariante: não existe tenant sem sal. Vale para TODO caminho de
        // criação — action, seeder, factory ou console — e não depende de quem
        // cria lembrar de preencher.
        static::creating(function (self $tenant): void {
            if ((string) $tenant->getAttributeValue('identity_salt') === '') {
                $tenant->setAttribute('identity_salt', self::generateIdentitySalt());
            }
        });

        // Trocar o sal invalida silenciosamente TODAS as identity keys já
        // gravadas: o HMAC deixa de bater e nenhum cliente volta a ser
        // reconhecido. Rotação exige recálculo em lote, que é escopo de F10.3.
        static::updating(function (self $tenant): void {
            if ($tenant->isDirty('identity_salt')) {
                throw new LogicException(
                    'Cannot update identity_salt: alterar o sal invalida todas as identity keys '.
                    'ja gravadas para o tenant. Rotacao de sal exige recalculo em lote (F10.3).'
                );
            }
        });
    }

    /** Sal cru para o HMAC de identity keys (`SYSTEM_DESIGN §35.3`). */
    public function identitySalt(): string
    {
        return (string) $this->getAttributeValue('identity_salt');
    }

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

    private static function generateIdentitySalt(): string
    {
        return random_bytes(self::IDENTITY_SALT_BYTES);
    }
}
