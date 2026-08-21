<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Illuminate\Support\Facades\Queue;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;
use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Domain\TenantContextMissingException;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use RuntimeException;
use Tests\Support\Jobs\BindTenantJob;
use Tests\Support\Jobs\ObserveTenantContextJob;
use Tests\Support\TenantObservationLog;
use Tests\Support\TenantScopedFixture;
use Tests\TestCase;
use Throwable;

/**
 * Isolamento de tenant entre jobs no MESMO processo (F1.3.1, ARCHITECTURE §10.3).
 *
 * Todo teste aqui falha contra a implementação anterior — em que TenantContext
 * era propriedade estática sem ciclo de vida — e passa com o contexto em escopo
 * de container mais o TenantContextLifecycle.
 */
class QueueTenantIsolationTest extends TestCase
{
    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        TenantObservationLog::reset();

        $action = new CreateTenantAction;
        $this->tenantA = $action->execute('isolation-a', 'Tenant A');
        $this->tenantB = $action->execute('isolation-b', 'Tenant B');
    }

    protected function tearDown(): void
    {
        TenantObservationLog::reset();

        parent::tearDown();
    }

    public function test_job_does_not_inherit_tenant_from_previous_job(): void
    {
        BindTenantJob::dispatch($this->tenantA->id, 'job-a');

        ObserveTenantContextJob::dispatch('job-sem-contexto');

        $this->assertTrue(
            TenantObservationLog::has('job-sem-contexto'),
            'o job de observacao precisa ter rodado'
        );
        $this->assertNull(
            TenantObservationLog::observed('job-sem-contexto'),
            'um job sem contexto proprio NAO pode herdar o tenant do job anterior'
        );
    }

    public function test_second_tenant_job_starts_without_context_and_sees_only_its_own_data(): void
    {
        BindTenantJob::dispatch($this->tenantA->id, 'job-a');
        BindTenantJob::dispatch($this->tenantB->id, 'job-b');

        $this->assertNull(TenantObservationLog::observed('job-a'));
        $this->assertNull(
            TenantObservationLog::observed('job-b'),
            'o segundo job precisa comecar com o contexto limpo'
        );

        TenantContext::set($this->tenantA->id);
        $visibleToA = TenantScopedFixture::all();

        $this->assertCount(1, $visibleToA);
        $this->assertSame('job-a', $visibleToA[0]->name);
        $this->assertSame($this->tenantA->id, $visibleToA[0]->tenant_id);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $visibleToB = TenantScopedFixture::all();

        $this->assertCount(1, $visibleToB);
        $this->assertSame('job-b', $visibleToB[0]->name);
        $this->assertSame($this->tenantB->id, $visibleToB[0]->tenant_id);

        // As duas linhas existem de fato — o que separa uma da outra é o escopo,
        // não a ausência de dado.
        $this->assertSame(2, TenantScopedFixture::withoutGlobalScope('tenant')->count());
    }

    public function test_context_is_cleared_after_a_job_throws(): void
    {
        try {
            BindTenantJob::dispatch($this->tenantA->id, 'job-que-falha', true);
            $this->fail('o job deveria ter lancado');
        } catch (Throwable $e) {
            $this->assertInstanceOf(RuntimeException::class, $e);
        }

        ObserveTenantContextJob::dispatch('job-depois-da-falha');

        $this->assertNull(
            TenantObservationLog::observed('job-depois-da-falha'),
            'o contexto precisa ser limpo tambem quando o job anterior termina em excecao'
        );
    }

    public function test_query_without_context_after_a_job_fails_loudly(): void
    {
        BindTenantJob::dispatch($this->tenantA->id, 'job-a');

        $this->expectException(TenantContextMissingException::class);

        TenantScopedFixture::all();
    }

    public function test_surrounding_context_is_restored_after_an_inline_job(): void
    {
        TenantContext::set($this->tenantA->id);

        BindTenantJob::dispatch($this->tenantB->id, 'job-b');

        $this->assertSame(
            $this->tenantA->id,
            TenantContext::currentTenantId(),
            'o contexto de quem despachou precisa voltar ao que era'
        );
    }

    public function test_context_survives_a_full_worker_cycle_without_leaking(): void
    {
        Queue::connection('database');
        config(['queue.default' => 'database']);

        BindTenantJob::dispatch($this->tenantA->id, 'worker-job-a');
        ObserveTenantContextJob::dispatch('worker-job-sem-contexto');

        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0, '--tries' => 1])
            ->assertExitCode(0);
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0, '--tries' => 1])
            ->assertExitCode(0);

        $this->assertTrue(
            TenantObservationLog::has('worker-job-a'),
            'o primeiro job precisa ter sido processado pelo worker'
        );
        $this->assertTrue(
            TenantObservationLog::has('worker-job-sem-contexto'),
            'o segundo job precisa ter sido processado pelo worker'
        );
        $this->assertNull(
            TenantObservationLog::observed('worker-job-sem-contexto'),
            'no worker real, um job sem contexto proprio tambem nao pode herdar o anterior'
        );
    }

    public function test_run_for_restores_the_previous_context_even_when_the_operation_throws(): void
    {
        TenantContext::set($this->tenantA->id);

        try {
            TenantContext::runFor($this->tenantB->id, function (): void {
                $this->assertSame($this->tenantB->id, TenantContext::tenantId());

                throw new RuntimeException('falha dentro do runFor');
            });
            $this->fail('runFor deveria propagar a excecao');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame($this->tenantA->id, TenantContext::currentTenantId());
    }
}
