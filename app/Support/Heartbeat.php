<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Redis\Factory as RedisFactory;

/**
 * Heartbeat em Redis dos processos de longa duração (SYSTEM_DESIGN §39.2).
 *
 * `queue` e `scheduler` não servem HTTP, então o health check do container não
 * tem endpoint para consultar. O contrato aprovado define heartbeat em Redis:
 * o processo renova uma chave, e o health check verifica o frescor dela.
 *
 * É deliberadamente melhor do que checar o processo com `pgrep`: um worker
 * travado continua com o processo vivo e para de renovar a chave — e é
 * exatamente esse o caso que o health check precisa capturar.
 *
 * Infraestrutura mínima da F1.1. NÃO é módulo de observabilidade: métricas,
 * alertas e painel são F1.9/F10.5.
 */
final readonly class Heartbeat
{
    private const string PREFIX = 'jmf:heartbeat:';

    /** Sobrevive a qualquer intervalo de health check previsto (§39.2). */
    private const int TTL_SECONDS = 600;

    public function __construct(private RedisFactory $redis)
    {
    }

    /** Renova o heartbeat do papel com o instante atual. */
    public function touch(string $role): void
    {
        $this->redis->connection()->command('setex', [
            self::PREFIX.$role,
            self::TTL_SECONDS,
            (string) time(),
        ]);
    }

    /**
     * Idade do heartbeat em segundos, ou `null` quando nunca foi registrado
     * (processo ainda subindo) ou quando a chave expirou (processo morto).
     */
    public function ageInSeconds(string $role): ?int
    {
        $value = $this->redis->connection()->command('get', [self::PREFIX.$role]);

        if ($value === null || $value === false || $value === '') {
            return null;
        }

        return max(0, time() - (int) $value);
    }
}
