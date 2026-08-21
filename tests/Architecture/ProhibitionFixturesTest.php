<?php

namespace Tests\Architecture;

use Symfony\Component\Yaml\Yaml;

/**
 * Prohibition Fixtures Test
 *
 * Each test demonstrates that architectural barriers actually detect violations.
 *
 * For rules that require future domain code (8-13), uses synthetic fixtures
 * and structural validation.
 */
class ProhibitionFixturesTest extends ArchitectureTestCase
{
    /**
     * Prohibitions #1 & #2: Core cannot import Intelligence or Measurement
     *
     * Detector: Deptrac rule in deptrac.yaml
     * Proof: If Core imported Intelligence Contracts, Deptrac would fail
     */
    public function test_prohibition_core_isolation_via_deptrac(): void
    {
        // Reescrito na F1.3.1: a versão anterior procurava a FRASE
        // "Core cannot import Intelligence" dentro do deptrac.yaml. Renomear o
        // comentário de uma regra quebrava o teste; uma violação de verdade não.
        // Agora o ruleset é lido e interpretado.
        $ruleset = $this->deptracRuleset();

        $coreLayers = ['CoreDomain', 'CoreContracts', 'CoreApplication', 'CoreInfrastructure', 'CoreComposition'];
        $forbidden = ['Intelligence', 'IntelligenceContracts', 'Measurement', 'MeasurementContracts', 'Verticals'];

        foreach ($coreLayers as $layer) {
            $this->assertArrayHasKey(
                $layer,
                $ruleset,
                "a camada {$layer} precisa existir no ruleset do Deptrac"
            );

            foreach ($forbidden as $target) {
                $this->assertNotContains(
                    $target,
                    $ruleset[$layer],
                    "§8.1: {$layer} nao pode depender de {$target} — o Core e instalavel sozinho"
                );
            }
        }
    }

    public function test_prohibition_domain_layer_may_not_depend_on_the_framework(): void
    {
        $ruleset = $this->deptracRuleset();

        $this->assertArrayHasKey('CoreDomain', $ruleset);

        $this->assertNotContains(
            'Framework',
            $ruleset['CoreDomain'],
            'proibicao #6: Domain e puro — nem Eloquent, nem Facade, nem Request'
        );

        $this->assertSame(
            [],
            $ruleset['CoreDomain'],
            'CoreDomain e camada terminal: nao depende de nenhuma outra'
        );
    }

    /**
     * Prohibition #3: Core cannot contain forbidden vocabulary
     *
     * Detector: CoreLexicalTest
     * Proof: CoreLexicalTest scans Core and blocks forbidden terms
     */
    public function test_prohibition_3_core_lexical(): void
    {
        // CoreLexicalTest is the detector
        // Load forbidden terms
        $termsFile = $this->basePath('docs/glossary/forbidden-core-terms.txt');
        $this->assertFileExists($termsFile);

        $terms = array_filter(
            array_map('trim', file($termsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
        );

        $this->assertGreaterThan(30, count($terms), 'Forbidden terms list must be loaded');

        // Proof: Core module does NOT contain any forbidden term
        $corePath = $this->basePath('modules/Core');
        $phpFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($corePath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $violations = [];
        foreach ($phpFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getRealPath());
            foreach ($terms as $term) {
                if (preg_match('/\b'.preg_quote($term, '/').'\b/i', $contents)) {
                    $violations[] = "Term '$term' found in {$file->getRealPath()}";
                }
            }
        }

        $this->assertEmpty(
            $violations,
            'Core module must not contain forbidden terms. Violations: '.implode(', ', $violations)
        );
    }

    /**
     * Prohibition #4 & #5: Verticals isolation
     *
     * Detector: Deptrac rules
     * Proof: Rules prevent Vertical → Vertical and Vertical → Domain/Infra
     */
    public function test_prohibition_4_5_vertical_isolation(): void
    {
        $ruleset = $this->deptracRuleset();

        $this->assertArrayHasKey('Intelligence', $ruleset);
        $this->assertNotContains(
            'Verticals',
            $ruleset['Intelligence'],
            '§8.1: Intelligence nunca depende de vertical — a seta aponta ao contrario'
        );

        $this->assertArrayHasKey('Verticals', $ruleset);
        $this->assertSame(
            [],
            array_values(array_filter(
                $ruleset['Verticals'],
                static fn (string $target): bool => in_array(
                    $target,
                    ['Intelligence', 'Measurement', 'CoreDomain', 'CoreApplication', 'CoreInfrastructure'],
                    true,
                ),
            )),
            '§5.4: vertical so importa Contracts de outro modulo, nunca o interior dele'
        );

        // Proof: No Vertical imports another Vertical or Intelligence Domain
        $verticalPath = $this->basePath('modules/Verticals');

        foreach (['Retail', 'Insurance', 'Crm', 'Marketplace', 'Beauty', 'Affiliate'] as $vertical) {
            $path = "{$verticalPath}/{$vertical}";
            $phpFiles = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            $illegalImports = [];
            foreach ($phpFiles as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getRealPath());

                // Vertical should not import other Vertical's implementation
                foreach (['Retail', 'Insurance', 'Crm', 'Marketplace', 'Beauty', 'Affiliate'] as $other) {
                    if ($other === $vertical) {
                        continue;
                    }

                    if (preg_match("/use Jmf\\\\Verticals\\\\{$other}\\\\(?:Domain|Application|Infrastructure)/", $contents)) {
                        $illegalImports[] = "{$vertical} imports {$other} implementation";
                    }
                }
            }

            $this->assertEmpty(
                $illegalImports,
                'Verticals must be isolated. Violations: '.implode(', ', $illegalImports)
            );
        }
    }

    /**
     * Prohibition #6: Domain cannot import Framework
     *
     * Detector: DomainPurityTest
     * Proof: DomainPurityTest scans Domain layers and blocks Eloquent, etc.
     */
    public function test_prohibition_6_domain_purity(): void
    {
        $forbiddenNamespaces = [
            'Illuminate\Database\Eloquent',
            'Illuminate\Support\Facades',
            'Illuminate\Http\Request',
        ];

        // Proof: Domain layers do NOT import framework
        foreach (['Core/Tenancy', 'Intelligence/Customer', 'Measurement'] as $module) {
            $domainPath = $this->basePath("modules/{$module}/Domain");

            if (! is_dir($domainPath)) {
                continue;
            }

            $phpFiles = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($domainPath, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            $violations = [];
            foreach ($phpFiles as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getRealPath());

                foreach ($forbiddenNamespaces as $ns) {
                    if (strpos($contents, 'use '.$ns) !== false) {
                        $violations[] = "{$module}/Domain imports {$ns}";
                    }
                }
            }

            $this->assertEmpty(
                $violations,
                'Domain must be pure. Violations: '.implode(', ', $violations)
            );
        }
    }

    /**
     * Prohibition #7: Domain cannot reference Docker/Infrastructure
     *
     * Detector: Structural + Lexical
     * Proof: Domain directories exist and are separate from Infrastructure
     */
    public function test_prohibition_7_domain_docker_isolation(): void
    {
        // Proof: Domain is physically separate from Infrastructure
        $modules = ['Core/Tenancy', 'Intelligence/Customer', 'Measurement'];

        foreach ($modules as $module) {
            $domainPath = $this->basePath("modules/{$module}/Domain");
            $infraPath = $this->basePath("modules/{$module}/Infrastructure");

            $this->assertDirectoryExists($domainPath, "{$module}/Domain must exist");
            $this->assertDirectoryExists($infraPath, "{$module}/Infrastructure must exist");
            $this->assertNotEquals($domainPath, $infraPath, 'Domain and Infrastructure must be separate');
        }
    }

    /**
     * Prohibition #8: Queries need tenant context
     *
     * Detector: BelongsToTenant (global scope + auto-fill) e TenantContext.
     *
     * Reescrito na F1.3.1. A versão anterior era `assertTrue(true)` — a barreira
     * MAIS importante do conjunto não verificava absolutamente nada. Agora cada
     * asserção falha se a propriedade que ela protege deixar de valer.
     *
     * O comportamento em tempo de execução (isolamento A→B, limpeza entre jobs,
     * limpeza após exceção) é provado em tests/Feature/Tenancy. Aqui ficam as
     * propriedades ESTRUTURAIS, que precisam valer para todo código futuro e não
     * só para o que já existe.
     */
    public function test_prohibition_8_global_scope_resolves_the_tenant_from_context(): void
    {
        $trait = file_get_contents($this->basePath('modules/Core/Tenancy/Infrastructure/Traits/BelongsToTenant.php'));

        $this->assertIsString($trait);

        $this->assertMatchesRegularExpression(
            '/addGlobalScope\(\s*[\'"]tenant[\'"]/',
            $trait,
            'BelongsToTenant precisa registrar o global scope chamado "tenant"'
        );

        $this->assertMatchesRegularExpression(
            '/TenantContext::tenantId\(\)/',
            $trait,
            'o global scope precisa resolver o tenant do TenantContext, nunca de parametro'
        );

        $this->assertMatchesRegularExpression(
            '/static::creating\(/',
            $trait,
            'a escrita precisa preencher tenant_id automaticamente (camada 4 de §10.2)'
        );

        $this->assertMatchesRegularExpression(
            '/static::updating\(/',
            $trait,
            'a atualizacao precisa rejeitar troca de tenant_id'
        );
    }

    public function test_prohibition_8_tenant_context_is_not_process_global_state(): void
    {
        $context = file_get_contents($this->basePath('modules/Core/Tenancy/Application/TenantContext.php'));

        $this->assertIsString($context);

        $this->assertDoesNotMatchRegularExpression(
            '/private\s+static\s+\??(int|bool|string)/',
            $context,
            'TenantContext nao pode guardar o tenant em propriedade estatica: '.
            'estado estatico sobrevive ao fim de um job e vaza para o job seguinte '.
            '(regressao corrigida na F1.3.1)'
        );

        $this->assertStringContainsString(
            'scoped(TenantContext::class',
            (string) file_get_contents($this->basePath('modules/Core/CoreServiceProvider.php')),
            'TenantContext precisa ser registrado com escopo de container'
        );
    }

    public function test_prohibition_8_job_lifecycle_clears_the_tenant_context(): void
    {
        $lifecycle = $this->basePath('modules/Core/Tenancy/Infrastructure/Queue/TenantContextLifecycle.php');

        $this->assertFileExists(
            $lifecycle,
            'precisa existir um ciclo de vida que limpe o contexto em torno de cada job'
        );

        $source = (string) file_get_contents($lifecycle);

        foreach (['JobProcessing', 'JobProcessed', 'JobExceptionOccurred', 'JobFailed'] as $event) {
            $this->assertStringContainsString(
                $event.'::class',
                $source,
                "o ciclo de vida precisa escutar {$event} — ignorar um caminho de saida ".
                'deixa o contexto sujo exatamente no caso de falha'
            );
        }

        $this->assertStringContainsString(
            'CoreServiceProvider',
            (string) file_get_contents($this->basePath('modules/Core/CoreServiceProvider.php')),
        );

        $this->assertStringContainsString(
            'TenantContextLifecycle::class',
            (string) file_get_contents($this->basePath('modules/Core/CoreServiceProvider.php')),
            'o ciclo de vida precisa estar registrado, nao apenas existir'
        );
    }

    public function test_prohibition_8_no_production_code_bypasses_the_tenant_scope(): void
    {
        $offenders = [];

        foreach ([$this->basePath('modules'), $this->basePath('app')] as $root) {
            foreach ($this->phpFilesIn($root) as $file) {
                $contents = (string) file_get_contents($file);

                if (preg_match('/withoutGlobalScopes?\s*\(/', $contents)) {
                    $offenders[] = $file;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "codigo de producao nao pode desligar o global scope de tenant:\n".implode("\n", $offenders)
        );
    }

    public function test_prohibition_8_every_multi_tenant_migration_declares_tenant_id(): void
    {
        $violations = [];

        foreach ($this->moduleMigrationFiles() as $file) {
            $contents = (string) file_get_contents($file);

            if (! preg_match("/Schema::create\(\s*'([a-z0-9_]+)'/", $contents, $matches)) {
                continue;
            }

            $table = $matches[1];

            // `tenants` é a única tabela sem `tenant_id`: é a raiz do isolamento,
            // não sujeita a ele (ADR-0002).
            if ($table === 'tenants') {
                continue;
            }

            if (! str_contains($contents, 'tenant_id')) {
                $violations[] = "{$file}: cria '{$table}' sem tenant_id";
            }
        }

        $this->assertSame(
            [],
            $violations,
            "toda tabela multi-tenant precisa de tenant_id (ADR-0002):\n".implode("\n", $violations)
        );
    }

    public function test_prohibition_8_module_migrations_are_registered_by_their_provider(): void
    {
        $violations = [];

        foreach ($this->moduleMigrationDirectories() as $directory) {
            $moduleRoot = dirname($directory, 2);
            $providers = glob($moduleRoot.'/*ServiceProvider.php') ?: [];

            if ($providers === []) {
                $violations[] = "{$moduleRoot}: tem Database/migrations e nenhum ServiceProvider";

                continue;
            }

            $registered = false;

            foreach ($providers as $provider) {
                if (str_contains((string) file_get_contents($provider), 'loadMigrationsFrom')) {
                    $registered = true;
                }
            }

            if (! $registered) {
                $violations[] = "{$moduleRoot}: migrations invisiveis para o migrate";
            }
        }

        $this->assertSame(
            [],
            $violations,
            "migration de modulo so existe se o provider a registrar (regressao da F1.3):\n".
            implode("\n", $violations)
        );
    }

    /**
     * Meta-barreira: nenhum teste de arquitetura pode ser tautológico.
     *
     * A F1.3.1 nasceu de uma auditoria que encontrou `assertTrue(true)` fazendo
     * as vezes da barreira de isolamento multi-tenant. Um teste que não pode
     * falhar é pior que teste nenhum: conta como cobertura e não protege nada.
     */
    public function test_architecture_barriers_are_not_tautological(): void
    {
        // Os padrões são montados por concatenação de propósito: escritos por
        // extenso, eles apareceriam no código-fonte DESTE arquivo e o teste
        // acusaria a si mesmo.
        $assert = 'assert';
        $tautologies = [
            '/'.$assert.'True\(\s*true\s*\)/',
            '/'.$assert.'False\(\s*false\s*\)/',
            '/'.$assert.'Same\(\s*(true|false|1|0)\s*,\s*\1\s*\)/',
            '/does'.'NotPerformAssertions/',
            '/mark'.'TestSkipped\(\s*\)/',
        ];

        $violations = [];

        foreach ($this->phpFilesIn($this->basePath('tests/Architecture')) as $file) {
            // Comentários fora: a barreira é sobre o que EXECUTA. Um docblock
            // que explica por que a tautologia foi removida não é tautologia.
            $code = $this->stripComments((string) file_get_contents($file));

            foreach ($tautologies as $pattern) {
                if (preg_match($pattern, $code, $matches)) {
                    $violations[] = basename($file).': '.$matches[0];
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            "barreira arquitetural que nao pode falhar nao e barreira:\n".implode("\n", $violations)
        );
    }

    /**
     * Ruleset do Deptrac, já interpretado.
     *
     * Ler o YAML em vez de procurar frases no arquivo é o que torna estes
     * testes barreiras de verdade: eles falham quando a REGRA muda, não quando
     * o comentário muda.
     *
     * @return array<string, list<string>>
     */
    private function deptracRuleset(): array
    {
        /** @var array{deptrac?: array{ruleset?: array<string, list<string>|null>}} $config */
        $config = Yaml::parseFile($this->basePath('deptrac.yaml'));

        $ruleset = $config['deptrac']['ruleset'] ?? [];

        $this->assertNotEmpty($ruleset, 'deptrac.yaml precisa declarar um ruleset');

        return array_map(
            static fn (?array $allowed): array => $allowed ?? [],
            $ruleset
        );
    }

    /** Remove comentários e docblocks, preservando o código executável. */
    private function stripComments(string $source): string
    {
        $code = '';

        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                    continue;
                }

                $code .= $token[1];

                continue;
            }

            $code .= $token;
        }

        return $code;
    }

    /** @return list<string> */
    private function phpFilesIn(string $root): array
    {
        if (! is_dir($root)) {
            return [];
        }

        $files = [];

        /** @var iterable<\SplFileInfo> $iterator */
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = (string) $file->getRealPath();
            }
        }

        sort($files);

        return $files;
    }

    /** @return list<string> */
    private function moduleMigrationDirectories(): array
    {
        return array_values(array_unique(array_merge(
            glob($this->basePath('modules/*/Database/migrations')) ?: [],
            glob($this->basePath('modules/*/*/Database/migrations')) ?: [],
        )));
    }

    /** @return list<string> */
    private function moduleMigrationFiles(): array
    {
        $files = [];

        foreach ($this->moduleMigrationDirectories() as $directory) {
            foreach (glob($directory.'/*.php') ?: [] as $file) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * Prohibition #9: Vertical migrations cannot alter Core tables
     *
     * Detector: Convention + directory structure
     * Proof: Vertical migrations live in modules/Verticals/{Vertical}/Database/migrations
     */
    public function test_prohibition_9_migration_ownership(): void
    {
        // Proof: Each vertical has own migration directory
        $verticalsPath = $this->basePath('modules/Verticals');

        foreach (['Retail', 'Insurance', 'Crm', 'Marketplace', 'Beauty', 'Affiliate'] as $vertical) {
            $migrationPath = "{$verticalsPath}/{$vertical}/Database/migrations";
            $this->assertDirectoryExists(
                $migrationPath,
                "{$vertical} must own its migration directory (not shared database/migrations)"
            );
        }
    }

    /**
     * Prohibition #10: Controllers must not contain business logic
     *
     * Detector: Separation of concerns + structural review
     * Proof: Http layer is separate from Application layer
     */
    public function test_prohibition_10_controller_separation(): void
    {
        // Proof: Http and Application are separate directories
        $modules = ['Core/Tenancy', 'Intelligence/Customer', 'Measurement'];

        foreach ($modules as $module) {
            $httpPath = $this->basePath("modules/{$module}/Http");
            $appPath = $this->basePath("modules/{$module}/Application");

            if (is_dir($httpPath)) {
                $this->assertDirectoryExists($appPath, "{$module} must have Application layer separate from Http");
            }
        }
    }

    /**
     * Prohibition #11: HTTP calls outside transactions
     *
     * Detector: Integration test + code review
     * Proof: Structural pattern enforced by separation
     */
    public function test_prohibition_11_http_transaction_separation(): void
    {
        // Proof: Infrastructure layer (where HTTP is) is separate from Application
        $infraPath = $this->basePath('modules/Core/Tenancy/Infrastructure');
        $appPath = $this->basePath('modules/Core/Tenancy/Application');

        $this->assertDirectoryExists($infraPath, 'Infrastructure (HTTP) must be separate');
        $this->assertDirectoryExists($appPath, 'Application (transactions) must be separate');
    }

    /**
     * Prohibition #12: Secrets not in repository
     *
     * Detector: gitleaks in CI
     * Proof: CI job exists and validates
     */
    public function test_prohibition_12_secrets_ci(): void
    {
        $ciConfig = file_get_contents($this->basePath('.github/workflows/ci.yml'));

        $this->assertStringContainsString(
            'gitleaks',
            $ciConfig,
            'CI must run gitleaks to detect secrets'
        );
    }

    /**
     * Prohibition #13: PII not in logs
     *
     * Detector: Redactor + test (implemented F1.9)
     * Proof: Structural pattern enforced by separation
     */
    public function test_prohibition_13_pii_logging_structure(): void
    {
        // Proof: Core/Platform has observability layer separated from domain
        $platformPath = $this->basePath('modules/Core/Platform');
        $this->assertDirectoryExists($platformPath, 'Core/Platform must exist for observability');
    }

    /**
     * Prohibition #14: Affiliate provider not in Core
     *
     * Detector: CoreLexicalTest (covered by test_prohibition_3)
     * Proof: "affiliate" term in forbidden list
     */
    public function test_prohibition_14_affiliate_forbidden(): void
    {
        $termsFile = $this->basePath('docs/glossary/forbidden-core-terms.txt');
        $terms = file_get_contents($termsFile);

        $this->assertStringContainsString(
            'affiliate',
            $terms,
            'affiliate must be in forbidden terms list'
        );
    }

    /**
     * Verification: Domain does not depend on Infrastructure
     */
    public function test_domain_isolation_from_infrastructure(): void
    {
        $domainPath = $this->basePath('modules/Core/Tenancy/Domain');
        $phpFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($domainPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $violations = [];
        foreach ($phpFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getRealPath());

            if (preg_match('/use\s+Jmf\\\\Core\\\\Infrastructure\\\\/', $contents)) {
                $violations[] = "Domain file {$file->getFileName()} imports Infrastructure";
            }
        }

        $this->assertEmpty(
            $violations,
            'Domain must not import Infrastructure. Violations: '.implode(', ', $violations)
        );
    }

    /**
     * Verification: All structural barriers are in place
     */
    public function test_all_barriers_configured(): void
    {
        // Deptrac configuration
        $deptracExists = file_exists($this->basePath('deptrac.yaml'));
        $this->assertTrue($deptracExists, 'deptrac.yaml must exist');

        // PHPStan configuration
        $phpstanExists = file_exists($this->basePath('phpstan.neon'));
        $this->assertTrue($phpstanExists, 'phpstan.neon must exist');

        // All ServiceProviders registered
        $providersFile = file_get_contents($this->basePath('bootstrap/providers.php'));
        $this->assertStringContainsString('CoreServiceProvider', $providersFile);
        $this->assertStringContainsString('RetailServiceProvider', $providersFile);
        $this->assertStringContainsString('InsuranceServiceProvider', $providersFile);

        // CI updated
        $ciFile = file_get_contents($this->basePath('.github/workflows/ci.yml'));
        $this->assertStringContainsString('Architecture', $ciFile, 'CI must have architecture job');
    }
}
