<?php

declare(strict_types=1);

use App\Support\Heartbeat;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tarefas agendadas
|--------------------------------------------------------------------------
| Executadas pelo container `scheduler` (php artisan schedule:work), em
| processo separado do `app` (SYSTEM_DESIGN §39.2).
|
| Em F1.1 existe UMA tarefa, e ela é infraestrutura: o heartbeat que sustenta
| o health check do próprio container. Nenhuma tarefa de domínio.
*/

Schedule::call(function (Heartbeat $heartbeat): void {
    $heartbeat->touch('scheduler');
})->everyMinute()->name('jmf:scheduler-heartbeat')->withoutOverlapping();
