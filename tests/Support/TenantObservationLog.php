<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Registro do tenant que cada job encontrou ao ENTRAR no `handle()`.
 *
 * É o instrumento dos testes de vazamento: o que interessa não é o tenant que
 * o job estabelece, e sim o que ele já encontrava estabelecido antes de tocar
 * em qualquer coisa. Qualquer valor diferente de `null` aí é herança do job
 * anterior no mesmo processo.
 */
final class TenantObservationLog
{
    /** @var array<string, int|null> */
    private static array $observations = [];

    public static function record(string $label, ?int $tenantId): void
    {
        self::$observations[$label] = $tenantId;
    }

    public static function observed(string $label): ?int
    {
        return self::$observations[$label] ?? null;
    }

    public static function has(string $label): bool
    {
        return array_key_exists($label, self::$observations);
    }

    /** @return array<string, int|null> */
    public static function all(): array
    {
        return self::$observations;
    }

    public static function reset(): void
    {
        self::$observations = [];
    }
}
