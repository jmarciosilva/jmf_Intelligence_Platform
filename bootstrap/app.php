<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // `health: '/up'` do esqueleto foi removido: o contrato aprovado
        // (docs/openapi/v1.yaml) define /health/live e /health/ready, e um
        // terceiro endpoint fora do contrato seria superficie nao documentada.
        then: function (): void {
            // Sem o grupo `web`: health check nao abre sessao nem emite cookie.
            Route::middleware([])->group(__DIR__.'/../routes/health.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
