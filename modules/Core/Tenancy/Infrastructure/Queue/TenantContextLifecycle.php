<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Infrastructure\Queue;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Jmf\Core\Tenancy\Application\TenantContext;

/**
 * Ciclo de vida do TenantContext em torno de cada job (ARCHITECTURE.md §10.3).
 *
 * `queue:work` é um processo longo que executa jobs de tenants diferentes em
 * sequência. Sem este ciclo, um job que esquecesse de estabelecer o contexto
 * herdaria em silêncio o tenant do job anterior — um vazamento entre tenants
 * sem exceção, sem log e sem sintoma (risco R2 do ROADMAP).
 *
 * O contrato aqui é:
 *
 *   antes do job   → guarda o contexto vigente e ZERA
 *   depois do job  → ZERA e restaura o que estava guardado
 *
 * Zerar ANTES é o que dá a garantia: nenhum job começa com contexto herdado,
 * independentemente de o anterior ter terminado bem, mal ou nem ter terminado.
 * Restaurar DEPOIS é o que mantém o driver `sync` correto — nele o job roda
 * dentro da request que o despachou, e a request precisa recuperar o contexto
 * que já tinha.
 *
 * Os três eventos de encerramento são escutados de propósito: um job que falha
 * emite `JobFailed` e `JobExceptionOccurred`, e um job que passa emite
 * `JobProcessed`. Escutar só o caminho feliz deixaria o contexto sujo
 * exatamente no caso em que menos se quer isso — o de falha.
 */
final class TenantContextLifecycle
{
    /**
     * Pilha de contextos suspensos, indexada pelo job que os suspendeu.
     *
     * É pilha, e não um único campo, porque o driver `sync` aninha: um job pode
     * despachar outro job de forma síncrona, e cada nível precisa restaurar o
     * seu próprio contexto anterior.
     *
     * @var list<array{key: string, tenantId: int|null}>
     */
    private array $suspended = [];

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(JobProcessing::class, $this->beforeJob(...));
        $events->listen(JobProcessed::class, $this->afterJob(...));
        $events->listen(JobExceptionOccurred::class, $this->afterJob(...));
        $events->listen(JobFailed::class, $this->afterJob(...));
    }

    public function beforeJob(JobProcessing $event): void
    {
        $this->suspended[] = [
            'key' => $this->keyFor($event->job),
            'tenantId' => TenantContext::currentTenantId(),
        ];

        TenantContext::reset();
    }

    public function afterJob(JobProcessed|JobExceptionOccurred|JobFailed $event): void
    {
        $key = $this->keyFor($event->job);
        $top = end($this->suspended);

        // Um job que falha definitivamente emite JobFailed E JobExceptionOccurred.
        // Sem esta guarda o segundo evento desempilharia o contexto de outro job.
        if ($top === false || $top['key'] !== $key) {
            return;
        }

        array_pop($this->suspended);

        TenantContext::reset();

        if ($top['tenantId'] !== null) {
            TenantContext::set($top['tenantId']);
        }
    }

    /**
     * Identidade do job dentro deste processo.
     *
     * `getJobId()` é o identificador do driver, e nem todo driver tem um — o
     * `sync`, por exemplo, devolve string vazia. Nesse caso vale o id do objeto,
     * estável porque a MESMA instância de job percorre os quatro eventos.
     */
    private function keyFor(Job $job): string
    {
        $jobId = $job->getJobId();

        return $jobId === ''
            ? 'object:'.spl_object_id($job)
            : 'job:'.$jobId;
    }
}
