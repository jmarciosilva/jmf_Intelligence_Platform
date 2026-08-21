<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de apoio dos testes de isolamento multi-tenant.
 *
 * Só existe no ambiente de teste: `Tests\TestCase::beforeRefreshingDatabase()`
 * registra este caminho no migrator, e nenhum ServiceProvider do produto o
 * conhece. Segue o padrão obrigatório de tabela multi-tenant da ADR-0002 —
 * `tenant_id` primeiro no índice e chave estrangeira para `tenants` — porque o
 * ponto do teste é exercitar exatamente esse padrão.
 *
 * O timestamp 9999 garante que ela seja criada depois de `tenants`, de quem
 * depende por chave estrangeira.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_scoped_fixtures', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tenant_id');
            $table->string('name', 191);

            $table->index(['tenant_id', 'name'], 'ix_tenant_scoped_fixtures_tenant_name');
            $table->foreign('tenant_id', 'fk_tenant_scoped_fixtures_tenant')
                ->references('id')
                ->on('tenants');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_scoped_fixtures');
    }
};
