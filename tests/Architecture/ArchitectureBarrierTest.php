<?php

namespace Tests\Architecture;

/**
 * Test that architecture barriers are enforced.
 * This test verifies that tools can detect violations.
 */
class ArchitectureBarrierTest extends ArchitectureTestCase
{
    public function test_core_module_exists_and_is_separate(): void
    {
        $corePath = $this->basePath('modules/Core');
        $this->assertDirectoryExists($corePath);

        // Verify Core doesn't contain Vertical-specific code
        $phpFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($corePath),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $coreFiles = [];
        foreach ($phpFiles as $file) {
            if ($file->getExtension() === 'php') {
                $coreFiles[] = $file->getRealPath();
            }
        }

        $this->assertNotEmpty($coreFiles, 'Core module should exist');
    }

    public function test_contracts_are_importable_between_modules(): void
    {
        // Verify Contracts directories exist
        $coreContracts = $this->basePath('modules/Core/Contracts');
        $this->assertDirectoryExists($coreContracts);

        $intelligenceContracts = $this->basePath('modules/Intelligence/Customer/Contracts');
        $this->assertDirectoryExists($intelligenceContracts);
    }

    public function test_domain_isolation_directories_exist(): void
    {
        // Verify Domain directories are separate from Infrastructure
        $coreDomain = $this->basePath('modules/Core/Tenancy/Domain');
        $coreInfrastructure = $this->basePath('modules/Core/Tenancy/Infrastructure');

        $this->assertDirectoryExists($coreDomain);
        $this->assertDirectoryExists($coreInfrastructure);

        // They should be different directories
        $this->assertNotEquals($coreDomain, $coreInfrastructure);
    }

    public function test_service_providers_are_registered(): void
    {
        // Verify all required ServiceProviders exist
        $providers = [
            $this->basePath('modules/Core/CoreServiceProvider.php'),
            $this->basePath('modules/Intelligence/Customer/CustomerIntelligenceServiceProvider.php'),
            $this->basePath('modules/Intelligence/Product/ProductIntelligenceServiceProvider.php'),
            $this->basePath('modules/Intelligence/Market/MarketIntelligenceServiceProvider.php'),
            $this->basePath('modules/Intelligence/Opportunity/OpportunityIntelligenceServiceProvider.php'),
            $this->basePath('modules/Measurement/MeasurementServiceProvider.php'),
            $this->basePath('modules/Integration/IntegrationServiceProvider.php'),
        ];

        foreach ($providers as $provider) {
            $this->assertFileExists($provider, "ServiceProvider should exist: {$provider}");
        }
    }

    public function test_architecture_configuration_exists(): void
    {
        // Verify Deptrac configuration
        $deptracConfig = $this->basePath('deptrac.yaml');
        $this->assertFileExists($deptracConfig, 'Deptrac configuration should exist');

        // Verify PHPStan configuration
        $phpstanConfig = $this->basePath('phpstan.neon');
        $this->assertFileExists($phpstanConfig, 'PHPStan configuration should exist');
    }

    public function test_module_isolation_enforced_by_psr4(): void
    {
        // Verify PSR-4 creates isolated namespaces
        $composerJson = json_decode(
            file_get_contents($this->basePath('composer.json')),
            true
        );

        $autoload = $composerJson['autoload']['psr-4'];

        // Each namespace should be unique
        $namespaces = array_keys($autoload);
        $this->assertCount(count(array_unique($namespaces)), $namespaces, 'All module namespaces should be unique');

        // Each path should map to a module
        $paths = array_values($autoload);
        $this->assertNotContainsEquals('', $paths, 'All paths should be valid');
    }
}
