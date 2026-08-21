<?php

declare(strict_types=1);

namespace Jmf\Integration;

use Illuminate\Support\ServiceProvider;

class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Integration module bindings
    }

    public function boot(): void
    {
        // Migrations do modulo (ARCHITECTURE.md 5.4). O provider e o unico lugar
        // que torna modules/<Modulo>/Database/migrations visivel para o migrate.
        $this->loadMigrationsFrom(__DIR__.'/Database/migrations');
    }
}
