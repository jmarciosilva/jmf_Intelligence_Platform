<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Health checks
|--------------------------------------------------------------------------
| Rotas públicas, registradas SEM o grupo de middleware `web`: health check
| não abre sessão, não emite cookie e não participa de CSRF.
|
| Estes são os ÚNICOS endpoints implementados em F1.1. O contrato
| docs/openapi/v1.yaml descreve os demais endpoints da Foundation, mas
| descrevê-los não autoriza implementá-los — cada um pertence à sua subfase.
|
| `/health/deep` é F1.9 (TD-17) e NÃO existe aqui.
*/

Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');
