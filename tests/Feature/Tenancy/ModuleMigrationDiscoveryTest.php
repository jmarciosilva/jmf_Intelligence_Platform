<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Descoberta de migrations modulares (F1.3.1).
 *
 * A F1.3 entregou `create_tenants_table` dentro de `modules/Core/Database/
 * migrations` sem que nenhum ServiceProvider registrasse o caminho. O arquivo
 * existia no disco e era invisível para `php artisan migrate`: em ambiente
 * limpo a tabela nunca era criada e 20 testes caíam.
 *
 * Estes testes existem para que a regressão não passe despercebida outra vez.
 */
class ModuleMigrationDiscoveryTest extends TestCase
{
    public function test_tenants_table_exists_in_a_freshly_migrated_database(): void
    {
        // RefreshDatabase acabou de rodar `migrate:fresh` sem nenhum passo manual.
        $this->assertTrue(
            Schema::hasTable('tenants'),
            'migrate:fresh precisa criar a tabela tenants sem intervencao manual'
        );
    }

    public function test_core_migration_path_is_registered_in_the_migrator(): void
    {
        $registered = array_map(
            $this->normalizePath(...),
            $this->app->make(Migrator::class)->paths()
        );

        $this->assertContains(
            $this->normalizePath(base_path('modules/Core/Database/migrations')),
            $registered,
            'CoreServiceProvider precisa registrar suas migrations com loadMigrationsFrom'
        );
    }

    public function test_every_module_migrations_directory_is_registered(): void
    {
        $onDisk = array_map($this->normalizePath(...), $this->moduleMigrationDirectories());
        $registered = array_map(
            $this->normalizePath(...),
            $this->app->make(Migrator::class)->paths()
        );

        $this->assertNotEmpty($onDisk, 'o projeto precisa ter diretorios de migration modulares');

        $missing = array_values(array_diff($onDisk, $registered));

        $this->assertSame(
            [],
            $missing,
            "modulos com Database/migrations nao registrado no provider:\n".implode("\n", $missing)
        );
    }

    public function test_tenants_migration_is_listed_by_migrate_status(): void
    {
        $this->artisan('migrate:status')
            ->expectsOutputToContain('create_tenants_table')
            ->assertExitCode(0);
    }

    public function test_migrator_resolves_the_tenants_migration_file(): void
    {
        $migrator = $this->app->make(Migrator::class);

        $files = array_keys($migrator->getMigrationFiles($migrator->paths()));

        $this->assertContains('2026_08_18_000001_create_tenants_table', $files);
    }

    // ---------------------------------------------------------------- F1.4-A

    public function test_applications_table_exists_in_a_freshly_migrated_database(): void
    {
        // Sem `--path`, sem execução manual, sem estado prévio: o RefreshDatabase
        // acabou de rodar `migrate:fresh` e a tabela precisa estar lá.
        $this->assertTrue(
            Schema::hasTable('applications'),
            'migrate:fresh precisa criar a tabela applications sem intervencao manual'
        );
    }

    public function test_applications_migration_is_listed_by_migrate_status(): void
    {
        $this->artisan('migrate:status')
            ->expectsOutputToContain('create_applications_table')
            ->assertExitCode(0);
    }

    public function test_migrator_resolves_the_applications_migration_file(): void
    {
        $migrator = $this->app->make(Migrator::class);

        $files = array_keys($migrator->getMigrationFiles($migrator->paths()));

        $this->assertContains('2026_08_21_000001_create_applications_table', $files);
    }

    public function test_applications_migration_lives_in_the_core_module_path(): void
    {
        // D-27 manteve `Database/` no nível do Core, não dentro de `Tenancy/`:
        // SYSTEM_DESIGN §4 posiciona migrations por módulo, não por submódulo.
        $this->assertFileExists(
            base_path('modules/Core/Database/migrations/2026_08_21_000001_create_applications_table.php')
        );

        $this->assertDirectoryDoesNotExist(
            base_path('modules/Core/Tenancy/Database'),
            'migrations nao migram para dentro do submodulo (§4, D-27)'
        );
    }

    /**
     * Diretórios de migration de módulo existentes no disco.
     *
     * Inclui os que hoje só têm `.gitkeep`: é o registro antecipado que impede
     * a próxima subfase de repetir o defeito da F1.3.
     *
     * @return list<string>
     */
    private function moduleMigrationDirectories(): array
    {
        $found = array_merge(
            glob(base_path('modules/*/Database/migrations')) ?: [],
            glob(base_path('modules/*/*/Database/migrations')) ?: [],
        );

        return array_values(array_unique($found));
    }

    private function normalizePath(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
