<?php

namespace Tests\Architecture;

/**
 * Test that Domain layers don't import Laravel framework or Eloquent.
 * Prohibited imports (§9, prohibition #6):
 * - Eloquent
 * - Facade
 * - Request
 * - Job
 * - Cache
 */
class DomainPurityTest extends ArchitectureTestCase
{
    private array $forbiddenNamespaces = [
        'Illuminate\\Database\\Eloquent',
        'Illuminate\\Support\\Facades',
        'Illuminate\\Http\\Request',
        'Illuminate\\Bus\\Queueable',
        'Illuminate\\Support\\Facades\\Cache',
        'Illuminate\\Queue\\SerializesModels',
    ];

    public function test_core_domain_does_not_import_framework(): void
    {
        $this->assertDomainPurity($this->basePath('modules/Core/Tenancy/Domain'));
    }

    public function test_intelligence_domains_do_not_import_framework(): void
    {
        $intelligencePath = $this->basePath('modules/Intelligence');

        foreach (['Customer', 'Product', 'Market', 'Opportunity'] as $domain) {
            $domainPath = "{$intelligencePath}/{$domain}/Domain";
            $this->assertDomainPurity($domainPath);
        }
    }

    public function test_measurement_domain_does_not_import_framework(): void
    {
        $this->assertDomainPurity($this->basePath('modules/Measurement/Domain'));
    }

    public function test_vertical_domains_do_not_import_framework(): void
    {
        $verticalsPath = $this->basePath('modules/Verticals');

        foreach (['Retail', 'Insurance', 'Crm', 'Marketplace', 'Beauty', 'Affiliate'] as $vertical) {
            $this->assertDomainPurity("{$verticalsPath}/{$vertical}/Domain");
        }
    }

    private function assertDomainPurity(string $domainPath): void
    {
        // Antes isto era markTestSkipped: um Domain ausente fazia o teste passar
        // como "pulado" em vez de acusar a estrutura faltando (F1.3.1).
        $this->assertDirectoryExists(
            $domainPath,
            "todo modulo precisa ter a camada Domain (ARCHITECTURE.md §5.4): {$domainPath}"
        );

        $phpFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($domainPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $violations = [];

        foreach ($phpFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $filePath = $file->getRealPath();
            $contents = file_get_contents($filePath);

            foreach ($this->forbiddenNamespaces as $namespace) {
                if (strpos($contents, 'use '.$namespace) !== false ||
                    strpos($contents, 'extends '.$namespace) !== false ||
                    strpos($contents, 'implements '.$namespace) !== false) {
                    $violations[] = "File {$filePath} imports or extends {$namespace}";
                }
            }
        }

        $this->assertEmpty($violations, implode("\n", $violations));
    }
}
