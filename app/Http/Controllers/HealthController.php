<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Health checks públicos (ROADMAP F1.1; docs/openapi/v1.yaml).
 *
 * Ambos são públicos e NÃO devolvem dado sensível: sem versão, sem hostname,
 * sem detalhe explorável (SYSTEM_DESIGN §33.4).
 */
final class HealthController extends Controller
{
    public function __construct(private readonly HealthCheckService $health)
    {
    }

    /**
     * GET /health/live — processo respondendo. Consumido pelo healthcheck do Docker.
     *
     * Liveness, não diagnóstico: não toca em MySQL nem em Redis.
     */
    public function live(): JsonResponse
    {
        return response()->json([
            'status' => $this->health->live() ? HealthCheckService::OK : HealthCheckService::FAIL,
        ]);
    }

    /**
     * GET /health/ready — MySQL e Redis. Decide se a aplicação aceita tráfego.
     *
     * 200 com tudo no ar; 503 com o componente degradado nomeado.
     */
    public function ready(): JsonResponse
    {
        $report = $this->health->ready();

        $httpStatus = $report['status'] === HealthCheckService::OK
            ? Response::HTTP_OK
            : Response::HTTP_SERVICE_UNAVAILABLE;

        return response()->json($report, $httpStatus);
    }
}
