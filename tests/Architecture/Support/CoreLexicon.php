<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Implementação ÚNICA da barreira lexical do Core (`§9`, proibição #3; **D-28**).
 *
 * Existe porque havia duas: `CoreLexicalTest` e
 * `ProhibitionFixturesTest::test_prohibition_3_core_lexical` varriam
 * `modules/Core` cada um com o seu código. Quando a D-28 acrescentou a allowlist
 * a um deles, o outro passou a reprovar o mesmo arquivo — duas leis para o mesmo
 * fato, que é o defeito, não o sintoma.
 *
 * Agora os dois testes consomem esta classe: um é o detector, o outro prova que
 * o detector está no lugar. Nenhum reimplementa a regra.
 */
final class CoreLexicon
{
    /** @var list<string> */
    private array $forbiddenTerms;

    /** @var list<string> */
    private array $allowedEnumValues;

    public function __construct(private readonly string $basePath)
    {
        $this->forbiddenTerms = $this->readTermList('docs/glossary/forbidden-core-terms.txt');
        $this->allowedEnumValues = $this->readTermList('docs/glossary/allowed-core-enum-values.txt');
    }

    /** @return list<string> */
    public function forbiddenTerms(): array
    {
        return $this->forbiddenTerms;
    }

    /** @return list<string> */
    public function allowedEnumValues(): array
    {
        return $this->allowedEnumValues;
    }

    /**
     * Violações em todo o módulo Core.
     *
     * @return list<string>
     */
    public function violations(): array
    {
        $violations = [];

        foreach ($this->corePhpFiles() as $file) {
            $relative = $this->relativePath($file);

            // O CAMINHO é estrutura: diretório e nome de arquivo nunca têm exceção.
            foreach ($this->forbiddenTermsWithin($relative) as $term) {
                $violations[] = "{$relative}: termo '{$term}' no caminho do arquivo";
            }

            $source = (string) file_get_contents($file);

            foreach ($this->forbiddenTermsWithin($this->withoutAuthorizedValues($source)) as $term) {
                $violations[] = "{$relative}: termo '{$term}' fora de valor de enum autorizado";
            }
        }

        return $violations;
    }

    /**
     * Termos proibidos presentes num trecho, com limite de palavra.
     *
     * @return list<string>
     */
    public function forbiddenTermsWithin(string $haystack): array
    {
        $haystack = $this->splitIdentifiers($haystack);
        $found = [];

        foreach ($this->forbiddenTerms as $term) {
            if (preg_match('/\b'.preg_quote($term, '/').'\b/i', $haystack)) {
                $found[] = $term;
            }
        }

        return $found;
    }

    /**
     * Remove do código as ocorrências que a allowlist autoriza.
     *
     * Duas formas, e apenas essas duas:
     *
     *   `case Xxx = 'valor';`   declaração completa do case
     *   `'valor'`               literal do valor
     *
     * O nome do case entra junto porque é o identificador PHP do valor —
     * separá-los tornaria impossível declarar um enum backed. Comentário,
     * identificador e nome de classe permanecem visíveis para a varredura.
     */
    private function withoutAuthorizedValues(string $source): string
    {
        foreach ($this->allowedEnumValues as $value) {
            $quoted = preg_quote($value, '/');

            $source = (string) preg_replace(
                '/\bcase\s+[A-Za-z_][A-Za-z0-9_]*\s*=\s*([\'"])'.$quoted.'\1\s*;/i',
                '',
                $source
            );

            $source = (string) preg_replace('/([\'"])'.$quoted.'\1/i', '', $source);
        }

        return $source;
    }

    /**
     * Separa identificadores CamelCase em palavras antes da varredura.
     *
     * `\b` não enxerga limite DENTRO de um identificador: `AffiliateResolver` e
     * `$sellerId` atravessavam a barreira intactos — vocabulário de setor
     * entrando como estrutura, que é o que a proibição existe para impedir.
     *
     * O `_` é DELIBERADAMENTE preservado: `cart_added` é valor distinto de
     * `cart`, e a allowlist trabalha por valor exato.
     */
    private function splitIdentifiers(string $haystack): string
    {
        $haystack = (string) preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $haystack);

        return (string) preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1 $2', $haystack);
    }

    /** @return list<string> */
    private function readTermList(string $relativePath): array
    {
        $lines = file($this->basePath.'/'.$relativePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return [];
        }

        $terms = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $terms[] = $line;
        }

        return $terms;
    }

    /** @return list<string> */
    private function corePhpFiles(): array
    {
        $files = [];

        /** @var iterable<\SplFileInfo> $iterator */
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $this->basePath.'/modules/Core',
                \RecursiveDirectoryIterator::SKIP_DOTS
            ),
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

    private function relativePath(string $absolutePath): string
    {
        $root = str_replace('\\', '/', $this->basePath).'/';

        return str_replace($root, '', str_replace('\\', '/', $absolutePath));
    }
}
