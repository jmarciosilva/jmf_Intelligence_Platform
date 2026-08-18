<?php

declare(strict_types=1);

use App\Services\HealthCheckService;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Redis\Connections\Connection as RedisConnection;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuração do Pest
|--------------------------------------------------------------------------
| Pest com PHPUnit por baixo (SYSTEM_DESIGN §2.3). Testes de arquitetura usam
| Deptrac e pertencem a F1.2 — não são configurados aqui.
*/

pest()->extend(TestCase::class)->in('Feature');

/**
 * Monta o HealthCheckService REAL com dependências falsas.
 *
 * A classe é `final readonly` de propósito, e o teste não é motivo para abrir
 * um invariante de projeto: em vez de mockar o serviço, mocka-se o que ele
 * consome — o que tem o efeito colateral bom de exercitar o código real.
 */
function fakeHealthCheckService(
    bool $mysqlUp,
    bool $redisUp,
    ?LoggerInterface $logger = null,
): HealthCheckService {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('select')->with('SELECT 1')->andReturnUsing(
        fn () => $mysqlUp ? [1] : throw new RuntimeException('mysql indisponivel')
    );

    $database = Mockery::mock(DatabaseManager::class);
    $database->shouldReceive('connection')->andReturn($connection);

    $redisConnection = Mockery::mock(RedisConnection::class);
    $redisConnection->shouldReceive('command')->with('ping', [])->andReturnUsing(
        fn () => $redisUp ? true : throw new RuntimeException('redis indisponivel')
    );

    $redis = Mockery::mock(RedisFactory::class);
    $redis->shouldReceive('connection')->andReturn($redisConnection);

    return new HealthCheckService(
        $database,
        $redis,
        $logger ?? Mockery::spy(LoggerInterface::class),
    );
}
