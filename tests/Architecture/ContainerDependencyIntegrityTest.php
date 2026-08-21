<?php

namespace Tests\Architecture;

use Symfony\Component\Yaml\Yaml;

/**
 * A imagem precisa ser autossuficiente: o container enxerga o `vendor/` que a
 * imagem carrega, e não um `vendor/` do host.
 *
 * Regressão que este teste existe para impedir (CI de `677518b`): o
 * `docker-compose.yml` monta o diretório do projeto sobre `/var/www/html`, o
 * que é necessário para trazer `tests/` — o `.dockerignore` os mantém fora da
 * imagem de propósito. Num checkout limpo, porém, o host **não tem** `vendor/`,
 * e o bind mount mascarava o `vendor/` da imagem com um diretório inexistente.
 * O resultado era `require /var/www/html/vendor/autoload.php: No such file`, e
 * `queue` e `scheduler` morriam no boot.
 *
 * Em dev o defeito era invisível: o host tinha `vendor/` de um `composer
 * install` anterior. Só aparecia em ambiente novo — o CI.
 *
 * A defesa é um volume nomeado para `vendor/`: volume vazio é populado pelo
 * Docker a partir da IMAGEM, então o container sempre enxerga o vendor do
 * artefato construído.
 */
class ContainerDependencyIntegrityTest extends ArchitectureTestCase
{
    private const string APPLICATION_ROOT = '/var/www/html';

    /** @var list<string> */
    private const array APPLICATION_SERVICES = ['app', 'queue', 'scheduler'];

    public function test_the_bind_mount_never_masks_the_vendor_shipped_in_the_image(): void
    {
        foreach (self::APPLICATION_SERVICES as $service) {
            $mounts = $this->mountsFor($service);

            $bindsProjectRoot = $this->hasBindMountAt($mounts, self::APPLICATION_ROOT);

            if (! $bindsProjectRoot) {
                // Sem bind mount sobre a raiz, o vendor da imagem já é o que
                // vale e não há nada a proteger.
                continue;
            }

            $this->assertTrue(
                $this->hasNamedVolumeAt($mounts, self::APPLICATION_ROOT.'/vendor'),
                "o servico '{$service}' monta o projeto sobre ".self::APPLICATION_ROOT.
                ' sem um volume nomeado em vendor/. Num checkout limpo o host nao tem '.
                'vendor/, o bind mount mascara o vendor da imagem e o container morre '.
                'em require vendor/autoload.php.'
            );
        }
    }

    public function test_the_three_application_services_share_the_same_image(): void
    {
        $images = [];

        foreach (self::APPLICATION_SERVICES as $service) {
            $definition = $this->serviceDefinition($service);

            $this->assertArrayHasKey(
                'image',
                $definition,
                "o servico '{$service}' precisa declarar a imagem explicitamente"
            );

            $images[$service] = $definition['image'];
        }

        $this->assertCount(
            1,
            array_unique($images),
            'app, queue e scheduler diferem apenas no comando — a imagem e a MESMA '.
            '(§39.2): '.json_encode($images)
        );
    }

    public function test_generated_artifact_directories_are_not_served_from_the_host(): void
    {
        // storage/ e bootstrap/cache são artefatos gerados. Em bind mount no
        // Windows eles chegam como root:root e o container, que roda não-root,
        // não consegue escrever.
        foreach (self::APPLICATION_SERVICES as $service) {
            $mounts = $this->mountsFor($service);

            foreach (['/storage', '/bootstrap/cache'] as $path) {
                $this->assertTrue(
                    $this->hasNamedVolumeAt($mounts, self::APPLICATION_ROOT.$path),
                    "o servico '{$service}' precisa de volume nomeado em {$path}"
                );
            }
        }
    }

    public function test_application_services_start_after_the_app_is_healthy(): void
    {
        // Serializar o start é o que evita que os três disputem a população
        // inicial dos volumes nomeados compartilhados.
        foreach (['queue', 'scheduler'] as $service) {
            $definition = $this->serviceDefinition($service);

            $this->assertArrayHasKey('depends_on', $definition);
            $this->assertArrayHasKey(
                'app',
                $definition['depends_on'],
                "o servico '{$service}' precisa esperar 'app' para nao disputar a ".
                'populacao inicial dos volumes compartilhados'
            );
            $this->assertSame(
                'service_healthy',
                $definition['depends_on']['app']['condition'] ?? null,
                "o servico '{$service}' precisa esperar 'app' ficar HEALTHY"
            );
        }
    }

    public function test_local_images_are_never_pulled_from_a_registry(): void
    {
        // Não existe registry publicando `jmf/*`. Sem pull_policy o Compose
        // tenta puxar, falha com "pull access denied" e só então constrói.
        foreach (['nginx', ...self::APPLICATION_SERVICES] as $service) {
            $definition = $this->serviceDefinition($service);

            if (! isset($definition['build'])) {
                continue;
            }

            $this->assertSame(
                'build',
                $definition['pull_policy'] ?? null,
                "o servico '{$service}' constroi imagem local e precisa de ".
                'pull_policy: build para nao consultar um registry inexistente'
            );
        }
    }

    /** @return array<string, mixed> */
    private function serviceDefinition(string $service): array
    {
        /** @var array{services?: array<string, array<string, mixed>>} $compose */
        $compose = Yaml::parseFile($this->basePath('docker-compose.yml'));

        $this->assertArrayHasKey('services', $compose);
        $this->assertArrayHasKey(
            $service,
            $compose['services'],
            "docker-compose.yml precisa declarar o servico '{$service}'"
        );

        return $compose['services'][$service];
    }

    /** @return list<string> */
    private function mountsFor(string $service): array
    {
        $definition = $this->serviceDefinition($service);

        $this->assertArrayHasKey('volumes', $definition, "o servico '{$service}' sem volumes");

        return array_values(array_filter(
            $definition['volumes'],
            static fn (mixed $mount): bool => is_string($mount),
        ));
    }

    /** @param list<string> $mounts */
    private function hasBindMountAt(array $mounts, string $target): bool
    {
        foreach ($mounts as $mount) {
            [$source, $mountTarget] = $this->splitMount($mount);

            if ($mountTarget === $target && $this->looksLikeHostPath($source)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $mounts */
    private function hasNamedVolumeAt(array $mounts, string $target): bool
    {
        foreach ($mounts as $mount) {
            [$source, $mountTarget] = $this->splitMount($mount);

            if ($mountTarget === $target && ! $this->looksLikeHostPath($source)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: string, 1: string} */
    private function splitMount(string $mount): array
    {
        $parts = explode(':', $mount);

        return [$parts[0], $parts[1] ?? ''];
    }

    private function looksLikeHostPath(string $source): bool
    {
        return str_starts_with($source, '.') || str_starts_with($source, '/');
    }
}
