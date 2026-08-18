<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Verifica as dependências obrigatórias para a aplicação aceitar tráfego.
 *
 * Escopo de F1.1: MySQL e Redis (ROADMAP F1.1; SYSTEM_DESIGN §33.4).
 * `/health/deep` — filas, scheduler, atraso de ingestão e conectores — é F1.9
 * e NÃO é antecipado aqui.
 *
 * A falha de uma dependência é registrada em log e devolvida como `fail`.
 * O erro nunca é silenciado para o health check "ficar verde": o resultado
 * observável correto de uma dependência fora é `503`, não `200`.
 */
final readonly class HealthCheckService
{
    public const string OK = 'ok';

    public const string FAIL = 'fail';

    public function __construct(
        private DatabaseManager $database,
        private RedisFactory $redis,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Liveness: o processo está de pé e capaz de executar código.
     *
     * Deliberadamente NÃO toca em dependência externa. Um liveness que depende
     * do banco faz o orquestrador matar um container saudável quando o banco
     * oscila — o oposto do que liveness existe para fazer.
     */
    public function live(): bool
    {
        return true;
    }

    /**
     * Readiness: a aplicação pode aceitar tráfego.
     *
     * @return array{status: string, components: array<string, string>}
     */
    public function ready(): array
    {
        $components = [
            'mysql' => $this->check('mysql', fn () => $this->probeMysql()),
            'redis' => $this->check('redis', fn () => $this->probeRedis()),
        ];

        $status = in_array(self::FAIL, $components, true) ? self::FAIL : self::OK;

        return ['status' => $status, 'components' => $components];
    }

    /**
     * @param  callable(): void  $probe
     */
    private function check(string $component, callable $probe): string
    {
        try {
            $probe();

            return self::OK;
        } catch (Throwable $e) {
            // O detalhe fica no log; a resposta HTTP nomeia apenas o componente
            // (§33.4: sem versão, sem hostname, sem detalhe explorável).
            $this->logger->error('health.dependency_unavailable', [
                'component' => $component,
                'exception' => $e::class,
                'reason' => $e->getMessage(),
            ]);

            return self::FAIL;
        }
    }

    private function probeMysql(): void
    {
        $this->database->connection()->select('SELECT 1');
    }

    private function probeRedis(): void
    {
        $this->redis->connection()->command('ping', []);
    }
}
