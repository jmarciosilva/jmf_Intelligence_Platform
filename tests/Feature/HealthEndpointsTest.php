<?php

declare(strict_types=1);

use App\Services\HealthCheckService;

/**
 * GET /health/live e GET /health/ready (ROADMAP F1.1, testes feature).
 * O contrato é o de docs/openapi/v1.yaml: ambos públicos, sem dado sensível.
 */

it('responde 200 em /health/live', function () {
    $this->getJson('/health/live')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('responde 200 em /health/ready com as dependências disponíveis', function () {
    $this->instance(HealthCheckService::class, fakeHealthCheckService(
        mysqlUp: true,
        redisUp: true,
    ));

    $this->getJson('/health/ready')
        ->assertOk()
        ->assertExactJson([
            'status' => 'ok',
            'components' => ['mysql' => 'ok', 'redis' => 'ok'],
        ]);
});

it('responde 503 em /health/ready com o MySQL parado', function () {
    $this->instance(HealthCheckService::class, fakeHealthCheckService(
        mysqlUp: false,
        redisUp: true,
    ));

    $this->getJson('/health/ready')
        ->assertStatus(503)
        ->assertJsonPath('status', 'fail')
        ->assertJsonPath('components.mysql', 'fail');
});

it('responde 503 em /health/ready com o Redis parado', function () {
    $this->instance(HealthCheckService::class, fakeHealthCheckService(
        mysqlUp: true,
        redisUp: false,
    ));

    $this->getJson('/health/ready')->assertStatus(503);
});

it('não expõe dado sensível na resposta dos health checks', function () {
    $body = $this->getJson('/health/ready')->getContent();

    // Sem versão, sem hostname, sem detalhe explorável (SYSTEM_DESIGN §33.4).
    expect($body)->not->toContain('mysql:3306')
        ->and($body)->not->toContain('redis:6379')
        ->and($body)->not->toContain('APP_KEY')
        ->and($body)->not->toContain('password');
});

it('não expõe /health/deep, que é F1.9', function () {
    $this->getJson('/health/deep')->assertNotFound();
});

it('não expõe o /up do esqueleto, fora do contrato OpenAPI', function () {
    $this->get('/up')->assertNotFound();
});
