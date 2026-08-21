<?php

declare(strict_types=1);

namespace Tests\Feature\Applications;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Esquema de `applications` — F1.4-A.
 *
 * Verifica o DDL real contra `SYSTEM_DESIGN §7.1`, não a intenção da migration:
 * as asserções leem `information_schema` e provocam violação de constraint no
 * MySQL de verdade. Testar DDL de MySQL em SQLite provaria outra coisa.
 *
 * Esta subfase é SÓ esquema. Não existe model `Application`, então as fixturas
 * usam Query Builder — antecipar a camada de model aqui tornaria o teste
 * dependente de código que ainda não foi escrito.
 */
class ApplicationsSchemaTest extends TestCase
{
    private const string TABLE = 'applications';

    // ---------------------------------------------------------------- estrutura

    public function test_the_table_exists_after_a_clean_migration(): void
    {
        $this->assertTrue(Schema::hasTable(self::TABLE));
    }

    public function test_it_has_exactly_the_columns_specified_and_no_others(): void
    {
        $expected = [
            'created_at', 'environment', 'id', 'name', 'settings',
            'slug', 'status', 'tenant_id', 'type', 'updated_at', 'uuid',
        ];

        $actual = Schema::getColumnListing(self::TABLE);
        sort($actual);

        $this->assertSame(
            $expected,
            $actual,
            'coluna a mais ou a menos em relacao ao DDL de §7.1'
        );
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string|null}> */
    public static function columnDefinitions(): array
    {
        // coluna · tipo · nullable(YES|NO) · default
        return [
            ['id', 'bigint unsigned', 'NO', null],
            ['uuid', 'char(36)', 'NO', null],
            ['tenant_id', 'bigint unsigned', 'NO', null],
            ['slug', 'varchar(64)', 'NO', null],
            ['name', 'varchar(191)', 'NO', null],
            ['type', 'varchar(32)', 'NO', null],
            ['environment', 'varchar(16)', 'NO', 'production'],
            ['status', 'varchar(16)', 'NO', 'active'],
            ['settings', 'json', 'NO', null],
            ['created_at', 'datetime(3)', 'NO', null],
            ['updated_at', 'datetime(3)', 'NO', null],
        ];
    }

    #[DataProvider('columnDefinitions')]
    public function test_each_column_matches_the_specified_type(
        string $column,
        string $type,
        string $nullable,
        ?string $default,
    ): void {
        $definition = $this->columnDefinition($column);

        $this->assertNotNull($definition, "coluna {$column} nao existe");
        $this->assertSame($type, $definition->COLUMN_TYPE, "tipo divergente em {$column}");
        $this->assertSame($nullable, $definition->IS_NULLABLE, "nulabilidade divergente em {$column}");
        $this->assertSame($default, $definition->COLUMN_DEFAULT, "default divergente em {$column}");
    }

    public function test_technical_identifier_columns_use_the_ascii_charset(): void
    {
        // §6.4: coluna que guarda identificador técnico usa ascii — economiza
        // índice e evita comparação acento-insensível onde ela seria errada.
        foreach (['uuid', 'type', 'environment', 'status'] as $column) {
            $this->assertSame(
                'ascii',
                $this->columnDefinition($column)?->CHARACTER_SET_NAME,
                "{$column} precisa ser ascii (§6.4)"
            );
        }

        // §6.1 exige ascii_bin especificamente para o identificador público.
        $this->assertSame('ascii_bin', $this->columnDefinition('uuid')?->COLLATION_NAME);
    }

    public function test_it_has_no_soft_delete_column(): void
    {
        // §6.4 e SD-05: nenhuma tabela tem `deleted_at`. Ciclo de vida é status.
        $this->assertFalse(Schema::hasColumn(self::TABLE, 'deleted_at'));
    }

    public function test_it_has_no_vertical_module_column(): void
    {
        // G4: aparece em ARCHITECTURE §12 e nao no DDL normativo de §7.1.
        $this->assertFalse(Schema::hasColumn(self::TABLE, 'vertical_module'));
    }

    // ------------------------------------------------------- chaves e índices

    public function test_it_declares_the_specified_keys_and_no_others(): void
    {
        $expected = [
            'PRIMARY' => ['id'],
            'ix_applications_tenant_status' => ['tenant_id', 'status'],
            'uq_applications_tenant_slug' => ['tenant_id', 'slug'],
            'uq_applications_uuid' => ['uuid'],
        ];

        $this->assertSame($expected, $this->indexes());
    }

    public function test_the_uuid_is_unique_globally(): void
    {
        $this->assertTrue($this->isUniqueIndex('uq_applications_uuid'));
    }

    public function test_the_natural_key_is_unique_per_tenant(): void
    {
        $this->assertTrue($this->isUniqueIndex('uq_applications_tenant_slug'));
    }

    public function test_the_access_index_starts_with_tenant_id(): void
    {
        // §12.1: todo índice de acesso começa por tenant_id.
        $this->assertSame(
            'tenant_id',
            $this->indexes()['ix_applications_tenant_status'][0] ?? null
        );
    }

    public function test_the_tenant_foreign_key_restricts_on_delete_and_update(): void
    {
        /** @var object{REFERENCED_TABLE_NAME: string, DELETE_RULE: string, UPDATE_RULE: string}|null $fk */
        $fk = DB::selectOne(
            'SELECT k.REFERENCED_TABLE_NAME, r.DELETE_RULE, r.UPDATE_RULE
               FROM information_schema.KEY_COLUMN_USAGE k
               JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                 ON r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                AND r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              WHERE k.TABLE_SCHEMA = DATABASE()
                AND k.TABLE_NAME = ?
                AND k.CONSTRAINT_NAME = ?',
            [self::TABLE, 'fk_applications_tenant']
        );

        $this->assertNotNull($fk, 'fk_applications_tenant nao existe');
        $this->assertSame('tenants', $fk->REFERENCED_TABLE_NAME);

        // §6.4: RESTRICT por padrão; CASCADE só para configuração do tenant ou
        // composição estrita. Application é entidade de primeira classe.
        $this->assertSame('RESTRICT', $fk->DELETE_RULE);
        $this->assertSame('RESTRICT', $fk->UPDATE_RULE);
    }

    // -------------------------------------------------- comportamento do schema

    public function test_it_applies_the_specified_defaults(): void
    {
        $tenantId = $this->createTenant('defaults');

        // As colunas são OMITIDAS do INSERT — passar `null` testaria a
        // nulabilidade, não o default, e a coluna é NOT NULL.
        $row = $this->applicationRow($tenantId, 'sem-defaults');
        unset($row['environment'], $row['status']);

        DB::table(self::TABLE)->insert($row);

        /** @var object{environment: string, status: string} $row */
        $row = DB::table(self::TABLE)->where('slug', 'sem-defaults')->first();

        $this->assertSame('production', $row->environment);
        $this->assertSame('active', $row->status);
    }

    public function test_the_same_slug_is_allowed_in_different_tenants(): void
    {
        $first = $this->createTenant('slug-a');
        $second = $this->createTenant('slug-b');

        DB::table(self::TABLE)->insert($this->applicationRow($first, 'pdv-loja'));
        DB::table(self::TABLE)->insert($this->applicationRow($second, 'pdv-loja'));

        $this->assertSame(2, DB::table(self::TABLE)->where('slug', 'pdv-loja')->count());
    }

    public function test_two_applications_of_the_same_tenant_may_have_different_slugs(): void
    {
        $tenantId = $this->createTenant('dois-slugs');

        DB::table(self::TABLE)->insert($this->applicationRow($tenantId, 'pdv'));
        DB::table(self::TABLE)->insert($this->applicationRow($tenantId, 'crm'));

        $this->assertSame(2, DB::table(self::TABLE)->where('tenant_id', $tenantId)->count());
    }

    // --------------------------------------------------------- testes negativos

    public function test_a_duplicate_slug_within_the_same_tenant_is_rejected(): void
    {
        $tenantId = $this->createTenant('slug-duplicado');

        DB::table(self::TABLE)->insert($this->applicationRow($tenantId, 'repetido'));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/uq_applications_tenant_slug/');

        DB::table(self::TABLE)->insert($this->applicationRow($tenantId, 'repetido'));
    }

    public function test_a_duplicate_uuid_is_rejected_even_across_tenants(): void
    {
        $first = $this->createTenant('uuid-a');
        $second = $this->createTenant('uuid-b');

        $uuid = (string) Str::uuid7();

        DB::table(self::TABLE)->insert($this->applicationRow($first, 'app-a', ['uuid' => $uuid]));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/uq_applications_uuid/');

        DB::table(self::TABLE)->insert($this->applicationRow($second, 'app-b', ['uuid' => $uuid]));
    }

    public function test_an_unknown_tenant_cannot_be_referenced(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/fk_applications_tenant|foreign key/i');

        DB::table(self::TABLE)->insert($this->applicationRow(999_999_999, 'tenant-fantasma'));
    }

    public function test_a_tenant_with_applications_cannot_be_deleted(): void
    {
        // Consequência direta do RESTRICT: apagar o dono precisa FALHAR, e não
        // levar as applications junto em silêncio.
        $tenantId = $this->createTenant('nao-apagavel');
        DB::table(self::TABLE)->insert($this->applicationRow($tenantId, 'app-viva'));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/fk_applications_tenant|foreign key/i');

        DB::table('tenants')->where('id', $tenantId)->delete();
    }

    /** @return list<array{0: string}> */
    public static function requiredColumns(): array
    {
        return [['uuid'], ['tenant_id'], ['slug'], ['name'], ['type'], ['settings']];
    }

    #[DataProvider('requiredColumns')]
    public function test_a_required_column_does_not_accept_null(string $column): void
    {
        $tenantId = $this->createTenant('nulo-'.$column);

        $this->expectException(QueryException::class);

        DB::table(self::TABLE)->insert(
            $this->applicationRow($tenantId, 'nulo-'.$column, [$column => null])
        );
    }

    // -------------------------------------------------------------- utilidades

    private function createTenant(string $slug): int
    {
        return (int) DB::table('tenants')->insertGetId([
            // UUID v7 conforme §6.1.1 — o precedente `Str::uuid()` do
            // CreateTenantAction está registrado como TD-22 e não é copiado.
            'uuid' => (string) Str::uuid7(),
            'slug' => 'tenant-'.$slug,
            'name' => 'Tenant '.$slug,
            'status' => 'active',
            'settings' => '{}',
            'identity_salt' => random_bytes(32),
            'event_retention_days' => 180,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function applicationRow(int $tenantId, string $slug, array $overrides = []): array
    {
        return array_merge([
            'uuid' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'slug' => $slug,
            'name' => 'Application '.$slug,
            'type' => 'custom',
            'environment' => 'production',
            'status' => 'active',
            'settings' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    private function columnDefinition(string $column): ?object
    {
        return DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, CHARACTER_SET_NAME, COLLATION_NAME
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [self::TABLE, $column]
        );
    }

    /** @return array<string, list<string>> */
    private function indexes(): array
    {
        /** @var list<object{INDEX_NAME: string, COLUMN_NAME: string}> $rows */
        $rows = DB::select(
            'SELECT INDEX_NAME, COLUMN_NAME
               FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
              ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [self::TABLE]
        );

        $indexes = [];

        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        ksort($indexes);

        return $indexes;
    }

    private function isUniqueIndex(string $name): bool
    {
        /** @var object{NON_UNIQUE: int}|null $row */
        $row = DB::selectOne(
            'SELECT NON_UNIQUE FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
              LIMIT 1',
            [self::TABLE, $name]
        );

        return $row !== null && (int) $row->NON_UNIQUE === 0;
    }
}
