# Changelog

Registro das alterações da JMF Intelligence Platform.

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/).
O projeto ainda não versiona releases: as entradas são organizadas por **subfase do ROADMAP**,
que é a unidade de trabalho real (`ROADMAP.md`, "Contrato de uma subfase").

> Este arquivo é exigido pelo Definition of Done global desde a F1.1 e não existia até a F1.3.1.
> As entradas anteriores foram reconstruídas a partir do histórico do git e do ROADMAP — são
> resumos retroativos, e estão marcados como tal.

---

## D-28 — Lexical allowlist · 2026-08-21

Barreira lexical do Core corrigida para implementar de fato a tabela de exceções de
`SYSTEM_DESIGN §4.4`. Ver decisão **D-28** no ROADMAP.

### Corrigido

- **O `CoreLexicalTest` não tinha mecanismo de exceção algum**, apesar de `§4.4` afirmar que a
  tabela era "explícita no próprio teste". As três exceções com sufixo passavam por acidente do
  limite de palavra — ele nao casa dentro de `cart_added`, porque `_` e caractere de
  palavra. `offer` e `contract`, valores isolados, teriam reprovado em F2.7.
- **O limite de palavra não enxerga dentro de identificador:** `AffiliateResolver` e `$sellerId`
  atravessavam a barreira — vocabulário de setor entrando como estrutura, que é o que a proibição
  existe para impedir.
- **Duas implementações divergentes da mesma regra.** `CoreLexicalTest` e
  `ProhibitionFixturesTest::test_prohibition_3_core_lexical` varriam o Core cada um com o seu
  código; ao acrescentar a allowlist a um, o outro passou a reprovar o mesmo arquivo. A regra passou
  a viver em `tests/Architecture/Support/CoreLexicon.php`, consumida pelos dois.

### Adicionado

- `docs/glossary/allowed-core-enum-values.txt` — fonte única e versionada da allowlist, com teste
  que reprova se ela divergir da tabela de `§4.4`.
- `affiliate` ratificado como valor de `applications.type` em `§4.4`.

---

## F1.4-B — Application model invariants · 2026-08-21

Representação de domínio e persistência de `Application`. **Sem action, evento, comando ou
endpoint** — isso é F1.4-C. `docs/openapi/v1.yaml` permanece inalterado.

Desbloqueada por **D-28**: a subfase parou antes da primeira classe porque `ApplicationType` inclui
o valor `affiliate` por `§7.1`, e `§4.4` o proibia em `modules/Core` sem constar da allowlist.

### Adicionado

- **`Application`** em `Jmf\Core\Tenancy\Infrastructure\Models` — primeiro model de PRODUÇÃO a
  usar `BelongsToTenant`. Até aqui o trait só existia sob fixture de teste.
- **Três enums** em `Jmf\Core\Tenancy\Infrastructure\Enums`, com exatamente os valores de `§7.1`:
  `ApplicationType` (7), `ApplicationEnvironment` (`production`/`sandbox`, D-20) e
  `ApplicationStatus` (`active`/`paused`).
- **UUID v7** gerado no `creating` (`§6.1.1`), com teste que verifica a **versão**, não só o formato
  — TD-22 registra o precedente v4 do Tenant, que não foi copiado.
- **`uuid` imutável após a criação.** Invariante derivada de `§6.1`: trocar o identificador público
  repontaria em silêncio toda referência externa já entregue.
- **74 testes**, entre eles IDOR por `find()` com id conhecido, resolução por `uuid` e `slug` de
  outro tenant, `tenant_id`/`uuid` não mass assignable, reassignment cross-tenant rejeitado, e
  leitura/escrita sem contexto falhando ruidosamente.
- **Barreira nova:** todo model multi-tenant usa `BelongsToTenant`, exceto `Tenant`. Nada impedia o
  próximo model de nascer sem o trait.

### Decisões de implementação

- **Defaults têm fonte única — o banco.** O model não duplica `status='active'` nem
  `environment='production'`; a consequência é testada e documentada.
- **Sem `$hidden`:** não há campo sensível nesta entidade.
- **`settings` sem contrato de chaves** (G3). Apurado em teste: o tipo JSON do MySQL **não preserva
  a ordem das chaves** — quem consumir não pode depender dela, e F2.5 precisa saber ao escrever o
  contrato.
- **Sem lifecycle.** G2 permanece: a transição `paused → active` não é especificada.

### Provas por mutação

| Mutação | Testes que reprovam |
|---|---|
| `Str::uuid7()` → `Str::uuid()` | 2 |
| Remover `use BelongsToTenant` | 33 |
| `tenant_id` e `uuid` no `$fillable` | 2 |
| Remover a guarda de imutabilidade do `uuid` | 1 |

Deptrac subiu de 81 para **91** dependências avaliadas, com `Uncovered` em 0 — a classe nova entrou
na análise, e não passou por omissão.

---

## F1.4-A — Applications schema foundation · 2026-08-21

Primeira subetapa funcional da F1.4: **exclusivamente** a camada de persistência.

> Nenhum model, action, evento, endpoint ou regra de negócio foi criado. `docs/openapi/v1.yaml`
> permanece inalterado — `§23.4` mantém a gestão de Application como operação de console, sem
> superfície HTTP.

### Adicionado

- **Tabela `applications`**, em `modules/Core/Database/migrations/2026_08_21_000001_create_applications_table.php`.
  Transcrição fiel do DDL de `SYSTEM_DESIGN §7.1`: 11 colunas, `uuid` em `CHAR(36) ascii/ascii_bin`
  (`§6.1`), enums como `VARCHAR ascii` e nunca `ENUM` do MySQL (`§6.4`), defaults
  `environment='production'` e `status='active'`, `settings JSON NOT NULL`, timestamps
  `DATETIME(3)`.
- **Chaves:** `uq_applications_uuid` (única global — exceção de constraint de `§12.1.1`),
  `uq_applications_tenant_slug` (chave natural composta) e `ix_applications_tenant_status` (índice
  de acesso, `tenant_id`-first por `§12.1`).
- **`fk_applications_tenant`** → `tenants(id)` com **`ON DELETE RESTRICT`** e **`ON UPDATE RESTRICT`**.
  `§6.4` define `RESTRICT` como padrão e reserva `CASCADE` para tabela de configuração do tenant ou
  composição estrita; `§7.1` é silencioso sobre a regra, e é explícito onde quer `CASCADE`
  (`identity_keys`, `transaction_items`). Consequência testada: apagar um tenant que ainda tem
  application **falha**, em vez de levar as applications junto em silêncio.
- **`tests/Feature/Applications/ApplicationsSchemaTest.php`** — 34 casos contra o MySQL real, lendo
  `information_schema` e provocando violação de constraint de verdade. Inclui *"as 11 colunas e
  nenhuma a mais"* e *"as 4 chaves e nenhuma a mais"*, que é o que impede schema drift silencioso.
- `ModuleMigrationDiscoveryTest` e `MigrationReversibilityTest` estendidos para cobrir
  `applications`. Como ela tem FK para `tenants`, o rollback passar prova que a ordem de reversão
  respeita a dependência.

### Ausências deliberadas

- `deleted_at` — `§6.4` e SD-05: soft delete não é usado em tabela alguma.
- `vertical_module` — **G4**: aparece em `ARCHITECTURE §12` e não no DDL normativo de `§7.1`.
- Default em `settings` — **G3**, e o MySQL não aceita default literal em coluna JSON.
- Geração de `uuid` — pertence ao model, em F1.4-B. As fixturas de teste já usam `Str::uuid7()`
  conforme `§6.1.1`, sem copiar o precedente `Str::uuid()` registrado em TD-22.

### Provas por mutação

| Mutação | Testes que reprovam |
|---|---|
| Remover `uq_applications_tenant_slug` | 3 |
| Remover `fk_applications_tenant` | 3 |
| Tornar `tenant_id` nullable | 2 |

### Dívida técnica registrada, não paga

- **TD-24** — a tabela `tenants` guarda `uuid` e `status` em `utf8mb4`, e `§6.1`/`§7.1` especificam
  `ascii`. Apurado ao implementar `applications` conforme a especificação. Corrigir é `ALTER TABLE`
  de conversão de charset sobre tabela com dado — fora do escopo de uma subetapa que só cria tabela
  nova. `applications` já nasce correta, então a divergência não se propaga.

---

## F1.4-0 — Core Tenancy namespace alignment · 2026-08-21

Subfase **estrutural**, decorrente da decisão humana **D-27**. Executada antes de a F1.4 escrever a
primeira linha de código funcional.

> **Nenhuma alteração funcional.** Não se tocou em regra de negócio, `identity_salt`, ciclo de vida
> do tenant, limpeza de fila, global scope, mass assignment, transações, semântica de migration ou
> regras de status. Só namespace, `use`, caminho e configuração de ferramenta.

### Alterado

- **13 artefatos de tenancy migrados do layout plano para o submódulo.** `SYSTEM_DESIGN §4` e o
  `GLOSSARY §2.1` já determinavam `Jmf\Core\Tenancy`; a F1.3 havia implementado em
  `Jmf\Core\{Domain,Application,Infrastructure}`, e o diretório `modules/Core/Tenancy/` estava
  versionado e vazio. Agora:

  | Antes | Depois |
  |---|---|
  | `Jmf\Core\Infrastructure\Models\Tenant` | `Jmf\Core\Tenancy\Infrastructure\Models\Tenant` |
  | `Jmf\Core\Application\TenantContext` | `Jmf\Core\Tenancy\Application\TenantContext` |
  | `Jmf\Core\Domain\TenantContextMissingException` | `Jmf\Core\Tenancy\Domain\TenantContextMissingException` |

- **Coletores do Deptrac** passaram de `modules/Core/Domain/` para `modules/Core/[A-Za-z]+/Domain/`.
  O `[A-Za-z]+` casa qualquer submódulo, então acrescentar `Identity/` em F1.6 não exigirá tocar na
  configuração. Sem o ajuste, toda classe de tenancy cairia fora de camada e `Uncovered` deixaria de
  ser 0.
- **`ModuleStructureTest`** passou a exigir `Contracts/` e `Database/` na raiz do Core e as camadas
  dentro de `Tenancy/` — antes exigia o layout plano, que contradizia `§4`.
- **Runbook de testes de arquitetura** corrigido: descrevia o escopo do PHPStan por caminhos de
  camada que nunca corresponderam ao `phpstan.neon` em vigor.

### Não movidos, e por quê

- `CoreServiceProvider.php` — raiz de composição do módulo, conforme `§4`.
- `Core/Database/migrations/` — `§4` posiciona `Database/` no nível do Core, não por submódulo.
- `tests/` — já organizados por conceito em `tests/Feature/Tenancy/`; movê-los para
  `modules/Core/Tests/` é questão distinta da D-27. Só os `use` mudaram.

### Adicionado

- `tests/Architecture/CoreSubmoduleLayoutTest.php` — quatro barreiras: o layout plano não volta;
  toda classe do Core vive em `<Submódulo>/<Camada>/`; namespace espelha diretório; e os artefatos de
  tenancy estão onde o GLOSSARY declara. Provado por mutação — recriar `Jmf\Core\Domain\Tenant`
  reprova dois dos quatro casos.
- **D-27** no DECISION LOG, com o que se moveu, o que não se moveu e por quê.

### Dívida técnica registrada, não paga

- **TD-22** — `CreateTenantAction` gera `uuid` v4; `§6.1.1` exige v7. Mudança de comportamento, não
  estrutural. **A F1.4 nasce com `Str::uuid7()`.**
- **TD-23** — `CreateTenantAction` faz a checagem de idempotência fora da transação (P1-5 da
  auditoria). **A F1.4 não copia esse padrão.**

---

## F1.3.1 — Multi-Tenant Foundation Hardening · 2026-08-21

Subfase corretiva decorrente da auditoria técnica pós-F1.3 sobre o commit `0e1f8e6`.

### Corrigido — CI remoto de `677518b`

Duas falhas que a validação local, feita em Docker no Windows, era estruturalmente incapaz de
enxergar. Ambas da mesma classe: o Windows mascarando semântica de Linux.

- **`vendor/` mascarado pelo bind mount.** O `docker-compose.yml` monta o diretório do projeto sobre
  `/var/www/html` — é o que traz `tests/`, mantidos fora da imagem pelo `.dockerignore`. Num
  checkout limpo o host **não tem** `vendor/`, e o bind mount cobria o `vendor/` que a imagem
  carrega: `queue` e `scheduler` morriam em `require /var/www/html/vendor/autoload.php`. Em dev o
  defeito era invisível porque o host tinha `vendor/` de um `composer install` anterior. O `vendor/`
  voltou a ser volume nomeado no compose base — volume vazio é populado pelo Docker a partir da
  IMAGEM, então o container sempre enxerga o vendor do artefato construído. A corrida de população
  que motivara sua remoção continua resolvida pela ordem de start.
- **`docker-compose.override.yml` removido.** Com o compose base correto, ele era redundante.
- **Init do MySQL derrubando o entrypoint.** `01-create-test-database.sh` usava `set -euo pipefail`
  e estava versionado com modo `100644`. O entrypoint oficial faz `source` de scripts não
  executáveis, e o `set -u` passava a valer para ele: a inicialização abortava em
  `MYSQL_ONETIME_PASSWORD: unbound variable`. No Windows o Docker Desktop reporta 0755 para arquivos
  em bind mount, então o caminho `source` só ocorria no runner Linux. O script deixou de usar `set`
  — protege cada expansão com `${VAR:-}` e checa erro explicitamente — e passou a `100755`.
- **`pull access denied` a cada subida.** `jmf/app` e `jmf/nginx` são imagens locais e não existem em
  registry algum; o Compose tentava puxá-las antes de construir. `pull_policy: build` torna o
  comportamento determinístico e remove ruído que escondia erro real.

### Adicionado — proteção contra a regressão

- `tests/Architecture/ContainerDependencyIntegrityTest.php` — reprova, em tempo de teste, um compose
  que monte o projeto sobre `/var/www/html` sem volume nomeado em `vendor/`; verifica também que os
  três papéis declaram a mesma imagem, que artefatos gerados não vêm do host, que `queue` e
  `scheduler` esperam `app` healthy, e que imagem local nunca é buscada em registry.
- Passo de CI que confirma `vendor/autoload.php` em `app`, `queue` e `scheduler` **antes** de
  qualquer suíte — a falha anterior só aparecia no meio da execução, com uma mensagem que não
  apontava para volume nenhum.

### Corrigido

- **Migrations de módulo não eram descobertas.** `modules/Core/Database/migrations/` não era
  registrado por nenhum ServiceProvider: `php artisan migrate` aplicava apenas as 3 migrations do
  esqueleto Laravel e a tabela `tenants` nunca era criada em ambiente novo. Em consequência, 20 dos
  48 testes falhavam e o CI estava vermelho em `main`. `loadMigrationsFrom()` passou a ser chamado
  pelos **13** ServiceProviders de módulo.
- **`TenantContext` vazava entre jobs.** O tenant era guardado em `private static ?int`, que
  sobrevive ao fim de um job dentro de `queue:work`: um job sem contexto próprio herdava o tenant do
  anterior, em silêncio. O estado passou para instância com escopo de container, somada ao
  `TenantContextLifecycle`, que limpa o contexto antes e depois de cada job — inclusive quando o job
  termina em exceção.
- **Suíte não hermética.** Sem `RefreshDatabase`, os testes escreviam no banco de desenvolvimento e
  deixavam registros entre execuções (32 linhas em `tenants` após duas execuções). A suíte passou a
  usar `RefreshDatabase` contra um banco dedicado `jmf_testing`.
- **Ambiente da suíte era o de desenvolvimento.** O `<env force="true">` do PHPUnit não escreve em
  `$_SERVER`, de onde o Laravel lê `env()`, e o container exporta `DB_*` e `QUEUE_CONNECTION` como
  variáveis reais. Os jobs iam para o Redis de desenvolvimento e nunca executavam. Resolvido em
  `tests/bootstrap.php`.
- **Corrida na subida do Docker.** `app`, `queue` e `scheduler` partiam simultaneamente disputando a
  população inicial dos volumes nomeados compartilhados, com falha intermitente
  `failed to mkdir .../storage/framework: file exists`. `queue` e `scheduler` passaram a depender de
  `app` saudável.
- **Deptrac não avaliava nada.** Reportava `Allowed 0 / Uncovered 0`: os coletores usavam regex
  ancorado em caminho relativo, que nunca casa com o caminho absoluto entregue pela ferramenta, e o
  `ruleset` estava num formato que o Deptrac não lê. Passou a avaliar **81** dependências reais com
  **0** uncovered.
- **Regra do Deptrac nas camadas erradas.** "Measurement pode importar Opportunity Contracts" estava
  escrita como `OpportunityIntelligence → OpportunityContracts` e não mencionava Measurement.
- **Barreiras arquiteturais tautológicas.** `test_prohibition_8_tenant_context_structure` era
  `assertTrue(true)` — a barreira de isolamento multi-tenant não verificava nada. Outras seis
  verificavam a presença de frases de comentário dentro do `deptrac.yaml`.
- **Teste de mutação do global scope não testava mutação.** O teste que deveria provar a necessidade
  do escopo consultava via `DB::table()`, que nunca teve escopo.
- **`markTestSkipped` escondendo estrutura ausente** em `DomainPurityTest`.
- **`identity_salt` gravado como `random_bytes(255)` cru.** O valor não é UTF-8 válido, então
  `json_encode()` sobre o model `Tenant` falhava com *Malformed UTF-8*; o campo estava em
  `$fillable`, aceitando sal vindo de payload externo; e estava fora de `$hidden`, elegível a sair
  em resposta JSON. Passou a ser gerado pela plataforma no `creating` do model (32 bytes, fora do
  mass assignment), guardado **cifrado** com a cifra autenticada do Laravel, oculto na serialização
  e imutável após a criação — trocar o sal invalidaria silenciosamente todas as identity keys já
  gravadas. Tamanho e tipo de coluna decididos em **D-26**.
- **Esquema de `identity_salt` incoerente entre as três fontes:** `SYSTEM_DESIGN §7.1` e a ADR-0002
  declaravam `VARBINARY(255)`, e a migration produzia `BLOB` — e `VARBINARY(255)` era incompatível
  com o `cifrado` da própria linha do `§7.1`, já que o envelope cifrado de 32 bytes ocupa 256
  caracteres. As três fontes foram alinhadas em `VARBINARY(512)` — ver D-26.

### Adicionado

- `Jmf\Core\Tenancy\Infrastructure\Queue\TenantContextLifecycle` — ciclo de vida do contexto de tenant sobre
  `JobProcessing`, `JobProcessed`, `JobExceptionOccurred` e `JobFailed`.
- `TenantContext::runFor()` — ciclo `resolve → set → executar → clear` com `finally`.
- `tests/Feature/Tenancy/QueueTenantIsolationTest.php` — 7 casos de isolamento entre jobs, incluindo
  ciclo real de worker e limpeza após exceção.
- `tests/Feature/Tenancy/ModuleMigrationDiscoveryTest.php` — 5 casos protegendo a descoberta de
  migrations modulares contra regressão.
- `tests/Feature/Tenancy/MigrationReversibilityTest.php` — ciclo `fresh → rollback → migrate`,
  fechando o item de DoD "migrations reversíveis (`down()` testado)".
- `tests/Architecture/DeptracEnforcementTest.php` — prova que o Deptrac avalia dependências reais e
  que uma violação o faz reprovar. A violação sintética é criada e destruída dentro do teste.
- `tests/Feature/Tenancy/TenantIdentitySaltTest.php` — 15 casos cobrindo geração, entropia,
  persistência cifrada, mass assignment, imutabilidade e serialização de `identity_salt`.
- `Tenant::identitySalt()` — leitura explícita do sal cru para o HMAC de F2.9.
- **D-26** no DECISION LOG: tamanho, cifra e tipo de coluna de `identity_salt`.
- Meta-barreira `test_architecture_barriers_are_not_tautological`, que reprova `assertTrue(true)`,
  `doesNotPerformAssertions` e `markTestSkipped()` em `tests/Architecture`.
- Banco de teste dedicado `jmf_testing`, criado por `docker/mysql/initdb/01-create-test-database.sh`.
- `tests/bootstrap.php` — fonte única do ambiente da suíte.
- `timeout-minutes` em todos os jobs do CI; passo de CI que prova a descoberta de migrations em
  ambiente novo.

### Alterado

- `qossmic/deptrac-shim` (abandonado; parser sem suporte a PHP 8.3) substituído por
  `qossmic/deptrac ^2.0`. `symfony/yaml` adicionado como dependência de teste.
- `deptrac.yaml` reescrito: Core decomposto nas camadas de `ARCHITECTURE.md §5.4`, camada `Framework`
  criada para verificar a proibição #6 por ferramenta, `app/` incluído nos paths.
- `tests/Architecture` registrado como testsuite no `phpunit.xml`; o CI passou a invocar
  `--testsuite=Architecture` em vez de enumerar arquivos.
- Cobertura do PHPUnit passou a incluir `modules/`, que antes ficava de fora.
- `modules/Integration/Database/migrations/` criado, para que a anatomia de `§5.4` valha para todos
  os módulos.

### Dívida técnica

- **TD-20** — `Application` do Core depende diretamente do model Eloquent em `Infrastructure`.
  Declarada explicitamente no `ruleset` do Deptrac.
- **TD-21** — `qossmic/deptrac` foi marcado como abandonado; o pacote mantido passou a ser
  `deptrac/deptrac`. A migração não foi feita aqui de propósito: é troca de nome de pacote, não de
  configuração, e não corrige falha em aberto.

### Risco residual conhecido

- `SYSTEM_DESIGN §35.3` especifica `AES-256-GCM` para a cifra autenticada; `config/app.php` usa
  `AES-256-CBC`, o padrão do Laravel. A divergência é anterior a esta subfase e atinge toda a cifra
  de PII prevista para F2.x, não só o sal. Registrada em D-26 para decisão própria antes de F2.9.

---

## F1.3 — Tenant e TenantContext · 2026-08-18 *(resumo retroativo)*

### Adicionado

- Entidade `Tenant`, enum `TenantStatus`, migration `create_tenants_table`.
- `TenantContext`, `TenantResolver`, `TenantContextMissingException`.
- Trait `BelongsToTenant` com global scope e preenchimento automático de `tenant_id`.
- Actions `CreateTenantAction`, `SuspendTenantAction`, `ArchiveTenantAction`.
- Eventos `TenantCreated`, `TenantSuspended`; comando `jmf:tenant:create`.
- `docs/adr/0002-multi-tenancy-strategy.md`.

> A subfase foi declarada concluída sem que a migration fosse descoberta pelo `migrate` e com o
> contexto de tenant em estado estático de processo. Fechada pela F1.3.1.

---

## F1.2 — Estrutura modular e testes de arquitetura · 2026-08-18 *(resumo retroativo)*

### Adicionado

- 5 módulos principais e 13 ServiceProviders registrados em `bootstrap/providers.php`.
- Deptrac, PHPStan nível 8, Pint e Rector.
- Testes de arquitetura: estrutura modular, léxico do Core, pureza do Domain, barreiras.

---

## F1.1 — Ambiente Docker e esqueleto Laravel 12 · 2026-08-18 *(resumo retroativo)*

### Adicionado

- Ambiente Docker de 6 serviços (nginx, app, queue, scheduler, mysql, redis) com health checks.
- `GET /health/live` e `GET /health/ready` com `HealthCheckService`.
- Heartbeat em Redis para `queue` e `scheduler`; comando `jmf:heartbeat-check`.
- CI: build da imagem, suíte dentro do container, lint OpenAPI (Spectral), scan de segredos
  (Gitleaks).

---

## FASE 0 — Product Definition · 2026-08-18 *(resumo retroativo)*

### Adicionado

- `docs/GLOSSARY.md` e `docs/glossary/forbidden-core-terms.txt`.
- 23 JSON Schemas de eventos canônicos v1 em `docs/events/v1/`, com catálogo e exemplos.
- `docs/FOUNDATION_ACCEPTANCE.md`.
- `docs/openapi/v1.yaml` — contrato OpenAPI 3.1 com 45 paths e 46 operações.
- `docs/adr/0000-product-decisions-foundation.md`, `docs/adr/0001-modular-boundaries.md`.
