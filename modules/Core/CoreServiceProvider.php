<?php

declare(strict_types=1);

namespace Jmf\Core;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Jmf\Core\Tenancy\Application\TenantContext;
use Jmf\Core\Tenancy\Infrastructure\Console\Commands\CreateTenantCommand;
use Jmf\Core\Tenancy\Infrastructure\Queue\TenantContextLifecycle;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // `scoped` e não `singleton`: o container descarta instâncias com escopo
        // a cada volta do laço do worker de fila, o que faz o contexto de tenant
        // morrer junto com o job em vez de sobreviver a ele.
        $this->app->scoped(TenantContext::class, static fn (): TenantContext => new TenantContext);

        // Singleton de propósito: a pilha de contextos suspensos precisa ser a
        // mesma entre o evento de início e o de fim de um job.
        $this->app->singleton(TenantContextLifecycle::class);
    }

    public function boot(): void
    {
        // Migrations do módulo. Sem esta linha o arquivo em Database/migrations
        // existe no disco e é invisível para `php artisan migrate` — foi
        // exatamente essa a falha que a F1.3.1 corrigiu.
        $this->loadMigrationsFrom(__DIR__.'/Database/migrations');

        $this->app->make(TenantContextLifecycle::class)
            ->subscribe($this->app->make(Dispatcher::class));

        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateTenantCommand::class,
            ]);
        }
    }
}
