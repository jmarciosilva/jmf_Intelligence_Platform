<?php

namespace Tests\Architecture;

/**
 * Prova que o Deptrac está realmente enforçando a arquitetura (F1.3.1).
 *
 * A auditoria pós-F1.3 encontrou o Deptrac reportando
 * `Violations 0 / Allowed 0 / Uncovered 0`: verde absoluto, avaliação nenhuma.
 * As causas eram duas — os coletores usavam `^modules/...`, que nunca casa com
 * o caminho absoluto que o Deptrac entrega, e o `ruleset` estava escrito num
 * formato que o Deptrac não lê.
 *
 * Dois testes cobrem os dois lados da mesma pergunta:
 *
 *   1. a ferramenta avalia dependências REAIS deste projeto?
 *   2. uma violação faria a ferramenta reprovar?
 *
 * A violação sintética do segundo teste vive num diretório temporário, é criada
 * e destruída dentro do próprio teste e nunca entra no código versionado.
 */
class DeptracEnforcementTest extends ArchitectureTestCase
{
    private ?string $sandbox = null;

    protected function tearDown(): void
    {
        if ($this->sandbox !== null) {
            $this->removeDirectory($this->sandbox);
            $this->sandbox = null;
        }

        parent::tearDown();
    }

    public function test_deptrac_actually_evaluates_real_dependencies(): void
    {
        $result = $this->runDeptrac($this->basePath('deptrac.yaml'));

        $this->assertSame(
            0,
            $result['exitCode'],
            "a arquitetura atual precisa passar no Deptrac:\n".$result['output']
        );

        $allowed = $this->reportValue($result['output'], 'Allowed');
        $uncovered = $this->reportValue($result['output'], 'Uncovered');

        $this->assertNotNull($allowed, "relatorio do Deptrac sem a linha Allowed:\n".$result['output']);

        $this->assertGreaterThan(
            0,
            $allowed,
            'Deptrac com Allowed=0 nao provou nada: nenhuma dependencia entre camadas '.
            "foi classificada. Verde por ausencia de analise, nao por conformidade.\n".$result['output']
        );

        $this->assertSame(
            0,
            $uncovered,
            'toda dependencia precisa cair numa camada conhecida; o que fica '.
            "\"uncovered\" e contado e ignorado.\n".$result['output']
        );
    }

    public function test_a_forbidden_dependency_makes_deptrac_fail(): void
    {
        $this->sandbox = $this->createSandbox();

        // Camada Application do Core importando o Domain de um módulo de
        // inteligência: proibição #1/#2 de §9 e violação de §5.4 (importação
        // fora de Contracts).
        $this->writeFile(
            $this->sandbox.'/modules/Intelligence/Customer/Domain/Signal.php',
            "<?php\n\nnamespace Jmf\\Intelligence\\Customer\\Domain;\n\nclass Signal {}\n"
        );

        $this->writeFile(
            $this->sandbox.'/modules/Core/Tenancy/Application/ForbiddenImport.php',
            "<?php\n\nnamespace Jmf\\Core\\Tenancy\\Application;\n\n".
            "use Jmf\\Intelligence\\Customer\\Domain\\Signal;\n\n".
            "class ForbiddenImport\n{\n    public function make(): Signal\n    {\n".
            "        return new Signal;\n    }\n}\n"
        );

        $config = $this->sandboxConfig($this->sandbox);
        $result = $this->runDeptrac($config);

        $this->assertNotSame(
            0,
            $result['exitCode'],
            "o Deptrac precisa REPROVAR uma dependencia proibida:\n".$result['output']
        );

        $this->assertGreaterThan(
            0,
            (int) $this->reportValue($result['output'], 'Violations'),
            "a violacao sintetica precisa aparecer no relatorio:\n".$result['output']
        );

        $this->assertStringContainsString(
            'must not depend on',
            $result['output'],
            "o relatorio precisa nomear a dependencia proibida:\n".$result['output']
        );
    }

    /**
     * Copia o deptrac.yaml real trocando apenas `paths`.
     *
     * Os coletores e o ruleset ficam intactos de propósito: o que este teste
     * prova é que as REGRAS DE PRODUÇÃO reprovam a violação, não que um
     * conjunto de regras inventado para o teste reprova.
     */
    private function sandboxConfig(string $sandbox): string
    {
        $config = (string) file_get_contents($this->basePath('deptrac.yaml'));

        $config = (string) preg_replace(
            '/^  paths:\n(?:    - .*\n)+/m',
            "  paths:\n    - ".$sandbox."/modules\n",
            $config,
            1
        );

        $path = $sandbox.'/deptrac.yaml';
        $this->writeFile($path, $config);

        return $path;
    }

    /** @return array{exitCode: int, output: string} */
    private function runDeptrac(string $configFile): array
    {
        $binary = $this->basePath('vendor/bin/deptrac');

        $this->assertFileExists($binary, 'o Deptrac precisa estar instalado');

        $command = sprintf(
            '%s %s analyse --config-file=%s --no-cache --no-progress --no-ansi 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($binary),
            escapeshellarg($configFile)
        );

        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);

        return ['exitCode' => $exitCode, 'output' => implode("\n", $output)];
    }

    private function reportValue(string $output, string $label): ?int
    {
        if (preg_match('/\b'.preg_quote($label, '/').'\b\s*\|?\s*(\d+)/', $output, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function createSandbox(): string
    {
        $sandbox = sys_get_temp_dir().'/jmf-deptrac-'.bin2hex(random_bytes(6));

        if (! mkdir($sandbox, 0o775, true) && ! is_dir($sandbox)) {
            $this->fail("nao foi possivel criar o diretorio temporario {$sandbox}");
        }

        return $sandbox;
    }

    private function writeFile(string $path, string $contents): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0o775, true) && ! is_dir($directory)) {
            $this->fail("nao foi possivel criar {$directory}");
        }

        file_put_contents($path, $contents);
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        /** @var iterable<\SplFileInfo> $iterator */
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);
    }
}
