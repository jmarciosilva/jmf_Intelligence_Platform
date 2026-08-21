<?php

declare(strict_types=1);

namespace Jmf\Measurement;

use Illuminate\Support\ServiceProvider;

class MeasurementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Measurement module bindings
    }

    public function boot(): void
    {
        // Migrations do modulo (ARCHITECTURE.md 5.4). O provider e o unico lugar
        // que torna modules/<Modulo>/Database/migrations visivel para o migrate.
        $this->loadMigrationsFrom(__DIR__.'/Database/migrations');
    }
}
