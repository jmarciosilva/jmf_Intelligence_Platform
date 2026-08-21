<?php

namespace Tests\Architecture;

/**
 * Barreira lexical do Core — proibição #3 de `ARCHITECTURE.md §9`.
 *
 * O Core não conhece vocabulário de setor. A lista canônica está em
 * `docs/glossary/forbidden-core-terms.txt` (F0.2).
 *
 * **Reescrito na D-28.** A versão anterior varria o texto bruto de cada arquivo
 * com `\b<termo>\b` e não tinha mecanismo de exceção nenhum — apesar de
 * `SYSTEM_DESIGN §4.4` afirmar que a tabela de exceções era "explícita no
 * próprio teste". Consequências:
 *
 *   - `quote_requested`, `cart_added` e `checkout_started` passavam por
 *     ACIDENTE: `\bcart\b` não casa dentro de `cart_added` porque `_` é
 *     caractere de palavra. Nunca foi allowlist, foi coincidência de regex.
 *   - `offer` e `contract`, que são valores ISOLADOS, teriam reprovado na F2.7.
 *   - `affiliate`, valor normativo de `ApplicationType` (`§7.1`), reprovava —
 *     foi o que bloqueou a F1.4-B e originou a D-28.
 *
 * O que a barreira faz agora, segundo D-10 e D-28: distingue o termo usado como
 * ESTRUTURA — nome de classe, namespace, diretório, identificador, comentário —
 * do termo usado como VALOR de enum explicitamente autorizado. A autorização é
 * por valor exato e vale para a declaração do case (nome e valor juntos) e para
 * o literal do valor. Autorizar `cart_added` não autoriza `cart`.
 */
class CoreLexicalTest extends ArchitectureTestCase
{
    /** @var list<string> */
    private array $forbiddenTerms = [];

    /** @var list<string> */
    private array $allowedEnumValues = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->forbiddenTerms = $this->readTermList('docs/glossary/forbidden-core-terms.txt');
        $this->allowedEnumValues = $this->readTermList('docs/glossary/allowed-core-enum-values.txt');
    }

    public function test_core_module_does_not_contain_forbidden_terms(): void
    {
        $violations = [];

        foreach ($this->corePhpFiles() as $file) {
            foreach ($this->violationsIn($file) as $violation) {
                $violations[] = $violation;
            }
        }

        $this->assertSame(
            [],
            $violations,
            "vocabulario de setor dentro de modules/Core (§9, proibicao #3):\n".
            implode("\n", $violations)
        );
    }

    public function test_forbidden_terms_list_is_loaded(): void
    {
        $this->assertNotEmpty($this->forbiddenTerms, 'a lista de termos proibidos precisa carregar');
        $this->assertGreaterThan(30, count($this->forbiddenTerms));
    }

    public function test_the_allowlist_is_loaded_and_explicit(): void
    {
        $this->assertNotEmpty(
            $this->allowedEnumValues,
            'a allowlist precisa existir como arquivo versionado, nao como prosa'
        );

        $this->assertSame(
            $this->allowedEnumValues,
            array_values(array_unique($this->allowedEnumValues)),
            'entrada duplicada na allowlist'
        );

        // A allowlist precisa estar VIVA: ao menos uma entrada destrava um termo
        // que a lista de proibidos realmente barra. Sem isto, o mecanismo
        // poderia estar quebrado e ninguém perceberia — foi exatamente o que
        // aconteceu até a D-28, quando ele simplesmente não existia.
        $loadBearing = array_filter(
            $this->allowedEnumValues,
            fn (string $value): bool => $this->forbiddenTermsWithin($value) !== []
        );

        $this->assertNotSame(
            [],
            $loadBearing,
            'nenhuma entrada da allowlist destrava termo proibido — o mecanismo esta inerte'
        );

        // `offer` e `contract` estão na tabela de §4.4 e NÃO na lista lexical de
        // proibidos: `ARCHITECTURE §3.3` os restringe por semântica, não por
        // léxico. São entradas inertes hoje e legítimas — por isso a asserção
        // acima exige que ALGUMA entrada seja efetiva, não todas.
    }

    /**
     * A tabela de `SYSTEM_DESIGN §4.4` e o arquivo da allowlist precisam dizer a
     * mesma coisa.
     *
     * A duplicação entre documento e código é deliberada — a tabela existe para
     * leitura humana —, mas ela é VERIFICADA. `§4.4` exige que a exceção seja
     * "allowlist explícita, nunca por omissão"; sem este teste, acrescentar uma
     * linha só no código passaria despercebido, que é exatamente a omissão que
     * a regra proíbe.
     */
    public function test_the_allowlist_matches_the_normative_table(): void
    {
        $section = (string) file_get_contents($this->basePath('SYSTEM_DESIGN.md'));

        // Linhas da tabela cujo "Onde é permitido" começa com **valor**. A linha
        // de `commission` é exceção de OUTRO módulo (Measurement) e não entra.
        preg_match_all(
            '/^\|\s*`([a-z_]+)`\s*\|\s*\*\*valor\*\*/mi',
            $section,
            $matches
        );

        $documented = $matches[1];
        sort($documented);

        $configured = $this->allowedEnumValues;
        sort($configured);

        $this->assertSame(
            $documented,
            $configured,
            'a tabela de §4.4 e docs/glossary/allowed-core-enum-values.txt divergiram'
        );
    }

    // -------------------------------------------------------------------------

    /**
     * Violações de um arquivo, já descontadas as exceções autorizadas.
     *
     * @return list<string>
     */
    private function violationsIn(string $file): array
    {
        $violations = [];
        $relative = $this->relativePath($file);

        // O CAMINHO é estrutura: diretório e nome de arquivo nunca têm exceção.
        foreach ($this->forbiddenTermsWithin($relative) as $term) {
            $violations[] = "{$relative}: termo '{$term}' no caminho do arquivo";
        }

        $source = (string) file_get_contents($file);

        foreach ($this->forbiddenTermsWithin($this->withoutAuthorizedValues($source)) as $term) {
            $violations[] = "{$relative}: termo '{$term}' fora de valor de enum autorizado";
        }

        return $violations;
    }

    /**
     * Remove do código as ocorrências que a allowlist autoriza, para que o resto
     * seja varrido normalmente.
     *
     * Duas formas são reconhecidas, e apenas essas duas:
     *
     *   `case Affiliate = 'affiliate';`   declaração completa do case
     *   `'affiliate'`                     literal do valor
     *
     * O nome do case entra junto porque é o identificador PHP do valor — separá-
     * los tornaria impossível declarar um enum backed. Qualquer outro uso do
     * termo permanece visível para a varredura.
     */
    private function withoutAuthorizedValues(string $source): string
    {
        foreach ($this->allowedEnumValues as $value) {
            $quoted = preg_quote($value, '/');

            // Declaração de case cujo valor está autorizado.
            $source = (string) preg_replace(
                '/\bcase\s+[A-Za-z_][A-Za-z0-9_]*\s*=\s*([\'"])'.$quoted.'\1\s*;/i',
                '',
                $source
            );

            // Literal do valor autorizado, em qualquer posição.
            $source = (string) preg_replace('/([\'"])'.$quoted.'\1/i', '', $source);
        }

        return $source;
    }

    /**
     * Termos proibidos presentes num trecho, com limite de palavra.
     *
     * @return list<string>
     */
    private function forbiddenTermsWithin(string $haystack): array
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
     * Separa identificadores CamelCase em palavras antes da varredura.
     *
     * `\b` não enxerga limite dentro de um identificador: `AffiliateResolver`,
     * `affiliateId` e `SellerService` escapavam da barreira, porque não existe
     * fronteira de palavra entre `Affiliate` e `Resolver`. Era a mesma falha de
     * fundo que fazia `cart_added` passar por acidente — regex de palavra não
     * entende identificador —, e foi apanhada pela prova negativa de D-28.
     *
     * O `_` é DELIBERADAMENTE preservado: `cart_added` é um valor distinto de
     * `cart`, e a allowlist trabalha por valor exato. Quebrar no underline
     * transformaria toda exceção com sufixo em violação.
     */
    private function splitIdentifiers(string $haystack): string
    {
        // minúscula/dígito seguido de maiúscula: affiliateId -> affiliate Id
        $haystack = (string) preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $haystack);

        // sigla seguida de palavra: HTTPSeller -> HTTP Seller
        return (string) preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1 $2', $haystack);
    }

    /** @return list<string> */
    private function readTermList(string $relativePath): array
    {
        $path = $this->basePath($relativePath);

        $this->assertFileExists($path);

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        $this->assertNotFalse($lines, "nao foi possivel ler {$relativePath}");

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
                $this->basePath('modules/Core'),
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
        $root = str_replace('\\', '/', $this->basePath()).'/';

        return str_replace($root, '', str_replace('\\', '/', $absolutePath));
    }
}
