<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Infrastructure\Enums;

/**
 * Ambiente da application (`SYSTEM_DESIGN §7.1`).
 *
 * Conjunto fechado de dois valores. **D-20** decidiu que sandbox é uma FLAG na
 * application, não um tenant separado — e é por isso que o isolamento entre
 * ambientes é responsabilidade de quem consulta: `§7.1` determina que toda query
 * de entidade canônica filtre por `application_id`, e que nenhuma agregação de
 * inteligência misture `environment` diferente (verificado em F2.5).
 */
enum ApplicationEnvironment: string
{
    case Production = 'production';
    case Sandbox = 'sandbox';

    public function isProduction(): bool
    {
        return $this === self::Production;
    }

    public function isSandbox(): bool
    {
        return $this === self::Sandbox;
    }
}
