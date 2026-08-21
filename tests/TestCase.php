<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Jmf\Core\Tenancy\Application\TenantContext;

abstract class TestCase extends BaseTestCase
{
    /**
     * Isolamento por transação + `migrate:fresh` uma vez por execução (F1.3.1).
     *
     * Sem isto a suíte escrevia no banco e deixava os registros lá: duas
     * execuções seguidas não produziam o mesmo resultado, e os testes passavam
     * a depender de estado acumulado em vez de das próprias fixtures.
     */
    use RefreshDatabase;

    /**
     * Registra o caminho de migrations exclusivo dos testes ANTES do
     * `migrate:fresh` do RefreshDatabase.
     *
     * O esquema de apoio dos testes vive em `tests/`, não em `modules/`: ele
     * não é do produto e não deve aparecer em `migrate:status` de produção.
     * Este é o único gancho do RefreshDatabase que roda antes da migração e
     * fora da transação de cada teste.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $this->app->make(Migrator::class)->path(__DIR__.'/Support/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        TenantContext::reset();
    }

    protected function tearDown(): void
    {
        // Antes do parent: depois dele o container já não existe.
        if ($this->app !== null) {
            TenantContext::reset();
        }

        parent::tearDown();
    }
}
