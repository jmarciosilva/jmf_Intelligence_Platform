<?php

namespace Tests\Architecture;

use Tests\Architecture\Support\CoreLexicon;

/**
 * Barreira lexical do Core — proibição #3 de `ARCHITECTURE.md §9`.
 *
 * O Core não conhece vocabulário de setor. A lista canônica está em
 * `docs/glossary/forbidden-core-terms.txt` (F0.2), e as exceções autorizadas em
 * `docs/glossary/allowed-core-enum-values.txt` (**D-28**).
 *
 * A varredura em si vive em `Support\CoreLexicon`, consumida também por
 * `ProhibitionFixturesTest`. Antes da D-28 os dois testes tinham cada um a sua
 * cópia da regra — e, quando a allowlist entrou num deles, o outro passou a
 * reprovar o mesmo arquivo. Duas leis para o mesmo fato é o defeito.
 *
 * **O que a D-28 corrigiu na regra.** A versão anterior varria texto bruto com
 * `\b<termo>\b` e não tinha mecanismo de exceção nenhum, apesar de `§4.4`
 * afirmar que a tabela era "explícita no próprio teste":
 *
 *   - `quote_requested`, `cart_added` e `checkout_started` passavam por
 *     ACIDENTE — `\bcart\b` não casa dentro de `cart_added` porque `_` é
 *     caractere de palavra. Nunca foi allowlist, foi coincidência.
 *   - `offer` e `contract`, valores isolados, teriam reprovado em F2.7.
 *   - `AffiliateResolver` e `$sellerId` atravessavam intactos: `\b` também não
 *     enxerga limite DENTRO de um identificador.
 */
class CoreLexicalTest extends ArchitectureTestCase
{
    private CoreLexicon $lexicon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lexicon = new CoreLexicon($this->basePath());
    }

    public function test_core_module_does_not_contain_forbidden_terms(): void
    {
        $violations = $this->lexicon->violations();

        $this->assertSame(
            [],
            $violations,
            "vocabulario de setor dentro de modules/Core (§9, proibicao #3):\n".
            implode("\n", $violations)
        );
    }

    public function test_forbidden_terms_list_is_loaded(): void
    {
        $this->assertNotEmpty(
            $this->lexicon->forbiddenTerms(),
            'a lista de termos proibidos precisa carregar'
        );
        $this->assertGreaterThan(30, count($this->lexicon->forbiddenTerms()));
    }

    public function test_the_allowlist_is_loaded_and_explicit(): void
    {
        $allowed = $this->lexicon->allowedEnumValues();

        $this->assertNotEmpty(
            $allowed,
            'a allowlist precisa existir como arquivo versionado, nao como prosa'
        );

        $this->assertSame(
            $allowed,
            array_values(array_unique($allowed)),
            'entrada duplicada na allowlist'
        );

        // A allowlist precisa estar VIVA: ao menos uma entrada destrava um termo
        // que a lista de proibidos realmente barra. Sem isto, o mecanismo
        // poderia estar quebrado e ninguém perceberia — foi exatamente o que
        // aconteceu até a D-28, quando ele simplesmente não existia.
        $loadBearing = array_filter(
            $allowed,
            fn (string $value): bool => $this->lexicon->forbiddenTermsWithin($value) !== []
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
        $document = (string) file_get_contents($this->basePath('SYSTEM_DESIGN.md'));

        // Linhas da tabela cujo "Onde é permitido" começa com **valor**. A linha
        // de `commission` é exceção de OUTRO módulo (Measurement) e não entra.
        preg_match_all('/^\|\s*`([a-z_]+)`\s*\|\s*\*\*valor\*\*/mi', $document, $matches);

        $documented = $matches[1];
        sort($documented);

        $configured = $this->lexicon->allowedEnumValues();
        sort($configured);

        $this->assertSame(
            $documented,
            $configured,
            'a tabela de §4.4 e docs/glossary/allowed-core-enum-values.txt divergiram'
        );
    }
}
