<?php

namespace Tests\Architecture;

/**
 * Test that module directory structure matches ARCHITECTURE.md §35.
 */
class ModuleStructureTest extends ArchitectureTestCase
{
    private string $modulesPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->modulesPath = $this->basePath('modules');
    }

    public function test_core_module_exists_with_required_directories(): void
    {
        $coreModulePath = $this->modulesPath.'/Core';
        $this->assertDirectoryExists($coreModulePath, 'Core module should exist');

        $requiredDirs = ['Contracts', 'Domain', 'Application', 'Infrastructure'];
        foreach ($requiredDirs as $dir) {
            $this->assertDirectoryExists(
                "{$coreModulePath}/{$dir}",
                "Core module should have {$dir} directory"
            );
        }

        $this->assertFileExists(
            "{$coreModulePath}/CoreServiceProvider.php",
            'Core module should have CoreServiceProvider'
        );
    }

    public function test_intelligence_modules_exist(): void
    {
        $intelligencePath = $this->modulesPath.'/Intelligence';
        $this->assertDirectoryExists($intelligencePath, 'Intelligence modules should exist');

        $domains = ['Customer', 'Product', 'Market', 'Opportunity'];
        foreach ($domains as $domain) {
            $domainPath = "{$intelligencePath}/{$domain}";
            $this->assertDirectoryExists($domainPath, "{$domain} Intelligence module should exist");
            $this->assertFileExists(
                "{$domainPath}/{$domain}IntelligenceServiceProvider.php",
                "{$domain} module should have ServiceProvider"
            );
        }
    }

    public function test_measurement_module_exists(): void
    {
        $measurementPath = $this->modulesPath.'/Measurement';
        $this->assertDirectoryExists($measurementPath, 'Measurement module should exist');
        $this->assertFileExists(
            "{$measurementPath}/MeasurementServiceProvider.php",
            'Measurement module should have ServiceProvider'
        );
    }

    public function test_integration_module_exists(): void
    {
        $integrationPath = $this->modulesPath.'/Integration';
        $this->assertDirectoryExists($integrationPath, 'Integration module should exist');
        $this->assertFileExists(
            "{$integrationPath}/IntegrationServiceProvider.php",
            'Integration module should have ServiceProvider'
        );
    }

    public function test_verticals_modules_exist(): void
    {
        $verticalsPath = $this->modulesPath.'/Verticals';
        $this->assertDirectoryExists($verticalsPath, 'Verticals directory should exist');

        $verticals = ['Retail', 'Insurance', 'Crm', 'Marketplace', 'Beauty', 'Affiliate'];
        foreach ($verticals as $vertical) {
            $verticalPath = "{$verticalsPath}/{$vertical}";
            $this->assertDirectoryExists($verticalPath, "{$vertical} vertical module should exist");
            $this->assertFileExists(
                "{$verticalPath}/{$vertical}ServiceProvider.php",
                "{$vertical} module should have ServiceProvider"
            );
        }
    }

    public function test_module_anatomy_is_standard(): void
    {
        $anatomyDirs = ['Contracts', 'Domain', 'Application', 'Infrastructure', 'Http', 'Tests'];

        $intelligencePath = $this->modulesPath.'/Intelligence/Customer';
        foreach ($anatomyDirs as $dir) {
            $this->assertDirectoryExists(
                "{$intelligencePath}/{$dir}",
                "Customer Intelligence should have {$dir} directory"
            );
        }
    }

    public function test_autoload_configuration_includes_modules(): void
    {
        $composerJsonPath = $this->basePath('composer.json');
        $this->assertFileExists($composerJsonPath);

        $composerJson = json_decode(file_get_contents($composerJsonPath), true);
        $autoload = $composerJson['autoload']['psr-4'] ?? [];

        $expectedNamespaces = [
            'Jmf\\Core\\' => 'modules/Core/',
            'Jmf\\Intelligence\\' => 'modules/Intelligence/',
            'Jmf\\Measurement\\' => 'modules/Measurement/',
            'Jmf\\Integration\\' => 'modules/Integration/',
            'Jmf\\Verticals\\' => 'modules/Verticals/',
        ];

        foreach ($expectedNamespaces as $namespace => $path) {
            $this->assertArrayHasKey($namespace, $autoload, "Autoload should include {$namespace}");
            $this->assertEquals($path, $autoload[$namespace], "{$namespace} should map to {$path}");
        }
    }
}
