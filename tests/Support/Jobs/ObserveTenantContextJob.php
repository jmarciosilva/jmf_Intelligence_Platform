<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Jmf\Core\Tenancy\Application\TenantContext;
use Tests\Support\TenantObservationLog;

/**
 * Job que NÃO estabelece contexto — apenas registra o que encontrou.
 *
 * Representa o caso perigoso: alguém escreve um job e esquece de restabelecer o
 * tenant. O comportamento correto é ele não enxergar tenant nenhum e falhar na
 * primeira query, jamais operar sobre o tenant do job anterior.
 */
final class ObserveTenantContextJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly string $label) {}

    public function handle(): void
    {
        TenantObservationLog::record($this->label, TenantContext::currentTenantId());
    }
}
