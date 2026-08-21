<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Jmf\Core\Tenancy\Application\TenantContext;
use RuntimeException;
use Tests\Support\TenantObservationLog;
use Tests\Support\TenantScopedFixture;

/**
 * Job que carrega o próprio `tenant_id` no payload e restabelece o contexto —
 * o padrão obrigatório de ARCHITECTURE.md §10.3.
 *
 * Registra o que encontrou ANTES de estabelecer o próprio contexto: é essa
 * observação que denuncia herança do job anterior.
 */
final class BindTenantJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private readonly int $tenantId,
        private readonly string $label,
        private readonly bool $failAfterBinding = false,
    ) {}

    public function handle(): void
    {
        TenantObservationLog::record($this->label, TenantContext::currentTenantId());

        TenantContext::set($this->tenantId);

        TenantScopedFixture::create(['name' => $this->label]);

        if ($this->failAfterBinding) {
            throw new RuntimeException('falha proposital com o contexto de tenant estabelecido');
        }
    }
}
