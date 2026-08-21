<?php

declare(strict_types=1);

namespace Tests\Feature\Applications;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationEnvironment;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationStatus;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationType;
use Jmf\Core\Tenancy\Infrastructure\Models\Application;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;
use LogicException;
use Tests\TestCase;

/**
 * Model `Application` — invariantes de F1.4-B.
 *
 * Cobre identidade (UUID v7 e imutável), casts, defaults, serialização e o
 * relacionamento com `Tenant`. O isolamento multi-tenant vive em
 * `ApplicationTenantIsolationTest`, por ser a propriedade mais crítica e merecer
 * arquivo próprio.
 */
class ApplicationModelTest extends TestCase
{
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('model');
        TenantContext::set($this->tenant->id);
    }

    // ------------------------------------------------------------- identidade

    public function test_it_generates_a_uuid_automatically(): void
    {
        $application = $this->makeApplication('gera-uuid');

        $this->assertTrue(Str::isUuid($application->uuid));
    }

    public function test_the_generated_uuid_is_version_7(): void
    {
        // §6.1.1 exige v7 — ordenado no tempo e não enumerável. Verificar apenas
        // o FORMATO deixaria passar o v4 do precedente registrado em TD-22.
        $application = $this->makeApplication('uuid-v7');

        $this->assertSame(
            7,
            $this->uuidVersion($application->uuid),
            'o uuid precisa ser versao 7 (§6.1.1), nao apenas um uuid valido'
        );
    }

    public function test_uuids_do_not_repeat(): void
    {
        $uuids = [];

        for ($i = 0; $i < 10; $i++) {
            $uuids[] = $this->makeApplication("uuid-unico-{$i}")->uuid;
        }

        $this->assertCount(10, array_unique($uuids));
    }

    public function test_generated_uuids_are_time_ordered(): void
    {
        // Propriedade que justifica o v7 em §6.1.1: localidade do índice único.
        $first = $this->makeApplication('ordem-1')->uuid;
        $second = $this->makeApplication('ordem-2')->uuid;

        $this->assertLessThan(0, strcmp($first, $second));
    }

    public function test_the_uuid_cannot_be_changed_after_creation(): void
    {
        $application = $this->makeApplication('uuid-imutavel');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Cannot update uuid');

        $application->uuid = (string) Str::uuid7();
        $application->save();
    }

    public function test_updating_other_attributes_does_not_disturb_the_uuid(): void
    {
        $application = $this->makeApplication('uuid-intacto');
        $original = $application->uuid;

        $application->update(['name' => 'Nome Novo']);

        $this->assertSame($original, $application->fresh()?->uuid);
    }

    // ------------------------------------------------------------------ casts

    public function test_it_casts_type_environment_and_status_to_enums(): void
    {
        $application = $this->makeApplication('casts', [
            'type' => ApplicationType::Crm,
            'environment' => ApplicationEnvironment::Sandbox,
        ])->fresh();

        $this->assertNotNull($application);
        $this->assertInstanceOf(ApplicationType::class, $application->type);
        $this->assertInstanceOf(ApplicationEnvironment::class, $application->environment);
        $this->assertInstanceOf(ApplicationStatus::class, $application->status);

        $this->assertSame(ApplicationType::Crm, $application->type);
        $this->assertSame(ApplicationEnvironment::Sandbox, $application->environment);
    }

    public function test_enums_hydrate_from_raw_database_values(): void
    {
        // Prova a hidratação real: a linha é gravada por Query Builder, com
        // string crua, e o model precisa devolver enum ao ler.
        DB::table('applications')->insert([
            'uuid' => (string) Str::uuid7(),
            'tenant_id' => $this->tenant->id,
            'slug' => 'hidratacao',
            'name' => 'Hidratacao',
            'type' => 'marketplace',
            'environment' => 'sandbox',
            'status' => 'paused',
            'settings' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $application = Application::where('slug', 'hidratacao')->firstOrFail();

        $this->assertSame(ApplicationType::Marketplace, $application->type);
        $this->assertSame(ApplicationEnvironment::Sandbox, $application->environment);
        $this->assertSame(ApplicationStatus::Paused, $application->status);
    }

    public function test_settings_round_trips_through_json(): void
    {
        $settings = [
            'source_timezone' => 'America/Sao_Paulo',
            'nested' => ['a' => 1, 'b' => [true, null, 'x']],
        ];

        $this->makeApplication('settings', ['settings' => $settings]);

        $reloaded = Application::where('slug', 'settings')->firstOrFail();

        // `assertEquals`, e não `assertSame`: o tipo JSON do MySQL guarda o
        // objeto em forma binária normalizada e NÃO preserva a ordem das
        // chaves. Conteúdo e tipos voltam idênticos; a ordem, não. Quem
        // consumir `settings` não pode depender de ordem — anotado aqui porque
        // o contrato de chaves ainda não existe (G3) e F2.5 vai escrevê-lo.
        $this->assertEquals($settings, $reloaded->settings);

        $this->assertSame('America/Sao_Paulo', $reloaded->settings['source_timezone']);
        $this->assertSame(1, $reloaded->settings['nested']['a']);
        $this->assertSame([true, null, 'x'], $reloaded->settings['nested']['b']);
    }

    public function test_settings_accepts_an_empty_object(): void
    {
        $this->makeApplication('settings-vazio', ['settings' => []]);

        $this->assertSame([], Application::where('slug', 'settings-vazio')->firstOrFail()->settings);
    }

    public function test_the_status_helpers_reflect_the_persisted_value(): void
    {
        $active = $this->makeApplication('ativa')->fresh();
        $this->assertNotNull($active);
        $this->assertTrue($active->isActive());
        $this->assertFalse($active->isPaused());

        DB::table('applications')->where('slug', 'ativa')->update(['status' => 'paused']);
        $paused = $active->fresh();

        $this->assertNotNull($paused);
        $this->assertTrue($paused->isPaused());
        $this->assertTrue($paused->isProduction());
    }

    // --------------------------------------------------------------- defaults

    public function test_defaults_come_from_the_database_and_not_from_the_model(): void
    {
        // Fonte única: `§7.1` declara os defaults na coluna, e o model não os
        // duplica. A consequência é observável e está documentada aqui: antes de
        // reler, o atributo ainda não existe; depois do reload, vale o default
        // do banco. F1.4-C informará os valores explicitamente na Action.
        // `settings` é informado porque `§7.1` o declara `JSON NOT NULL` sem
        // default — o MySQL não aceita default literal em coluna JSON. Só
        // `status` e `environment` são omitidos.
        $application = Application::create([
            'slug' => 'defaults',
            'name' => 'Defaults',
            'type' => ApplicationType::Pdv,
            'settings' => [],
        ]);

        $this->assertNull($application->getAttributeValue('status'));
        $this->assertNull($application->getAttributeValue('environment'));

        $reloaded = $application->fresh();

        $this->assertNotNull($reloaded);
        $this->assertSame(ApplicationStatus::Active, $reloaded->status);
        $this->assertSame(ApplicationEnvironment::Production, $reloaded->environment);
    }

    // ----------------------------------------------------------- relacionamento

    public function test_it_belongs_to_its_tenant(): void
    {
        $application = $this->makeApplication('relacionamento');

        $this->assertInstanceOf(Tenant::class, $application->tenant);
        $this->assertSame($this->tenant->id, $application->tenant->id);
        $this->assertSame($this->tenant->slug, $application->tenant->slug);
    }

    public function test_the_tenant_relationship_is_not_eager_loaded(): void
    {
        $application = $this->makeApplication('sem-eager')->fresh();

        $this->assertNotNull($application);
        $this->assertFalse($application->relationLoaded('tenant'));
    }

    // ------------------------------------------------------------ serialização

    public function test_it_serializes_to_json_without_error(): void
    {
        $application = $this->makeApplication('json')->fresh();

        $json = json_encode($application);

        $this->assertNotFalse($json, 'json_encode falhou: '.json_last_error_msg());
        $this->assertJson($json);
    }

    public function test_the_serialized_payload_carries_the_expected_attributes(): void
    {
        $application = $this->makeApplication('payload')->fresh();

        $this->assertNotNull($application);
        $payload = $application->toArray();

        foreach (['uuid', 'slug', 'name', 'type', 'environment', 'status', 'settings'] as $key) {
            $this->assertArrayHasKey($key, $payload);
        }

        // Enums serializam pelo valor de backing, não pelo nome do case.
        $this->assertSame('custom', $payload['type']);
        $this->assertSame('production', $payload['environment']);
        $this->assertSame('active', $payload['status']);
    }

    public function test_a_collection_of_applications_serializes_without_error(): void
    {
        $this->makeApplication('colecao-a');
        $this->makeApplication('colecao-b');

        $json = json_encode(Application::all());

        $this->assertNotFalse($json, 'json_encode falhou: '.json_last_error_msg());
    }

    public function test_timestamps_are_maintained(): void
    {
        $application = $this->makeApplication('timestamps')->fresh();

        $this->assertNotNull($application);
        $this->assertNotNull($application->created_at);
        $this->assertNotNull($application->updated_at);
    }

    // -------------------------------------------------------------- utilidades

    private function createTenant(string $suffix): Tenant
    {
        return Tenant::create([
            'uuid' => (string) Str::uuid7(),
            'slug' => 'tenant-'.$suffix,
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
            'environment' => ApplicationEnvironment::Production,
            'status' => ApplicationStatus::Active,
            'settings' => [],
        ], $overrides));
    }

    private function uuidVersion(string $uuid): int
    {
        // O nibble de versão é o 13º dígito hexadecimal do UUID.
        return (int) hexdec(substr(str_replace('-', '', $uuid), 12, 1));
    }
}
