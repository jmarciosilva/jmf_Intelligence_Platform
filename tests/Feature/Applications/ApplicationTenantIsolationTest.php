<?php

declare(strict_types=1);

namespace Tests\Feature\Applications;

use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Domain\TenantContextMissingException;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationType;
use Jmf\Core\Tenancy\Infrastructure\Models\Application;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use LogicException;
use Tests\TestCase;

/**
 * Isolamento multi-tenant de `Application` — a propriedade mais crítica da F1.4.
 *
 * `Application` é o **primeiro model de produção** a usar `BelongsToTenant`. Até
 * a F1.4-B o trait só existia sob fixture de teste; estes casos são a primeira
 * prova de que ele protege código real.
 *
 * O foco está nos caminhos por onde o vazamento realmente acontece: `find()` com
 * id conhecido, resolução por identificador público, e escrita com `tenant_id`
 * forjado no payload. Testar só `all()` deixaria os três de fora.
 */
class ApplicationTenantIsolationTest extends TestCase
{
    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->createTenant('a');
        $this->tenantB = $this->createTenant('b');
    }

    // ------------------------------------------------------------- atribuição

    public function test_tenant_id_is_filled_from_the_context(): void
    {
        TenantContext::set($this->tenantA->id);

        $application = $this->makeApplication('preenchimento');

        $this->assertSame($this->tenantA->id, $application->tenant_id);
    }

    public function test_tenant_id_is_not_mass_assignable(): void
    {
        TenantContext::set($this->tenantA->id);

        $application = Application::create([
            'slug' => 'forjado',
            'name' => 'Forjado',
            'type' => ApplicationType::Custom,
            'settings' => [],
            // Payload externo tentando escolher o dono do registro.
            'tenant_id' => $this->tenantB->id,
        ]);

        $this->assertSame($this->tenantA->id, $application->tenant_id);
        $this->assertNotContains('tenant_id', $application->getFillable());
    }

    public function test_uuid_is_not_mass_assignable(): void
    {
        TenantContext::set($this->tenantA->id);

        $forged = (string) Str::uuid7();

        $application = Application::create([
            'slug' => 'uuid-forjado',
            'name' => 'Uuid Forjado',
            'type' => ApplicationType::Custom,
            'settings' => [],
            'uuid' => $forged,
        ]);

        $this->assertNotSame($forged, $application->uuid);
        $this->assertNotContains('uuid', $application->getFillable());
    }

    public function test_moving_an_application_to_another_tenant_is_rejected(): void
    {
        TenantContext::set($this->tenantA->id);
        $application = $this->makeApplication('reassignment');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Cannot update tenant_id');

        $application->tenant_id = $this->tenantB->id;
        $application->save();
    }

    public function test_the_application_still_belongs_to_the_original_tenant_after_a_failed_reassignment(): void
    {
        TenantContext::set($this->tenantA->id);
        $application = $this->makeApplication('reassignment-persistente');
        $id = $application->id;

        try {
            $application->tenant_id = $this->tenantB->id;
            $application->save();
        } catch (LogicException) {
            // esperado
        }

        $this->assertSame(
            $this->tenantA->id,
            (int) Application::withoutGlobalScope('tenant')->findOrFail($id)->tenant_id
        );
    }

    // ---------------------------------------------------------------- leitura

    public function test_a_tenant_only_lists_its_own_applications(): void
    {
        TenantContext::set($this->tenantA->id);
        $this->makeApplication('so-de-a');

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $this->makeApplication('so-de-b');

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);
        $visible = Application::all();

        $this->assertCount(1, $visible);
        $this->assertSame('so-de-a', $visible[0]->slug);
    }

    /**
     * IDOR — conhecer o id de um registro alheio não pode dar acesso a ele.
     *
     * É o caso que mais vaza na prática: `all()` costuma estar filtrado e o
     * `find()` não.
     */
    public function test_finding_an_application_of_another_tenant_by_id_returns_null(): void
    {
        TenantContext::set($this->tenantB->id);
        $ofB = $this->makeApplication('alvo-de-idor');

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $this->assertNull(Application::find($ofB->id));

        $this->assertNotNull(
            Application::withoutGlobalScope('tenant')->find($ofB->id),
            'a linha existe — o que a esconde e o escopo, nao a ausencia de dado'
        );
    }

    public function test_resolving_an_application_of_another_tenant_by_uuid_returns_null(): void
    {
        // O uuid é único GLOBAL. É o escopo que protege, não a raridade do
        // identificador — e é por uuid que a API resolverá o recurso em F1.5+.
        TenantContext::set($this->tenantB->id);
        $ofB = $this->makeApplication('alvo-por-uuid');

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $this->assertNull(Application::where('uuid', $ofB->uuid)->first());
    }

    public function test_resolving_an_application_of_another_tenant_by_slug_returns_null(): void
    {
        TenantContext::set($this->tenantB->id);
        $this->makeApplication('slug-compartilhado');

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $this->assertNull(Application::where('slug', 'slug-compartilhado')->first());
    }

    public function test_the_same_slug_in_two_tenants_resolves_to_the_right_row(): void
    {
        TenantContext::set($this->tenantA->id);
        $this->makeApplication('pdv', ['name' => 'PDV do A']);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $this->makeApplication('pdv', ['name' => 'PDV do B']);

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);
        $this->assertSame('PDV do A', Application::where('slug', 'pdv')->firstOrFail()->name);

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $this->assertSame('PDV do B', Application::where('slug', 'pdv')->firstOrFail()->name);
    }

    public function test_counting_is_scoped_too(): void
    {
        TenantContext::set($this->tenantA->id);
        $this->makeApplication('conta-1');
        $this->makeApplication('conta-2');

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $this->makeApplication('conta-3');

        $this->assertSame(1, Application::count());
        $this->assertSame(3, Application::withoutGlobalScope('tenant')->count());
    }

    /**
     * Prova por mutação: removendo o global scope, a MESMA consulta enxerga o
     * dado do outro tenant.
     */
    public function test_removing_the_global_scope_reveals_the_other_tenant(): void
    {
        TenantContext::set($this->tenantA->id);
        $this->makeApplication('dado-de-a');

        TenantContext::reset();
        TenantContext::set($this->tenantB->id);
        $this->makeApplication('dado-de-b');

        TenantContext::reset();
        TenantContext::set($this->tenantA->id);

        $this->assertCount(1, Application::all());
        $this->assertCount(2, Application::withoutGlobalScope('tenant')->get());
    }

    // ------------------------------------------------------------ sem contexto

    public function test_reading_without_tenant_context_fails_loudly(): void
    {
        $this->expectException(TenantContextMissingException::class);

        Application::all();
    }

    public function test_finding_without_tenant_context_fails_loudly(): void
    {
        TenantContext::set($this->tenantA->id);
        $application = $this->makeApplication('sem-contexto-find');

        TenantContext::reset();

        $this->expectException(TenantContextMissingException::class);

        Application::find($application->id);
    }

    public function test_writing_without_tenant_context_fails_loudly(): void
    {
        $this->expectException(TenantContextMissingException::class);

        Application::create([
            'slug' => 'sem-contexto',
            'name' => 'Sem Contexto',
            'type' => ApplicationType::Custom,
            'settings' => [],
        ]);
    }

    // -------------------------------------------------------------- utilidades

    private function createTenant(string $suffix): Tenant
    {
        return Tenant::create([
            'uuid' => (string) Str::uuid7(),
            'slug' => 'tenant-iso-'.$suffix,
            'name' => 'Tenant '.$suffix,
            'status' => 'active',
            'settings' => [],
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function makeApplication(string $slug, array $overrides = []): Application
    {
        return Application::create(array_merge([
            'slug' => $slug,
            'name' => 'Application '.$slug,
            'type' => ApplicationType::Custom,
            'settings' => [],
        ], $overrides));
    }
}
