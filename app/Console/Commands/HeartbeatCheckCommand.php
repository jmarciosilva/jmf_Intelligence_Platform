<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Heartbeat;
use Illuminate\Console\Command;
use Throwable;

/**
 * Health check dos containers `queue` e `scheduler` (SYSTEM_DESIGN §39.2).
 *
 * Executado pelo Docker, não por humano: sai com 0 quando o heartbeat está
 * fresco e com 1 quando está velho, ausente ou o Redis está fora.
 */
final class HeartbeatCheckCommand extends Command
{
    protected $signature = 'jmf:heartbeat-check {role : queue|scheduler} {--max-age=60 : idade máxima aceita, em segundos}';

    protected $description = 'Verifica o frescor do heartbeat de um processo de longa duração';

    public function handle(Heartbeat $heartbeat): int
    {
        $role = (string) $this->argument('role');
        $maxAge = (int) $this->option('max-age');

        try {
            $age = $heartbeat->ageInSeconds($role);
        } catch (Throwable $e) {
            // Redis fora é falha do health check, não exceção engolida.
            $this->error(sprintf('heartbeat %s indisponivel: %s', $role, $e::class));

            return self::FAILURE;
        }

        if ($age === null) {
            $this->error(sprintf('heartbeat %s ausente', $role));

            return self::FAILURE;
        }

        if ($age > $maxAge) {
            $this->error(sprintf('heartbeat %s com %ds, acima do limite de %ds', $role, $age, $maxAge));

            return self::FAILURE;
        }

        $this->line(sprintf('heartbeat %s ok (%ds)', $role, $age));

        return self::SUCCESS;
    }
}
