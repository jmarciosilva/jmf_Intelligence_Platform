<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Heartbeat;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerQueueHeartbeat();
    }

    /**
     * Heartbeat do worker de fila (SYSTEM_DESIGN §39.2).
     *
     * `Looping` dispara a cada volta do laço do worker, inclusive ocioso, o que
     * mantém a chave bem abaixo do limite de 60 s do health check. Um worker
     * travado deixa de disparar o evento e o container fica unhealthy.
     *
     * Infraestrutura mínima da F1.1 — não é observabilidade (F1.9/F10.5).
     */
    private function registerQueueHeartbeat(): void
    {
        Event::listen(function (Looping $event): void {
            try {
                $this->app->make(Heartbeat::class)->touch('queue');
            } catch (Throwable $e) {
                // O heartbeat não pode derrubar o worker: se o Redis estiver
                // fora, o próprio health check já reprova o container. Falhar
                // aqui transformaria uma oscilação de Redis em perda de job.
                report($e);
            }
        });
    }
}
