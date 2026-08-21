<?php

namespace Jmf\Core\Tenancy\Application\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Jmf\Core\Tenancy\Domain\Events\TenantCreated;
use Jmf\Core\Tenancy\Infrastructure\Enums\TenantStatus;
use Jmf\Core\Tenancy\Infrastructure\Models\Tenant;

class CreateTenantAction
{
    /** @param array<string, mixed> $settings */
    public function execute(string $slug, string $name, array $settings = []): Tenant
    {
        $existing = Tenant::where('slug', $slug)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($slug, $name, $settings) {
            $uuid = Str::uuid();
            // `identity_salt` não aparece aqui de propósito: é material
            // criptográfico, não campo de entrada. O model o gera no `creating`,
            // fora do mass assignment, para que nenhum caminho de criação possa
            // produzir um tenant sem sal nem aceitar um sal vindo de fora.
            $tenant = Tenant::create([
                'uuid' => $uuid,
                'slug' => $slug,
                'name' => $name,
                'status' => TenantStatus::Active,
                'settings' => array_merge($this->defaultSettings(), $settings),
                'event_retention_days' => 180,
            ]);

            event(new TenantCreated(
                tenantId: $tenant->id,
                uuid: (string) $uuid,
                slug: $slug,
                name: $name,
            ));

            return $tenant;
        });
    }

    /** @return array<string, mixed> */
    private function defaultSettings(): array
    {
        return [
            'timezone' => 'America/Sao_Paulo',
            'currency' => 'BRL',
            'locale' => 'pt-BR',
            'attribution' => [
                'conversion_window_days' => 30,
                'click_window_days' => 7,
            ],
            'identity' => [
                'resolution_key' => 'email',
            ],
            'late_event_window_days' => 30,
            'score' => [
                'freshness_hours' => 24,
            ],
            'opportunity' => [
                'max_open_per_subject' => 3,
                'max_open_per_tenant' => 10000,
            ],
            'curation' => [
                'auto_publish_value_ceiling' => 500.0,
                'auto_publish_confidence_floor' => 0.7,
            ],
        ];
    }
}
