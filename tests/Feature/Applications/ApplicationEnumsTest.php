<?php

declare(strict_types=1);

namespace Tests\Feature\Applications;

use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationEnvironment;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationStatus;
use Jmf\Core\Tenancy\Infrastructure\Enums\ApplicationType;
use Tests\TestCase;

/**
 * Os três enums de `Application` (`SYSTEM_DESIGN §7.1`).
 *
 * Cada teste verifica os dois lados: **todos os valores normativos existem** e
 * **nenhum valor extra existe**. Só a primeira metade permitiria acrescentar
 * `inactive`, `staging` ou `web` sem que nada acusasse — e é justamente por
 * inventar valor que um enum de domínio apodrece.
 */
class ApplicationEnumsTest extends TestCase
{
    public function test_application_type_has_exactly_the_specified_values(): void
    {
        $this->assertSame(
            ['pdv', 'crm', 'marketplace', 'insurance', 'beauty', 'affiliate', 'custom'],
            array_column(ApplicationType::cases(), 'value')
        );
    }

    public function test_application_environment_has_exactly_the_specified_values(): void
    {
        // D-20: sandbox é flag na application, não tenant separado.
        $this->assertSame(
            ['production', 'sandbox'],
            array_column(ApplicationEnvironment::cases(), 'value')
        );
    }

    public function test_application_status_has_exactly_the_specified_values(): void
    {
        // Nem `inactive`, nem `archived`, nem `suspended`, nem `draft`.
        $this->assertSame(
            ['active', 'paused'],
            array_column(ApplicationStatus::cases(), 'value')
        );
    }

    public function test_status_helpers_answer_for_every_case(): void
    {
        $this->assertTrue(ApplicationStatus::Active->isActive());
        $this->assertFalse(ApplicationStatus::Active->isPaused());

        $this->assertTrue(ApplicationStatus::Paused->isPaused());
        $this->assertFalse(ApplicationStatus::Paused->isActive());
    }

    public function test_environment_helpers_answer_for_every_case(): void
    {
        $this->assertTrue(ApplicationEnvironment::Production->isProduction());
        $this->assertFalse(ApplicationEnvironment::Production->isSandbox());

        $this->assertTrue(ApplicationEnvironment::Sandbox->isSandbox());
        $this->assertFalse(ApplicationEnvironment::Sandbox->isProduction());
    }

    public function test_an_unspecified_value_does_not_resolve(): void
    {
        $this->assertNull(ApplicationType::tryFrom('web'));
        $this->assertNull(ApplicationType::tryFrom('mobile'));
        $this->assertNull(ApplicationEnvironment::tryFrom('staging'));
        $this->assertNull(ApplicationEnvironment::tryFrom('development'));
        $this->assertNull(ApplicationStatus::tryFrom('inactive'));
        $this->assertNull(ApplicationStatus::tryFrom('archived'));
    }

    public function test_every_value_round_trips_from_its_string(): void
    {
        foreach (ApplicationType::cases() as $case) {
            $this->assertSame($case, ApplicationType::from($case->value));
        }

        foreach (ApplicationEnvironment::cases() as $case) {
            $this->assertSame($case, ApplicationEnvironment::from($case->value));
        }

        foreach (ApplicationStatus::cases() as $case) {
            $this->assertSame($case, ApplicationStatus::from($case->value));
        }
    }
}
