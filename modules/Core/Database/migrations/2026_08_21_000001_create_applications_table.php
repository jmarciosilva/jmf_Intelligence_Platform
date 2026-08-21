<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `applications` — origem declarada de todo dado ingerido (F1.4-A).
 *
 * Transcrição fiel do DDL de `SYSTEM_DESIGN §7.1`. Nenhuma coluna foi
 * acrescentada por conveniência de framework: o que não está lá não está aqui.
 *
 * Ausências deliberadas, todas com decisão registrada:
 *
 *   `deleted_at`       — §6.4 e SD-05: soft delete não é usado em tabela alguma.
 *                        Ciclo de vida é `status` explícito.
 *   `vertical_module`  — G4. Aparece em `ARCHITECTURE §12` e NÃO no DDL
 *                        normativo de `§7.1`, que é a fonte de "exatamente o
 *                        quê". Decisão de criá-la pertence a F2.11, quando
 *                        houver consumidor.
 *   default de settings — `§7.1` declara `JSON NOT NULL` sem default, e o MySQL
 *                        não aceita default literal em coluna JSON. Quem grava
 *                        informa o valor. G3 mantém a coluna sem contrato de
 *                        chaves até F2.5.
 *
 * Esta subfase é SÓ esquema: não há model, action, evento nem endpoint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->bigIncrements('id');

            // Identificador público (§6.1). `ascii` + `ascii_bin` porque UUID é
            // identificador técnico: comparação acento-insensível aqui seria
            // errada, e o índice único fica menor.
            $table->char('uuid', 36)->charset('ascii')->collation('ascii_bin');

            $table->unsignedBigInteger('tenant_id');
            $table->string('slug', 64);
            $table->string('name', 191);

            // Enums como VARCHAR ascii + enum PHP backed (§6.4). NUNCA `ENUM` do
            // MySQL: alterar um ENUM é ALTER TABLE bloqueante. Os valores válidos
            // passam a ser garantidos pelo enum PHP em F1.4-B.
            $table->string('type', 32)->charset('ascii');
            $table->string('environment', 16)->charset('ascii')->default('production');
            $table->string('status', 16)->charset('ascii')->default('active');

            $table->json('settings');

            $table->dateTime('created_at', precision: 3);
            $table->dateTime('updated_at', precision: 3);

            // Identificador público é único GLOBALMENTE, não por tenant: é a
            // exceção de constraint que `§12.1.1` prevê para chave já
            // tenant-bound pela PK.
            $table->unique('uuid', 'uq_applications_uuid');

            // Chave natural (GLOSSARY §2.1). É esta composição que permite ao
            // mesmo slug existir em tenants diferentes.
            $table->unique(['tenant_id', 'slug'], 'uq_applications_tenant_slug');

            // Índice de ACESSO — começa por tenant_id, conforme §12.1.
            $table->index(['tenant_id', 'status'], 'ix_applications_tenant_status');

            // `RESTRICT` por decisão documentada (§6.4): é o padrão, e `CASCADE`
            // só vale para tabela de CONFIGURAÇÃO do tenant ou composição
            // estrita. Application é entidade de primeira classe — apagar um
            // tenant que ainda tem application precisa falhar, não propagar.
            $table->foreign('tenant_id', 'fk_applications_tenant')
                ->references('id')
                ->on('tenants')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
