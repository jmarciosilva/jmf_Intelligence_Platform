<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('uuid', 36)->unique();
            $table->string('slug', 64)->unique();
            $table->string('name', 191);
            $table->string('status', 32)->default('active')->index();
            $table->json('settings');
            // Guarda o envelope CIFRADO do sal, não o sal (SYSTEM_DESIGN §7.1).
            // O envelope autenticado do Laravel para 32 bytes crus ocupa 256
            // caracteres, e por isso os VARBINARY(255) originalmente escritos em
            // §7.1 eram incompatíveis com o "cifrado" da mesma linha. 512 acomoda
            // o envelope atual com folga para a troca de cifra prevista em §35.3.
            // Decisão D-26 no ROADMAP; §7.1 já reflete este tipo.
            $table->binary('identity_salt', 512);
            $table->unsignedSmallInteger('event_retention_days')->default(180);
            $table->dateTime('created_at', precision: 3);
            $table->dateTime('updated_at', precision: 3);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
