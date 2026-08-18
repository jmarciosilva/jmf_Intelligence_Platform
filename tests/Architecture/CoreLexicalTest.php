<?php

namespace Tests\Architecture;

/**
 * Test that Core module does not contain forbidden vertical terms.
 * Source: docs/glossary/forbidden-core-terms.txt
 */
class CoreLexicalTest extends ArchitectureTestCase
{
    private array $forbiddenTerms = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Load forbidden terms from canonical source
        $termsFile = $this->basePath('docs/glossary/forbidden-core-terms.txt');
        if (file_exists($termsFile)) {
            $this->forbiddenTerms = array_filter(
                array_map('trim', file($termsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            );
        }
    }

    public function test_core_module_does_not_contain_forbidden_terms(): void
    {
        $coreModulePath = $this->basePath('modules/Core');
        $this->assertDirectoryExists($coreModulePath);

        $phpFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($coreModulePath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $violations = [];

        foreach ($phpFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $filePath = $file->getRealPath();
            $contents = file_get_contents($filePath);

            foreach ($this->forbiddenTerms as $term) {
                // Case-insensitive search for forbidden terms in class names, table names, constants
                if (preg_match('/\b'.preg_quote($term, '/').'\b/i', $contents)) {
                    $violations[] = "File {$filePath} contains forbidden term: {$term}";
                }
            }
        }

        $this->assertEmpty($violations, implode("\n", $violations));
    }

    public function test_forbidden_terms_list_is_loaded(): void
    {
        $this->assertNotEmpty($this->forbiddenTerms, 'Forbidden terms list should be loaded');
        $this->assertGreaterThan(30, count($this->forbiddenTerms), 'Should have multiple forbidden terms');
    }
}
