<?php

namespace Jmf\Core\Tenancy\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Jmf\Core\Tenancy\Application\Actions\CreateTenantAction;

class CreateTenantCommand extends Command
{
    protected $signature = 'jmf:tenant:create
        {slug : Unique tenant slug (used in URLs)}
        {name : Display name for the tenant}
        {--settings= : JSON settings override (optional)}';

    protected $description = 'Create a new tenant';

    public function handle(CreateTenantAction $action): int
    {
        $slug = $this->argument('slug');
        $name = $this->argument('name');
        $settingsJson = $this->option('settings');
        $settings = $settingsJson ? json_decode($settingsJson, true) : [];

        if ($settingsJson && ! is_array($settings)) {
            $this->error('Invalid JSON in --settings');

            return self::FAILURE;
        }

        try {
            $tenant = $action->execute($slug, $name, $settings);

            $this->info("Tenant created: {$tenant->name} (slug: {$tenant->slug}, id: {$tenant->id}, uuid: {$tenant->uuid})");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Error creating tenant: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
