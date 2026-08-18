<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Base test case for architecture tests that don't need Laravel container.
 */
abstract class ArchitectureTestCase extends TestCase
{
    protected function basePath(string $path = ''): string
    {
        $root = dirname(__DIR__, 2);

        return $path ? "{$root}/{$path}" : $root;
    }
}
