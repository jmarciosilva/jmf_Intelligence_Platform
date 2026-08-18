<?php

declare(strict_types=1);

use App\Services\HealthCheckService;
use Psr\Log\LoggerInterface;

/**
 * HealthCheckService com dependências MOCKADAS (ROADMAP F1.1, testes unitários).
 * Nenhum MySQL e nenhum Redis real é tocado aqui.
 */

it('reporta ok quando MySQL e Redis estão saudáveis', function () {
    $report = fakeHealthCheckService(mysqlUp: true, redisUp: true)->ready();

    expect($report['status'])->toBe(HealthCheckService::OK)
        ->and($report['components']['mysql'])->toBe(HealthCheckService::OK)
        ->and($report['components']['redis'])->toBe(HealthCheckService::OK);
});

it('reporta falha e nomeia o componente quando o MySQL está indisponível', function () {
    $report = fakeHealthCheckService(mysqlUp: false, redisUp: true)->ready();

    expect($report['status'])->toBe(HealthCheckService::FAIL)
        ->and($report['components']['mysql'])->toBe(HealthCheckService::FAIL)
        ->and($report['components']['redis'])->toBe(HealthCheckService::OK);
});

it('reporta falha e nomeia o componente quando o Redis está indisponível', function () {
    $report = fakeHealthCheckService(mysqlUp: true, redisUp: false)->ready();

    expect($report['status'])->toBe(HealthCheckService::FAIL)
        ->and($report['components']['mysql'])->toBe(HealthCheckService::OK)
        ->and($report['components']['redis'])->toBe(HealthCheckService::FAIL);
});

it('reporta falha quando as duas dependências estão indisponíveis', function () {
    $report = fakeHealthCheckService(mysqlUp: false, redisUp: false)->ready();

    expect($report['status'])->toBe(HealthCheckService::FAIL)
        ->and($report['components'])->toBe([
            'mysql' => HealthCheckService::FAIL,
            'redis' => HealthCheckService::FAIL,
        ]);
});

it('registra a falha em log em vez de engolir a exceção', function () {
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldReceive('error')
        ->once()
        ->with('health.dependency_unavailable', Mockery::on(
            fn (array $context) => $context['component'] === 'mysql'
        ));

    fakeHealthCheckService(mysqlUp: false, redisUp: true, logger: $logger)->ready();
});

it('não toca em dependência externa no liveness', function () {
    // Ambas as dependências fora: liveness continua verdadeiro, porque matar um
    // container por oscilação de banco é o oposto do que liveness deve fazer.
    expect(fakeHealthCheckService(mysqlUp: false, redisUp: false)->live())->toBeTrue();
});
