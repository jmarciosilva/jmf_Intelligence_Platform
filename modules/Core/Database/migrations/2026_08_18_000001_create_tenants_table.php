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
            $table->binary('identity_salt');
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
