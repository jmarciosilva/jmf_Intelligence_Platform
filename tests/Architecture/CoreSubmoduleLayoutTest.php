<?php

namespace Tests\Architecture;

/**
 * Anatomia do módulo Core — decisão **D-27**.
 *
 * `SYSTEM_DESIGN §4` e o `GLOSSARY` determinam que as camadas do Core vivem
 * DENTRO de um submódulo:
 *
 *     modules/Core/Tenancy/{Domain,Application,Infrastructure}/
 *     modules/Core/Identity/{...}/      ← F1.6
 *     modules/Core/Ingestion/{...}/     ← F2.1
 *     modules/Core/CanonicalData/{...}/ ← F2.5
 *
 * A F1.3 implementou no layout PLANO — `modules/Core/{Domain,Application,
 * Infrastructure}` — e o `GLOSSARY` já dizia, desde F0.2, que `Tenant` e
 * `Application` vivem em `Jmf\Core\Tenancy`. A F1.4-0 alinhou o código à
 * documentação; esta barreira existe para que ninguém desalinhe de novo por
 * distração, e para que o próximo submódulo nasça no lugar certo.
 *
 * A verificação é sobre estrutura real de arquivo e conteúdo de namespace —
 * nunca sobre comentário.
 */
class CoreSubmoduleLayoutTest extends ArchitectureTestCase
{
    /** Camadas que só podem existir sob um submódulo, jamais na raiz do Core. */
    private const array LAYERS = ['Domain', 'Application', 'Infrastructure'];

    /**
     * Diretórios legítimos na raiz do Core, segundo `§4`.
     *
     * `Contracts/` é a superfície pública do módulo inteiro e fica na raiz de
     * propósito. `Database/` idem: `§4` posiciona migrations no nível do Core,
     * não por submódulo.
     */
    private const array ROOT_DIRECTORIES = ['Contracts', 'Database', 'Config', 'Tests'];

    public function test_the_flat_layer_layout_does_not_come_back(): void
    {
        foreach (self::LAYERS as $layer) {
            $flatPath = $this->basePath("modules/Core/{$layer}");

            $this->assertDirectoryDoesNotExist(
                $flatPath,
                "modules/Core/{$layer} nao pode existir: as camadas do Core vivem dentro de um ".
                'submodulo (SYSTEM_DESIGN §4, decisao D-27). Um arquivo aqui volta a produzir '.
                'namespaces como Jmf\\Core\\Domain\\Tenant, que a documentacao aprovada nao preve.'
            );
        }
    }

    public function test_every_core_class_lives_inside_a_submodule_layer(): void
    {
        $violations = [];

        foreach ($this->coreClassFiles() as $file) {
            $relative = $this->relativeToCore($file);

            // O ServiceProvider é o ponto de composição do módulo e fica na raiz.
            if (! str_contains($relative, '/')) {
                continue;
            }

            $firstSegment = strtok($relative, '/');

            if (in_array($firstSegment, self::ROOT_DIRECTORIES, true)) {
                continue;
            }

            // modules/Core/<Submodulo>/<Camada>/...
            if (! preg_match('#^[A-Za-z]+/(?:'.implode('|', self::LAYERS).')/#', $relative)) {
                $violations[] = $relative;
            }
        }

        $this->assertSame(
            [],
            $violations,
            "toda classe do Core precisa estar em modules/Core/<Submodulo>/<Camada>/:\n".
            implode("\n", $violations)
        );
    }

    public function test_core_namespaces_match_their_directory(): void
    {
        $violations = [];

        foreach ($this->coreClassFiles() as $file) {
            $source = (string) file_get_contents($file);

            if (! preg_match('/^namespace\s+([^;]+);/m', $source, $matches)) {
                $violations[] = $this->relativeToCore($file).': sem declaracao de namespace';

                continue;
            }

            $declared = trim($matches[1]);
            $expected = $this->expectedNamespaceFor($file);

            if ($declared !== $expected) {
                $violations[] = sprintf(
                    '%s: declara %s, esperado %s',
                    $this->relativeToCore($file),
                    $declared,
                    $expected
                );
            }
        }

        $this->assertSame(
            [],
            $violations,
            "namespace precisa espelhar o diretorio (PSR-4):\n".implode("\n", $violations)
        );
    }

    public function test_tenancy_artifacts_are_where_the_glossary_says(): void
    {
        // O GLOSSARY §2.1 declara, para Tenant e para Application:
        // "Onde vive: Jmf\Core\Tenancy".
        $expected = [
            'Tenancy/Domain/TenantContextMissingException.php',
            'Tenancy/Domain/Events/TenantCreated.php',
            'Tenancy/Domain/Events/TenantSuspended.php',
            'Tenancy/Application/TenantContext.php',
            'Tenancy/Application/TenantResolver.php',
            'Tenancy/Application/Actions/CreateTenantAction.php',
            'Tenancy/Application/Actions/SuspendTenantAction.php',
            'Tenancy/Application/Actions/ArchiveTenantAction.php',
            'Tenancy/Infrastructure/Models/Tenant.php',
            'Tenancy/Infrastructure/Enums/TenantStatus.php',
            'Tenancy/Infrastructure/Traits/BelongsToTenant.php',
            'Tenancy/Infrastructure/Queue/TenantContextLifecycle.php',
            'Tenancy/Infrastructure/Console/Commands/CreateTenantCommand.php',

            // F1.4-B — o GLOSSARY §2.1 declara o mesmo para Application:
            // "Onde vive: Jmf\Core\Tenancy".
            'Tenancy/Infrastructure/Models/Application.php',
            'Tenancy/Infrastructure/Enums/ApplicationType.php',
            'Tenancy/Infrastructure/Enums/ApplicationEnvironment.php',
            'Tenancy/Infrastructure/Enums/ApplicationStatus.php',
        ];

        foreach ($expected as $relative) {
            $this->assertFileExists(
                $this->basePath("modules/Core/{$relative}"),
                "artefato de tenancy fora do lugar declarado no GLOSSARY: {$relative}"
            );
        }
    }

    /**
     * Todo model multi-tenant usa `BelongsToTenant` (`§6.3`).
     *
     * Barreira que não existia até a F1.4-B: `Application` é o primeiro model de
     * produção a usar o trait, e nada impedia o próximo de nascer sem ele. O
     * isolamento não pode depender de quem escreve lembrar do trait.
     *
     * `Tenant` é a única exceção — é a raiz do isolamento, não sujeita a ele
     * (ADR-0002).
     */
    public function test_every_multi_tenant_model_uses_the_tenant_trait(): void
    {
        $rootModels = ['Tenant.php'];
        $violations = [];

        foreach (glob($this->basePath('modules/Core/*/Infrastructure/Models/*.php')) ?: [] as $file) {
            if (in_array(basename($file), $rootModels, true)) {
                continue;
            }

            if (! str_contains((string) file_get_contents($file), 'use BelongsToTenant;')) {
                $violations[] = $this->relativeToCore($file);
            }
        }

        $this->assertSame(
            [],
            $violations,
            "model multi-tenant sem BelongsToTenant — o isolamento vira disciplina, e disciplina vaza:\n".
            implode("\n", $violations)
        );
    }

    /**
     * Arquivos PHP do Core que declaram classe — migrations são classes
     * anônimas e ficam de fora por não terem namespace.
     *
     * @return list<string>
     */
    private function coreClassFiles(): array
    {
        $files = [];

        /** @var iterable<\SplFileInfo> $iterator */
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->basePath('modules/Core'), \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = (string) $file->getRealPath();

            if (str_contains($this->relativeToCore($path), 'Database/migrations/')) {
                continue;
            }

            $files[] = $path;
        }

        sort($files);

        return $files;
    }

    private function relativeToCore(string $absolutePath): string
    {
        $core = str_replace('\\', '/', $this->basePath('modules/Core')).'/';

        return str_replace($core, '', str_replace('\\', '/', $absolutePath));
    }

    private function expectedNamespaceFor(string $absolutePath): string
    {
        $relative = $this->relativeToCore($absolutePath);
        $directory = dirname($relative);

        $suffix = $directory === '.' ? '' : '\\'.str_replace('/', '\\', $directory);

        return 'Jmf\\Core'.$suffix;
    }
}
