<?php

declare(strict_types=1);

namespace Jmf\Core;

use Illuminate\Support\ServiceProvider;
use Jmf\Core\Infrastructure\Console\Commands\CreateTenantCommand;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Core module bindings
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateTenantCommand::class,
            ]);
        }
    }
}
