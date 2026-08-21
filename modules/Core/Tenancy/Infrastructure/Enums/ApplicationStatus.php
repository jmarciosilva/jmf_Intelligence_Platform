<?php

declare(strict_types=1);

namespace Jmf\Core\Tenancy\Infrastructure\Enums;

/**
 * Estado da application (`SYSTEM_DESIGN §7.1`).
 *
 * Dois valores, e apenas dois: `active` e `paused`. Não existe `inactive`,
 * `archived`, `suspended` nem `draft` — o Tenant tem os seus, a Application tem
 * estes.
 *
 * `paused` bloqueia ingestão com `403 application_paused`; o *enforcement* é de
 * **F2.1**, e o ROADMAP delega a verificação àquela subfase. Aqui existe apenas
 * a representação do estado.
 *
 * **G2** permanece ratificada: a transição `paused → active` NÃO é especificada
 * em fonte alguma e não é implementada. Este enum não expõe máquina de estados.
 */
enum ApplicationStatus: string
{
    case Active = 'active';
    case Paused = 'paused';

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function isPaused(): bool
    {
        return $this === self::Paused;
    }
}
