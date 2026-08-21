<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Illuminate\Support\Facades\DB;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;
use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Domain\TenantContextMissingException;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use LogicException;
use Tests\Support\TenantScopedFixture;
use Tests\TestCase;

/**
 * Camadas 3 e 4 do isolamento: global scope na leitura e preenchimento
 * automático de `tenant_id` na escrita (ARCHITECTURE.md §10.2).
 *
 * A tabela de apoio vem de `tests/Support/migrations` e é criada pelo mesmo
 * `migrate:fresh` do RefreshDatabase — antes a suíte a criava com DDL cru
 * dentro do teste, o que prendia todos estes casos ao MySQL e quebrava a
 * transação de isolamento.
 */
class BelongsToTenantTest extends TestCase
{
    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $action = new CreateTenantAction;
        $this->tenantA = $action->execute('scope-a', 'Scope A');
        $this->tenantB = $action->execute('scope-b', 'Scope B');
    }

    public function test_reading_without_tenant_context_fails_loudly(): void
    {
        $this->expectException(TenantContextMissingException::class);

        TenantScopedFixture::all();
    }

    public function test_writing_without_tenant_context_fails_loudly(): void
    {
        $this->expectException(TenantContextMissingException::class);

        TenantScopedFixture::create(['name' => 'sem contexto']);
    }

    public function test_tenant_id_is_filled_automatically_on_create(): void
    {
        TenantContext::set($this->tenantA->id);

        $fixture = TenantScopedFixture::create(['name' => 'preenchimento automatico']);

        $this->assertSame($this->tenantA->id, $fixture->tenant_id);
    }

    public function test_global_scope_filters_reads_by_the_active_tenant(): void
    {
        TenantContext::set($this->tenantA->id);
        TenantScopedFixture::create(['name' => 'dado de A']);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        TenantScopedFixture::create(['name' => 'dado de B']);

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);
        $visibleToA = TenantScopedFixture::all();

        $this->assertCount(1, $visibleToA);
        $this->assertSame('dado de A', $visibleToA[0]->name);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $visibleToB = TenantScopedFixture::all();

        $this->assertCount(1, $visibleToB);
        $this->assertSame('dado de B', $visibleToB[0]->name);
    }

    /**
     * Prova por mutação: removendo o global scope, a MESMA consulta que enxerga
     * uma linha passa a enxergar as duas.
     *
     * É isto que o critério de aceite da F1.3 pedia — o teste anterior consultava
     * via `DB::table()`, que nunca teve escopo, e por isso não demonstrava nada.
     */
    public function test_removing_the_global_scope_reveals_the_other_tenant(): void
    {
        TenantContext::set($this->tenantA->id);
        TenantScopedFixture::create(['name' => 'dado de A']);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        TenantScopedFixture::create(['name' => 'dado de B']);

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $withScope = TenantScopedFixture::all();
        $withoutScope = TenantScopedFixture::withoutGlobalScope('tenant')->get();

        $this->assertCount(1, $withScope, 'com o escopo, A enxerga apenas o proprio dado');
        $this->assertCount(2, $withoutScope, 'sem o escopo, a mesma consulta vaza o dado de B');

        $leaked = $withoutScope->pluck('name')->all();
        $this->assertContains('dado de B', $leaked);
    }

    /**
     * Busca direta por id de uma linha de OUTRO tenant não devolve nada.
     *
     * É o caso de IDOR: conhecer o id de um registro alheio não pode bastar
     * para lê-lo. `all()` filtrado seria insuficiente como prova — o vazamento
     * costuma acontecer justamente no `find()`.
     */
    public function test_finding_a_row_of_another_tenant_by_id_returns_nothing(): void
    {
        TenantContext::set($this->tenantB->id);
        $rowOfB = TenantScopedFixture::create(['name' => 'linha de B']);

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $this->assertNull(
            TenantScopedFixture::find($rowOfB->id),
            'conhecer o id de um registro de outro tenant nao pode dar acesso a ele'
        );

        $this->assertNotNull(
            TenantScopedFixture::withoutGlobalScope('tenant')->find($rowOfB->id),
            'a linha existe — o que a esconde e o escopo, nao a ausencia de dado'
        );
    }

    public function test_a_tenant_id_supplied_on_create_is_overridden_by_the_context(): void
    {
        TenantContext::set($this->tenantA->id);

        $fixture = TenantScopedFixture::create([
            'name' => 'tentativa de forjar tenant',
            'tenant_id' => $this->tenantB->id,
        ]);

        $this->assertSame($this->tenantA->id, $fixture->tenant_id);
        $this->assertNotSame($this->tenantB->id, $fixture->tenant_id);
    }

    public function test_moving_a_row_to_another_tenant_on_update_is_rejected(): void
    {
        TenantContext::set($this->tenantA->id);
        $fixture = TenantScopedFixture::create(['name' => 'linha de A']);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Cannot update tenant_id');

        $fixture->tenant_id = $this->tenantB->id;
        $fixture->save();
    }

    public function test_persisted_rows_carry_the_expected_tenant_id(): void
    {
        TenantContext::set($this->tenantA->id);
        TenantScopedFixture::create(['name' => 'linha de A']);

        $rows = DB::table('tenant_scoped_fixtures')->get();

        $this->assertCount(1, $rows);
        $this->assertSame($this->tenantA->id, (int) $rows[0]->tenant_id);
    }
}
