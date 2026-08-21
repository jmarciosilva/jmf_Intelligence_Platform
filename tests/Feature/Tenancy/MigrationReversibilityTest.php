<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

/**
 * `down()` das migrations modulares — item do Definition of Done global que
 * nunca havia sido exercitado (F1.3.1).
 *
 * Esta classe NÃO usa RefreshDatabase de propósito: DDL provoca commit
 * implícito no MySQL e destruiria a transação de isolamento dos demais testes.
 * Ela roda o ciclo completo `fresh → rollback → migrate` contra o banco de
 * teste dedicado e devolve o esquema ao estado original; o `tearDown` marca o
 * estado do RefreshDatabase como sujo para que a próxima classe remigre.
 */
class MigrationReversibilityTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // O caminho de migrations dos testes precisa estar registrado aqui
        // também: sem ele o migrate:fresh abaixo derrubaria a tabela de apoio
        // sem recriá-la.
        $this->app->make(Migrator::class)->path(base_path('tests/Support/migrations'));
    }

    protected function tearDown(): void
    {
        // O esquema foi recriado por comando, não pela rotina do RefreshDatabase.
        // Forçar a remigração evita que a classe seguinte herde um banco que
        // esta classe manipulou.
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_module_migrations_roll_back_and_reapply_cleanly(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);

        $this->assertTrue(Schema::hasTable('tenants'), 'migrate:fresh precisa criar tenants');
        $this->assertTrue(Schema::hasTable('applications'), 'migrate:fresh precisa criar applications');
        $this->assertTrue(Schema::hasTable('tenant_scoped_fixtures'));

        $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);

        // `applications` tem FK para `tenants`. Se o rollback derrubasse as duas
        // na ordem errada, o MySQL recusaria — que este passo passe prova que a
        // ordem de reversão respeita a dependência.
        $this->assertFalse(
            Schema::hasTable('applications'),
            'o down() de create_applications_table precisa derrubar a tabela'
        );
        $this->assertFalse(
            Schema::hasTable('tenants'),
            'o down() de create_tenants_table precisa derrubar a tabela'
        );

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $this->assertTrue(
            Schema::hasTable('tenants'),
            'a migration precisa reaplicar depois do rollback'
        );
        $this->assertTrue(
            Schema::hasTable('applications'),
            'a migration de applications precisa reaplicar depois do rollback'
        );
    }
}
