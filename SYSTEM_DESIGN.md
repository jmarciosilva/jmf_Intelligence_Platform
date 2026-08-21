# JMF Intelligence Platform — SYSTEM_DESIGN

**Status:** Design de Sistema — contratos técnicos concretos
**Versão:** 1.0.4
**Data:** 17/08/2026
**Stack:** PHP 8.3+ · Laravel 12 · MySQL 8 · Redis 7 · Nginx · Docker / Docker Compose
**Vertical piloto:** Marketplace — Feira Esquerda Livre (D-01)
**Fontes de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md` · `ARCHITECTURE.md` (v1.1) · `ROADMAP.md` (v1.1)
**Documento seguinte:** implementação, a partir de F0.1

**Histórico de revisões**

| Versão | Data | Alteração |
|---|---|---|
| 1.0 | 17/08/2026 | Versão inicial. Transforma `ARCHITECTURE.md` v1.1 e `ROADMAP.md` v1.1 em schema de tabelas, contratos de API, envelope e catálogo de eventos, contratos de módulo, política de filas/transações/cache/observabilidade, estratégia de testes e topologia Docker. Consome as decisões D-01 a D-25, incluindo D-12 (curadoria pelo tenant), D-13 (`catalog.searched`) e D-14 (Seller Intelligence adiado). |
| **1.0.1** | 17/08/2026 | **Revisão cirúrgica de seis pontos, sem alteração de escopo, stack ou decisões aprovadas.** (1) Constraints `UNIQUE` + `NULL` corrigidas: deduplicação de `opportunities` e claim único de curadoria passam a usar coluna gerada sentinela (`is_open`/`is_active`) — a premissa anterior de que `closed_at`/`released_at` nulos garantiriam unicidade era falsa em MySQL (SD-08, SD-09 revistas). (2) Removida a unicidade por oportunidade em `opportunity_reviews`: o histórico de decisões humanas passa a ser multi-linha, com `adjusted → approved` preservado (SD-17). (3) `event_id` determinístico do adapter passa de `uuidv7_from(sha256(...))` para **UUID v5 namespaced** (SD-18). (4) PII em `event_records`/`dead_letter_events` passa a ser **selada por campo**, com classificação declarativa `x-jmf-pii` no JSON Schema (SD-19) — fecha a contradição entre a política de PII e o armazenamento do payload bruto. (5) `publication_mode` `auto`/`auto_with_limits` permanece modelado, porém **não ativável na Foundation** (`422 capability_not_available`, SD-20). (6) Testes de concorrência, histórico, UUID, PII e publicação adicionados em `§38.3.1`. |
| **1.0.2** | 17/08/2026 | `ClaimManager` passa a recuperar claims temporalmente vencidos de forma **síncrona e concorrente-safe** (`UPDATE` condicional + retentativa do `INSERT`, SD-21); `ExpireStaleClaimsJob` permanece como **housekeeping preventivo**, sem ser autoridade para liberar item vencido; teste de corrida sobre claim vencido adicionado (`§38.3.1`); exceção restrita à regra `tenant_id`-first documentada para constraints baseadas em PK global já tenant-bound (`§12.1.1`, SD-22). |
| **1.0.3** | 17/08/2026 | Correção documental de consistência, sem alteração de mecanismo. `ix_rc_expiring` passa a `(tenant_id, is_active, expires_at)` — é índice de **acesso** (varredura por tenant do `ExpireStaleClaimsJob`) e estava contradizendo a regra 1 de `§12.1` e a própria `§12.1.1`. Explicitada em `§12.1.1` a separação `EXCEÇÃO DE CONSTRAINT ≠ EXCEÇÃO DE ÍNDICE DE ACESSO`, com as três chaves de `review_claims` como demonstração. Contrato do `ClaimManager`, testes e SD-09/SD-21/SD-22 auditados e mantidos sem alteração. |
| **1.0.4** | 17/08/2026 | **Revisão da estratégia Docker** (`§39`), sem alteração de stack, escopo ou arquitetura. `.dockerignore` especificado como obrigatório, com contrato de exclusões (`§39.3.1`) — estava ausente nos quatro documentos. Migration retirada do `entrypoint.sh` e definida como passo **one-shot** do deploy, com sequência de deploy e rollback declarada (`§39.4.1`) — o modelo anterior colidia com `--scale queue=N`. Limite e rotação do driver de log declarados (`§39.4.2`). Backup por `mysqldump` contra o serviço `mysql`, nunca cópia a quente do volume (`§39.4.3`). Regras invioláveis 11 a 13 acrescentadas. |

> Este documento define **o contrato**: nomes definitivos de tabela e coluna, tipos, índices, chaves, rotas, payloads, códigos de erro, envelope de evento, assinaturas de serviço e limites operacionais. Ele não contém implementação — nenhuma linha de código de aplicação é criada nesta etapa. Onde `ARCHITECTURE.md` diz *"como será quando existir"* e `ROADMAP.md` diz *"quando"*, este documento diz **"exatamente o quê"**.

---

## Índice

**PARTE I — FUNDAÇÃO TÉCNICA**
1. [Escopo, princípios e como ler](#1-escopo-princípios-e-como-ler)
2. [Stack tecnológica e dependências](#2-stack-tecnológica-e-dependências)
3. [Estrutura de diretórios e namespaces](#3-estrutura-de-diretórios-e-namespaces)
4. [Domain boundaries e regras de importação](#4-domain-boundaries-e-regras-de-importação)
5. [Camadas — Domain, Application, Infrastructure, Presentation](#5-camadas--domain-application-infrastructure-presentation)

**PARTE II — MODELO DE DADOS**

6. [Convenções universais de persistência](#6-convenções-universais-de-persistência)
7. [Schema — Core](#7-schema--core)
8. [Schema — Intelligence](#8-schema--intelligence)
9. [Schema — Measurement](#9-schema--measurement)
10. [Schema — Analytics, Privacidade e Operação](#10-schema--analytics-privacidade-e-operação)
11. [Schema — Vertical Pilot Adapter](#11-schema--vertical-pilot-adapter)
12. [Índices, foreign keys e particionamento](#12-índices-foreign-keys-e-particionamento)
13. [Diagramas de entidade](#13-diagramas-de-entidade)

**PARTE III — CONTRATO DE API**

14. [Versionamento e convenções gerais](#14-versionamento-e-convenções-gerais)
15. [Autenticação](#15-autenticação)
16. [Autorização — scopes × papéis](#16-autorização--scopes--papéis)
17. [Requisição padrão e response envelope](#17-requisição-padrão-e-response-envelope)
18. [Paginação, filtros e ordenação](#18-paginação-filtros-e-ordenação)
19. [Erros e códigos HTTP](#19-erros-e-códigos-http)
20. [Validação](#20-validação)
21. [Idempotência HTTP](#21-idempotência-http)
22. [Rate limit](#22-rate-limit)
23. [Mapa de rotas](#23-mapa-de-rotas)
24. [Payloads de referência](#24-payloads-de-referência)

**PARTE IV — EVENTOS**

25. [Envelope canônico e correlação](#25-envelope-canônico-e-correlação)
26. [Catálogo de eventos e schemas de payload](#26-catálogo-de-eventos-e-schemas-de-payload)
27. [Registry, versionamento e evolução de schema](#27-registry-versionamento-e-evolução-de-schema)
28. [Ingestão](#28-ingestão)

**PARTE V — PROCESSAMENTO E PLATAFORMA**

29. [Filas, jobs, retry, failed jobs e dead letter](#29-filas-jobs-retry-failed-jobs-e-dead-letter)
30. [Scheduler](#30-scheduler)
31. [Transações, commit e rollback](#31-transações-commit-e-rollback)
32. [Cache](#32-cache)
33. [Observabilidade e logging](#33-observabilidade-e-logging)
34. [Audit log](#34-audit-log)
35. [Segurança](#35-segurança)
36. [LGPD e retenção](#36-lgpd-e-retenção)

**PARTE VI — FLUXOS DE REFERÊNCIA**

37. [Fluxos e diagramas](#37-fluxos-e-diagramas)

**PARTE VII — QUALIDADE**

38. [Testes, factories e seeders](#38-testes-factories-e-seeders)

**PARTE VIII — EXECUÇÃO**

39. [Docker](#39-docker)

**ANEXOS**

- [A — Contratos publicados por módulo](#anexo-a--contratos-publicados-por-módulo)
- [B — Rastreabilidade ROADMAP → SYSTEM_DESIGN](#anexo-b--rastreabilidade-roadmap--system_design)
- [C — Decisões de design deste documento](#anexo-c--decisões-de-design-deste-documento)
- [D — Checklist de conformidade](#anexo-d--checklist-de-conformidade)

---
---

# PARTE I — FUNDAÇÃO TÉCNICA

## 1. Escopo, princípios e como ler

### 1.1 O que este documento decide

| Decide aqui | Não decide aqui |
|---|---|
| Nome, tipo, nulidade, default e índice de **cada coluna** | Estratégia de negócio, precificação, contrato comercial |
| **Rotas definitivas**, verbos, códigos HTTP, payload de request e response | Layout de painel web (é cliente da API — `ARCHITECTURE.md §32.1`) |
| **Envelope de evento** e schema de payload de cada evento canônico | Vocabulário interno dos módulos verticais não construídos |
| **Assinaturas** das interfaces publicadas por cada módulo | Implementação dessas interfaces |
| Política de fila, retry, transação, cache, log, auditoria e retenção | Tuning de produção medido (F10.2, com carga real) |
| Topologia Docker e catálogo de variáveis de ambiente | Provisionamento da VPS (F10.1) |

### 1.2 Marcação de status

Cada bloco herda o status definido em `ARCHITECTURE.md §1.5`:

| Marca | Significado |
|---|---|
| **`[F]`** | **Foundation** — `IMMEDIATE IMPLEMENTATION REQUIREMENT`. Entra no caminho crítico até F8.5. |
| **`[E]`** | **Expansão** — especificado aqui porque a forma já está decidida, implementado em F4, F5, F9 ou F10. |
| **`[C]`** | **`ARCHITECTURAL CAPABILITY`** — a porta fica aberta; nada é construído agora. |

Uma tabela marcada `[E]` **não é criada** na Foundation: sua migration pertence à subfase indicada. Especificá-la agora existe para uma razão só — garantir que as tabelas `[F]` não fechem a porta para ela.

### 1.3 Regras que este documento não pode violar

Herdadas de `ARCHITECTURE.md §1.4` e verificadas por teste automatizado (F1.2):

1. Nenhum nome de tabela, coluna, rota, enum ou evento do Core contém vocabulário de setor (`§3.3`).
2. Toda tabela de dado tem `tenant_id` e todo índice composto começa por ele.
3. Toda escrita externa é idempotente.
4. Todo resultado de inteligência tem `reasons` não vazio.
5. Nenhuma classe de `Domain/` conhece Eloquent, HTTP, fila, cache ou container.
6. O Core não importa Intelligence, Measurement nem Verticals.

### 1.4 Diagrama 1 — Arquitetura geral

```mermaid
flowchart TB
    subgraph EXT["APLICAÇÕES INDEPENDENTES (fora da plataforma)"]
        FEIRA["Feira Esquerda Livre<br/>vertical piloto — D-01"]
        OUTRAS["LucraOne · CRM · Corretora · Clube do Salão · Curadoria<br/>(previstas, não construídas)"]
    end

    subgraph EDGE["BORDA — modules/Integration/Api"]
        NGX["nginx<br/>TLS · limite de payload"]
        MW["Middleware pipeline<br/>RequestId → ApiKeyAuth → TenantContext → Scope → RateLimit → Idempotency"]
    end

    subgraph VERT["modules/Verticals/Marketplace — ACL"]
        TR["FeiraEventTranslator<br/>7 eventos → linguagem canônica"]
        MKT[("mkt_* — tabelas do módulo")]
    end

    subgraph CORE["modules/Core"]
        ING["Ingestion<br/>event_records · EventSchemaRegistry"]
        CAN["CanonicalData<br/>customers · products · transactions<br/>sessions · interactions · product_interactions"]
        IDN["Identity & Tenancy<br/>tenants · applications · api_keys · users · memberships"]
        PLT["Platform<br/>audit_entries · jobs · dead_letter · cache · logging"]
    end

    subgraph INTEL["modules/Intelligence"]
        CI["Customer [F]<br/>customer_features · intelligence_results"]
        PI["Product [E]"]
        MI["Market [E]"]
        OI["Opportunity [F]<br/>opportunities · reviews · claims"]
    end

    MEA["modules/Measurement [F]<br/>impressions · clicks · conversions<br/>attribution_records · prediction_outcomes"]

    FEIRA -->|"POST /api/v1/verticals/marketplace/events"| NGX
    OUTRAS -.->|"POST /api/v1/events"| NGX
    NGX --> MW
    MW --> TR
    MW --> ING
    TR --> ING
    TR --> MKT
    ING --> CAN
    CAN --> CI
    CI --> OI
    PI -.-> OI
    MI -.-> OI
    OI --> MEA
    MEA --> CI
    CORE --- PLT
    INTEL --> MW
    MEA --> MW
    MW -->|"inteligência · oportunidades · resultado"| EXT

    style CORE fill:#0b3d2e,color:#fff
    style INTEL fill:#123a5c,color:#fff
    style VERT fill:#4a3410,color:#fff
    style MEA fill:#3d1b45,color:#fff
```

---

## 2. Stack tecnológica e dependências

### 2.1 Runtime

| Componente | Versão fixada | Onde é fixada |
|---|---|---|
| PHP | **8.3.x** (mínimo 8.3, imagem fixa a minor) | `docker/app/Dockerfile` |
| Laravel | **12.x** | `composer.json` (`^12.0`) |
| MySQL | **8.0.x** | `docker-compose.yml` (tag explícita, nunca `latest`) |
| Redis | **7.x** (alpine) | `docker-compose.yml` |
| Nginx | **1.27 alpine** | `docker/nginx/Dockerfile` |
| Docker Compose | schema v3.8+ | arquivos de compose |

**Extensões PHP obrigatórias na imagem:** `pdo_mysql`, `redis`, `bcmath`, `intl`, `opcache`, `pcntl`, `mbstring`, `openssl`, `json`, `sodium` (cifra), `zip` (import/export F10.4).

> `sodium` é adicionada à lista de `ARCHITECTURE.md §37.3` por uma razão concreta: `libsodium` fornece a comparação em tempo constante (`sodium_memcmp`) exigida em `§15` e a base de cifra autenticada usada em `§35` deste documento. Não é dependência nova de produto — é extensão de base do PHP.

### 2.2 Dependências de produção (`require`)

Regra aplicada: **nenhuma dependência sem justificativa e sem alternativa considerada.**

| Pacote | Para quê | Por que não escrever à mão | Fase |
|---|---|---|---|
| `laravel/framework: ^12.0` | Framework | — | F1.1 |
| `laravel/sanctum: ^4` | Token/sessão de **usuário humano** (`ARCHITECTURE.md §15`) | Gestão de token com revogação, hashing e expiração é código de segurança sensível | F1.6 |
| `opis/json-schema: ^2.4` | Validar payload de evento contra os JSON Schemas de F0.3 (draft 2020-12) | O contrato **é** JSON Schema (`§18.7`); escrever um validador seria reimplementar uma especificação pública | F2.1 |
| `league/csv: ^9` | Exportação de dados do titular em CSV (LGPD, `§31.2`) | Escape de CSV correto é fonte clássica de bug e de injeção de fórmula | F10.4 |

**Já disponíveis via framework — não são dependências novas:** `ramsey/uuid` (UUID v7 por `Str::uuid7()` e **UUID v5 namespaced** por `Uuid::uuid5()`, exigido em `§11.1.1`), `nesbot/carbon` (tempo), `symfony/*` (HTTP), `monolog` (log), `predis` **não** é usado — a extensão `redis` (phpredis) é a escolhida, por desempenho e por já estar na imagem.

**Deliberadamente rejeitadas:**

| Pacote | Motivo da rejeição |
|---|---|
| `spatie/laravel-permission` | Os papéis são **fixos** (`§13.1`, seis papéis) e a autorização é de três checagens encadeadas (`§16`). Um pacote de RBAC genérico traria tabelas e conceitos que não usamos e uma segunda fonte de verdade de permissão. |
| `laravel/horizon` | Painel de fila é ergonomia de operação — `CAPABILITY` (TD-19). Métrica de profundidade de fila é entregue por `QueueDepthGauge` (F1.11). |
| `laravel/telescope` | Ferramenta de debug que grava payloads — risco direto de PII em repouso (`§30`, `§31`). Proibida inclusive em desenvolvimento com dado real. |
| Qualquer pacote de ML/estatística | `ARCHITECTURE.md §38`, decisão 6. Nenhuma fase deste roadmap. |
| ORM/repositório genérico | `§1.1` — repositórios genéricos estão na lista do que não entra. |
| Broker externo (Kafka/RabbitMQ) | `§38`, decisão 3. |

### 2.3 Dependências de desenvolvimento (`require-dev`)

| Pacote | Papel | Gate de CI |
|---|---|---|
| `pestphp/pest: ^3` + `pestphp/pest-plugin-laravel` | Suíte de testes (PHPUnit por baixo — compatível com `§34.4`) | ✅ bloqueante |
| `larastan/larastan: ^3` | PHPStan **nível 8** em `Domain/` e `Application/` | ✅ bloqueante |
| `qossmic/deptrac-shim` | Testes de arquitetura: camadas e dependências entre módulos (`§9`) | ✅ bloqueante |
| `laravel/pint` | Estilo | ✅ bloqueante |
| `rector/rector` | Modernização controlada | ⚠️ informativo |
| `hotmeteor/spectator` | **Teste de contrato** OpenAPI ↔ implementação (`§32.1`, item 4) | ✅ bloqueante |
| `roave/security-advisories` (dev, `dev-latest`) | Bloqueia instalação de versão com CVE conhecido | ✅ bloqueante |

**Escolha de framework de teste:** **Pest**, com PHPUnit como motor. Justificativa: `ROADMAP.md` exige um número alto de testes de comportamento com dataset (RFM, máquinas de estado, tradução vertical); `dataset()` do Pest reduz o custo de escrever exatamente esses. Testes de arquitetura usam Deptrac (arquivo de configuração), não a API de arquitetura do Pest — Deptrac gera relatório de violação legível e é mais expressivo para as 14 proibições de `§9`.

### 2.4 Ferramentas fora do PHP

| Ferramenta | Uso | Fase |
|---|---|---|
| `spectral` (npx, no CI) | Lint do `docs/openapi/v1.yaml` | F1.1 |
| `gitleaks` (binário no CI) | Scan de segredos — **bloqueia o merge** | F1.1 |
| `mysqldump` + `gzip` + `age`/`gpg` | Backup cifrado (F10.7) | F10.7 |

---

## 3. Estrutura de diretórios e namespaces

### 3.1 Mapa PSR-4

O prefixo de vendor é **`Jmf`** (`ROADMAP.md`, convenções de nomenclatura). Todo módulo é um pacote local carregado por `composer.json`:

```json
{
  "autoload": {
    "psr-4": {
      "App\\": "app/",
      "Jmf\\Core\\": "modules/Core/",
      "Jmf\\Intelligence\\Customer\\": "modules/Intelligence/Customer/",
      "Jmf\\Intelligence\\Product\\": "modules/Intelligence/Product/",
      "Jmf\\Intelligence\\Market\\": "modules/Intelligence/Market/",
      "Jmf\\Intelligence\\Opportunity\\": "modules/Intelligence/Opportunity/",
      "Jmf\\Measurement\\": "modules/Measurement/",
      "Jmf\\Integration\\": "modules/Integration/",
      "Jmf\\Verticals\\Marketplace\\": "modules/Verticals/Marketplace/"
    }
  },
  "autoload-dev": {
    "psr-4": {
      "Tests\\": "tests/",
      "Jmf\\Core\\Tests\\": "modules/Core/Tests/"
    }
  }
}
```

### 3.2 Árvore de diretórios — estado ao fim da Foundation

Apenas o que existe fisicamente ao fim de F8.5. Diretórios de módulos `[E]`/`[C]` **não são criados vazios** (`ROADMAP.md` F6.3: "nenhuma classe vazia é criada").

```text
F:\PROJETO-JMF-INLELLIGENCE-PLATFORM
├── ARCHITECTURE.md · PRODUCT_VISION_*.md · ROADMAP.md · SYSTEM_DESIGN.md · CHANGELOG.md
├── docker/
│   ├── app/{Dockerfile,entrypoint.sh,php.ini,opcache.ini,www.conf}
│   ├── nginx/{Dockerfile,conf.d/app.conf}
│   ├── mysql/conf.d/jmf.cnf
│   └── redis/redis.conf
├── docker-compose.yml · docker-compose.prod.yml · .env.example · .dockerignore
├── app/                                  # casca fina do framework
│   ├── Providers/{AppServiceProvider,ModuleServiceProvider}.php
│   ├── Http/Middleware/                  # apenas middleware transversal
│   └── Exceptions/Handler.php
├── modules/
│   ├── Core/
│   │   ├── Contracts/                    # ÚNICO ponto importável por outros módulos
│   │   │   ├── Tenancy/{TenantContextInterface,TenantRepositoryInterface}.php
│   │   │   ├── Ingestion/{EventIngestorInterface,EventSchemaRegistryInterface}.php
│   │   │   ├── CanonicalData/{CustomerReaderInterface,ProductReaderInterface,
│   │   │   │                 TransactionReaderInterface,InteractionReaderInterface}.php
│   │   │   ├── Platform/{AuditLoggerInterface,CorrelationInterface,CacheKeyFactoryInterface}.php
│   │   │   └── Dto/                      # DTOs imutáveis publicados
│   │   ├── Tenancy/{Domain,Application,Infrastructure,Http,Console}/
│   │   ├── Identity/{Domain,Application,Infrastructure,Http,Console}/
│   │   ├── Ingestion/{Domain,Application,Infrastructure,Http,Jobs}/
│   │   ├── CanonicalData/{Domain,Application,Infrastructure,Http,Jobs}/
│   │   ├── Platform/{Audit,Logging,Jobs,Cache,Health}/
│   │   ├── Database/{migrations,factories,seeders}/
│   │   ├── Config/core.php
│   │   ├── Tests/{Unit,Integration,Feature}/
│   │   └── CoreServiceProvider.php
│   ├── Intelligence/
│   │   ├── Customer/{Contracts,Domain,Application,Infrastructure,Http,Jobs,
│   │   │             Config/rulesets,Database,Tests}/ + CustomerIntelligenceServiceProvider.php
│   │   └── Opportunity/{Contracts,Domain,Application,Infrastructure,Http,Jobs,
│   │                    Curation,Config/rulesets,Database,Tests}/ + OpportunityServiceProvider.php
│   ├── Measurement/{Contracts,Domain,Application,Infrastructure,Attribution,Http,Jobs,
│   │                Database,Tests}/ + MeasurementServiceProvider.php
│   ├── Integration/
│   │   ├── Api/{Envelope,Pagination,Errors,Idempotency,RateLimit,Middleware,Resources}/
│   │   └── IntegrationServiceProvider.php
│   └── Verticals/Marketplace/
│       ├── Contracts/ Translators/ Domain/ Application/ Http/ Jobs/ Config/
│       ├── Database/migrations/          # somente tabelas mkt_*
│       ├── Tests/{Unit,Contract,Integration}/
│       └── MarketplaceServiceProvider.php
├── routes/{api_v1.php,health.php,console.php}
├── database/{migrations,seeders}/        # apenas infraestrutura do framework
├── tests/{Architecture,Integration,Smoke,Support}/
├── docs/
│   ├── adr/ openapi/ events/v1/ glossary/ runbooks/ intelligence/ measurement/
│   ├── curation/ verticals/
│   └── GLOSSARY.md · CANONICAL_ENTITIES.md · API_CONVENTIONS.md · AUTHORIZATION.md
│       AUDIT.md · JOBS.md · INGESTION.md · IDEMPOTENCY.md · OBSERVABILITY.md
│       PII_HANDLING.md · RETENTION.md · FEATURES.md · INTELLIGENCE_CONTRACT.md
├── deptrac.yaml · phpstan.neon · pint.json · rector.php · phpunit.xml
└── tools/ci/
```

**Módulos não criados na Foundation** (`ROADMAP.md` F6.3 e D-14): `Intelligence/Product`, `Intelligence/Market`, `Verticals/{Retail,Insurance,Crm,Beauty,Affiliate}`. Seus namespaces já estão **reservados** em `§4.2` — o diretório nasce junto com o primeiro consumidor real.

### 3.3 Convenções de nome

| Item | Convenção | Exemplo |
|---|---|---|
| Namespace de módulo | `Jmf\<Modulo>[\<Submodulo>]` | `Jmf\Core\Tenancy`, `Jmf\Intelligence\Customer` |
| Classe de domínio | Substantivo singular | `Opportunity`, `RfmScore` |
| Value Object | Substantivo, imutável, `final readonly` | `Money`, `Confidence`, `ScoreValue` |
| Action / Use case | Verbo imperativo + `Action`, método público único `execute()` | `IngestEventBatchAction::execute()` |
| Service | Substantivo de papel + sufixo de função | `EnvelopeValidator`, `RfmCalculator` |
| Job | Verbo + `Job` | `ProcessEventJob` |
| Evento de domínio (interno) | Substantivo + particípio | `ScoreUpdated` |
| Evento canônico (API) | `<entidade>.<ação_passada>` | `catalog.searched` |
| Tabela do Core / Intelligence / Measurement | `snake_case` plural, **sem prefixo** | `event_records`, `opportunities` |
| Tabela de vertical | prefixo de 3 letras + `_` | `mkt_event_mappings` |
| Coluna | `snake_case`; sufixos padronizados (`_at`, `_id`, `_hash`, `_encrypted`, `_json` nunca) | `occurred_at`, `email_encrypted` |
| Enum PHP | `PascalCase` singular, backed por `string` | `TransactionKind: string` |
| Rota | `/api/v1/<recurso-kebab>` | `/api/v1/customer-profiles` |
| Código de erro | `snake_case` estável | `unsupported_schema_version` |
| Chave de cache | `§32.2` | `jmf:v1:t42:customer:score:991:r3` |
| Migration | `AAAA_MM_DD_HHMMSS_<intenção>` | `2026_01_01_000300_create_event_records_table` |

---

## 4. Domain boundaries e regras de importação

### 4.1 Registro de módulos

Cada módulo publica **um** ServiceProvider, registrado explicitamente em `config/app.php` via `ModuleServiceProvider` (`ARCHITECTURE.md §35.2`). O provider é responsável por, e **somente** por:

1. `bind()` das interfaces de `Contracts/` às implementações de `Infrastructure/`;
2. carregar migrations do próprio módulo (`loadMigrationsFrom`);
3. registrar rotas do próprio módulo dentro do grupo `api/v1` (`§23.1`);
4. registrar comandos artisan e entradas do scheduler;
5. registrar tipos no `OpportunityTypeRegistry`, `ScoringRegistry` e `EventSchemaRegistry` — **apenas o dono do tipo registra**.

Um provider **não** publica configuração de outro módulo, não altera schema alheio e não registra rota fora do seu prefixo.

### 4.2 Namespaces reservados

Reservar o namespace agora é o que impede que a vertical piloto vaze para o Core por falta de lugar próprio (`ARCHITECTURE.md §1.7`).

| Namespace | Status | Cria-se quando |
|---|---|---|
| `Jmf\Core\*` | **[F]** existe | F1.2 |
| `Jmf\Intelligence\Customer` | **[F]** existe | F3.1 |
| `Jmf\Intelligence\Opportunity` | **[F]** existe | F6.1 |
| `Jmf\Measurement` | **[F]** existe | F8.1 |
| `Jmf\Integration` | **[F]** existe | F1.10 |
| `Jmf\Verticals\Marketplace` | **[F]** existe | F2.11 |
| `Jmf\Intelligence\Market` | [E] reservado | F4.1 |
| `Jmf\Intelligence\Product` | [E] reservado | F5.1 |
| `Jmf\Verticals\{Retail,Insurance,Crm,Beauty,Affiliate}` | [C] reservado | Quando houver consumidor real (fora deste roadmap) |
| `Jmf\Intelligence\Seller` | ❌ **não reservado** | **D-14** — Seller Intelligence é capacidade futura do módulo Marketplace Intelligence completo, **não** um quinto Intelligence Domain. Não bloqueia F1.2. |

### 4.3 Matriz de importação executável

A matriz de `ARCHITECTURE.md §8.1` vira configuração de Deptrac. Camadas por namespace, regras por camada:

```yaml
# deptrac.yaml — forma normativa (valores finais no repositório)
deptrac:
  paths: ['./modules', './app']
  layers:
    - name: CoreContracts        # Jmf\Core\Contracts\*
    - name: CoreInternal         # Jmf\Core\* exceto Contracts
    - name: IntelligenceContracts
    - name: IntelligenceInternal
    - name: MeasurementContracts
    - name: MeasurementInternal
    - name: Integration
    - name: VerticalContracts
    - name: VerticalInternal
    - name: DomainPure           # */Domain/*
    - name: Framework            # Illuminate\*, Laravel\*
  ruleset:
    CoreInternal:      [CoreContracts]                         # Core não vê ninguém acima
    IntelligenceInternal: [CoreContracts, MeasurementContracts, IntelligenceContracts]
    MeasurementInternal:  [CoreContracts, IntelligenceContracts]
    VerticalInternal:  [CoreContracts, IntelligenceContracts, MeasurementContracts, VerticalContracts]
    Integration:       [CoreContracts, IntelligenceContracts, MeasurementContracts]
    DomainPure:        []                                       # nada — nem framework
```

| Proibição de `§9` | Verificação |
|---|---|
| 1 · Core importa Vertical | Deptrac: `CoreInternal` não lista `Vertical*` |
| 2 · Core importa Intelligence | Deptrac: idem |
| 3 · Vocabulário vertical no Core | Teste de léxico (`§4.4`) |
| 4 · Importar `Domain`/`Infrastructure` alheios | Deptrac: apenas camadas `*Contracts` são alvo permitido |
| 5 · Vertical importa Vertical | Deptrac: `VerticalInternal` → apenas `VerticalContracts` **do próprio módulo** (regra por token de path) |
| 6 · `Domain` importa framework | Deptrac: `DomainPure` com ruleset vazio |
| 7 · Domínio referencia infra/Docker | Teste de léxico sobre `Domain/` e `Application/` |
| 8 · Query sem tenant | Global scope + teste parametrizado por rota (F1.7) |
| 9 · Migration de vertical altera tabela do Core | Teste que lê as migrations de `modules/Verticals/**` e reprova qualquer `Schema::table()` sobre tabela não prefixada |
| 10 · Regra de negócio em controller | PHPStan: limite de complexidade ciclomática em `Http/Controllers` |
| 11 · HTTP dentro de transação | Teste de integração com cliente HTTP fake que falha se houver transação aberta |
| 12 · Segredo no repositório | `gitleaks` no CI |
| 13 · PII em log | Teste obrigatório de `§34.2`, item 8 |
| 14 · Provider de afiliado no Core | Teste de léxico |

### 4.4 Teste de léxico — fonte de verdade

Arquivo `docs/glossary/forbidden-core-terms.txt`, produzido em F0.2, consumido por F1.2 e estendido em F2.11.

```text
# vocabulário de setor (ARCHITECTURE.md §3.3)
nfce · nfe · sped · apolice · sinistro · cobertura · plano_saude · corretor
agendamento_salao · profissional_salao · magalu · amazon · mercadolivre · shopee
afiliado · affiliate · comissao_afiliado · vendedor_marketplace · seller · pipeline · funil
# vocabulário de processo comercial de setor (v1.1)
lead · proposal · proposta · quote · cotacao · appointment · agendamento
cart · carrinho · checkout · wishlist · renewal · renovacao · claim
# estendido por F2.11 — vocabulário da Feira Esquerda Livre
feira · favorite · favorito · frete · pedido
```

**`policy` — ausência deliberada do arquivo, não omissão.** `ARCHITECTURE.md §3.3` proíbe `policy` **apenas no sentido de apólice de seguro** — proibição **semântica**. A lista acima é **lexical** e *case-insensitive*, e a plataforma usa a palavra legitimamente no sentido técnico dentro de `modules/Core`: `Policy` de autorização por recurso (`ARCHITECTURE.md §16`), `CustomerPolicy`, `TenantPolicy`, `ApplyRetentionPolicyJob` e `retention_policies`. Incluí-la reprovaria a própria arquitetura no teste de F1.2. O sentido setorial continua barrado por **`apolice`**, que está na lista.

**Exceções declaradas** (verificadas como allowlist explícita, nunca por omissão):

| Termo | Onde é permitido | Por quê |
|---|---|---|
| `commission` | `modules/Measurement` — coluna `revenue_records.commission` | Métrica genérica de receita de terceiro (`§3.3`, nota) |
| `offer` | **valor** de `transactions.kind` | Estágio econômico universal, não o substantivo setorial |
| `quote_requested` | **valor** de `product_interactions.intent_type` | Dado, não estrutura |
| `cart_added` | **valor** de `product_interactions.intent_type` | Dado, não estrutura (**D-10**) — `cart` como *conceito ou estrutura* continua proibido |
| `checkout_started` | **valor** de `product_interactions.intent_type` | Idem — `checkout` como *conceito* continua proibido |
| `contract` | **valor** de `transactions.kind` e `conversions.type` | Universal |
| `affiliate` | **valor** de `applications.type` (`ApplicationType`) | Origem declarada de dado, não vertical acoplado ao Core (**D-28**) — `affiliate` como *estrutura, namespace ou diretório* continua proibido |

O teste varre **nome de classe, nome de arquivo, nome de tabela, nome de coluna, nome de rota, constante e valor de enum estrutural** em `modules/Core`. Valores de enum listados na tabela acima são a única exceção.

**Onde a allowlist vive** *(revisto em D-28)*. A fonte única e versionada é
`docs/glossary/allowed-core-enum-values.txt`, consumida diretamente por
`tests/Architecture/CoreLexicalTest.php`; as linhas marcadas como **valor** na tabela acima existem
para leitura humana e há teste que reprova se as duas listas divergirem. Antes da D-28 a tabela era
apenas prosa — o teste **não tinha mecanismo de exceção algum**, e as três exceções com sufixo
(`quote_requested`, `cart_added`, `checkout_started`) passavam por acidente do `\b` do regex, já que
`_` é caractere de palavra. `offer` e `contract`, que são valores isolados, teriam reprovado em F2.7.

**A exceção é por valor exato, e cobre a declaração do case do enum — nome e valor juntos — mais o
literal do valor.** Autorizar `cart_added` não autoriza `cart`. Em qualquer outro lugar do
`modules/Core` — nome de classe, namespace, diretório, identificador ou comentário — o termo
continua proibido.

---

## 5. Camadas — Domain, Application, Infrastructure, Presentation

### 5.1 Responsabilidade e proibições

| Camada | Contém | Nunca contém | Testada com |
|---|---|---|---|
| **`Domain/`** | Entidades de domínio (POPO), Value Objects `final readonly`, enums, invariantes, máquinas de estado, calculadoras de score, exceções tipadas | Eloquent, Facade, Request, Response, Job, Cache, Config, `env()`, `now()` global, nome de container | Unitário puro, sem banco |
| **`Application/`** | Actions (um caso de uso, um `execute()`), orquestração, **fronteira de transação**, autorização de caso de uso, emissão de eventos de domínio | SQL cru, template, formatação HTTP, chamada de rede direta | Integração com banco |
| **`Infrastructure/`** | Models Eloquent, repositórios concretos, mapeadores Domain↔Model, clientes HTTP, adaptadores de cache/fila, cifra | Regra de negócio | Integração |
| **`Http/`** (Presentation) | Controllers finos, FormRequests, Resources, rotas, middleware do módulo | Regra de negócio, query, transação | Feature/contrato |

### 5.2 Fluxo de uma escrita

```mermaid
sequenceDiagram
    participant C as Http/Controller
    participant R as FormRequest
    participant A as Application/Action
    participant D as Domain
    participant I as Infrastructure
    participant DB as MySQL

    C->>R: valida forma (tipos, obrigatoriedade, allowlist)
    R-->>C: DTO validado
    C->>A: execute(Command DTO)
    A->>D: reconstitui agregado + valida invariantes
    D-->>A: ok | DomainException tipada
    Note over A: só agora abre transação (§31)
    A->>I: persiste via repositório
    I->>DB: INSERT/UPDATE
    A->>A: COMMIT
    A-->>C: Result DTO (nunca Model)
    C->>C: Resource → envelope §17
```

**Regra dura:** o controller **nunca** recebe nem devolve um Model Eloquent. A fronteira entre `Application` e `Http` trafega DTOs imutáveis. Isso é o que permite trocar persistência sem tocar em API e testar caso de uso sem HTTP.

### 5.3 Assinatura padrão de uma Action

Especificação de forma — não implementação:

```php
final class IngestEventBatchAction
{
    public function __construct(
        private EnvelopeValidator $envelopeValidator,
        private EventIdempotencyGuard $idempotencyGuard,
        private EventRecordRepository $records,
        private AuditLoggerInterface $audit,
    ) {}

    /** @throws BatchTooLargeException|TenantSuspendedException */
    public function execute(IngestEventBatchCommand $command): IngestEventBatchResult;
}
```

Invariantes de toda Action:
1. Construtor recebe **interfaces**, nunca implementações concretas de outro módulo.
2. Método público único: `execute()`.
3. Recebe um `Command` imutável, devolve um `Result` imutável.
4. Lança **exceção tipada de domínio**, nunca `\Exception` genérica; o mapeamento para HTTP acontece em `§19`.
5. Se abre transação, ela começa e termina dentro do `execute()` (`§31`).

### 5.4 Value Objects normativos

| VO | Invariante | Onde é usado |
|---|---|---|
| `TenantId` | inteiro positivo; nunca vem do corpo da requisição | tudo |
| `Money` | `DECIMAL(18,4)` + `Currency` ISO-4217; soma só entre moedas iguais; **nunca float** | `transactions`, `conversions`, `revenue_records`, `opportunities.estimated_value` |
| `ScoreValue` | `0.00`–`100.00` | `intelligence_results.value` |
| `Confidence` | `0.000`–`1.000` | `intelligence_results.confidence` |
| `Reason` | `code` não vazio, `direction ∈ {+,-}`, `weight ∈ [-1,1]`, `evidence` **sem PII** | todo score |
| `ReasonCollection` | **não pode estar vazia** — invariante que materializa `§4.1` | todo score e toda oportunidade |
| `EventId` | UUID sintaticamente válido (`§6.1.1`) | `event_records` |
| `CorrelationId` | ULID/UUID v7, 26–36 chars | request, job, log, audit |
| `ExternalId` | 1–191 chars, sem espaço em branco nas bordas | `customers`, `products`, `transactions` |
| `IdentityKeyHash` | 32 bytes, HMAC-SHA256 com sal do tenant | `customer_identity_keys` |

`ReasonCollection` vazia lança `EmptyReasonsException` **na construção do objeto**, não na serialização (`ROADMAP.md` F3.1) — é isto que torna "score sem `reasons` é bug" uma impossibilidade estrutural e não uma convenção.
---
---

# PARTE II — MODELO DE DADOS

## 6. Convenções universais de persistência

Estas regras valem para **toda** tabela do projeto. Uma migration que as viole é reprovada em revisão e, onde é automatizável, no teste de arquitetura.

### 6.1 Identificadores

| Tipo de identificador | Definição | Uso |
|---|---|---|
| **PK interna** | `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY` | Chave de junção, FK, ordenação estável. **Nunca exposta na API.** |
| **Identificador público** | `uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL` + `UNIQUE` | Exposto como `id` na API. Gerado como **UUID v7** (`Str::uuid7()`). |
| **Chave natural externa** | `external_id VARCHAR(191)` | Identificador **do sistema de origem**, único por `(tenant_id, application_id, external_id)`. |
| **Identificador de evento** | `event_id CHAR(36) ascii` | UUID válido gerado pelo produtor; único por tenant. Ver `§6.1.1` para a estratégia por tipo de produtor. |

**Por que PK interna + UUID público, e não UUID como PK:** UUID como chave primária de InnoDB degrada a localidade do índice clusterizado e infla toda FK do banco. Auto-increment exposto na API permite enumeração de recursos e vaza volume de negócio. A combinação resolve os dois problemas com o custo de uma coluna e um índice único.

**Por que `CHAR(36)` e não `BINARY(16)`:** a plataforma é depurada por correlação entre banco, log estruturado e resposta de API. Um UUID legível em `SELECT` sem função de conversão vale mais, nesta escala, do que 20 bytes por linha. UUID v7 é ordenado no tempo, então a localidade do índice único é preservada. **Ponto de reavaliação declarado:** F10.2, sobre `event_records`, `impressions` e `clicks` — se a medição justificar, a conversão para `BINARY(16)` é migration isolada nessas três tabelas, sem efeito de API (o valor exposto continua o mesmo).

Tabelas puramente derivadas e não endereçáveis por API (`customer_features`, `product_features`, `signal_snapshots`, `attribution_records`, `intelligence_results`) **não** têm coluna `uuid` — são acessadas pelo sujeito, nunca por identidade própria.

#### 6.1.1 Qual versão de UUID, e onde

Três papéis distintos, três estratégias — misturá-los produz identificadores que não cumprem a propriedade que se espera deles.

| Papel | Versão | Gerado por | Propriedade exigida |
|---|---|---|---|
| **UUID público de recurso criado pela JMF** (`tenants.uuid`, `opportunities.uuid`, …) | **UUID v7** (`Str::uuid7()`) | Plataforma | Ordenado no tempo → localidade de índice; não enumerável |
| **`event_id` de produtor que controla o próprio identificador** (aplicação com seu backend) | **Qualquer UUID válido** — v4 ou v7 (v7 recomendado) | Produtor externo | Unicidade global; a plataforma **não** infere semântica da versão |
| **`event_id` de adapter que traduz identificador externo** (Vertical Pilot Adapter) | **UUID v5 namespaced** (`§11.1`) | Adapter | **Determinístico e estável**: mesma entrada externa → sempre o mesmo `event_id`, inclusive em reprocessamento |

**Por que a distinção importa.** UUID v7 carrega um timestamp de geração: reprocessar o mesmo evento de origem em outro momento produziria um `event_id` **diferente** e, portanto, uma duplicata canônica. Um adapter que traduz IDs externos precisa da propriedade oposta — reprodutibilidade — e essa é a definição de UUID v5 (`SHA-1` sobre `namespace + name`, RFC 9562 §5.5). Derivar bits de um SHA-256 e chamar o resultado de "UUID v7" seria produzir um identificador que **mente sobre a própria versão**: ferramentas que leem o campo de versão passariam a interpretar como timestamp bytes que não são timestamp.

A validação de envelope aceita **qualquer UUID sintaticamente válido** em `event_id` (`§25.1`) — a plataforma nunca condiciona comportamento à versão do UUID recebido. A escolha da versão é contrato do produtor consigo mesmo; o que a plataforma exige é unicidade por tenant e estabilidade sob reenvio.

### 6.2 Tempo

| Regra | Detalhe |
|---|---|
| Tipo | **`DATETIME(3)`** — precisão de milissegundo. **Nunca `TIMESTAMP`** (2038 e conversão implícita de fuso). |
| Fuso | **Sempre UTC** no banco. `APP_TIMEZONE=UTC` em todos os ambientes. Fuso do tenant é dado de apresentação (`tenants.settings.timezone`). |
| Serialização | ISO-8601 com `Z`: `2026-08-17T14:03:22.481Z`. |
| `created_at` / `updated_at` | Presentes em toda tabela mutável; ausentes em tabelas append-only que já carregam o instante do fato (`audit_entries.occurred_at`, `event_records.received_at`). |
| Timestamps de domínio | Nome explícito e significado único: `occurred_at` (quando o fato aconteceu na origem), `received_at` (quando a plataforma recebeu), `processed_at`, `computed_at`, `detected_at`, `decided_at`, `captured_at`, `valid_until`, `expires_at`, `archived_at`. |
| Ordem de verdade | **`occurred_at` decide semântica; `received_at` decide operação.** Evento fora de ordem é normal (`§17.2`). |

### 6.3 Multi-tenancy

```sql
-- padrão obrigatório em toda tabela de dado
tenant_id BIGINT UNSIGNED NOT NULL,
CONSTRAINT fk_<tabela>_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
-- todo índice de acesso/listagem começa por tenant_id (exceção restrita: §12.1.1)
KEY ix_<tabela>_tenant_<coluna> (tenant_id, <coluna>)
```

| Regra | Consequência |
|---|---|
| `tenants` é a **única** tabela sem `tenant_id` | `ROADMAP.md` F1.3 |
| `users` é **global** (e-mail único global) e não tem `tenant_id` | O vínculo é `memberships` |
| `audit_entries.tenant_id` é **nullable** | Existe ação de plataforma sem tenant |
| `tenant_id` nunca vem do corpo | Envio explícito → `422 tenant_id_not_allowed` |
| Todo model multi-tenant usa o trait `BelongsToTenant` | Global scope de leitura + preenchimento na escrita |
| Escrita com `tenant_id` divergente do contexto | `TenantMismatchException` → `404` |

`application_id BIGINT UNSIGNED` é **obrigatório** onde o dado tem origem em uma aplicação conectada (`event_records`, `customers`, `products`, `transactions`, `interactions`, `impressions`, `clicks`, `conversions`) e **ausente** onde o dado é da plataforma (`intelligence_results`, `opportunities`, `customer_features`, `prediction_outcomes`). Motivo: inteligência opera sobre o **perfil unificado**, que por definição cruza applications do mesmo tenant (`§12.1`).

### 6.4 Tipos padronizados

| Conceito | Tipo MySQL | Observação |
|---|---|---|
| Valor monetário | `DECIMAL(18,4)` | Nunca `FLOAT`/`DOUBLE`. Quatro casas absorvem rateio de atribuição sem erro acumulado. |
| Moeda | `CHAR(3) ascii` | ISO-4217, sempre presente ao lado de valor. |
| Score | `DECIMAL(6,2)` | Faixa `0.00`–`100.00`. |
| Confiança | `DECIMAL(4,3)` | Faixa `0.000`–`1.000`. |
| Percentual de erro | `DECIMAL(9,4)` | Pode ser negativo (viés). |
| Peso de reason | `DECIMAL(5,4)` | `-1.0000` a `1.0000`. |
| Enum | `VARCHAR(32) ascii` + enum PHP backed | **Nunca `ENUM` do MySQL** — alterar um `ENUM` é `ALTER TABLE` bloqueante; o valor válido é garantido pelo enum PHP e por teste. |
| Flag | `TINYINT(1) NOT NULL DEFAULT 0` | Sem `BOOLEAN` implícito ambíguo. |
| Texto livre curto | `VARCHAR(191)` | Compatível com índice `utf8mb4` sem prefixo. |
| Documento semiestruturado | `JSON` | Ver `§6.5`. |
| Hash de busca | `BINARY(32)` | SHA-256/HMAC-SHA256 cru, para colunas indexadas de alto volume. |
| Hash de credencial | `CHAR(64) ascii` | Hex — baixo volume, legível em auditoria. |
| PII cifrada | `VARBINARY(1024)` (ou `BLOB` quando ilimitado) | Payload da cifra autenticada (`§35.3`). |

**Charset:** banco, tabelas e colunas em `utf8mb4` / `utf8mb4_0900_ai_ci`. Colunas que guardam identificador técnico (`uuid`, `event_id`, `currency`, hashes hex, enums) usam `ascii` — economiza índice e evita comparação acento-insensível onde ela seria errada.

### 6.5 Colunas JSON — regra de uso

JSON é permitido **apenas** em três situações, todas com contrato declarado:

| Uso | Colunas | Contrato |
|---|---|---|
| **Payload imutável de origem** | `event_records.payload`, `event_records.envelope`, `dead_letter_*.payload` | Validado por JSON Schema na entrada; nunca consultado por caminho em query quente. **Campos classificados como PII são selados antes da persistência** (`§7.4.1`) — o JSON guarda a estrutura, não o dado pessoal. |
| **Extensão por namespace de módulo** | `customers.attributes`, `products.attributes`, `transactions.attributes` | Objeto de **um nível**, chave = slug do módulo dono: `{"marketplace": {...}}`. Escrita de um módulo **não** sobrescreve a chave de outro (merge por namespace). Namespace fora do registry → `422 invalid_attribute_namespace`. |
| **Estrutura derivada de leitura previsível** | `intelligence_results.reasons`, `opportunities.reasons`/`evidence`, `attribution_records.touchpoints`, `feedback_records.*_snapshot` | Forma fixa, documentada neste documento, lida sempre inteira. |

**Proibido:** usar JSON para atributo que a plataforma filtra, ordena ou agrega em rota quente. Se precisa de índice, vira coluna. Colunas geradas (`GENERATED ALWAYS AS ... STORED`) sobre JSON são permitidas apenas em F10.2, com medição.

### 6.6 Foreign keys, deleção e integridade

| Regra | Detalhe |
|---|---|
| FK explícita | Sempre que a referência é **dentro do mesmo módulo** ou aponta para `tenants`/`applications`. |
| Referência entre módulos | **Sem FK física** quando cruza fronteira de módulo com ciclo de vida próprio (ex.: `conversions.opportunity_id`). A integridade é validada na `Application` e testada. Motivo: FK física entre módulos transforma a extração futura de um módulo (`§36.4`) em migração destrutiva. |
| `ON DELETE` | `RESTRICT` por padrão. `CASCADE` **apenas** de `tenant` para tabelas de configuração do próprio tenant e em relações de composição estrita (`transaction_items` → `transactions`, `watchlist_items` → `watchlists`). |
| Soft delete | **Não é usado.** Nenhuma tabela tem `deleted_at`. Ciclo de vida é modelado por `status` explícito (`archived`, `revoked`, `expired`). Motivo: `deleted_at` cria a categoria "existe mas não deveria aparecer", que é exatamente onde vazamento entre tenants e erro de agregação nascem. |
| Exclusão de dado pessoal | **Anonimização**, não `DELETE` (`§36`). |
| Append-only | `audit_entries`, `event_records` (após `processed`), `signal_snapshots`, `feedback_records`, `merge_records`. Garantido por policy da aplicação + revogação de `UPDATE`/`DELETE` do usuário de aplicação sobre `audit_entries` no MySQL. |

### 6.7 Migrations

| Regra | Detalhe |
|---|---|
| Localização | `modules/<Modulo>/Database/migrations/` — nunca em `database/migrations/`, reservado à infraestrutura do framework |
| Vertical | Só cria tabelas com o próprio prefixo; **nenhum `Schema::table()` sobre tabela do Core** (verificado por teste, `§4.3` proibição 9) |
| Reversibilidade | `down()` obrigatório e **testado** (DoD global do ROADMAP) |
| Ordem | Prefixo de timestamp reflete a subfase; migrations de F1 usam `2026_01_..`, F2 `2026_02_..`, e assim por diante — a ordem de criação espelha a ordem do roadmap |
| Dados | Migration **não** insere dado de negócio. Semente é seeder (`§38.5`). |
| Bloqueio | Toda alteração em tabela de alto volume (`event_records`, `impressions`, `clicks`, `audit_entries`) declara no comentário o impacto de lock esperado |

---

## 7. Schema — Core

Notação: DDL MySQL 8 simplificado, sem `ENGINE`/`CHARSET` repetidos (padrão: `InnoDB`, `utf8mb4`). `[F]`/`[E]` conforme `§1.2`. A subfase de origem está indicada em cada tabela.

### 7.1 Tenancy

#### `tenants` **[F]** — F1.3, estendida em F2.10

```sql
CREATE TABLE tenants (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid                  CHAR(36) ascii NOT NULL,
  slug                  VARCHAR(64) NOT NULL,
  name                  VARCHAR(191) NOT NULL,
  status                VARCHAR(32) ascii NOT NULL DEFAULT 'active',   -- TenantStatus
  settings              JSON NOT NULL,                                  -- §7.1.1
  identity_salt         VARBINARY(512) NOT NULL,                        -- cifrado; sal do HMAC de identity_keys (D-26)
  event_retention_days  SMALLINT UNSIGNED NOT NULL DEFAULT 180,         -- D-03
  created_at            DATETIME(3) NOT NULL,
  updated_at            DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tenants_uuid (uuid),
  UNIQUE KEY uq_tenants_slug (slug),
  KEY ix_tenants_status (status)
);
```

`TenantStatus`: `active` · `suspended` · `archived`.
**Semântica de `suspended`** (`ARCHITECTURE.md §11`): leitura permitida, **ingestão bloqueada** → `403 tenant_suspended`. `archived`: toda API responde `403 tenant_archived`; acesso é registrado em auditoria.

**`identity_salt`** — sal por tenant do HMAC de identity keys (`§35.3`). A coluna guarda o **envelope cifrado**, nunca o sal em claro; o sal são **32 bytes** crus, em paridade com `JMF_IDENTITY_PEPPER` (`§39.5`) e com a saída `BINARY(32)` do HMAC.

> **Revisto em F1.3.1 — decisão D-26** (`ROADMAP.md`). Esta linha especificava `VARBINARY(255)`, o que era incompatível com o próprio comentário `cifrado` da mesma linha: o envelope cifrado de 32 bytes ocupa 256 caracteres, um a mais que 255. O dimensionamento original antecedeu a medição. `512` acomoda o envelope atual com folga para a troca de cifra prevista em `§35.3`; `VARBINARY` é de tamanho variável, então a folga não custa armazenamento. Sal maior não acrescentaria segurança — o HMAC reduz qualquer chave maior que seu bloco de 64 bytes a um digest de 32.
>
> Regras de manuseio (implementadas em F1.3.1, ADR-0002): gerado pela plataforma, **fora de mass assignment**, **nunca serializado** e **imutável após a criação** — trocar o sal invalida silenciosamente todas as identity keys já gravadas, e rotação exige recálculo em lote (F10.3).

##### 7.1.1 Contrato de `tenants.settings`

Objeto de um nível, todas as chaves opcionais com default de plataforma:

| Chave | Tipo | Default | Consome |
|---|---|---|---|
| `timezone` | string IANA | `America/Sao_Paulo` | Apresentação e janelas diárias |
| `currency` | ISO-4217 | `BRL` | `Money` default |
| `locale` | BCP-47 | `pt-BR` | Mensagens |
| `attribution.conversion_window_days` | int | `30` | D-04, `§9.5` |
| `attribution.click_window_days` | int | `7` | D-04 |
| `identity.resolution_key` | `email`\|`document`\|`none` | `email` | D-17, F2.9 |
| `late_event_window_days` | int | `30` | F2.1 |
| `score.freshness_hours` | int | `24` | `valid_until` padrão |
| `opportunity.max_open_per_subject` | int | `3` | F6.6 |
| `opportunity.max_open_per_tenant` | int | `10000` | F6.6 |
| `curation.auto_publish_value_ceiling` | decimal | `500.0000` | F7.3 — **[C]** sem efeito na Foundation (`§8.3.1.1`) |
| `curation.auto_publish_confidence_floor` | decimal | `0.700` | F7.3 — **[C]** sem efeito na Foundation (`§8.3.1.1`) |

Chave desconhecida em `settings` → `422 unknown_setting`. O contrato é validado por JSON Schema em `docs/events/../settings.schema.json`.

#### `applications` **[F]** — F1.4

```sql
CREATE TABLE applications (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid         CHAR(36) ascii NOT NULL,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  slug         VARCHAR(64) NOT NULL,
  name         VARCHAR(191) NOT NULL,
  type         VARCHAR(32) ascii NOT NULL,                    -- ApplicationType
  environment  VARCHAR(16) ascii NOT NULL DEFAULT 'production',-- ApplicationEnvironment
  status       VARCHAR(16) ascii NOT NULL DEFAULT 'active',    -- ApplicationStatus
  settings     JSON NOT NULL,
  created_at   DATETIME(3) NOT NULL,
  updated_at   DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_applications_uuid (uuid),
  UNIQUE KEY uq_applications_tenant_slug (tenant_id, slug),
  KEY ix_applications_tenant_status (tenant_id, status),
  CONSTRAINT fk_applications_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);
```

`ApplicationType`: `pdv` · `crm` · `marketplace` · `insurance` · `beauty` · `affiliate` · `custom`.
`ApplicationEnvironment`: `production` · `sandbox` (D-20 — sandbox é flag, não tenant separado).
`ApplicationStatus`: `active` · `paused` (pausada → ingestão `403 application_paused`).

**Regra de fronteira sandbox:** toda query de entidade canônica filtra por `application_id`; nenhuma agregação de inteligência mistura `environment` diferente — o filtro é aplicado no `FeatureBuilder`, e há teste explícito (F1.4/F2.5).

### 7.2 Identity & Access

#### `users` **[F]** — F1.6

```sql
CREATE TABLE users (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid               CHAR(36) ascii NOT NULL,
  email              VARCHAR(191) NOT NULL,          -- global; login
  email_verified_at  DATETIME(3) NULL,
  name               VARCHAR(191) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,          -- Argon2id
  last_login_at      DATETIME(3) NULL,
  created_at         DATETIME(3) NOT NULL,
  updated_at         DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_uuid (uuid),
  UNIQUE KEY uq_users_email (email)
);
```

Sem `tenant_id` — `User` é global (`§13`). Sem MFA na Foundation (**TD-14**, entra em F10.3); a coluna correspondente **não** é criada agora, para não sugerir capacidade inexistente.

#### `memberships` **[F]** — F1.6

```sql
CREATE TABLE memberships (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid        CHAR(36) ascii NOT NULL,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  user_id     BIGINT UNSIGNED NOT NULL,
  role        VARCHAR(16) ascii NOT NULL,              -- Role
  status      VARCHAR(16) ascii NOT NULL DEFAULT 'active', -- MembershipStatus
  created_at  DATETIME(3) NOT NULL,
  updated_at  DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_memberships_uuid (uuid),
  UNIQUE KEY uq_memberships_tenant_user (tenant_id, user_id),
  KEY ix_memberships_user (user_id),
  KEY ix_memberships_tenant_role (tenant_id, role),
  CONSTRAINT fk_memberships_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  CONSTRAINT fk_memberships_user   FOREIGN KEY (user_id)   REFERENCES users(id)
);
```

`Role`: `owner` · `admin` · `analyst` · `curator` · `integrator` · `viewer`.
`MembershipStatus`: `active` · `revoked`.
**Invariante:** um tenant sempre tem ≥ 1 membership `owner` ativa — remover o último `owner` → `422 last_owner_protected`.
**D-12:** `curator` é papel **do tenant**. Não existe papel, coluna ou caminho de código que conceda curadoria cross-tenant na Foundation.

#### `api_keys` **[F]** — F1.5

```sql
CREATE TABLE api_keys (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  name            VARCHAR(191) NOT NULL,
  prefix          CHAR(12) ascii NOT NULL,        -- parte pública, indexada
  secret_hash     CHAR(64) ascii NOT NULL,        -- SHA-256 hex do segredo
  scopes          JSON NOT NULL,                  -- ["events:write", ...]
  ip_allowlist    JSON NULL,                      -- ["203.0.113.0/24"]
  environment     VARCHAR(16) ascii NOT NULL,     -- espelha application.environment
  expires_at      DATETIME(3) NULL,
  last_used_at    DATETIME(3) NULL,
  revoked_at      DATETIME(3) NULL,
  created_by      BIGINT UNSIGNED NULL,           -- users.id ou NULL (console)
  created_at      DATETIME(3) NOT NULL,
  updated_at      DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_api_keys_uuid (uuid),
  UNIQUE KEY uq_api_keys_prefix (prefix),
  KEY ix_api_keys_tenant_app (tenant_id, application_id, revoked_at),
  CONSTRAINT fk_api_keys_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  CONSTRAINT fk_api_keys_app    FOREIGN KEY (application_id) REFERENCES applications(id)
);
```

Formato do token, `§15.1`. `last_used_at` é atualizado de forma **assíncrona e agregada** (janela de 60 s por chave, via Redis) — atualizar a cada request cria contenção de escrita na linha mais quente do banco.

#### `personal_access_tokens` **[F]** — F1.6

Tabela padrão do Sanctum, sem alteração de schema. Usada **apenas** para humano; máquina usa `api_keys`. `tokenable_type` sempre `Jmf\Core\Identity\Infrastructure\Models\User`.

### 7.3 Platform

#### `audit_entries` **[F]** — F1.8

```sql
CREATE TABLE audit_entries (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid          CHAR(36) ascii NOT NULL,
  tenant_id     BIGINT UNSIGNED NULL,             -- NULL = ação de plataforma
  occurred_at   DATETIME(3) NOT NULL,
  actor_type    VARCHAR(16) ascii NOT NULL,       -- AuditActorType
  actor_id      VARCHAR(64) ascii NULL,           -- users.uuid | api_keys.prefix | nome do job
  action        VARCHAR(64) ascii NOT NULL,       -- 'api_key.created', 'opportunity.approved'
  entity_type   VARCHAR(64) ascii NULL,
  entity_id     VARCHAR(64) ascii NULL,
  result        VARCHAR(16) ascii NOT NULL,       -- AuditResult
  changes       JSON NULL,                        -- diff com PII redigida
  context       JSON NOT NULL,                    -- ip, user_agent, correlation_id, request_id
  dedupe_key    CHAR(64) ascii NULL,              -- sha256(correlation_id|action|entity_id)
  PRIMARY KEY (id),
  UNIQUE KEY uq_audit_uuid (uuid),
  UNIQUE KEY uq_audit_dedupe (dedupe_key),
  KEY ix_audit_tenant_time (tenant_id, occurred_at),
  KEY ix_audit_tenant_action_time (tenant_id, action, occurred_at),
  KEY ix_audit_entity (tenant_id, entity_type, entity_id)
);
```

`AuditActorType`: `user` · `api_key` · `system` · `job`.
`AuditResult`: `success` · `denied` · `failed`.
**Append-only:** o usuário MySQL da aplicação recebe apenas `SELECT, INSERT` nesta tabela (`§35.6`). O Model não expõe `update`/`delete`. Retenção: 5 anos (`§36.4`). Particionamento mensal por `occurred_at` entra em F10.2.

#### `idempotency_keys` **[F]** — F1.10

```sql
CREATE TABLE idempotency_keys (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  `key`          VARCHAR(191) NOT NULL,
  endpoint       VARCHAR(191) ascii NOT NULL,        -- método + rota normalizada
  request_hash   CHAR(64) ascii NOT NULL,            -- sha256 do corpo canonicalizado
  status         VARCHAR(16) ascii NOT NULL,         -- IdempotencyStatus
  response_code  SMALLINT UNSIGNED NULL,
  response_body  JSON NULL,
  locked_until   DATETIME(3) NULL,
  expires_at     DATETIME(3) NOT NULL,               -- created_at + 24h
  created_at     DATETIME(3) NOT NULL,
  updated_at     DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_idem_tenant_key (tenant_id, `key`),
  KEY ix_idem_expires (expires_at)
);
```

`IdempotencyStatus`: `in_progress` · `completed`. Semântica completa em `§21`.

#### `dead_letter_jobs` **[F]** — F1.11

```sql
CREATE TABLE dead_letter_jobs (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NULL,
  job_class       VARCHAR(191) ascii NOT NULL,
  queue           VARCHAR(32) ascii NOT NULL,
  payload         JSON NOT NULL,          -- somente identificadores (§29.2 regra 3)
  failure_class   VARCHAR(16) ascii NOT NULL,   -- FailureClass
  exception_class VARCHAR(191) ascii NOT NULL,
  error_message   TEXT NOT NULL,
  stack_digest    TEXT NULL,              -- resumo, não stack completo
  attempts        TINYINT UNSIGNED NOT NULL,
  correlation_id  CHAR(36) ascii NULL,
  failed_at       DATETIME(3) NOT NULL,
  replayed_at     DATETIME(3) NULL,
  replayed_by     VARCHAR(64) ascii NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dlj_uuid (uuid),
  KEY ix_dlj_tenant_time (tenant_id, failed_at),
  KEY ix_dlj_class_time (job_class, failed_at),
  KEY ix_dlj_pending (replayed_at, failed_at)
);
```

`FailureClass`: `transient` · `permanent`.
`jobs`, `job_batches` e `failed_jobs`: schema padrão do Laravel 12, sem alteração — `dead_letter_jobs` é a camada **inspecionável** que a operação usa (`ROADMAP.md` F1.11).

### 7.4 Ingestion

#### `event_records` **[F]** — F2.1, colunas somadas em F2.2 e F2.4

```sql
CREATE TABLE event_records (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  application_id    BIGINT UNSIGNED NOT NULL,
  event_id          CHAR(36) ascii NOT NULL,          -- UUID do produtor (§6.1.1)
  name              VARCHAR(64) ascii NOT NULL,       -- 'catalog.searched'
  schema_version    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status            VARCHAR(16) ascii NOT NULL DEFAULT 'received', -- EventStatus
  occurred_at       DATETIME(3) NOT NULL,
  received_at       DATETIME(3) NOT NULL,
  processed_at      DATETIME(3) NULL,
  is_late           TINYINT(1) NOT NULL DEFAULT 0,
  attempts          TINYINT UNSIGNED NOT NULL DEFAULT 0,
  rejection_reason  VARCHAR(64) ascii NULL,           -- EventRejectionReason
  rejection_detail  VARCHAR(255) NULL,                -- sem eco de payload (§35.5)
  envelope          JSON NOT NULL,                    -- envelope SEM os campos sensíveis (§7.4.1)
  payload           JSON NOT NULL,                    -- payload com campos PII substituídos por marcador
  payload_sealed    VARBINARY(16384) NULL,            -- cifra autenticada dos campos PII (§7.4.1)
  pii_fields        JSON NULL,                        -- ponteiros dos campos selados, sem valores
  has_pii           TINYINT(1) NOT NULL DEFAULT 0,
  idempotency_key   VARCHAR(191) NULL,
  correlation_id    CHAR(36) ascii NOT NULL,
  causation_id      CHAR(36) ascii NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_events_tenant_event (tenant_id, event_id),
  UNIQUE KEY uq_events_tenant_idem (tenant_id, idempotency_key),
  KEY ix_events_tenant_name_time (tenant_id, name, occurred_at),
  KEY ix_events_tenant_status_recv (tenant_id, status, received_at),
  KEY ix_events_tenant_app_time (tenant_id, application_id, occurred_at),
  KEY ix_events_correlation (correlation_id)
);
```

`EventStatus`: `received` · `processing` · `processed` · `rejected` · `failed`.
`EventRejectionReason`: `unknown_event` · `unsupported_schema_version` · `invalid_payload` · `unknown_subject` · `application_mismatch` · `tenant_suspended` · `handler_error`.

**Notas de projeto:**
- `uq_events_tenant_idem` com `idempotency_key NULL` funciona porque MySQL permite múltiplos `NULL` em índice único — exatamente o comportamento desejado (chave opcional).
- `payload` + `payload_sealed` juntos reconstituem o evento original **byte a byte** (critério de aceite de F2.1). Reprocessamento (F2.10) lê daqui. Ver `§7.4.1`.
- Retenção: `event_retention_days` do tenant, padrão 180 (D-03). Purga preserva agregados (`§36.4`).
- Particionamento por `RANGE (TO_DAYS(received_at))` mensal: previsto em F10.2, **não** na Foundation.

##### 7.4.1 Selagem de PII no evento bruto

**O problema que esta seção resolve.** `§35.3` classifica `query`, `name`, `email`, `phone` e `document` como PII e exige cifra em repouso — e `search_queries` cumpre isso com `query_encrypted`. Mas o mesmo texto chega antes em `event_records.payload` como parte do evento `catalog.searched`. Guardar "o payload original íntegro" em JSON legível anularia a política inteira: a PII estaria em claro na maior tabela do sistema, aquela com maior retenção, maior número de leitores e maior probabilidade de aparecer em `SELECT` de diagnóstico.

**Classificação declarativa no próprio schema.** O JSON Schema de cada evento marca os campos sensíveis com a extensão `x-jmf-pii`; a classificação é dado do contrato, nunca uma lista paralela no código (que divergiria no primeiro evento novo):

```jsonc
{
  "$id": "https://jmf.local/events/v1/catalog.searched.json",
  "properties": {
    "query":         { "type": "string", "x-jmf-pii": true },
    "results_count": { "type": "integer", "minimum": 0 }
  }
}
```

`x-jmf-pii` é ignorado por validadores JSON Schema padrão (extensão desconhecida) e lido pelo `EventSchemaRegistry`, que expõe:

```php
/** @return string[] ponteiros JSON dos campos sensíveis, ex.: ['/query'] */
public function piiPointers(string $name, int $schemaVersion): array;
public function containsPii(string $name, int $schemaVersion): bool;
```

Campos marcados hoje: `catalog.searched.query`; `customer.*` → `name`, `email`, `phone`, `document`; `customer.interaction_recorded.notes`. `GET /api/v1/schemas` publica a marcação — o integrador precisa saber o que a plataforma trata como dado pessoal.

**Fluxo de selagem, na ingestão (F2.1), antes de qualquer `INSERT`:**

```text
payload recebido
   ↓ valida envelope + JSON Schema (sobre o payload COMPLETO, em memória)
   ↓ piiPointers() → extrai os valores desses ponteiros
   ↓ payload_sealed = encrypt_aead(json(valores), AAD = tenant_id|event_id|name|schema_version)
   ↓ payload           := payload com cada ponteiro substituído por "[sealed]"
   ↓ pii_fields        := ["/query"]           (ponteiros, nunca valores)
   ↓ has_pii           := 1
   ↓ INSERT event_records
```

| Coluna | Contém | Legível em `SELECT` |
|---|---|---|
| `payload` | Estrutura completa, com `"query": "[sealed]"` | ✅ — é o que torna diagnóstico e métrica possíveis |
| `payload_sealed` | Cifra autenticada só dos valores sensíveis | ❌ |
| `pii_fields` | `["/query"]` | ✅ — ponteiros, sem valores |
| `envelope` | Envelope sem `payload` (o payload vive nas colunas acima) | ✅ |

O **AAD** (dado autenticado adicional) amarra a cifra a `tenant_id`, `event_id`, `name` e `schema_version`: um blob copiado para outra linha, outro tenant ou outro evento **falha a decifra**, em vez de decifrar silenciosamente no contexto errado.

**Decifra — pontos autorizados, e só eles:**

| Fluxo | Pode decifrar | Como |
|---|---|---|
| `ProcessEventJob` → handler canônico | ✅ | `SealedPayload::open()` reconstitui o payload completo **em memória**; o resultado alimenta `search_queries.query_encrypted` / `customers.email_encrypted`, que já são cifrados em repouso |
| `ReprocessEventsJob` (F2.10) | ✅ | Mesmo caminho — reprocessamento é idêntico à primeira passagem |
| Exportação LGPD do titular (F10.4) | ✅ | Com `AuditEntry` `customer.pii_accessed` obrigatório |
| Leitura de diagnóstico (`GET /api/v1/events/{event_id}`) | ❌ | Devolve sempre a forma selada |
| Log, `rejection_detail`, `error_message`, dead letter, métrica | ❌ | Nunca decifram — não têm acesso ao serviço de selagem |

`SealedPayloadOpener` é injetado **apenas** nos handlers de ingestão e no exportador LGPD. Nenhum controller de leitura o recebe — a impossibilidade é de construção, não de disciplina.

**Consequências deliberadas:**

- **Validação continua completa.** O JSON Schema roda sobre o payload íntegro em memória, antes da selagem. Nada é validado sobre `"[sealed]"`.
- **Reprocessamento continua fiel.** `payload + payload_sealed` reconstituem exatamente o que chegou, inclusive na purga seletiva descrita abaixo.
- **Anonimização fica mais barata (F10.4).** Apagar a PII de um titular em eventos brutos vira `UPDATE … SET payload_sealed = NULL, has_pii = 0` — sem reescrever JSON nem varrer texto. A estrutura do evento sobrevive para auditoria e agregação; o dado pessoal desaparece.
- **`dead_letter_events` herda o mesmo formato** — ver a tabela abaixo.
- **Custo aceito e declarado:** eventos com PII exigem uma operação de cifra na ingestão. Para o volume da Foundation isso é irrelevante frente ao orçamento de 300 ms (`§28.2`); em F10.2 é medido.

**Eventos sem campo `x-jmf-pii`** (a maioria: `product.viewed`, `product.intent_signaled`, `transaction.*`, `session.*`) têm `has_pii = 0` e `payload_sealed = NULL` — nenhuma cifra, nenhum custo.

#### `dead_letter_events` **[F]** — F2.10

```sql
CREATE TABLE dead_letter_events (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  event_record_id BIGINT UNSIGNED NULL,
  event_id        CHAR(36) ascii NOT NULL,
  name            VARCHAR(64) ascii NOT NULL,
  failure_class   VARCHAR(16) ascii NOT NULL,
  error_code      VARCHAR(64) ascii NOT NULL,
  error_message   TEXT NOT NULL,                 -- sem eco de payload (§35.5)
  attempts        TINYINT UNSIGNED NOT NULL,
  payload         JSON NOT NULL,                 -- forma SELADA, idêntica a event_records.payload
  payload_sealed  VARBINARY(16384) NULL,         -- §7.4.1
  pii_fields      JSON NULL,
  has_pii         TINYINT(1) NOT NULL DEFAULT 0,
  correlation_id  CHAR(36) ascii NULL,
  failed_at       DATETIME(3) NOT NULL,
  reprocessed_at  DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dle_uuid (uuid),
  UNIQUE KEY uq_dle_tenant_event (tenant_id, event_id),
  KEY ix_dle_tenant_time (tenant_id, failed_at),
  KEY ix_dle_tenant_name (tenant_id, name, failed_at)
);
```

**Nunca contém PII em claro.** O payload é gravado exatamente na forma selada de `§7.4.1` — `"[sealed]"` no lugar do valor e a cifra em `payload_sealed`. Um item de dead letter é lido por operação humana durante incidente, que é justamente a situação de maior exposição; por isso a regra aqui é a mesma da tabela de origem, e não uma versão relaxada. Herda também a retenção e a purga de `event_records` (F2.10).

### 7.5 Canonical Data

#### `customers` **[F]** — F2.5

```sql
CREATE TABLE customers (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid              CHAR(36) ascii NOT NULL,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  application_id    BIGINT UNSIGNED NOT NULL,
  external_id       VARCHAR(191) NOT NULL,
  profile_id        BIGINT UNSIGNED NULL,             -- customer_profiles.id (F2.9)
  type              VARCHAR(16) ascii NOT NULL DEFAULT 'person',  -- CustomerType
  lifecycle_stage   VARCHAR(16) ascii NOT NULL DEFAULT 'unknown', -- LifecycleStage
  name_encrypted    VARBINARY(1024) NULL,
  email_encrypted   VARBINARY(1024) NULL,
  phone_encrypted   VARBINARY(512) NULL,
  document_encrypted VARBINARY(512) NULL,
  country           CHAR(2) ascii NULL,
  region            VARCHAR(64) NULL,                 -- granularidade mínima necessária
  attributes        JSON NOT NULL,                    -- {"<modulo>": {...}}
  anonymized_at     DATETIME(3) NULL,                 -- LGPD (§36.3)
  first_seen_at     DATETIME(3) NOT NULL,
  last_seen_at      DATETIME(3) NOT NULL,
  created_at        DATETIME(3) NOT NULL,
  updated_at        DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_uuid (uuid),
  UNIQUE KEY uq_customers_natural (tenant_id, application_id, external_id),
  KEY ix_customers_tenant_profile (tenant_id, profile_id),
  KEY ix_customers_tenant_stage (tenant_id, lifecycle_stage),
  KEY ix_customers_tenant_lastseen (tenant_id, last_seen_at),
  CONSTRAINT fk_customers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  CONSTRAINT fk_customers_app    FOREIGN KEY (application_id) REFERENCES applications(id)
);
```

`CustomerType`: `person` · `company`.
`LifecycleStage`: `unknown` · `prospect` · `qualified` · `active` · `recurring` · `dormant` · `lost` — este enum é o que absorve "lead" sem que a palavra exista no Core (`§36.3`).

**Nenhuma coluna de PII em claro.** Busca por PII acontece exclusivamente por `customer_identity_keys` (`§7.5.2`). `region`/`country` existem porque segmentação geográfica é interpretação legítima; endereço completo **não é ingerido** (`§1.8` + minimização da LGPD).

#### `customer_identity_keys` **[F]** — F2.5

```sql
CREATE TABLE customer_identity_keys (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  customer_id  BIGINT UNSIGNED NOT NULL,
  key_type     VARCHAR(16) ascii NOT NULL,   -- IdentityKeyType
  key_hash     BINARY(32) NOT NULL,          -- HMAC-SHA256(valor normalizado, sal do tenant)
  created_at   DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cik_unique (tenant_id, customer_id, key_type),
  KEY ix_cik_lookup (tenant_id, key_type, key_hash),
  CONSTRAINT fk_cik_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);
```

`IdentityKeyType`: `email` · `phone` · `document`.
**Normalização antes do hash** (determinística e testada): e-mail em minúsculas com espaços removidos; telefone em E.164; documento apenas dígitos. Sal por tenant (`tenants.identity_salt`) impede correlação de titular entre tenants a partir do banco — decisão de privacidade, não apenas de segurança.

#### `customer_profiles`, `customer_profile_links`, `merge_records` **[F]** — F2.9

```sql
CREATE TABLE customer_profiles (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid           CHAR(36) ascii NOT NULL,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  primary_customer_id BIGINT UNSIGNED NOT NULL,      -- representante
  resolution_rule VARCHAR(16) ascii NOT NULL,        -- IdentityRule
  first_seen_at  DATETIME(3) NOT NULL,
  last_seen_at   DATETIME(3) NOT NULL,
  anonymized_at  DATETIME(3) NULL,
  created_at     DATETIME(3) NOT NULL,
  updated_at     DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cp_uuid (uuid),
  KEY ix_cp_tenant_lastseen (tenant_id, last_seen_at)
);

CREATE TABLE customer_profile_links (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  profile_id   BIGINT UNSIGNED NOT NULL,
  customer_id  BIGINT UNSIGNED NOT NULL,
  link_rule    VARCHAR(16) ascii NOT NULL,     -- IdentityRule
  linked_at    DATETIME(3) NOT NULL,
  unlinked_at  DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cpl_active (tenant_id, customer_id, unlinked_at),
  KEY ix_cpl_profile (tenant_id, profile_id, unlinked_at),
  CONSTRAINT fk_cpl_profile  FOREIGN KEY (profile_id)  REFERENCES customer_profiles(id),
  CONSTRAINT fk_cpl_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE merge_records (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid               CHAR(36) ascii NOT NULL,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  profile_id         BIGINT UNSIGNED NOT NULL,
  source_customer_id BIGINT UNSIGNED NOT NULL,
  target_customer_id BIGINT UNSIGNED NOT NULL,
  rule               VARCHAR(16) ascii NOT NULL,   -- IdentityRule
  status             VARCHAR(16) ascii NOT NULL,   -- MergeStatus
  actor_type         VARCHAR(16) ascii NOT NULL,
  actor_id           VARCHAR(64) ascii NULL,
  snapshot_before    JSON NOT NULL,                -- estado dos vínculos, para unmerge fiel
  merged_at          DATETIME(3) NOT NULL,
  reverted_at        DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mr_uuid (uuid),
  KEY ix_mr_tenant_profile (tenant_id, profile_id, merged_at)
);
```

`IdentityRule`: `email` · `document` · `manual`.
`MergeStatus`: `applied` · `reverted`.
**Invariante testada (F2.9):** nenhuma unificação atravessa tenant, mesmo com e-mail idêntico — o hash tem sal por tenant, o que torna a colisão cross-tenant estruturalmente impossível, e existe teste explícito além disso.

#### `products` e `product_categories` **[F]** — F2.6

```sql
CREATE TABLE product_categories (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid          CHAR(36) ascii NOT NULL,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  external_id   VARCHAR(191) NULL,
  name          VARCHAR(191) NOT NULL,
  name_normalized VARCHAR(191) NOT NULL,
  parent_id     BIGINT UNSIGNED NULL,
  created_at    DATETIME(3) NOT NULL,
  updated_at    DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pc_uuid (uuid),
  UNIQUE KEY uq_pc_tenant_normalized (tenant_id, name_normalized, parent_id),
  KEY ix_pc_tenant_parent (tenant_id, parent_id)
);

CREATE TABLE products (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  external_id     VARCHAR(191) NOT NULL,
  type            VARCHAR(16) ascii NOT NULL,        -- ProductType
  status          VARCHAR(16) ascii NOT NULL DEFAULT 'active', -- ProductStatus
  name            VARCHAR(255) NOT NULL,
  name_normalized VARCHAR(255) NOT NULL,             -- base do matching F5.4
  brand           VARCHAR(128) NULL,
  brand_normalized VARCHAR(128) NULL,
  category_id     BIGINT UNSIGNED NULL,
  reference_price DECIMAL(18,4) NULL,
  currency        CHAR(3) ascii NULL,
  attributes      JSON NOT NULL,
  created_at      DATETIME(3) NOT NULL,
  updated_at      DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_uuid (uuid),
  UNIQUE KEY uq_products_natural (tenant_id, application_id, external_id),
  KEY ix_products_tenant_category (tenant_id, category_id, status),
  KEY ix_products_tenant_normalized (tenant_id, name_normalized(64)),
  KEY ix_products_tenant_type_status (tenant_id, type, status),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id)
);
```

`ProductType`: `good` · `service` · `plan` · `contract` · `procedure` — os cinco tipos que permitem ao mesmo Product Intelligence servir PDV e salão sem o Core aprender vocabulário de setor.
`ProductStatus`: `active` · `archived`.
`name_normalized`: minúsculas, sem acento, sem pontuação, espaços colapsados — determinístico e testado (F2.6).

#### `transactions` e `transaction_items` **[F]** — F2.7

```sql
CREATE TABLE transactions (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid                CHAR(36) ascii NOT NULL,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  application_id      BIGINT UNSIGNED NOT NULL,
  external_id         VARCHAR(191) NOT NULL,
  customer_id         BIGINT UNSIGNED NULL,
  profile_id          BIGINT UNSIGNED NULL,          -- desnormalizado para agregação
  kind                VARCHAR(16) ascii NOT NULL,    -- TransactionKind
  status              VARCHAR(16) ascii NOT NULL,    -- TransactionStatus
  occurred_at         DATETIME(3) NOT NULL,
  gross_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
  discount_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
  net_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
  currency            CHAR(3) ascii NOT NULL,
  cancellation_reason VARCHAR(64) ascii NULL,        -- normalizado por tenant
  session_id          BIGINT UNSIGNED NULL,
  attributes          JSON NOT NULL,
  created_at          DATETIME(3) NOT NULL,
  updated_at          DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tx_uuid (uuid),
  UNIQUE KEY uq_tx_natural (tenant_id, application_id, external_id),
  KEY ix_tx_tenant_customer_time (tenant_id, customer_id, occurred_at),
  KEY ix_tx_tenant_profile_time (tenant_id, profile_id, occurred_at),
  KEY ix_tx_tenant_status_time (tenant_id, status, occurred_at),
  KEY ix_tx_tenant_kind_time (tenant_id, kind, occurred_at)
);

CREATE TABLE transaction_items (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  transaction_id  BIGINT UNSIGNED NOT NULL,
  product_id      BIGINT UNSIGNED NULL,
  external_id     VARCHAR(191) NULL,
  quantity        DECIMAL(12,3) NOT NULL DEFAULT 1,
  unit_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
  net_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
  position        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ti_position (transaction_id, position),
  KEY ix_ti_tenant_product (tenant_id, product_id),
  CONSTRAINT fk_ti_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);
```

`TransactionKind`: `sale` · `service` · `subscription` · `contract` · `offer`.
`TransactionStatus`: `pending` · `confirmed` · `completed` · `cancelled` · `refunded`.

**Máquina de estados normativa** (`TransactionStateMachine`, F2.7) — qualquer transição fora desta tabela → `422 invalid_state_transition`:

| De ↓ / Para → | pending | confirmed | completed | cancelled | refunded |
|---|:--:|:--:|:--:|:--:|:--:|
| **pending** | — (no-op) | ✅ | ✅ | ✅ | ❌ |
| **confirmed** | ❌ | — (no-op) | ✅ | ✅ | ❌ |
| **completed** | ❌ | ❌ | — (no-op) | ❌ | ✅ |
| **cancelled** | ❌ | ❌ | ❌ | — (no-op) | ❌ |
| **refunded** | ❌ | ❌ | ❌ | ❌ | — (no-op) |

Repetir o estado atual é **no-op idempotente com `200`**, não erro — é o comportamento que torna o reenvio seguro (`§23` da arquitetura).

**Invariante monetária:** `net_amount = gross_amount − discount_amount`, validada no domínio; `Σ transaction_items.net_amount` deve igualar `transactions.net_amount` quando há itens (tolerância `0.0001`).

**Tradução setorial verificada por teste (F2.7):** "proposta aceita" = `kind: offer` → `status: completed`; "falta em atendimento" = `kind: service` → `status: cancelled` + `cancellation_reason: no_show`. Nenhuma coluna cita seguro ou salão.

#### `sessions`, `interactions`, `product_interactions`, `search_queries` **[F]** — F2.8

```sql
CREATE TABLE sessions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  external_session_id VARCHAR(191) NOT NULL,
  customer_id     BIGINT UNSIGNED NULL,
  profile_id      BIGINT UNSIGNED NULL,
  channel         VARCHAR(16) ascii NULL,        -- web, app, store, phone
  started_at      DATETIME(3) NOT NULL,
  ended_at        DATETIME(3) NULL,
  event_count     INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sessions_uuid (uuid),
  UNIQUE KEY uq_sessions_natural (tenant_id, application_id, external_session_id),
  KEY ix_sessions_tenant_profile_time (tenant_id, profile_id, started_at)
);

CREATE TABLE interactions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  external_id     VARCHAR(191) NOT NULL,
  customer_id     BIGINT UNSIGNED NULL,
  profile_id      BIGINT UNSIGNED NULL,
  channel         VARCHAR(16) ascii NOT NULL,    -- InteractionChannel
  direction       VARCHAR(16) ascii NOT NULL,    -- InteractionDirection
  occurred_at     DATETIME(3) NOT NULL,
  duration_seconds INT UNSIGNED NULL,
  outcome         VARCHAR(32) ascii NULL,
  attributes      JSON NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_int_uuid (uuid),
  UNIQUE KEY uq_int_natural (tenant_id, application_id, external_id),
  KEY ix_int_tenant_profile_time (tenant_id, profile_id, occurred_at),
  KEY ix_int_tenant_channel_time (tenant_id, channel, occurred_at)
);

CREATE TABLE product_interactions (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  application_id   BIGINT UNSIGNED NOT NULL,
  customer_id      BIGINT UNSIGNED NULL,
  profile_id       BIGINT UNSIGNED NULL,
  product_id       BIGINT UNSIGNED NULL,
  session_id       BIGINT UNSIGNED NULL,
  kind             VARCHAR(16) ascii NOT NULL,   -- ProductInteractionKind
  intent_type      VARCHAR(24) ascii NULL,       -- IntentType
  intent_strength  TINYINT UNSIGNED NULL,        -- 1..5
  occurred_at      DATETIME(3) NOT NULL,
  event_id         CHAR(36) ascii NOT NULL,      -- rastreabilidade até event_records
  PRIMARY KEY (id),
  UNIQUE KEY uq_pi_event (tenant_id, event_id),
  KEY ix_pi_tenant_product_time (tenant_id, product_id, occurred_at),
  KEY ix_pi_tenant_profile_time (tenant_id, profile_id, occurred_at),
  KEY ix_pi_tenant_kind_time (tenant_id, kind, occurred_at),
  KEY ix_pi_tenant_session (tenant_id, session_id)
);

CREATE TABLE search_queries (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  profile_id      BIGINT UNSIGNED NULL,
  session_id      BIGINT UNSIGNED NULL,
  query_encrypted VARBINARY(1024) NOT NULL,      -- texto digitado: tratado como PII
  query_normalized_hash BINARY(32) NOT NULL,     -- agregação sem expor o termo
  results_count   INT UNSIGNED NOT NULL DEFAULT 0,
  occurred_at     DATETIME(3) NOT NULL,
  event_id        CHAR(36) ascii NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sq_event (tenant_id, event_id),
  KEY ix_sq_tenant_hash_time (tenant_id, query_normalized_hash, occurred_at),
  KEY ix_sq_tenant_profile_time (tenant_id, profile_id, occurred_at)
);
```

`InteractionChannel`: `call` · `message` · `email` · `in_person` · `support` · `other`.
`InteractionDirection`: `inbound` · `outbound`.
`ProductInteractionKind`: `view` · `intent` · `withdrawal`.
`IntentType`: `saved` · `cart_added` · `checkout_started` · `quote_requested` · `contact_requested`.

**Mapa `intent_type → intent_strength` padrão** (sobrescrevível por tenant, testado em F2.8):

| `intent_type` | força |
|---|:--:|
| `saved` | 2 |
| `contact_requested` | 3 |
| `quote_requested` | 3 |
| `cart_added` | 4 |
| `checkout_started` | 5 |

**`search_queries` e D-13:** a busca é gravada aqui e o evento canônico correspondente é **`catalog.searched`** — o sujeito é o catálogo, não um produto específico, e por isso a tabela não tem `product_id`. O termo digitado é PII potencial (`ROADMAP.md` F2.8, nota de segurança): fica cifrado e é purgado na anonimização; a agregação usa o hash normalizado.

**`sessions.event_count`** é atualizado por `UPDATE ... SET event_count = event_count + 1` (operação atômica), nunca por leitura-e-escrita.
---

## 8. Schema — Intelligence

### 8.1 Contrato comum **[F]** — F3.1

#### `intelligence_results`

Tabela **única** para o resultado de qualquer domínio de inteligência (`ARCHITECTURE.md §4.1`). Ter uma tabela por score produziria quatro implementações divergentes do mesmo contrato.

```sql
CREATE TABLE intelligence_results (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  subject_type    VARCHAR(24) ascii NOT NULL,     -- ScoreSubjectType
  subject_id      BIGINT UNSIGNED NOT NULL,       -- id interno do sujeito
  score_type      VARCHAR(48) ascii NOT NULL,     -- 'customer.churn_risk'
  value           DECIMAL(6,2) NOT NULL,
  confidence      DECIMAL(4,3) NOT NULL,
  reasons         JSON NOT NULL,                  -- §8.1.1 — NUNCA vazio
  ruleset_version VARCHAR(32) ascii NOT NULL,
  inputs_digest   CHAR(64) ascii NOT NULL,
  computed_at     DATETIME(3) NOT NULL,
  valid_until     DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ir_subject_type (tenant_id, subject_type, subject_id, score_type),
  KEY ix_ir_tenant_type_time (tenant_id, score_type, computed_at),
  KEY ix_ir_tenant_type_value (tenant_id, score_type, value),
  KEY ix_ir_tenant_valid (tenant_id, valid_until)
);
```

`ScoreSubjectType`: `customer` · `customer_profile` · `product` · `market_signal` · `opportunity`.

**Um resultado vigente por `(sujeito, score_type)`.** O histórico não vive aqui: cada recomputação com `inputs_digest` diferente sobrescreve a linha vigente e o valor anterior é preservado onde ele é necessário — `feedback_records.score_snapshot` (o que o humano viu) e `prediction_outcomes.predicted_value` (o que foi previsto). Guardar toda versão de todo score produziria uma tabela de crescimento ilimitado sem consumidor.

**Regra de não-cascata:** se o `inputs_digest` recalculado for idêntico ao vigente, **nada é escrito e `ScoreUpdated` não é emitido** (F3.1) — é isto que impede a tempestade de recomputação em cadeia.

##### 8.1.1 Contrato de `reasons` (JSON)

```json
[
  {
    "code": "purchase_interval_exceeded",
    "label": "Intervalo desde a última compra 2,4× acima do próprio padrão",
    "direction": "+",
    "weight": 0.35,
    "evidence": { "days_since_last": 96, "customer_avg_interval_days": 40 }
  }
]
```

| Campo | Tipo | Regra |
|---|---|---|
| `code` | string `snake_case` | Estável; muda apenas com nova `ruleset_version` |
| `label` | string | Português, legível por humano de negócio |
| `direction` | `+` \| `-` | Reasons negativos são obrigatórios quando existem (`PRODUCT_VISION §12`) |
| `weight` | number `[-1,1]` | A **soma ponderada precisa justificar o `value`** — testado em F3.5 e F6.4 |
| `evidence` | object | Somente números, datas, ids internos e agregados. **Nunca PII** — teste explícito (F3.1) |

Lista vazia é impossível: o VO `ReasonCollection` recusa a construção (`§5.4`).

#### `ruleset_versions`

```sql
CREATE TABLE ruleset_versions (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id     BIGINT UNSIGNED NULL,           -- NULL = ruleset padrão de plataforma
  score_type    VARCHAR(48) ascii NOT NULL,
  version       VARCHAR(32) ascii NOT NULL,     -- 'v3' | '2026-08-17.1'
  definition    JSON NOT NULL,                  -- pesos, limiares, faixas
  status        VARCHAR(16) ascii NOT NULL,     -- active | superseded | candidate
  activated_at  DATETIME(3) NULL,
  superseded_at DATETIME(3) NULL,
  created_at    DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rv_scope (tenant_id, score_type, version),
  KEY ix_rv_active (tenant_id, score_type, status)
);
```

Resolução de ruleset: **ruleset do tenant, se `active`; senão o de plataforma.** Um resultado antigo nunca é reescrito quando a versão muda — a comparação entre versões é o insumo de F9.2.

### 8.2 Customer Intelligence **[F]** — F3.2 a F3.5

#### `customer_features`

```sql
CREATE TABLE customer_features (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  profile_id                BIGINT UNSIGNED NOT NULL,
  window                    VARCHAR(8) ascii NOT NULL,    -- FeatureWindow
  recency_days              INT UNSIGNED NULL,
  frequency_count           INT UNSIGNED NOT NULL DEFAULT 0,
  monetary_total            DECIMAL(18,4) NOT NULL DEFAULT 0,
  monetary_avg_ticket       DECIMAL(18,4) NOT NULL DEFAULT 0,
  avg_interval_days         DECIMAL(9,2) NULL,
  interval_stddev_days      DECIMAL(9,2) NULL,
  category_diversity        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  interaction_count         INT UNSIGNED NOT NULL DEFAULT 0,
  interaction_by_channel    JSON NOT NULL,
  days_since_last_interaction INT UNSIGNED NULL,
  intent_signal_count       INT UNSIGNED NOT NULL DEFAULT 0,
  intent_strength_sum       INT UNSIGNED NOT NULL DEFAULT 0,
  intent_not_converted_count INT UNSIGNED NOT NULL DEFAULT 0,
  view_count                INT UNSIGNED NOT NULL DEFAULT 0,
  search_count              INT UNSIGNED NOT NULL DEFAULT 0,
  cancellation_count        INT UNSIGNED NOT NULL DEFAULT 0,
  currency                  CHAR(3) ascii NOT NULL,
  event_count               INT UNSIGNED NOT NULL DEFAULT 0,   -- base da confidence
  computed_at               DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cf_scope (tenant_id, profile_id, window),
  KEY ix_cf_tenant_window_computed (tenant_id, window, computed_at)
);
```

`FeatureWindow`: `d30` · `d90` · `d365` · `all`.

**Features são agregados sem PII** — é por isso que sobrevivem à anonimização (`§36.3`) e o teste que verifica isso é obrigatório (F3.2). `search_count` é alimentado por `catalog.searched` (D-13).

**Reconciliação:** o cálculo incremental (por evento) e o recálculo completo (agendado) precisam convergir para o mesmo valor — este é o teste mais importante de F3.2.

#### `segment_definitions` e `lifecycle_rules`

```sql
CREATE TABLE segment_definitions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  segment     VARCHAR(24) ascii NOT NULL,   -- CustomerSegment
  r_range     JSON NOT NULL,                -- {"min":4,"max":5}
  f_range     JSON NOT NULL,
  m_range     JSON NOT NULL,
  priority    SMALLINT UNSIGNED NOT NULL,   -- desempate quando faixas se sobrepõem
  created_at  DATETIME(3) NOT NULL,
  updated_at  DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sd_tenant_segment (tenant_id, segment)
);

CREATE TABLE lifecycle_rules (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  from_stage         VARCHAR(16) ascii NOT NULL,
  to_stage           VARCHAR(16) ascii NOT NULL,
  condition          JSON NOT NULL,   -- {"interval_multiplier": 2.5} | {"min_transactions": 2}
  enabled            TINYINT(1) NOT NULL DEFAULT 1,
  created_at         DATETIME(3) NOT NULL,
  updated_at         DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lr_transition (tenant_id, from_stage, to_stage)
);
```

`CustomerSegment`: `champions` · `loyal` · `potential_loyalist` · `new` · `promising` · `need_attention` · `at_risk` · `hibernating` · `lost`.

**Quintis são calculados dentro do tenant** (F3.3) — comparar clientes entre tenants seria vazamento estatístico. Tenant com menos de 5 perfis não divide por zero: o cálculo degrada para faixas absolutas e a `confidence` cai.

**Dormência é relativa ao próprio cliente** (F3.4): a condição padrão é `days_since_last_transaction > interval_multiplier × avg_interval_days`, não um número fixo de dias. Cliente mensal e cliente anual têm limiares diferentes por construção.

#### Catálogo de `score_type` da Foundation

| `score_type` | Sujeito | Origem | Fase |
|---|---|---|---|
| `customer.rfm` | `customer_profile` | F3.3 | **[F]** |
| `customer.segment` | `customer_profile` | F3.3 | **[F]** |
| `customer.engagement` | `customer_profile` | F3.4 | **[F]** |
| `customer.churn_risk` | `customer_profile` | F3.5 | **[F]** |
| `customer.purchase_propensity` | `customer_profile` | F3.5 | **[F]** |
| `customer.return_forecast` | `customer_profile` | F3.5 | **[F]** |
| `customer.ltv` | `customer_profile` | F3.5 | **[F]** |
| `customer.reactivation` | `customer_profile` | F3.5 | **[F]** |
| `opportunity.priority` | `opportunity` | F6.4 | **[F]** |
| `customer.product_affinity` · `customer.next_best_product` | `customer_profile` | F5.3 / F5.5 | [E] |
| `product.*` (9 tipos de `§4.3`) | `product` | F5 | [E] |
| `market.*` (5 tipos de `§4.4`) | `market_signal` | F4 | [E] |

Novos tipos entram pelo `ScoringRegistry` **sem alterar o Core** (`§3.4`) — teste de extensibilidade em F3.1.

### 8.3 Opportunity Intelligence **[F]** — F6.1 a F6.6

#### `opportunities`

```sql
CREATE TABLE opportunities (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid               CHAR(36) ascii NOT NULL,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  type               VARCHAR(32) ascii NOT NULL,     -- OpportunityType
  subtype            VARCHAR(32) ascii NULL,         -- OpportunitySubtype
  status             VARCHAR(24) ascii NOT NULL,     -- OpportunityStatus
  subject_type       VARCHAR(24) ascii NOT NULL,
  subject_id         BIGINT UNSIGNED NOT NULL,
  title              VARCHAR(191) NOT NULL,          -- WHAT
  summary            VARCHAR(500) NOT NULL,          -- WHAT
  reasons            JSON NOT NULL,                  -- WHY (mesmo contrato de §8.1.1)
  evidence           JSON NOT NULL,                  -- WHY — referências, nunca PII
  ruleset_version    VARCHAR(32) ascii NOT NULL,     -- WHY
  urgency            VARCHAR(16) ascii NOT NULL,     -- WHEN — Urgency
  detected_at        DATETIME(3) NOT NULL,           -- WHEN
  valid_until        DATETIME(3) NOT NULL,           -- WHEN
  estimated_value    DECIMAL(18,4) NULL,             -- VALUE
  currency           CHAR(3) ascii NULL,             -- VALUE
  value_basis        VARCHAR(32) ascii NULL,         -- VALUE — ValueBasis
  recommended_action VARCHAR(64) ascii NOT NULL,     -- ACTION
  action_channel     VARCHAR(24) ascii NULL,         -- ACTION
  action_payload     JSON NULL,                      -- ACTION
  outcome            VARCHAR(24) ascii NULL,         -- RESULT — OpportunityOutcome
  measured_result_id BIGINT UNSIGNED NULL,           -- RESULT → prediction_outcomes.id
  priority_score     DECIMAL(6,2) NOT NULL DEFAULT 0,
  dedupe_hash        CHAR(64) ascii NOT NULL,        -- sha256(type|subtype|subject|motivo|janela)
  published_at       DATETIME(3) NULL,
  acted_at           DATETIME(3) NULL,
  closed_at          DATETIME(3) NULL,
  is_open            TINYINT UNSIGNED
                       GENERATED ALWAYS AS (CASE WHEN closed_at IS NULL THEN 1 ELSE NULL END)
                       STORED,                       -- sentinela de unicidade parcial (ver abaixo)
  archived_at        DATETIME(3) NULL,
  created_at         DATETIME(3) NOT NULL,
  updated_at         DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_opp_uuid (uuid),
  UNIQUE KEY uq_opp_dedupe_open (tenant_id, dedupe_hash, is_open),
  KEY ix_opp_tenant_status_priority (tenant_id, status, priority_score),
  KEY ix_opp_tenant_subject (tenant_id, subject_type, subject_id, status),
  KEY ix_opp_tenant_valid (tenant_id, valid_until, status),
  KEY ix_opp_tenant_type_status (tenant_id, type, status)
);

CREATE TABLE opportunity_relations (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  opportunity_id BIGINT UNSIGNED NOT NULL,
  related_type   VARCHAR(24) ascii NOT NULL,   -- customer_profile | product | transaction | market_signal
  related_id     BIGINT UNSIGNED NOT NULL,
  role           VARCHAR(32) ascii NOT NULL,   -- 'target_product', 'origin_transaction'
  PRIMARY KEY (id),
  UNIQUE KEY uq_or_unique (opportunity_id, related_type, related_id, role),
  KEY ix_or_tenant_related (tenant_id, related_type, related_id),
  CONSTRAINT fk_or_opportunity FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE CASCADE
);
```

**`OpportunityType` na Foundation — exatamente dois** (D-24 e revisão v1.1 do ROADMAP): `customer` · `retention`.
**`OpportunitySubtype` de `customer`:** `reactivation` · `intent_not_converted`.
`RenewalOpportunity` e os seis tipos dependentes de F4/F5 **não existem** — nem como valor de enum, nem como classe vazia. Entram pelo registry (`§8.3.1`) quando tiverem consumidor.

`OpportunityStatus`: `detected` · `scored` · `pending_review` · `approved` · `rejected` · `adjusted` · `published` · `acted` · `measured` · `closed_won` · `closed_lost` · `expired`.
`Urgency`: `low` · `medium` · `high` · `critical`.
`ValueBasis`: `customer_avg_ticket` · `customer_ltv_fraction` · `transaction_value` · `category_avg_ticket` · `manual`.
`OpportunityOutcome`: `won` · `lost` · `expired` · `no_action`.

#### Deduplicação de oportunidade — unicidade parcial em MySQL 8

O objetivo é uma garantia **estrutural**: no máximo **uma** oportunidade aberta por `(tenant_id, dedupe_hash)`, e histórico ilimitado de oportunidades fechadas com o mesmo hash.

MySQL 8 **não** tem índice único parcial (`WHERE`) nem `NULLS NOT DISTINCT`. E — ponto crítico — em índice `UNIQUE` do MySQL, **linhas com `NULL` na coluna participante não colidem entre si**: um índice sobre `(tenant_id, dedupe_hash, closed_at)` permitiria N linhas com `closed_at IS NULL`, exatamente o caso que se queria impedir. Um índice sobre `(tenant_id, dedupe_hash)` puro resolveria o aberto, mas proibiria o histórico.

**Solução adotada — coluna gerada como sentinela:**

```sql
is_open TINYINT UNSIGNED
  GENERATED ALWAYS AS (CASE WHEN closed_at IS NULL THEN 1 ELSE NULL END) STORED,
UNIQUE KEY uq_opp_dedupe_open (tenant_id, dedupe_hash, is_open)
```

| Estado | `closed_at` | `is_open` | Efeito no índice |
|---|---|---|---|
| Aberta | `NULL` | `1` | Participa da unicidade → **uma só** por `(tenant, dedupe_hash)` |
| Fechada (`closed_won`/`closed_lost`/`expired`/`rejected`) | preenchido | `NULL` | Sai da unicidade → **histórico ilimitado** |

A propriedade que antes era uma premissa errada agora é o **mecanismo**: é justamente porque `NULL` não colide que a linha fechada some do índice, e é porque `1` colide que a linha aberta é única. A coluna é `STORED` (indexável e determinística) e **derivada** — nunca escrita pela aplicação, o que torna impossível divergir de `closed_at`.

**Invariante de ciclo de vida:** toda transição para um estado terminal (`closed_won`, `closed_lost`, `expired`, `rejected`) **preenche `closed_at`** na mesma transação. Estado terminal com `closed_at IS NULL` é bug — verificado por teste da máquina de estados e por asserção de integridade no housekeeping (F6.6).

**Contrato de escrita do detector** (F6.3): a criação é sempre `INSERT` com tratamento explícito da violação de unicidade — nunca `SELECT` prévio, que não sobrevive à concorrência:

```text
INSERT opportunity (…, dedupe_hash)
  ├─ sucesso                    → nova oportunidade em status=detected
  └─ ER_DUP_ENTRY (1062) em uq_opp_dedupe_open
        → recarrega a aberta e ATUALIZA (score, valor, evidence, valid_until)
        → nunca cria a segunda, nunca propaga erro ao detector
```

Alternativas rejeitadas: `UNIQUE (tenant_id, dedupe_hash)` puro (mata o histórico); tabela auxiliar `open_opportunity_locks` (segunda fonte de verdade, sujeita a divergir); lock aplicacional em Redis (não é garantia estrutural — falha de rede ou expiração de lock reabre a corrida).

**Máquina de estados normativa** (`OpportunityStateMachine`):

```mermaid
stateDiagram-v2
    [*] --> detected
    detected --> scored
    scored --> pending_review: SEMPRE na Foundation (always_review)
    scored --> published: [C] auto_with_limits / auto — NÃO ativável na Foundation
    pending_review --> approved
    pending_review --> rejected
    pending_review --> adjusted
    adjusted --> approved
    approved --> published
    published --> acted
    published --> expired: valid_until vencido
    pending_review --> expired: valid_until vencido
    acted --> measured
    measured --> closed_won
    measured --> closed_lost
    rejected --> [*]
    expired --> [*]
    closed_won --> [*]
    closed_lost --> [*]
```

Qualquer transição fora deste grafo → `422 invalid_state_transition`. Repetir o estado atual é no-op idempotente.

##### 8.3.1 `opportunity_type_configs`

```sql
CREATE TABLE opportunity_type_configs (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  type             VARCHAR(32) ascii NOT NULL,
  enabled          TINYINT(1) NOT NULL DEFAULT 1,
  requires_review  TINYINT(1) NOT NULL DEFAULT 1,
  publication_mode VARCHAR(24) ascii NOT NULL DEFAULT 'always_review', -- PublicationMode §8.3.1.1
  ttl_days         SMALLINT UNSIGNED NOT NULL DEFAULT 14,
  ruleset_version  VARCHAR(32) ascii NOT NULL,
  auto_publish_value_ceiling DECIMAL(18,4) NULL,     -- [C] sem efeito na Foundation
  auto_publish_confidence_floor DECIMAL(4,3) NULL,   -- [C] sem efeito na Foundation
  overrides        JSON NOT NULL,
  created_at       DATETIME(3) NOT NULL,
  updated_at       DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_otc_tenant_type (tenant_id, type)
);
```

###### 8.3.1.1 `PublicationMode` — capacidade prevista, valor único ativável

| Valor | Status | Comportamento |
|---|---|---|
| `always_review` | **[F]** | **Único valor aceito na Foundation.** Toda oportunidade `scored` vai para `pending_review` e depende de decisão humana. |
| `auto_with_limits` | **[C]** | Publicação automática abaixo de teto de valor e acima de piso de confiança. Schema preparado; **não ativável**. |
| `auto` | **[C]** | Publicação automática irrestrita para tipo de baixo risco. Schema preparado; **não ativável**. |

**Regra da Foundation** (`ROADMAP.md` F7, objetivo da fase — *"nenhuma ação comercial relevante é automatizada sem supervisão"*):

- `opportunity_type_configs.publication_mode` só admite `always_review` enquanto a Foundation não estiver concluída;
- `PATCH /api/v1/opportunity-types/{type}` com `auto` ou `auto_with_limits` → **`422 capability_not_available`**, com `details[].code = publication_mode_not_available_in_foundation`;
- `requires_review` só admite `true`; `auto_publish_value_ceiling` e `auto_publish_confidence_floor` são aceitos e persistidos, mas **nenhum caminho de código os consulta** — existem para que a habilitação futura não exija migration;
- tenant novo nasce em `always_review`, e **não existe caminho que o tire de lá**;
- a habilitação é controlada por *feature flag de plataforma* (`JMF_ALLOW_AUTO_PUBLICATION`, default `false`), não por configuração de tenant — ligar automação é decisão de produto, com ADR, não ajuste operacional.

**Por que bloquear em vez de apenas "não configurar":** um enum que aceita um valor que a plataforma não sabe executar com segurança é uma armadilha esperando um `PATCH`. A capacidade permanece modelada — o que é negado é a ativação.

`AutoPublicationEvaluator` (F7.3) existe como classe de domínio **testável e não referenciada pelo fluxo ativo**: ele implementa teto e piso, e seus testes garantem que a regra estará correta quando for ligada. Nenhuma transição `scored → published` ocorre na Foundation.

> **Substituição declarada de `ModuleActivation`.** `ROADMAP.md` F1.7 reclassificou `ModuleActivation` por tenant como capacidade (**TD-16**), mas F2.3 ainda cita essa tabela para decidir a visibilidade dos eventos `x.<vertical>.*`. Este documento resolve a lacuna sem criar a tabela adiada: **a visibilidade de um evento `x.` é derivada da existência de uma `application` do tenant com o `type` correspondente ao módulo dono** (ex.: `x.marketplace.*` aparece em `GET /api/v1/schemas` para tenants com application `type=marketplace`). É determinístico, não exige tabela nova e desaparece naturalmente quando `ModuleActivation` for implementada. Registrado como **SD-03** no Anexo C.

##### 8.3.2 `detection_runs`

```sql
CREATE TABLE detection_runs (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid              CHAR(36) ascii NOT NULL,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  detector          VARCHAR(64) ascii NOT NULL,
  trigger           VARCHAR(16) ascii NOT NULL,    -- scheduled | score_updated | manual
  status            VARCHAR(16) ascii NOT NULL,    -- DetectorStatus
  subjects_evaluated INT UNSIGNED NOT NULL DEFAULT 0,
  opportunities_created INT UNSIGNED NOT NULL DEFAULT 0,
  opportunities_updated INT UNSIGNED NOT NULL DEFAULT 0,
  started_at        DATETIME(3) NOT NULL,
  finished_at       DATETIME(3) NULL,
  error_message     TEXT NULL,
  correlation_id    CHAR(36) ascii NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dr_uuid (uuid),
  KEY ix_dr_tenant_detector_time (tenant_id, detector, started_at)
);
```

`DetectorStatus`: `running` · `completed` · `failed`.

**Detectores da Foundation** (F6.3) — três detectores, dois tipos:

| Detector | Tipo · subtipo | Condição de disparo (ruleset padrão) |
|---|---|---|
| `ReactivationDetector` | `customer.reactivation` | `lifecycle_stage ∈ {dormant}` **e** `customer.reactivation ≥ 60` **e** `monetary_total(all) ≥ 1× ticket médio do tenant` |
| `IntentNotConvertedDetector` | `customer.intent_not_converted` | `intent_strength ≥ 4` nos últimos 7 dias **sem** `transaction.completed` do mesmo perfil na janela |
| `RetentionDetector` | `retention` | `customer.churn_risk ≥ 70` **e** `monetary_total(d365) ≥ limiar do tenant` |

O segundo é o caso mais característico de um marketplace e consome diretamente `product.intent_signaled` — a abstração validada em F2.11 (D-09).

##### 8.3.3 Curadoria — `review_claims`, `opportunity_reviews`

```sql
CREATE TABLE review_claims (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  opportunity_id BIGINT UNSIGNED NOT NULL,
  user_id        BIGINT UNSIGNED NOT NULL,
  status         VARCHAR(16) ascii NOT NULL,     -- ClaimStatus — sempre coerente com released_at
  claimed_at     DATETIME(3) NOT NULL,
  expires_at     DATETIME(3) NOT NULL,
  released_at    DATETIME(3) NULL,                -- preenchido em release E em expiração
  is_active      TINYINT UNSIGNED
                   GENERATED ALWAYS AS (CASE WHEN released_at IS NULL THEN 1 ELSE NULL END)
                   STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rc_active (opportunity_id, is_active),
  KEY ix_rc_tenant_user (tenant_id, user_id, status),
  KEY ix_rc_expiring (tenant_id, is_active, expires_at),   -- índice de acesso: tenant_id primeiro (§12.1.1)
  CONSTRAINT fk_rc_opportunity FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE CASCADE
);

CREATE TABLE opportunity_reviews (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  opportunity_id  BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  decision        VARCHAR(16) ascii NOT NULL,    -- ReviewDecision
  reason_code     VARCHAR(32) ascii NULL,        -- obrigatório em 'rejected'
  reason_text     VARCHAR(1000) NULL,
  changes_before  JSON NULL,
  changes_after   JSON NULL,
  decided_at      DATETIME(3) NOT NULL,
  correlation_id  CHAR(36) ascii NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orv_uuid (uuid),
  KEY ix_orv_tenant_opportunity_time (tenant_id, opportunity_id, decided_at),
  KEY ix_orv_tenant_user_time (tenant_id, user_id, decided_at),
  KEY ix_orv_tenant_decision_time (tenant_id, decision, decided_at)
);
```

`ClaimStatus`: `active` · `released` · `expired`.
`ReviewDecision`: `approved` · `rejected` · `adjusted`.
`RejectionReasonCode`: `not_relevant` · `wrong_customer` · `bad_timing` · `value_overestimated` · `already_handled` · `data_incorrect` · `other` — esta lista é insumo direto da calibração de F9.2, por isso é controlada e não texto livre.

###### Claim único — a mesma unicidade parcial, e o que define "ativo"

O índice `uq_rc_active (opportunity_id, is_active)` usa a sentinela gerada descrita em `§8.3` (deduplicação): `is_active = 1` enquanto `released_at IS NULL`, `NULL` depois. Um índice sobre `(opportunity_id, released_at)` **não** funcionaria — no MySQL, várias linhas com `released_at IS NULL` convivem no mesmo índice único, que é exatamente a corrida que se quer eliminar.

**Definição operacional de claim ativo — uma só, sem ambiguidade:**

| Situação | `released_at` | `status` | `is_active` | Bloqueia novo claim? |
|---|---|---|---|:--:|
| Curador reservou, dentro da janela | `NULL` | `active` | `1` | ✅ |
| Curador liberou (`/release`) | preenchido | `released` | `NULL` | ❌ |
| **Janela vencida, ainda não colhida** (`expires_at ≤ now`, `released_at IS NULL`) | `NULL` | `active` | `1` | ⚠️ **bloqueia o índice, mas não bloqueia o curador** — o `ClaimManager` o expira em linha (`§8.3.3`, contrato abaixo) |
| Janela venceu e foi colhida (`ClaimManager` **ou** `ExpireStaleClaimsJob`) | **preenchido** | `expired` | `NULL` | ❌ |
| Decisão registrada (approve/reject/adjust) | preenchido | `released` | `NULL` | ❌ |

**Expiração é sempre uma escrita, nunca uma inferência.** Um claim vencido só deixa de ocupar o índice quando alguém preenche `released_at`; enquanto isso não acontece, `is_active` continua `1`. Daí a terceira linha da tabela — e a razão de o `ClaimManager` não poder tratar `ER_DUP_ENTRY` como conflito incondicional.

**Dois mecanismos, papéis distintos e não intercambiáveis:**

| | `ClaimManager` | `ExpireStaleClaimsJob` |
|---|---|---|
| Quando age | **Síncrono**, na tentativa real de aquisição | A cada 5 min, varrendo o tenant |
| Papel | **Correção em linha** do claim vencido que está no caminho | **Housekeeping preventivo** — mantém a tabela e a fila limpas |
| Se falhar/atrasar | Nada acontece: não há aquisição pendente | Nenhum item fica travado — o próximo curador que tentar resolve |

**Consequência declarada: a liberação de um item vencido não depende da pontualidade do scheduler.** Se o job estiver parado, atrasado ou desabilitado, o item vencido volta à fila no instante em que o primeiro curador tenta reservá-lo. O job existe para que a fila reflita a realidade *antes* de alguém esbarrar nela — não para ser a única autoridade que a corrige.

**Contrato do `ClaimManager`** (F7.1):

```text
claim(opportunity, user)
  │
  ├─ INSERT review_claims (status=active, released_at=NULL)
  │    │
  │    ├─ sucesso ─────────────────────────────────────────► 200, claim concedido
  │    │
  │    └─ ER_DUP_ENTRY (1062) em uq_rc_active
  │         │
  │         └─ carrega o claim ATUALMENTE ativo
  │              │
  │              ├─ expires_at ≤ now()  (vencido, ainda não colhido)
  │              │    │
  │              │    └─ UPDATE review_claims
  │              │         SET released_at = NOW(3), status = 'expired'
  │              │       WHERE id = ? AND released_at IS NULL AND expires_at <= NOW(3)
  │              │         │
  │              │         ├─ affected_rows = 1  → este processo colheu o vencido
  │              │         │                       → RETENTA o INSERT
  │              │         │                          ├─ sucesso        → 200
  │              │         │                          └─ ER_DUP_ENTRY   → reavalia o
  │              │         │                                              vencedor atual
  │              │         │
  │              │         └─ affected_rows = 0  → outro processo já mexeu na linha
  │              │                                 → reavalia o vencedor atual
  │              │
  │              └─ expires_at > now()  (ativo de verdade)
  │                   ├─ é do MESMO usuário   → renova expires_at, 200 (idempotente)
  │                   └─ é de OUTRO usuário   → 409 claim_conflict
  │
  └─ release / decisão → SET released_at = NOW(3) (libera o índice)
```

**Limite de retentativas:** no máximo **2** ciclos de reavaliação por requisição. Esgotados, a resposta é `409 claim_conflict` — o item está sob disputa real e devolver conflito é a resposta honesta, não um laço que segura a conexão.

**Três propriedades que este contrato preserva:**

1. **A constraint `UNIQUE` continua sendo a autoridade final.** O `SELECT` do claim ativo acontece *depois* da violação, para decidir **como** reagir — nunca *antes*, como forma de evitar a colisão. Nenhum caminho do fluxo é "`SELECT` → se não existir → `INSERT`".
2. **A colheita do vencido é atômica.** O `UPDATE` condicional (`released_at IS NULL AND expires_at <= NOW(3)`) é o que decide o vencedor entre dois processos que enxergaram o mesmo claim vencido: apenas um obtém `affected_rows = 1`. Não há leitura-e-escrita separadas.
3. **Nenhum estado intermediário é visível como "sem dono".** Entre a colheita e o novo `INSERT` existe uma janela em que o item não tem claim ativo — e ela é inofensiva por construção: quem chegar nela simplesmente adquire o claim, e o índice único garante que apenas um consiga.

**Corrida sobre claim vencido — cenário normativo.** O claim de A venceu e ninguém o colheu. B e C tentam reservar simultaneamente:

```mermaid
sequenceDiagram
    participant B as Curador B
    participant C as Curador C
    participant DB as MySQL (uq_rc_active)
    B->>DB: INSERT claim(B)
    C->>DB: INSERT claim(C)
    DB-->>B: ER_DUP_ENTRY (claim de A ainda ativo no índice)
    DB-->>C: ER_DUP_ENTRY
    B->>DB: UPDATE claim(A) SET released_at=NOW WHERE released_at IS NULL AND expires_at<=NOW
    C->>DB: UPDATE claim(A) — mesma condição
    DB-->>B: affected_rows = 1  (colheu)
    DB-->>C: affected_rows = 0  (chegou depois)
    B->>DB: INSERT claim(B) — retentativa
    DB-->>B: sucesso → 200
    C->>DB: reavalia o vencedor atual
    DB-->>C: claim ativo é de B, dentro da janela
    C-->>C: 409 claim_conflict
```

Resultado garantido: o claim vencido é liberado **uma única vez**, **um** novo claim ativo existe, o vencedor recebe `200` e o perdedor recebe `409 claim_conflict`. Se ambos fossem o *mesmo* usuário (duas abas do mesmo curador), o perdedor cairia no ramo "mesmo usuário" e receberia `200` idempotente.

A concessão é decidida pelo **banco**, não por `SELECT` prévio: dois curadores clicando no mesmo item ao mesmo tempo são um caso real, não hipotético.

###### Histórico de decisões — por que não há unicidade por oportunidade

`opportunity_reviews` é **append-only e multi-linha por oportunidade**. Não existe `UNIQUE (opportunity_id)`.

O motivo é o fluxo previsto pela própria máquina de estados: `pending_review → adjusted → approved` produz **duas** decisões humanas legítimas sobre a mesma oportunidade. Uma constraint de uma linha por oportunidade tornaria esse caminho impossível de registrar — e apagaria justamente o dado que `GET /opportunities/{id}/history` (F7.4), as estatísticas de curadoria e a calibração de F9.2 consomem.

**Princípio de separação de responsabilidade:**

| Camada | Responde por |
|---|---|
| **Domain / `OpportunityStateMachine`** | Se uma nova decisão **pode** ocorrer (estado atual, claim ativo do próprio usuário, alçada de valor) |
| **Database** | Preservar **cada fato de decisão que efetivamente ocorreu** |

O banco não é o lugar de impedir uma segunda decisão; ele é o lugar de nunca perder a primeira. Decidir sobre oportunidade em estado terminal continua sendo `409 already_reviewed` — recusa da máquina de estados, verificada antes de qualquer escrita.

Exemplo íntegro e permitido:

```text
Opportunity ABC
  10:00  decision=adjusted   user=curator_1   changes_before/after preenchidos
  10:05  decision=approved   user=curator_1
→ duas linhas em opportunity_reviews, duas linhas em feedback_records
```

`feedback_records` acompanha um-para-um: `uq_fr_review (review_id)` continua correto — **um** feedback por decisão, e portanto tantos quantos forem os fatos de decisão.

**D-12 aplicada:** `review_claims.user_id` referencia um `users` que possui `membership` **no tenant da oportunidade**. Não existe caminho — de código, de rota ou de papel — em que um usuário revise oportunidade de tenant onde não tem membership. Curadoria operada pela JMF como serviço (`JMF Managed Curation`) está **fora da Foundation** e exigiria desenho próprio de autorização.

### 8.4 Product e Market Intelligence **[E]**

Especificados aqui porque a forma já está decidida (F4/F5); **as migrations pertencem às suas subfases** e não são criadas na Foundation.

| Tabela | Fase | Chave única | Observação de projeto |
|---|---|---|---|
| `product_features` | F5.1 | `(tenant_id, product_id, window)` | Espelha `customer_features`; mesmas janelas |
| `product_funnels` | F5.2 | `(tenant_id, product_id, window)` | `view_count`, `intent_count`, `completed_count`, taxas e `bottleneck_stage` |
| `product_affinities` | F5.3 | `(tenant_id, product_a_id, product_b_id, window)` | Guarda `lift` e `confidence_score`, **não** contagem bruta; `product_a_id < product_b_id` normalizado |
| `product_matches` | F5.4 | `(tenant_id, source_product_id, target_product_id)` | `status ∈ {suggested, confirmed, rejected}`; **decisão humana nunca é sobrescrita por recálculo** |
| `recommendations` | F5.5 | `(tenant_id, profile_id, product_id, recommendation_type)` | Tem `valid_until` e `rank`; reasons obrigatórios |
| `external_signals` | F4.1 | `(tenant_id, source, signal_key, captured_at)` | `source` é **valor**, nunca classe no Core |
| `signal_sources` | F4.1 | `(tenant_id, slug)` | Metadado de origem; credencial de conector **não** vive aqui |
| `signal_snapshots` | F4.3 | `(tenant_id, signal_key_normalized, snapshot_date, version)` | **Imutável**: correção gera nova `version`; `has_data` distingue "sem sinal" de "volume zero" |
| `watchlists` / `watchlist_items` | F4.2 | `(tenant_id, slug)` / `(watchlist_id, item_type, item_key_normalized)` | `item` pode apontar para `products.id` — base da comparação interno × externo |
| `seasonality_patterns` | F4.5 | `(tenant_id, signal_key_normalized, period)` | Exige série mínima; abaixo dela → `available: false` |

---

## 9. Schema — Measurement

Módulo `Jmf\Measurement`. Todas **[F]** — F8.1 a F8.4.

### 9.1 `impressions` e `clicks`

```sql
CREATE TABLE impressions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  event_id        CHAR(36) ascii NOT NULL,
  opportunity_id  BIGINT UNSIGNED NULL,
  recommendation_id BIGINT UNSIGNED NULL,
  profile_id      BIGINT UNSIGNED NULL,
  product_id      BIGINT UNSIGNED NULL,
  channel         VARCHAR(24) ascii NOT NULL,    -- MeasurementChannel
  session_id      BIGINT UNSIGNED NULL,
  occurred_at     DATETIME(3) NOT NULL,
  context         JSON NOT NULL,                 -- sem PII; ip_hash já chega hashado
  PRIMARY KEY (id),
  UNIQUE KEY uq_imp_tenant_event (tenant_id, event_id),
  KEY ix_imp_tenant_opp_time (tenant_id, opportunity_id, occurred_at),
  KEY ix_imp_tenant_profile_time (tenant_id, profile_id, occurred_at),
  KEY ix_imp_tenant_time (tenant_id, occurred_at)
);

CREATE TABLE clicks ( /* colunas idênticas a impressions, mais: */
  target_url_hash CHAR(64) ascii NULL,           -- destino sem query string identificável
  ...
  UNIQUE KEY uq_clk_tenant_event (tenant_id, event_id),
  KEY ix_clk_tenant_opp_time (tenant_id, opportunity_id, occurred_at),
  KEY ix_clk_tenant_profile_time (tenant_id, profile_id, occurred_at)
);
```

`MeasurementChannel`: `affiliate` · `store` · `crm` · `email` · `app` · `web` · `phone` · `other`.

**Invariante:** ao menos um entre `opportunity_id` e `recommendation_id` é obrigatório → `422 missing_measurement_reference`. Referência de outro tenant → `422 cross_tenant_reference` (não 404: o recurso citado é do corpo, não da URL).

**A palavra "afiliado" é um valor de `channel`, nunca um conceito de plataforma** — é isto que substitui `affiliate.clicked` (`§18.5`) e há teste explícito em F8.1.

### 9.2 `conversions` e `revenue_records`

```sql
CREATE TABLE conversions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid            CHAR(36) ascii NOT NULL,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  application_id  BIGINT UNSIGNED NOT NULL,
  event_id        CHAR(36) ascii NOT NULL,
  type            VARCHAR(16) ascii NOT NULL,    -- ConversionType
  transaction_id  BIGINT UNSIGNED NULL,          -- quando o resultado ocorre na plataforma
  opportunity_id  BIGINT UNSIGNED NULL,          -- atribuição declarada pela origem
  profile_id      BIGINT UNSIGNED NULL,
  channel         VARCHAR(24) ascii NOT NULL,
  value           DECIMAL(18,4) NOT NULL,
  currency        CHAR(3) ascii NOT NULL,
  occurred_at     DATETIME(3) NOT NULL,
  attributed_at   DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cnv_uuid (uuid),
  UNIQUE KEY uq_cnv_tenant_event (tenant_id, event_id),
  KEY ix_cnv_tenant_profile_time (tenant_id, profile_id, occurred_at),
  KEY ix_cnv_tenant_opp (tenant_id, opportunity_id),
  KEY ix_cnv_pending_attribution (tenant_id, attributed_at, occurred_at)
);

CREATE TABLE revenue_records (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  conversion_id  BIGINT UNSIGNED NOT NULL,
  gross          DECIMAL(18,4) NOT NULL,
  net            DECIMAL(18,4) NOT NULL,
  commission     DECIMAL(18,4) NOT NULL DEFAULT 0,   -- métrica genérica (§3.3, exceção)
  currency       CHAR(3) ascii NOT NULL,
  occurred_at    DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rr_conversion (conversion_id),
  KEY ix_rr_tenant_time (tenant_id, occurred_at),
  CONSTRAINT fk_rr_conversion FOREIGN KEY (conversion_id) REFERENCES conversions(id) ON DELETE CASCADE
);
```

`ConversionType`: `purchase` · `contract` · `renewal` · `service` · `other`.

> `renewal` aparece aqui como **valor de dado** que descreve a natureza econômica de uma conversão relatada pela aplicação — não como conceito estrutural, tabela, classe ou tipo de oportunidade. `RenewalOpportunity` continua fora da Foundation (D-24). A distinção é a mesma de `§3.3`: vocabulário como dado é aceitável; como estrutura, não.

**`commission` é métrica genérica.** Nenhuma regra de comissionamento de provider existe no Core — isso pertence ao módulo Affiliate, fora deste roadmap.

### 9.3 `attribution_records`

```sql
CREATE TABLE attribution_records (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  conversion_id          BIGINT UNSIGNED NOT NULL,
  model                  VARCHAR(24) ascii NOT NULL,   -- AttributionModelType
  conversion_window_days SMALLINT UNSIGNED NOT NULL,
  click_window_days      SMALLINT UNSIGNED NOT NULL,
  touchpoints            JSON NOT NULL,                -- §9.3.1 — cadeia COMPLETA
  credited_opportunity_id BIGINT UNSIGNED NULL,
  credit_distribution    JSON NOT NULL,                -- {"opportunity_uuid": 1.0}
  computed_at            DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ar_conversion_model (conversion_id, model),
  KEY ix_ar_tenant_time (tenant_id, computed_at),
  KEY ix_ar_credited (tenant_id, credited_opportunity_id)
);
```

`AttributionModelType`: `last_touch` · `organic` (Foundation). `first_touch`, `linear`, `time_decay`, `data_driven` são **[C]** — a interface `AttributionModel` existe, a implementação não.

#### 9.3.1 Contrato de `touchpoints`

```json
[
  { "type": "impression", "id": "0192...", "opportunity_id": "0192...",
    "channel": "app", "occurred_at": "2026-08-01T10:00:00.000Z", "age_hours": 172.5 },
  { "type": "click", "id": "0192...", "opportunity_id": "0192...",
    "channel": "app", "occurred_at": "2026-08-07T18:30:00.000Z", "age_hours": 4.2 }
]
```

**A cadeia inteira é gravada mesmo com last-touch.** É esta decisão que permite trocar o modelo de atribuição no futuro **sem migration e sem reprocessar** (`ARCHITECTURE.md §7.3`, F8.3) — e ela é verificada por teste.

Conversão sem nenhum touchpoint na janela → `model: organic`, `credited_opportunity_id: NULL`. Registrar isso explicitamente é honestidade estatística: inflar atribuição é o modo mais fácil de uma plataforma de inteligência mentir para si mesma.

### 9.4 `prediction_outcomes`

```sql
CREATE TABLE prediction_outcomes (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid             CHAR(36) ascii NOT NULL,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  prediction_type  VARCHAR(16) ascii NOT NULL,   -- opportunity | score
  prediction_id    BIGINT UNSIGNED NOT NULL,
  score_type       VARCHAR(48) ascii NOT NULL,
  ruleset_version  VARCHAR(32) ascii NOT NULL,
  predicted_value  DECIMAL(18,4) NOT NULL,
  predicted_at     DATETIME(3) NOT NULL,
  actual_value     DECIMAL(18,4) NULL,
  actual_at        DATETIME(3) NULL,
  error            DECIMAL(18,4) NULL,           -- actual − predicted
  error_pct        DECIMAL(9,4) NULL,            -- NULL quando predicted = 0
  outcome          VARCHAR(16) ascii NOT NULL,   -- PredictionOutcomeStatus
  window_days      SMALLINT UNSIGNED NOT NULL,
  closes_at        DATETIME(3) NOT NULL,
  created_at       DATETIME(3) NOT NULL,
  updated_at       DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_po_uuid (uuid),
  UNIQUE KEY uq_po_prediction (tenant_id, prediction_type, prediction_id),
  KEY ix_po_tenant_scoretype_ruleset (tenant_id, score_type, ruleset_version),
  KEY ix_po_pending (outcome, closes_at)
);
```

`PredictionOutcomeStatus`: `pending` · `closed_won` · `closed_lost` · `expired`.

`error_pct = (actual − predicted) / predicted × 100`, **`NULL` quando `predicted_value = 0`** — divisão por zero é caso de teste explícito (F8.4), não um `0` inventado.

**É esta tabela que fecha o ciclo da Foundation.** O critério de F8.5 — "o sistema consegue dizer se a previsão estava certa" — é uma linha aqui com `error` preenchido.

### 9.5 `feedback_records`

Vive em **`Jmf\Measurement`**, conforme `ARCHITECTURE.md §7.2`, embora seja escrita durante F7.4. Motivo: é insumo de calibração, não de curadoria — e F9.2 a lê pelo contrato de Measurement.

```sql
CREATE TABLE feedback_records (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid             CHAR(36) ascii NOT NULL,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  opportunity_id   BIGINT UNSIGNED NOT NULL,
  review_id        BIGINT UNSIGNED NOT NULL,
  decision         VARCHAR(16) ascii NOT NULL,
  reason_code      VARCHAR(32) ascii NULL,
  score_snapshot   JSON NOT NULL,     -- valor, confidence e priority no instante da decisão
  reasons_snapshot JSON NOT NULL,     -- exatamente o que o humano viu
  ruleset_version  VARCHAR(32) ascii NOT NULL,
  value_before     DECIMAL(18,4) NULL,
  value_after      DECIMAL(18,4) NULL,
  recorded_at      DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fr_uuid (uuid),
  UNIQUE KEY uq_fr_review (review_id),
  KEY ix_fr_tenant_decision_time (tenant_id, decision, recorded_at),
  KEY ix_fr_tenant_ruleset (tenant_id, ruleset_version)
);
```

**O snapshot é imutável e sobrevive a qualquer recálculo posterior** (teste central de F7.4). Sem ele é impossível saber, depois, o que o humano viu quando decidiu — e a decisão humana perde valor como dado de aprendizado. Retenção: 5 anos, alinhada à auditoria.

**Um registro por decisão, não por oportunidade** (`§8.3.3`): uma oportunidade que passou por `adjusted` e depois `approved` tem **duas** linhas em `opportunity_reviews` e **duas** em `feedback_records`, cada uma com o snapshot do score no seu próprio instante. `uq_fr_review (review_id)` garante o um-para-um com a decisão; nenhuma constraint limita quantas decisões uma oportunidade pode ter. `GET /api/v1/opportunities/{id}/history` devolve a trilha completa em ordem cronológica — decisões, ajustes com antes/depois, claims e transições de estado.

---

## 10. Schema — Analytics, Privacidade e Operação

Todas **[E]** — F9 e F10. Forma decidida; migration na subfase.

| Tabela | Fase | Chave única | Conteúdo essencial |
|---|---|---|---|
| `accuracy_reports` | F9.1 | `(tenant_id, score_type, ruleset_version, period, score_band)` | `sample_size`, `mean_error`, `bias`, `hit_rate` — amostra mínima obrigatória |
| `ruleset_candidates` | F9.2 | `(tenant_id, score_type, version)` | `status ∈ {draft, simulated, promoted, discarded}` |
| `simulation_runs` | F9.2 | `uuid` | Backtesting: candidato × vigente sobre o mesmo histórico |
| `platform_metric_snapshots` | F9.3 | `(tenant_id, metric, period, period_start)` | Funil de oportunidade da visão `§24` |
| `learning_datasets` | F9.4 | `uuid` | Consolidação `PredictionOutcome` + `FeedbackRecord`; **isolado por tenant** |
| `rule_health_alerts` | F9.4 | `(tenant_id, score_type, ruleset_version, status)` | `healthy` · `degrading` · `unreliable` |
| `consents` | F10.4 | `(tenant_id, customer_id, purpose)` | Finalidade, origem, versão do texto, timestamp |
| `data_subject_requests` | F10.4 | `protocol` | `access` · `correction` · `deletion` · `portability`; SLA de 15 dias |
| `retention_policies` | F10.4 | `(tenant_id, category)` | Janela por categoria de dado |
| `metric_snapshots` | F10.5 | `(metric, period_start)` | Operação da plataforma; uso por tenant — base da métrica de **D-06** (**resolvida**): **ACP** como métrica principal e volume de eventos como métrica secundária de *fair use*. A definição operacional de *atividade elegível* é fechada em F10.5 |
| `backup_records` | F10.7 | `uuid` | Tipo, tamanho, checksum, verificação de restauração |

**Nenhuma dessas tabelas é criada na Foundation.** Estão aqui porque três decisões da Foundation dependem de não fechar a porta para elas: `feedback_records` guarda snapshot (F9.2 depende), `prediction_outcomes` guarda `ruleset_version` (F9.1 depende) e `customers.anonymized_at` existe desde F2.5 (F10.4 depende).

---

## 11. Schema — Vertical Pilot Adapter

Módulo `Jmf\Verticals\Marketplace` (F2.11). Prefixo obrigatório **`mkt_`**. **Nenhuma migration deste módulo toca tabela do Core** — verificado por teste (`§4.3`, proibição 9).

```sql
CREATE TABLE mkt_event_mappings (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NOT NULL,
  source_event   VARCHAR(48) ascii NOT NULL,    -- FeiraEventName (enum do MÓDULO)
  canonical_event VARCHAR(64) ascii NULL,       -- 'catalog.searched' | NULL
  extension_event VARCHAR(64) ascii NULL,       -- 'x.marketplace.cart.updated' | NULL
  payload_map    JSON NOT NULL,                 -- campo de origem → campo canônico
  enabled        TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME(3) NOT NULL,
  updated_at     DATETIME(3) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mem_scope (tenant_id, application_id, source_event)
);

CREATE TABLE mkt_vertical_events (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NOT NULL,
  event_id       CHAR(36) ascii NOT NULL,
  name           VARCHAR(64) ascii NOT NULL,    -- sempre 'x.marketplace.*'
  occurred_at    DATETIME(3) NOT NULL,
  received_at    DATETIME(3) NOT NULL,
  payload        JSON NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mve_tenant_event (tenant_id, event_id),
  KEY ix_mve_tenant_name_time (tenant_id, name, occurred_at)
);
```

`FeiraEventName` (enum **do módulo**, jamais do Core): `product_view` · `search` · `favorite` · `add_to_cart` · `remove_from_cart` · `checkout_started` · `purchase`.

### 11.1 Tabela de tradução normativa

| Evento da Feira | Evento canônico emitido | Payload canônico | Evento `x.` gravado no módulo |
|---|---|---|---|
| `product_view` | `product.viewed` | `product_external_id`, `session_id` | — |
| `search` | **`catalog.searched`** (D-13) | `query`, `results_count`, `session_id` | — |
| `favorite` | `product.intent_signaled` | `intent_type: saved`, `intent_strength: 2` | — |
| `add_to_cart` | `product.intent_signaled` | `intent_type: cart_added`, `intent_strength: 4` | `x.marketplace.cart.updated` |
| `remove_from_cart` | `product.intent_withdrawn` | `product_external_id` | `x.marketplace.cart.updated` |
| `checkout_started` | `product.intent_signaled` | `intent_type: checkout_started`, `intent_strength: 5` | — |
| `purchase` | `transaction.completed` | `kind: sale`, itens, valores, moeda | — |
| entidade cliente | `customer.created` / `customer.updated` | `external_id` da Feira | — |
| entidade produto | `product.created` / `product.updated` | `external_id` da Feira | — |

### 11.1.1 `event_id` determinístico do adapter — UUID v5 namespaced

O adapter **não** controla o identificador de origem: a Feira envia o seu próprio `source_event_id`. Para que reenvio e reprocessamento nunca dupliquem, o `event_id` canônico precisa ser **função pura da entrada externa** — mesma entrada, sempre o mesmo UUID, hoje e daqui a um ano.

**Namespace raiz da plataforma** (constante, versionada no repositório, nunca regenerada):

```text
JMF_ROOT_NAMESPACE   = uuid_v5(NAMESPACE_DNS, "jmf.intelligence.platform")
MKT_ADAPTER_NAMESPACE = uuid_v5(JMF_ROOT_NAMESPACE, "verticals.marketplace.v1")
```

**Derivação do `event_id`:**

```text
name     = application_uuid + ":" + source_event + ":" + source_event_id
event_id = uuid_v5(MKT_ADAPTER_NAMESPACE, name)
```

| Propriedade | Como é garantida |
|---|---|
| **Determinístico** | UUID v5 é `SHA-1(namespace ‖ name)` com bits de versão/variante fixados (RFC 9562 §5.5) — sem relógio, sem aleatoriedade |
| **Estável em reprocessamento** | A entrada não muda, o namespace é constante → o `event_id` é o mesmo |
| **Sem colisão entre applications** | `application_uuid` faz parte do `name`; duas instâncias da Feira com o mesmo `source_event_id` produzem UUIDs distintos |
| **Sem colisão entre tipos de evento** | `source_event` faz parte do `name` |
| **Sem colisão entre adapters** | Cada adapter tem seu próprio namespace derivado do raiz |
| **Versionável** | O sufixo `.v1` do namespace permite mudar a regra de derivação no futuro sem reinterpretar os ids já emitidos |

O separador `":"` é obrigatório e os componentes não podem contê-lo — `source_event_id` que contenha `:` é rejeitado pelo `FeiraPayloadValidator` antes da derivação, o que elimina ambiguidade de concatenação (`"a:b" + "c"` vs `"a" + "b:c"`).

**Por que não `uuid_v7` derivado de hash:** UUID v7 declara, no próprio campo de versão, que seus 48 bits iniciais são um timestamp Unix em milissegundos. Preencher esses bits com saída de hash produz um identificador que se apresenta como algo que não é — quebra ordenação por tempo, engana ferramentas de inspeção e não tem especificação a que se ancorar. UUID v5 é exatamente o mecanismo padronizado para "identificador derivado de nome", e é o adotado.

Combinado com a camada 2 de idempotência (`uq_events_tenant_event`), o resultado é o comportamento exigido em F2.11: **reenvio do mesmo lote pela Feira não duplica nada**, e a tradução permanece uma função pura — mesma entrada, mesma saída.

**Fora do adapter, permanentemente:** marketplace dentro do JMF, sellers operacionais, checkout, pagamento, carrinho, estoque, frete, catálogo operacional, feed, funcionalidades sociais e administração da Feira. E **Seller Intelligence** — capacidade futura do módulo Marketplace Intelligence completo (D-14), não incluída no adapter.

### 11.2 Critério de remoção (o teste que define a fronteira)

Com `MarketplaceServiceProvider` desregistrado e o diretório `modules/Verticals/Marketplace/` ausente, **Core, Intelligence e Measurement continuam compilando e a suíte continua verde.** Este é o teste mais importante de F2.11 e a definição operacional de "fronteira correta" (`§36.1`).

---

## 12. Índices, foreign keys e particionamento

### 12.1 Regras de indexação

1. **Todo índice composto de acesso ou listagem começa por `tenant_id`.** Critério de aceite de F10.2. Exceção única e restrita em `§12.1.1`.
2. Índice de listagem inclui a coluna de ordenação: `(tenant_id, status, priority_score)` serve `GET /opportunities` ordenada por prioridade sem `filesort`.
3. Índice de janela temporal termina em coluna de tempo: `(tenant_id, <discriminador>, occurred_at)`.
4. Toda chave natural externa tem índice **único**: `(tenant_id, application_id, external_id)`.
5. Toda coluna de deduplicação de evento tem índice **único** por tenant: `(tenant_id, event_id)`.
6. Índice sobre `VARCHAR` longo usa prefixo declarado (`name_normalized(64)`).
7. Índice novo exige `EXPLAIN` anexado ao PR a partir de F10.2.

#### 12.1.1 Exceção restrita — constraint de integridade sobre PK global

A regra 1 governa **índices de acesso**: aqueles usados para descobrir, filtrar, ordenar ou paginar linhas. Para eles não há exceção — `tenant_id` primeiro, sempre, porque é o que garante isolamento e plano de consulta correto.

Existe uma categoria distinta: **constraint de integridade local de uma entidade já vinculada a um único tenant por uma PK global**. Nela, incluir `tenant_id` seria redundante — não muda isolamento, não muda plano de consulta e não impede nada que a coluna de PK já não impeça.

**Condições cumulativas para a exceção** (todas obrigatórias):

1. a primeira coluna é uma **PK global** (`AUTO_INCREMENT`, única em toda a tabela referenciada);
2. a entidade referenciada pertence a **exatamente um** tenant, garantido pelo próprio schema;
3. o índice é `UNIQUE` e existe para **proteger integridade**, não para consultar;
4. nenhum caminho de leitura usa esse índice para descobrir linhas;
5. `tenant_id` continua presente na tabela, com global scope aplicado normalmente.

**Caso permitido — o único hoje:**

```sql
UNIQUE KEY uq_rc_active (opportunity_id, is_active)   -- review_claims
```

`opportunity_id` é globalmente único e a oportunidade pertence a um só tenant; a constraint protege "um claim ativo por oportunidade" e nunca é usada para listar claims.

> **A exceção é de constraint, nunca de índice de acesso.**
> `EXCEÇÃO DE CONSTRAINT` ≠ `EXCEÇÃO DE ÍNDICE DE ACESSO`.
> Um índice que serve uma consulta — listar, filtrar, ordenar, paginar ou varrer — começa por `tenant_id`, **inclusive na mesma tabela** que hospeda uma constraint excepcionada.

**A própria `review_claims` demonstra a separação** — três índices, duas categorias:

| Índice | Categoria | `tenant_id` primeiro? |
|---|---|:--:|
| `uq_rc_active (opportunity_id, is_active)` | Constraint de integridade sobre PK global | ❌ — exceção aplicada |
| `ix_rc_tenant_user (tenant_id, user_id, status)` | Acesso — fila do curador | ✅ regra 1 |
| `ix_rc_expiring (tenant_id, is_active, expires_at)` | Acesso — varredura do `ExpireStaleClaimsJob`, despachado **por tenant** (`§30`) | ✅ regra 1 |

`uq_opp_dedupe_open (tenant_id, dedupe_hash, is_open)` também **não** usa a exceção e mantém `tenant_id` na frente: `dedupe_hash` não é PK global e só é único dentro do tenant.

**Não generalizar.** A exceção não vale para índice de consulta, de listagem, de ordenação, de varredura de manutenção por tenant, nem de FK usada em join de leitura. Toda nova constraint que a invocar precisa justificar as cinco condições no PR — e o `EXPLAIN` da regra 7 continua exigido.

### 12.2 Foreign keys — mapa de decisão

| Referência | FK física? | Motivo |
|---|:--:|---|
| `*.tenant_id → tenants.id` | ✅ | Raiz de isolamento; integridade inegociável |
| `*.application_id → applications.id` | ✅ | Idem |
| Dentro do mesmo módulo | ✅ | Sem custo de fronteira |
| `conversions.opportunity_id → opportunities.id` | ❌ | Cruza Measurement ↔ Opportunity; validada na Application |
| `impressions/clicks.opportunity_id` | ❌ | Idem, e volume alto torna a checagem cara |
| `intelligence_results.subject_id` | ❌ | Polimórfica por `subject_type` |
| `customers.profile_id → customer_profiles.id` | ❌ | Ciclo de merge/unmerge exige reescrita controlada; FK física tornaria o unmerge frágil |
| `transaction_items → transactions` | ✅ `CASCADE` | Composição estrita |

### 12.3 Particionamento — **[E]**, F10.2

| Tabela | Estratégia prevista | Gatilho |
|---|---|---|
| `event_records` | `RANGE (TO_DAYS(received_at))`, partição mensal, purga por `DROP PARTITION` | > 50 M linhas ou purga de retenção lenta |
| `impressions`, `clicks` | Idem por `occurred_at` | > 50 M linhas |
| `audit_entries` | Idem por `occurred_at`, retenção 5 anos | > 20 M linhas |

Particionar cedo é otimização sem medição; **não** entra na Foundation. O que entra agora é a decisão de que a coluna de partição (`received_at`/`occurred_at`) já existe, é `NOT NULL` e faz parte de todo índice relevante — isso é o que torna o particionamento futuro uma operação de manutenção e não uma remodelagem.

---

## 13. Diagramas de entidade

### 13.1 Core — Tenancy, Identity e Canonical Data

```mermaid
erDiagram
    TENANTS ||--o{ APPLICATIONS : possui
    TENANTS ||--o{ MEMBERSHIPS : concede
    TENANTS ||--o{ API_KEYS : emite
    USERS ||--o{ MEMBERSHIPS : participa
    APPLICATIONS ||--o{ API_KEYS : escopo
    APPLICATIONS ||--o{ EVENT_RECORDS : produz
    APPLICATIONS ||--o{ CUSTOMERS : origina
    APPLICATIONS ||--o{ PRODUCTS : origina
    APPLICATIONS ||--o{ TRANSACTIONS : origina
    CUSTOMERS ||--o{ CUSTOMER_IDENTITY_KEYS : identifica
    CUSTOMER_PROFILES ||--o{ CUSTOMER_PROFILE_LINKS : unifica
    CUSTOMERS ||--o{ CUSTOMER_PROFILE_LINKS : vinculado
    CUSTOMER_PROFILES ||--o{ MERGE_RECORDS : audita
    CUSTOMERS ||--o{ TRANSACTIONS : realiza
    TRANSACTIONS ||--o{ TRANSACTION_ITEMS : contem
    PRODUCTS ||--o{ TRANSACTION_ITEMS : referenciado
    PRODUCT_CATEGORIES ||--o{ PRODUCTS : classifica
    SESSIONS ||--o{ PRODUCT_INTERACTIONS : agrupa
    PRODUCTS ||--o{ PRODUCT_INTERACTIONS : recebe
    CUSTOMERS ||--o{ INTERACTIONS : registra
    SESSIONS ||--o{ SEARCH_QUERIES : agrupa
    EVENT_RECORDS ||--o| DEAD_LETTER_EVENTS : falha
```

### 13.2 Intelligence e Measurement

```mermaid
erDiagram
    CUSTOMER_PROFILES ||--o{ CUSTOMER_FEATURES : agrega
    CUSTOMER_PROFILES ||--o{ INTELLIGENCE_RESULTS : pontua
    RULESET_VERSIONS ||--o{ INTELLIGENCE_RESULTS : versiona
    INTELLIGENCE_RESULTS ||--o{ OPPORTUNITIES : origina
    OPPORTUNITY_TYPE_CONFIGS ||--o{ OPPORTUNITIES : configura
    DETECTION_RUNS ||--o{ OPPORTUNITIES : detecta
    OPPORTUNITIES ||--o{ OPPORTUNITY_RELATIONS : relaciona
    OPPORTUNITIES ||--o| REVIEW_CLAIMS : reserva
    OPPORTUNITIES ||--o| OPPORTUNITY_REVIEWS : decide
    OPPORTUNITY_REVIEWS ||--|| FEEDBACK_RECORDS : consolida
    OPPORTUNITIES ||--o{ IMPRESSIONS : exibida
    OPPORTUNITIES ||--o{ CLICKS : clicada
    CONVERSIONS ||--|| REVENUE_RECORDS : gera
    CONVERSIONS ||--|| ATTRIBUTION_RECORDS : atribui
    ATTRIBUTION_RECORDS ||--o| OPPORTUNITIES : credita
    OPPORTUNITIES ||--o| PREDICTION_OUTCOMES : confronta
    TRANSACTIONS ||--o| CONVERSIONS : lastreia
```
---
---

# PARTE III — CONTRATO DE API

## 14. Versionamento e convenções gerais

| Tema | Decisão |
|---|---|
| Base | **`/api/v1`** — versão na URL (`ARCHITECTURE.md §33`) |
| Health | `/health/live`, `/health/ready` — **fora** do versionamento (são contrato de orquestrador, não de produto) |
| Formato | JSON UTF-8, `snake_case` em todo campo |
| Datas | ISO-8601 UTC com milissegundo e sufixo `Z` |
| Números monetários | **String decimal** (`"129.9000"`) — nunca `float` JSON, que perde precisão em trânsito |
| Scores | Número JSON (`87.5`) — faixa conhecida e sem risco de precisão |
| Booleanos | `true`/`false` reais, nunca `0`/`1` |
| Nulo | `null` explícito; campo ausente ≠ campo nulo em `PATCH` |
| Identificador exposto | Sempre o `uuid` do recurso, no campo `id`; a PK interna **nunca** aparece |
| Compressão | `gzip` aceito e usado em resposta > 1 KB |
| Tamanho máximo de request | 2 MB (`413 payload_too_large`) |
| Lote máximo de eventos | 500 itens (`422 batch_too_large`) |

**Compatível (não gera v2):** adicionar endpoint, adicionar campo opcional na resposta, adicionar valor a enum de campo documentado como extensível, relaxar validação.
**Quebrante (gera v2):** remover/renomear campo, mudar tipo, tornar campo obrigatório, mudar semântica, endurecer validação, mudar código de erro.
Convivência mínima entre versões: **12 meses**, com headers `Deprecation` e `Sunset`. `v1` encerrada responde `410 Gone` com link de migração.

---

## 15. Autenticação

### 15.1 API Key (máquina → plataforma)

**Formato do token:**

```text
jmf_<env>_<prefix>_<secret>
     │      │        └── 40 chars base62, gerado por CSPRNG, exibido UMA vez
     │      └── 12 chars base62 — parte pública, indexada em api_keys.prefix
     └── 'live' | 'sndbx'
exemplo: jmf_live_a1b2c3d4e5f6_7Hk9…
```

**Header:** `Authorization: Bearer jmf_live_a1b2c3d4e5f6_7Hk9…`

**Algoritmo de verificação** (`ApiKeyAuthenticator`, F1.5):

1. Parse do token; formato inválido → `401 unauthenticated` (**sem detalhar qual parte falhou**).
2. Lookup em cache Redis por `prefix` (TTL 60 s); miss → `SELECT` por `prefix` (índice único).
3. Comparação do SHA-256 do segredo com `secret_hash` em **tempo constante** (`sodium_memcmp`).
4. Verificações, todas com a **mesma** resposta `401`: revogada, expirada, IP fora da allowlist, application `paused` (→ `403 application_paused` apenas em ingestão), tenant `suspended`/`archived`.
5. Monta o `TenantContext` imutável: `tenant_id`, `application_id`, `environment`, `scopes[]`, `api_key_prefix`.
6. Registra uso agregado (`last_used_at`, janela de 60 s).

**Rotação:** duas chaves ativas simultâneas por application. Revogação invalida o cache imediatamente (chave de cache deletada na mesma transação de revogação, via `afterCommit`).

### 15.2 Sanctum (humano → API)

`POST /api/v1/auth/login` devolve token pessoal. O token carrega `user_id`; o **tenant ativo** é resolvido por `memberships` e pode ser trocado por `POST /api/v1/auth/switch-tenant`. Todo poder é derivado da membership do tenant ativo (`§13`) — não existe token humano com acesso implícito a vários tenants ao mesmo tempo.

Rate limit do caminho de autenticação: **5 tentativas / 5 min por IP + e-mail** (mais agressivo que o restante, `§15`). Resposta de falha é idêntica para e-mail inexistente e senha errada — enumeração de e-mail é impossível por construção.

**MFA:** adiado para F10.3 (**TD-14**). O gatilho de pagamento da dívida é explícito: primeiro tenant externo real **ou** exposição pública da superfície administrativa.

### 15.3 Chave pública de browser — **[C]**

Prevista em `ARCHITECTURE.md §15`, **não implementada**. Nenhuma rota da Foundation aceita credencial sem segredo. Quando existir, receberá exclusivamente escopo de escrita de evento comportamental e jamais `intelligence:read`.

---

## 16. Autorização — scopes × papéis

As três checagens de `ARCHITECTURE.md §16` são **middleware encadeado**, nunca `if` em controller:

```mermaid
flowchart LR
    R[Request autenticado] --> C1{"1 · Tenant<br/>recurso pertence ao<br/>tenant do contexto?"}
    C1 -->|não| D1["404 not_found<br/>(nunca 403)"]
    C1 -->|sim| C2{"2 · Scope<br/>a credencial tem<br/>o scope exigido?"}
    C2 -->|não| D2["403 insufficient_scope"]
    C2 -->|sim| C3{"3 · Policy<br/>o papel permite<br/>esta ação neste recurso?"}
    C3 -->|não| D3["403 forbidden"]
    C3 -->|sim| OK[Executa]
```

### 16.1 Catálogo de scopes

| Scope | Concede | Tipicamente em |
|---|---|---|
| `events:write` | `POST /events`, endpoint do adapter vertical | Chave de ingestão do PDV/marketplace |
| `customers:write` | Upsert direto de cliente | Chave de sincronização de cadastro |
| `products:write` | Upsert direto de produto | Chave de catálogo |
| `transactions:write` | Upsert direto de transação | Chave de vendas |
| `intelligence:read` | Scores, segmentos, perfis, relatórios de measurement | Chave de leitura da aplicação |
| `opportunities:read` | Listar/ler oportunidades e fila de revisão | Aplicação consumidora |
| `opportunities:write` | Reportar `acted` | Aplicação consumidora |
| `measurement:write` | Impressions, clicks, conversions, revenue | SDK/backend da aplicação |
| `schemas:read` | Catálogo de eventos | Qualquer credencial autenticada |

**`webhooks:manage` não existe na Foundation** — webhooks são `CAPABILITY` (`§1.6`). Criar o scope agora sugeriria uma capacidade inexistente.

**Regra dura:** chave de ingestão **não recebe** escopo de leitura por padrão (`§14`). Se ela vazar, ninguém lê a base de inteligência com ela.

### 16.2 Matriz papel × capacidade (usuário humano)

| Capacidade | owner | admin | analyst | curator | integrator | viewer |
|---|:--:|:--:|:--:|:--:|:--:|:--:|
| Ler inteligência e oportunidades | ✅ | ✅ | ✅ | ✅ | ➖ | ✅ |
| Fila de revisão (listar, claim) | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ |
| Aprovar / rejeitar / ajustar | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ |
| Ajustar acima da alçada de valor | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Configurar tipo de oportunidade / ruleset | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Gerenciar applications e API keys | ✅ | ✅ | ❌ | ❌ | ✅¹ | ❌ |
| Gerenciar usuários e papéis | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Ler audit log | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Diagnóstico de ingestão (eventos rejeitados) | ✅ | ✅ | ➖ | ❌ | ✅ | ❌ |
| Unmerge de perfil | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Estatísticas de curadoria | ✅ | ✅ | ✅ | ➖² | ❌ | ❌ |
| Exportar / anonimizar dado pessoal (F10.4) | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

¹ `integrator` cria e revoga credencial, mas **não** altera papéis nem lê inteligência.
² `curator` vê as próprias estatísticas, não as da equipe (desempenho individual é dado sensível — F7.4).

**Curadoria exige usuário humano com membership no tenant** (D-12): `POST /opportunities/{id}/approve` autenticado por **API key** responde `403 human_actor_required`. Curadoria é ato humano por definição (`PRODUCT_VISION §14`).

### 16.3 Regras invioláveis

1. **`404` em vez de `403`** para recurso de outro tenant — não confirmamos existência de dado alheio.
2. Toda negação gera `AuditEntry` com `result: denied` e motivo.
3. Ninguém altera o próprio papel; o último `owner` não pode ser removido.
4. Não existe superusuário com bypass de tenant. Acesso de suporte usa papel dedicado e é auditado.

---

## 17. Requisição padrão e response envelope

### 17.1 Headers

| Header | Direção | Obrigatório | Semântica |
|---|---|---|---|
| `Authorization: Bearer <token>` | → | ✅ | `§15` |
| `Content-Type: application/json` | → | ✅ em escrita | Outro tipo → `415` |
| `Idempotency-Key: <≤191 chars>` | → | ✅ em **toda** escrita | `§21` |
| `X-Request-Id: <uuid|ulid>` | ↔ | opcional | Aceito ou gerado; **sempre devolvido** |
| `X-Correlation-Id` | ↔ | opcional | Quando ausente, igual ao `X-Request-Id` |
| `Accept-Language` | → | opcional | `pt-BR` (default) \| `en` — afeta apenas `message`, nunca `code` |
| `X-RateLimit-Limit` / `-Remaining` / `-Reset` | ← | sempre | `§22` |
| `Retry-After` | ← | em `429`/`503` | Segundos |
| `Deprecation` / `Sunset` | ← | quando aplicável | `§14` |

### 17.2 Envelope de sucesso

Recurso único:

```json
{
  "data": { "id": "0192f2c1-...", "...": "..." },
  "meta": { "request_id": "01J9...", "generated_at": "2026-08-17T14:03:22.481Z" }
}
```

Coleção:

```json
{
  "data": [ { "id": "0192f2c1-..." } ],
  "meta": {
    "request_id": "01J9...",
    "generated_at": "2026-08-17T14:03:22.481Z",
    "limit": 50,
    "has_more": true,
    "next_cursor": "eyJrIjoiMDE5MmYyYzEiLCJ2Ijo4Ny41fQ"
  }
}
```

**Sempre `data` na raiz**, mesmo em coleção — resposta que devolve array na raiz impede adicionar metadado depois sem quebra.

### 17.3 Envelope de erro

Forma **única e estável** em toda a API (`ARCHITECTURE.md §32.2`):

```json
{
  "error": {
    "code": "validation_failed",
    "message": "O corpo da requisição contém campos inválidos.",
    "details": [
      { "field": "events.3.payload.results_count", "code": "invalid_type",
        "message": "Esperado inteiro não negativo." }
    ],
    "request_id": "01J9..."
  }
}
```

| Campo | Regra |
|---|---|
| `code` | `snake_case`, **estável entre versões**; é o contrato que o cliente programa contra |
| `message` | Humano, traduzível; **nunca** contém dado do payload recebido nem estrutura interna |
| `details[]` | Opcional; em validação, um item por campo com caminho JSON-pointer-like |
| `request_id` | Sempre presente — é o que o suporte pede ao integrador |

**Nunca** aparecem em erro: stack trace, nome de tabela ou coluna, SQL, caminho de arquivo, valor de PII recebido.

### 17.4 Resposta de leitura de inteligência ausente (cold start — D-02)

Leitura **nunca** calcula (`ARCHITECTURE.md §19`). Quando não há resultado:

```json
{
  "data": {
    "subject": { "type": "customer_profile", "id": "0192..." },
    "available": false,
    "reason": "insufficient_data",
    "detail": "Perfil com 1 transação; mínimo de 3 para RFM confiável.",
    "retry_after_seconds": 3600
  },
  "meta": { "request_id": "01J9..." }
}
```

Status HTTP: **`200`**, não `404`. O recurso existe; o resultado ainda não. `reason ∈ {insufficient_data, not_computed_yet, expired, score_type_disabled}`. Responder um score falsamente preciso seria pior do que responder isto — é a decisão D-02 materializada no contrato.

---

## 18. Paginação, filtros e ordenação

### 18.1 Paginação por cursor

Cursor **opaco** para o cliente, `base64url` de:

```json
{ "k": "<último id interno>", "v": "<último valor da chave de ordenação>",
  "d": "<digest dos filtros>", "s": "-priority_score" }
```

| Parâmetro | Default | Máximo | Nota |
|---|---|---|---|
| `limit` | 50 | 200 | Acima → `422 invalid_limit` |
| `cursor` | — | — | Inválido ou com `d` divergente → `422 invalid_cursor` |

**Por que cursor e não offset:** `OFFSET` é instável sob escrita concorrente — a detecção de oportunidades roda enquanto o curador pagina a fila, e com offset ele veria itens repetidos ou pulados. O digest de filtro no cursor impede o erro clássico de paginar com filtro trocado no meio.

`meta.has_more` sempre presente. **Total não é devolvido por padrão** (`COUNT(*)` em tabela grande é caro); `?include_total=true` é permitido apenas em endpoints com filtro obrigatório e é limitado a 10.000 (`meta.total_is_capped: true`).

### 18.2 Filtros

Sintaxe: `filter[<campo>]=<valor>` ou `filter[<campo>][<op>]=<valor>`.
Operadores: `eq` (default), `ne`, `gt`, `gte`, `lt`, `lte`, `in` (CSV, máx. 50), `between`.

**Allowlist por endpoint** (`ARCHITECTURE.md §32.2`) — campo fora da lista → `422 unsupported_filter`, nunca ignorado em silêncio. Ignorar filtro desconhecido faz o cliente acreditar que filtrou.

| Endpoint | Filtros permitidos |
|---|---|
| `GET /opportunities` | `type`, `subtype`, `status`, `urgency`, `subject_type`, `subject_id`, `estimated_value`, `detected_at`, `valid_until` |
| `GET /review-queue` | `type`, `urgency`, `estimated_value`, `subject_id` |
| `GET /events` | `status`, `name`, `application_id`, `occurred_at`, `received_at`, `is_late` |
| `GET /segments/{segment}/customers` | `computed_at` |
| `GET /audit` | `action`, `actor_type`, `entity_type`, `entity_id`, `result`, `occurred_at` |
| `GET /measurement/summary` | `period_start`, `period_end`, `channel`, `type` |

### 18.3 Ordenação

`sort=<campo>` ou `sort=-<campo>` (prefixo `-` = descendente), múltiplos separados por vírgula, máximo 2.
Allowlist por endpoint; campo fora → `422 unsupported_sort`. **Toda ordenação tem desempate implícito por `id`** — sem ele a paginação por cursor não é estável.

| Endpoint | Ordenações permitidas | Default |
|---|---|---|
| `GET /opportunities` | `priority_score`, `detected_at`, `estimated_value`, `valid_until` | `-priority_score` |
| `GET /review-queue` | `priority_score`, `detected_at` | `-priority_score` |
| `GET /events` | `received_at`, `occurred_at` | `-received_at` |
| `GET /audit` | `occurred_at` | `-occurred_at` |

---

## 19. Erros e códigos HTTP

### 19.1 Semântica dos códigos

| HTTP | Quando | Nunca |
|---|---|---|
| `200` | Leitura; escrita idempotente repetida; duplicata de evento detectada | — |
| `201` | Recurso criado com identidade nova e endereçável | Para upsert que atualizou |
| `202` | Aceito para processamento assíncrono (ingestão, lotes) | Quando o efeito já é definitivo |
| `204` | Sem conteúdo (release de claim) | Quando há corpo útil |
| `400` | JSON malformado, header inválido | Erro de regra de negócio |
| `401` | Credencial ausente, inválida, revogada, expirada, IP negado | Para falta de permissão |
| `403` | Scope ausente, papel insuficiente, tenant suspenso, application pausada | Para recurso de outro tenant |
| `404` | Recurso inexistente **ou de outro tenant** | `403` entre tenants |
| `409` | Conflito de estado: idempotency-key com corpo diferente, claim tomado, oportunidade já decidida | Validação de campo |
| `413` | Corpo acima de 2 MB | — |
| `415` | `Content-Type` não suportado | — |
| `422` | Validação semântica, transição inválida, lote grande demais, filtro/sort não suportado | Erro de infraestrutura |
| `429` | Rate limit | Quota comercial (não existe — TD-18) |
| `500` | Falha não tratada — **sempre** com `request_id` e log correlacionado | Vazar detalhe interno |
| `503` | Dependência indisponível (`/health/ready` falhando) | — |

### 19.2 Catálogo de códigos de erro estáveis

| `code` | HTTP | Significado |
|---|:--:|---|
| `unauthenticated` | 401 | Credencial ausente/inválida/revogada/expirada/IP negado — **motivo nunca detalhado** |
| `insufficient_scope` | 403 | Credencial autenticada sem o scope exigido |
| `forbidden` | 403 | Papel insuficiente para a ação |
| `human_actor_required` | 403 | Ação exige usuário humano (curadoria) — D-12 |
| `tenant_suspended` | 403 | Ingestão bloqueada; leitura permitida |
| `tenant_archived` | 403 | Tenant arquivado |
| `application_paused` | 403 | Application não aceita ingestão |
| `not_found` | 404 | Inexistente ou de outro tenant |
| `idempotency_conflict` | 409 | Mesma `Idempotency-Key`, corpo diferente |
| `idempotency_in_progress` | 409 | Requisição idêntica em execução |
| `claim_conflict` | 409 | Item já reservado por outro curador |
| `already_reviewed` | 409 | Oportunidade já decidida |
| `resource_conflict` | 409 | Conflito genérico de estado |
| `payload_too_large` | 413 | Corpo > 2 MB |
| `unsupported_media_type` | 415 | `Content-Type` inválido |
| `validation_failed` | 422 | Um ou mais campos inválidos (com `details[]`) |
| `missing_idempotency_key` | 422 | Escrita sem o header |
| `tenant_id_not_allowed` | 422 | `tenant_id` enviado no corpo (`§10.2`) |
| `batch_too_large` | 422 | Lote acima de 500 eventos |
| `unknown_event` | 422 | Nome de evento fora do catálogo |
| `unsupported_schema_version` | 422 | Versão de schema não suportada |
| `invalid_payload` | 422 | Payload reprovado no JSON Schema (campo apontado) |
| `invalid_state_transition` | 422 | Transição fora da máquina de estados |
| `invalid_attribute_namespace` | 422 | Namespace de `attributes` não registrado |
| `missing_measurement_reference` | 422 | Nem `opportunity_id` nem `recommendation_id` |
| `cross_tenant_reference` | 422 | Referência no corpo aponta para outro tenant |
| `unsupported_filter` / `unsupported_sort` | 422 | Fora da allowlist |
| `invalid_cursor` / `invalid_limit` | 422 | Paginação |
| `last_owner_protected` | 422 | Remoção do último `owner` |
| `unknown_setting` | 422 | Chave desconhecida em `tenants.settings` |
| `capability_not_available` | 422 | Valor válido no schema, porém pertencente a capacidade **[C]** não habilitada nesta etapa — hoje: `publication_mode` `auto`/`auto_with_limits` (`§8.3.1.1`) |
| `rate_limited` | 429 | Limite excedido (`Retry-After` presente) |
| `internal_error` | 500 | Falha não tratada |
| `service_unavailable` | 503 | Dependência fora |

**Reservados, não emitidos na Foundation:** `quota_exceeded` (**TD-18**). **D-06 está resolvida** — a unidade comercial é **ACP** —, mas preço, plano e franquia não existem, e o *enforcement* comercial permanece adiado. Documentado para que o cliente já trate — mas nenhum caminho o produz hoje.

### 19.3 Mapeamento exceção de domínio → erro de API

O `Handler` global traduz exceções tipadas; nenhum controller formata erro.

| Exceção de domínio | `code` | HTTP |
|---|---|---|
| `TenantContextMissingException` | `internal_error` | 500 |
| `TenantMismatchException` | `not_found` | 404 |
| `EmptyReasonsException` | `internal_error` | 500 |
| `InvalidStateTransitionException` | `invalid_state_transition` | 422 |
| `DuplicateEventException` | — (não é erro: vira `status: duplicate` no item) | 200/202 |
| `IdempotencyConflictException` | `idempotency_conflict` | 409 |
| `ClaimConflictException` | `claim_conflict` | 409 |
| `SchemaValidationException` | `invalid_payload` | 422 |
| `CapabilityNotAvailableException` | `capability_not_available` | 422 |
| `UnknownEventException` | `unknown_event` | 422 |
| `ScopeMissingException` | `insufficient_scope` | 403 |

`EmptyReasonsException` mapear para `500` é deliberado: se um score sem `reasons` chegou à borda, a plataforma está com defeito — não é erro do cliente.

---

## 20. Validação

Três camadas, com responsabilidade distinta e sem sobreposição:

| Camada | Onde | Valida | Falha vira |
|---|---|---|---|
| **1 · Forma** | `FormRequest` (`Http/Requests`) | Presença, tipo, tamanho, formato, allowlist de campo | `422 validation_failed` com `details[]` |
| **2 · Semântica de payload** | JSON Schema (eventos) e regras de domínio | Contrato do evento; invariantes de negócio | `422 invalid_payload` / exceção tipada |
| **3 · Integridade** | Banco (unique, FK, NOT NULL) | Corrida entre processos concorrentes | Duplicata → `200 duplicate`; demais → `409`/`500` |

**Regra de projeto:** a camada 3 nunca é a *primeira* linha de defesa — mas é a única confiável sob concorrência. Por isso a idempotência de evento é garantida por **índice único** e não por `SELECT` prévio (F2.2).

**Campos desconhecidos são rejeitados** (`422 validation_failed`, `code: unknown_field`), nunca ignorados. Aceitar campo desconhecido faz o integrador acreditar que enviou dado que a plataforma descartou — classe de bug cara e silenciosa.

**Validação acontece antes de abrir transação** (`§31.1`). Transação é para consistência, não para validação.

---

## 21. Idempotência HTTP

Camada 1 das cinco de `ARCHITECTURE.md §23`.

### 21.1 Contrato

| Situação | Resposta |
|---|---|
| Escrita sem `Idempotency-Key` | `422 missing_idempotency_key` |
| Chave nova | Executa; grava `(key, request_hash, status, response)`; devolve a resposta real |
| Chave repetida, **mesmo** `request_hash` | Devolve a **resposta original** (mesmo status, mesmo corpo) + `Idempotent-Replay: true` |
| Chave repetida, **corpo diferente** | `409 idempotency_conflict` |
| Chave repetida, execução em andamento | `409 idempotency_in_progress` + `Retry-After: 2` |
| Chave expirada (> 24 h) | Tratada como nova |

`request_hash = sha256(método + rota + corpo canonicalizado)`. Canonicalização: chaves ordenadas, espaços irrelevantes removidos — para que reserialização do cliente não gere falso conflito.

**Por que `409` e não sobrescrever:** repetir a chave com conteúdo novo é erro do cliente; mascarar isso causaria **perda silenciosa de dado** — exatamente o tipo de falha que só aparece na conciliação, meses depois.

### 21.2 Concorrência

Fluxo: `INSERT ... ON DUPLICATE KEY UPDATE` na tabela `idempotency_keys` com `status = in_progress` e `locked_until = now + 30 s`. Quem ganha a inserção executa; quem perde recebe `409 idempotency_in_progress`. `locked_until` vencido libera a chave (protege contra processo morto no meio). Teste obrigatório: duas requisições concorrentes com a mesma chave → **exatamente uma execução** (F1.10).

### 21.3 As outras quatro camadas

| Camada | Mecanismo | Onde está especificado |
|---|---|---|
| 2 · Evento | `UNIQUE (tenant_id, event_id)` e `(tenant_id, idempotency_key)` | `§7.4` |
| 3 · Entidade | Upsert por `(tenant_id, application_id, external_id)` | `§7.5` |
| 4 · Job | `ShouldBeUnique` + `uniqueFor` + lock Redis | `§29.3` |
| 5 · Efeito externo | Não existe na Foundation (sem webhook) | `§1.6` |

---

## 22. Rate limit

Três dimensões simultâneas (`ARCHITECTURE.md §30.2`) — cada uma protege de um abuso diferente:

| Dimensão | Limite padrão | Protege de |
|---|---|---|
| Por **API key** | 600 req/min · 6.000 eventos/min | Cliente com bug em loop |
| Por **tenant** | 1.200 req/min agregado | Um tenant degradar os demais |
| Por **IP** | 300 req/min | Origem não autenticada / varredura |
| Caminho de **autenticação** | 5 tentativas / 5 min por (IP + e-mail) | Força bruta e enumeração |

Implementação: Redis, algoritmo de **janela deslizante** por contador segmentado, namespace `jmf:rl:` **separado do namespace de cache** (`§32.3`) — `FLUSHDB` acidental não pode derrubar controle de segurança.

Headers em toda resposta: `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset` (epoch). Em `429`: `Retry-After` em segundos + `AuditEntry` (`result: denied`).

**Rate limit técnico ≠ quota comercial.** *Rate limit* é **proteção** e está na Foundation. *Quota comercial* (eventos/mês, nº de applications) é **TD-18** e **não existe hoje** — por isso `quota_exceeded` não é emitido.

**D-06 está resolvida** (métrica comercial principal: **ACP — Active Customer Profiles**, tenant-scoped; volume de eventos processados como métrica secundária de *fair use*), **mas fechá-la não criou quota comercial**. Enquanto não houver plano, preço e monetização reais, o *enforcement* comercial permanece adiado e **nenhum limite desta seção é política comercial** — os números acima são proteção da plataforma, e continuam inalterados.

---

## 23. Mapa de rotas

### 23.1 Registro

`routes/api_v1.php` apenas **agrega** o que cada módulo publica no seu ServiceProvider. Grupo base:

```php
Route::prefix('api/v1')
    ->middleware(['request_id', 'api_auth', 'tenant_context', 'rate_limit', 'json_envelope'])
    ->group(/* rotas publicadas pelos módulos */);
```

Escritas acrescentam `idempotency`. Rotas humanas acrescentam `sanctum` no lugar de `api_auth`.

### 23.2 Rotas da Foundation

Legenda: **Idem** = exige `Idempotency-Key`. **Ator**: `M` = API key (máquina), `H` = usuário humano, `M/H` = ambos.

#### Saúde e catálogo

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| GET | `/health/live` | — | público | — | 200 | F1.1 |
| GET | `/health/ready` | — | público | — | 200/503 | F1.1 |
| GET | `/api/v1/schemas` | `schemas:read` | M/H | — | 200 | F2.3 |
| GET | `/api/v1/schemas/{name}` | `schemas:read` | M/H | — | 200 | F2.3 |

#### Identidade humana

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| POST | `/api/v1/auth/login` | — | público | — | 200 | F1.6 |
| POST | `/api/v1/auth/logout` | — | H | — | 204 | F1.6 |
| POST | `/api/v1/auth/switch-tenant` | — | H | — | 200 | F1.6 |
| GET | `/api/v1/me` | — | H | — | 200 | F1.6 |
| GET | `/api/v1/memberships` | — | H | — | 200 | F1.6 |

#### Ingestão e diagnóstico

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| POST | `/api/v1/events` | `events:write` | M | ✅ | 202 | F2.1 |
| GET | `/api/v1/events` | `events:write` \| papel `integrator` | M/H | — | 200 | F2.10 |
| GET | `/api/v1/events/{event_id}` | idem | M/H | — | 200 | F2.4 |
| POST | `/api/v1/verticals/marketplace/events` | `events:write` (application `type=marketplace`) | M | ✅ | 202 | F2.11 |

#### Entidades canônicas

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| POST | `/api/v1/customers` | `customers:write` | M | ✅ | 200/201 | F2.5 |
| GET | `/api/v1/customers/{external_id}` | `intelligence:read` | M/H | — | 200 | F2.5 |
| POST | `/api/v1/products` | `products:write` | M | ✅ | 200/201 | F2.6 |
| GET | `/api/v1/products/{external_id}` | `intelligence:read` | M/H | — | 200 | F2.6 |
| POST | `/api/v1/transactions` | `transactions:write` | M | ✅ | 200/201 | F2.7 |
| GET | `/api/v1/transactions/{external_id}` | `intelligence:read` | M/H | — | 200 | F2.7 |
| GET | `/api/v1/customer-profiles/{id}` | `intelligence:read` | M/H | — | 200 | F2.9 |
| POST | `/api/v1/customer-profiles/{id}/unmerge` | — | H (`admin`) | ✅ | 200 | F2.9 |

`POST` de entidade é **upsert**: `201` quando cria, `200` quando atualiza. O corpo de resposta é idêntico nos dois casos; o status é o que informa o que aconteceu.

#### Customer Intelligence

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| GET | `/api/v1/customers/{external_id}/intelligence` | `intelligence:read` | M/H | — | 200 | F3.6 |
| GET | `/api/v1/customer-profiles/{id}/intelligence` | `intelligence:read` | M/H | — | 200 | F3.6 |
| GET | `/api/v1/segments` | `intelligence:read` | M/H | — | 200 | F3.6 |
| GET | `/api/v1/segments/{segment}/customers` | `intelligence:read` | M/H | — | 200 | F3.6 |

#### Oportunidades e curadoria

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| GET | `/api/v1/opportunity-types` | `opportunities:read` | M/H | — | 200 | F6.2 |
| PATCH | `/api/v1/opportunity-types/{type}` | — | H (`admin`) | ✅ | 200 | F6.2 |
| GET | `/api/v1/opportunities` | `opportunities:read` | M/H | — | 200 | F6.5 |
| GET | `/api/v1/opportunities/{id}` | `opportunities:read` | M/H | — | 200 | F6.5 |
| POST | `/api/v1/opportunities/{id}/acted` | `opportunities:write` | M/H | ✅ | 200 | F6.5 |
| GET | `/api/v1/review-queue` | `opportunities:read` | **H** | — | 200 | F7.1 |
| POST | `/api/v1/review-queue/{id}/claim` | `opportunities:write` | **H** | ✅ | 200 | F7.1 |
| POST | `/api/v1/review-queue/{id}/release` | `opportunities:write` | **H** | ✅ | 204 | F7.1 |
| POST | `/api/v1/opportunities/{id}/approve` | `opportunities:write` | **H** (`curator`+) | ✅ | 200 | F7.2 |
| POST | `/api/v1/opportunities/{id}/reject` | `opportunities:write` | **H** (`curator`+) | ✅ | 200 | F7.2 |
| POST | `/api/v1/opportunities/{id}/adjust` | `opportunities:write` | **H** (`curator`+) | ✅ | 200 | F7.2 |
| GET | `/api/v1/opportunities/{id}/history` | `opportunities:read` | H (`analyst`+) | — | 200 | F7.4 |
| GET | `/api/v1/curation/stats` | `opportunities:read` | H (`analyst`+) | — | 200 | F7.4 |

#### Measurement

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| POST | `/api/v1/measurement/impressions` | `measurement:write` | M | ✅ | 202 | F8.1 |
| POST | `/api/v1/measurement/clicks` | `measurement:write` | M | ✅ | 202 | F8.1 |
| POST | `/api/v1/measurement/conversions` | `measurement:write` | M | ✅ | 202 | F8.2 |
| POST | `/api/v1/measurement/revenue` | `measurement:write` | M | ✅ | 202 | F8.2 |
| GET | `/api/v1/measurement/summary` | `intelligence:read` | M/H | — | 200 | F8.5 |
| GET | `/api/v1/measurement/prediction-accuracy` | `intelligence:read` | M/H | — | 200 | F8.5 |
| GET | `/api/v1/opportunities/{id}/outcome` | `intelligence:read` | M/H | — | 200 | F8.5 |

#### Auditoria

| Método | Rota | Scope | Ator | Idem | Sucesso | Fase |
|---|---|---|---|:--:|:--:|:--:|
| GET | `/api/v1/audit` | — | H (`owner`/`admin`) | — | 200 | F1.8 |

### 23.3 Rotas de fases posteriores — **[E]**

Especificadas em `ROADMAP.md`, fora da Foundation, aqui apenas para reserva de forma: `/api/v1/signals`, `/api/v1/watchlists*`, `/api/v1/market/*` (F4); `/api/v1/products/{id}/intelligence`, `/api/v1/products/emerging`, `/api/v1/product-matches*`, `/api/v1/customers/{id}/recommendations` (F5); `/api/v1/analytics/*`, `/api/v1/calibration/*` (F9); `/api/v1/customers/{id}/consent`, `/api/v1/customers/{id}/personal-data`, `/api/v1/privacy/requests/{protocol}`, `/api/v1/ops/metrics`, `/health/deep`, `/docs`, `/api/v1/openapi.json` (F10).

### 23.4 Operações sem HTTP na Foundation

Deliberadamente **console apenas**, com auditoria (`ROADMAP.md` F1.3–F1.6, F1.11, F2.10):

```text
jmf:tenant:create|suspend|archive        jmf:application:create|pause
jmf:user:create                          jmf:membership:create|revoke
jmf:api-key:create|rotate|revoke         jmf:events:reprocess
jmf:dead-letter:list|replay              jmf:retention:apply
```

Motivo: essas operações são raras, privilegiadas e feitas por quem opera a plataforma. Expor superfície HTTP administrativa antes de existir MFA (TD-14) seria ampliar a área de ataque sem consumidor.

---

## 24. Payloads de referência

### 24.1 `POST /api/v1/events`

Request:

```json
{
  "events": [
    {
      "event_id": "0192f2c1-6f7a-7c31-9c4e-1a2b3c4d5e6f",
      "name": "catalog.searched",
      "schema_version": 1,
      "occurred_at": "2026-08-17T14:03:22.481Z",
      "source": { "application_id": "app_feira_01", "sdk": "php/1.0.0" },
      "subject": { "type": "catalog" },
      "context": { "session_id": "s_88a4", "channel": "web", "locale": "pt-BR",
                   "ip_hash": "sha256:9f2b…", "user_agent_hash": "sha256:71cd…" },
      "payload": { "query": "camiseta vermelha", "results_count": 27 },
      "labels": { "store": "matriz" },
      "idempotency_key": "feira-search-2026-08-17-C123-4471",
      "correlation_id": "01J9K2M7T4QF3B8Z1XW6VYD0PA"
    }
  ]
}
```

> **`subject.type` de `catalog.searched` é `catalog`, e `subject.external_id` é ausente** — a busca ocorre sobre o **catálogo**, não sobre um produto específico (**D-13**, `§26.2`). É o único evento da classe A com `external_id` opcional.

Response `202`:

```json
{
  "data": {
    "accepted": 1, "rejected": 0, "duplicated": 0,
    "results": [
      { "index": 0, "event_id": "0192f2c1-6f7a-7c31-9c4e-1a2b3c4d5e6f",
        "status": "accepted", "is_late": false }
    ]
  },
  "meta": { "request_id": "01J9K2M7T4QF3B8Z1XW6VYD0PA" }
}
```

Lote parcialmente inválido — ainda `202`, com o detalhe por item (sucesso parcial é normal e explícito, `§17.2` da arquitetura):

```json
{
  "data": {
    "accepted": 1, "rejected": 1, "duplicated": 1,
    "results": [
      { "index": 0, "event_id": "0192…6f", "status": "accepted", "is_late": false },
      { "index": 1, "event_id": "0192…70", "status": "duplicate" },
      { "index": 2, "event_id": "0192…71", "status": "rejected",
        "error": { "code": "invalid_payload", "field": "payload.results_count",
                   "message": "Esperado inteiro não negativo." } }
    ]
  }
}
```

### 24.2 `GET /api/v1/customer-profiles/{id}/intelligence`

```json
{
  "data": {
    "subject": { "type": "customer_profile", "id": "0192f2c1-…" },
    "available": true,
    "scores": [
      {
        "score_type": "customer.churn_risk",
        "value": 82.0,
        "confidence": 0.740,
        "reasons": [
          { "code": "purchase_interval_exceeded", "direction": "+", "weight": 0.35,
            "label": "Intervalo desde a última compra 2,4× acima do próprio padrão",
            "evidence": { "days_since_last": 96, "customer_avg_interval_days": 40 } },
          { "code": "engagement_drop", "direction": "+", "weight": 0.28,
            "label": "Engajamento caiu 61% em 90 dias",
            "evidence": { "engagement_d90": 21.4, "engagement_prev_d90": 55.0 } },
          { "code": "recent_intent_signal", "direction": "-", "weight": -0.12,
            "label": "Demonstrou intenção de compra há 6 dias",
            "evidence": { "intent_type": "cart_added", "intent_strength": 4 } }
        ],
        "ruleset_version": "v2",
        "computed_at": "2026-08-17T03:12:00.000Z",
        "valid_until": "2026-08-18T03:12:00.000Z"
      },
      { "score_type": "customer.segment", "value": 0.0, "confidence": 0.910,
        "segment": "at_risk", "reasons": [ "…" ], "ruleset_version": "v1",
        "computed_at": "2026-08-17T03:12:00.000Z", "valid_until": null }
    ]
  },
  "meta": { "request_id": "01J9…", "cache": "hit" }
}
```

**Toda entrada de `scores` tem `reasons` não vazio.** Uma resposta sem isso é bug de plataforma, não variação aceitável.

### 24.3 `GET /api/v1/opportunities`

```json
{
  "data": [
    {
      "id": "0192f2d0-…",
      "type": "customer",
      "subtype": "intent_not_converted",
      "status": "published",
      "subject": { "type": "customer_profile", "id": "0192f2c1-…" },
      "title": "Cliente demonstrou forte intenção e não converteu",
      "summary": "Adicionou 3 itens ao carrinho em 17/08 e não concluiu a compra.",
      "urgency": "high",
      "priority_score": 87.0,
      "estimated_value": "412.5000",
      "currency": "BRL",
      "value_basis": "customer_avg_ticket",
      "recommended_action": "send_recovery_offer",
      "action_channel": "email",
      "reasons": [
        { "code": "high_intent_signal", "direction": "+", "weight": 0.40,
          "label": "Intenção de compra grau 4 registrada há 2 dias",
          "evidence": { "intent_type": "cart_added", "intent_strength": 4 } },
        { "code": "no_conversion_in_window", "direction": "+", "weight": 0.30,
          "label": "Nenhuma transação concluída na janela de 7 dias",
          "evidence": { "window_days": 7 } },
        { "code": "low_historical_value", "direction": "-", "weight": -0.10,
          "label": "Ticket médio 38% abaixo da base",
          "evidence": { "customer_avg_ticket": "412.50", "tenant_avg_ticket": "665.00" } }
      ],
      "detected_at": "2026-08-17T04:00:00.000Z",
      "valid_until": "2026-08-31T04:00:00.000Z",
      "ruleset_version": "v2"
    }
  ],
  "meta": { "request_id": "01J9…", "limit": 50, "has_more": true,
            "next_cursor": "eyJrIjoiOTkxIiwidiI6ODcuMH0" }
}
```

### 24.4 `POST /api/v1/opportunities/{id}/reject`

Request (motivo **obrigatório**, de lista controlada — F7.2):

```json
{ "reason_code": "value_overestimated",
  "reason_text": "Cliente já comprou o item em outro canal na semana passada." }
```

Response `200`: oportunidade em `rejected`, com `review` embutida. Sem `reason_code` → `422 validation_failed`. Sem claim ativo do próprio usuário → `403 forbidden`. Oportunidade já decidida → `409 already_reviewed`.

### 24.5 `POST /api/v1/measurement/conversions`

```json
{
  "conversions": [
    { "event_id": "0192f3aa-…", "type": "purchase",
      "transaction_external_id": "ORD-99881", "opportunity_id": "0192f2d0-…",
      "customer_external_id": "C-123", "channel": "app",
      "value": "398.0000", "currency": "BRL",
      "occurred_at": "2026-08-19T19:22:10.000Z" }
  ]
}
```

Response `202` com resultado por item. Reenviar o mesmo `event_id` **não** duplica receita — teste reforçado em F8.2, porque conversão duplicada distorce diretamente a métrica que dá sentido à plataforma.

### 24.6 `GET /api/v1/measurement/prediction-accuracy`

```json
{
  "data": [
    { "score_type": "opportunity.priority", "ruleset_version": "v2",
      "period": "2026-08", "sample_size": 41,
      "mean_error": "-84.2000", "mean_error_pct": -18.4,
      "bias": "overestimating", "hit_rate": 0.61,
      "bands": [ { "band": "80-100", "sample_size": 12, "hit_rate": 0.75 } ] }
  ],
  "meta": { "request_id": "01J9…", "min_sample_size": 20 }
}
```

Faixa com amostra abaixo do mínimo é devolvida com `"insufficient_sample": true` e **sem** `hit_rate` — número calculado sobre 3 casos não é métrica, é ruído.
---
---

# PARTE IV — EVENTOS

## 25. Envelope canônico e correlação

### 25.1 Campos do envelope v1

`tenant_id` **não aparece no envelope** — é derivado da credencial (`ARCHITECTURE.md §10.2`). Enviá-lo é `422 tenant_id_not_allowed`.

| Campo | Tipo | Obrigatório | Regra |
|---|---|:--:|---|
| `event_id` | string UUID (qualquer versão válida) | ✅ | Gerado pelo produtor — v7 recomendado; **v5 namespaced obrigatório em adapter** (`§6.1.1`, `§11.1.1`). Único por tenant. É a chave da camada 2 de idempotência. |
| `name` | string | ✅ | `<entidade>.<ação_no_passado>`, minúsculas. Fora do catálogo → `unknown_event`. |
| `schema_version` | integer ≥ 1 | ✅ | Versão do schema **daquele nome de evento**. |
| `occurred_at` | ISO-8601 UTC | ✅ | Instante do fato **na origem**. Futuro > 5 min → `invalid_payload`. |
| `source.application_id` | string | ✅ | Slug ou UUID da application. Divergente da credencial → `422 application_mismatch`. |
| `source.sdk` | string | ➖ | `php/1.0.0`, `adapter-feira/1.0.0`. |
| `subject.type` | string | ✅ | `customer` · `product` · `transaction` · `session` · `signal` · `catalog`. |
| `subject.external_id` | string | ✅¹ | Chave natural na origem. ¹ Opcional quando `subject.type = catalog`. |
| `context.session_id` | string | ➖ | Agrupa comportamento. |
| `context.channel` | string | ➖ | `web` · `app` · `store` · `phone` · `other`. |
| `context.locale` | BCP-47 | ➖ | — |
| `context.ip_hash` | `sha256:<hex>` | ➖ | **Já chega hashado.** IP em claro → `422 invalid_payload`. |
| `context.user_agent_hash` | `sha256:<hex>` | ➖ | Idem. |
| `payload` | object | ✅ | Validado pelo JSON Schema de `name` + `schema_version`. |
| `labels` | object (≤ 20 chaves, valores escalares) | ➖ | **Metadado livre do produtor.** Não altera semântica nem entra em regra de negócio. |
| `idempotency_key` | string ≤ 191 | ➖ | Chave alternativa de deduplicação, quando o produtor não controla `event_id`. |
| `correlation_id` | string 26–36 | ➖ | Herda o do request quando ausente. |
| `causation_id` | string 26–36 | ➖ | `event_id` do evento que causou este. |

### 25.2 Mapa de terminologia

O prompt de design e a arquitetura usam nomes diferentes para os mesmos conceitos. O **nome de fio (wire) é sempre o da coluna esquerda** — os demais são sinônimos de prosa e não existem no JSON.

| Nome no fio (normativo) | Sinônimos aceitos em documentação | Onde é persistido |
|---|---|---|
| `schema_version` | *event version*, versão do evento | `event_records.schema_version` |
| `labels` | *metadata*, metadados do evento | `event_records.envelope->'$.labels'` |
| `occurred_at` | — | `event_records.occurred_at` |
| — (gerado pela plataforma) | `received_at` | `event_records.received_at` |
| `correlation_id` | *request id* de origem | `event_records.correlation_id` |
| `causation_id` | evento causador | `event_records.causation_id` |

Campo desconhecido no envelope → `422 validation_failed`. Aceitar campo extra silenciosamente faz o produtor acreditar que enviou dado que a plataforma jogou fora.

### 25.3 Correlação ponta a ponta

```text
X-Request-Id (borda)  ──▶  correlation_id do EventRecord
                      ──▶  correlation_id do ProcessEventJob
                      ──▶  correlation_id do RecomputeCustomerScoresJob
                      ──▶  correlation_id da Opportunity detectada
                      ──▶  correlation_id da AuditEntry da decisão humana
                      ──▶  correlation_id do PredictionOutcome
```

`causation_id` é a **aresta**: o `RecomputeCustomerScoresJob` disparado por um evento carrega `causation_id = event_id`. A `Opportunity` carrega em `evidence.caused_by` o `score` que a originou.

Um único `correlation_id` reconstrói toda a cadeia, do evento da Feira até o outcome — critério de aceite explícito do `Smoke/FoundationCycleTest` (F8.5).

---

## 26. Catálogo de eventos e schemas de payload

### 26.1 Classes

| Classe | Origem | Namespace | Registrado por |
|---|---|---|---|
| **A — Canônico** | Aplicações externas (via tradutor vertical) | sem prefixo | Core |
| **B — Intelligence** | **Somente a plataforma** | sem prefixo | O domínio dono |
| **C — Measurement** | Aplicações + plataforma | sem prefixo | Measurement |
| **D — Vertical** | Somente o vertical dono | `x.<vertical>.` | O módulo vertical |

**Teste de catálogo fechado (F2.3):** o registry do Core contém **exatamente** os 22 eventos da classe A abaixo. Qualquer nome fora dessa lista, ou com prefixo `x.`, registrado no Core **falha o build**. É o teste que impede a regressão corrigida na v1.1 da arquitetura.

### 26.2 Classe A — catálogo canônico do Core (22 eventos)

| Grupo | Evento | `subject.type` | Payload obrigatório |
|---|---|---|---|
| **Customer** (7) | `customer.created` | customer | `external_id`, `type` |
| | `customer.updated` | customer | `external_id` + ao menos um campo |
| | `customer.identified` | customer | `external_id`, `identity_keys[]` |
| | `customer.stage_changed` | customer | `external_id`, `from_stage`, `to_stage` |
| | `customer.interaction_recorded` | customer | `external_id`, `interaction_external_id`, `channel`, `direction`, `occurred_at` |
| | `customer.merged` | customer | `primary_external_id`, `merged_external_id`, `rule` |
| | `customer.deleted` | customer | `external_id` |
| **Product** (6) | `product.created` | product | `external_id`, `type`, `name` |
| | `product.updated` | product | `external_id` + ao menos um campo |
| | `product.archived` | product | `external_id` |
| | `product.viewed` | product | `product_external_id` |
| | `product.intent_signaled` | product | `product_external_id`, `intent_type`, `intent_strength` |
| | `product.intent_withdrawn` | product | `product_external_id`, `intent_type` |
| **Catalog** (1) | **`catalog.searched`** | catalog | `query`, `results_count` |
| **Transaction** (5) | `transaction.created` | transaction | `external_id`, `kind`, `status`, `currency`, `occurred_at` |
| | `transaction.updated` | transaction | `external_id` + campo alterado |
| | `transaction.completed` | transaction | `external_id`, valores, `currency` |
| | `transaction.cancelled` | transaction | `external_id`, `cancellation_reason` |
| | `transaction.refunded` | transaction | `external_id`, `refunded_amount` |
| **Session** (2) | `session.started` | session | `session_external_id`, `started_at` |
| | `session.ended` | session | `session_external_id`, `ended_at` |
| **Signal** (1) | `signal.captured` | signal | `source`, `signal_key`, `signal_type`, `value`, `captured_at` |

**Total: 22 schemas de evento + 1 de envelope** — exatamente o critério de aceite de F0.3.

> **D-13 aplicada.** O evento de busca é **`catalog.searched`**, não `product.searched`: a busca ocorre sobre o **catálogo** e não necessariamente sobre um produto específico. Com isso o grupo `product.*` tem **6** eventos e o grupo `catalog.*` tem **1** — o total permanece 22. A sequência do funil fica semanticamente limpa: `catalog.searched → product.viewed → product.intent_signaled → transaction.completed`.

### 26.3 Schemas de payload — eventos centrais

Forma normativa; os arquivos vivem em `docs/events/v1/<name>.schema.json` (F0.3).

#### `catalog.searched` — v1

```jsonc
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "https://jmf.local/events/v1/catalog.searched.json",
  "type": "object",
  "additionalProperties": false,
  "required": ["query", "results_count"],
  "properties": {
    "query":          { "type": "string", "minLength": 1, "maxLength": 512,
                        "x-jmf-pii": true },        // selado antes da persistência — §7.4.1
    "results_count":  { "type": "integer", "minimum": 0 },
    "category_external_id": { "type": ["string", "null"], "maxLength": 191 },
    "filters_applied": { "type": "array", "items": { "type": "string" }, "maxItems": 20 }
  }
}
```

Exemplo válido: `{ "query": "camiseta vermelha", "results_count": 27 }`
Exemplos inválidos (viram caso de teste, F0.3): `results_count: -1` → `invalid_payload`; `query: ""` → `invalid_payload`; campo `product_external_id` → `invalid_payload` (a busca **não** tem produto como sujeito; `additionalProperties: false`).

> **Campo desconhecido — qual código sai.** Dentro do **payload**, qualquer falha de validação contra o JSON Schema do evento é **`invalid_payload`**, com o campo apontado (`§27.2`) — inclusive campo desconhecido. O código **`unknown_field`** existe apenas como `details[].code` de **`422 validation_failed`** no **envelope** (`§21`, `§25.2`). As duas camadas não se confundem.

#### `product.intent_signaled` — v1

```jsonc
{
  "type": "object",
  "additionalProperties": false,
  "required": ["product_external_id", "intent_type", "intent_strength"],
  "properties": {
    "product_external_id": { "type": "string", "maxLength": 191 },
    "intent_type":   { "enum": ["saved","cart_added","checkout_started",
                                "quote_requested","contact_requested"] },
    "intent_strength": { "type": "integer", "minimum": 1, "maximum": 5 },
    "quantity":      { "type": ["number","null"], "minimum": 0 },
    "unit_amount":   { "type": ["string","null"], "pattern": "^-?\\d+(\\.\\d{1,4})?$" },
    "currency":      { "type": ["string","null"], "pattern": "^[A-Z]{3}$" }
  }
}
```

É a **única abstração nova** da arquitetura v1.1 (D-09) e existe para que Product Intelligence meça o funil sem depender de vertical. Valores monetários viajam como **string decimal** (`§14`).

#### `transaction.completed` — v1

```jsonc
{
  "type": "object",
  "additionalProperties": false,
  "required": ["external_id", "kind", "currency", "occurred_at", "net_amount"],
  "properties": {
    "external_id":  { "type": "string", "maxLength": 191 },
    "kind":         { "enum": ["sale","service","subscription","contract","offer"] },
    "customer_external_id": { "type": ["string","null"], "maxLength": 191 },
    "session_external_id":  { "type": ["string","null"], "maxLength": 191 },
    "occurred_at":  { "type": "string", "format": "date-time" },
    "gross_amount": { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" },
    "discount_amount": { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" },
    "net_amount":   { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" },
    "currency":     { "type": "string", "pattern": "^[A-Z]{3}$" },
    "items": {
      "type": "array", "maxItems": 500,
      "items": {
        "type": "object", "additionalProperties": false,
        "required": ["product_external_id", "quantity", "net_amount"],
        "properties": {
          "product_external_id": { "type": "string", "maxLength": 191 },
          "quantity":    { "type": "number", "exclusiveMinimum": 0 },
          "unit_amount": { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" },
          "discount_amount": { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" },
          "net_amount":  { "type": "string", "pattern": "^\\d+(\\.\\d{1,4})?$" }
        }
      }
    }
  }
}
```

#### `customer.created` — v1

```jsonc
{
  "type": "object",
  "additionalProperties": false,
  "required": ["external_id", "type"],
  "properties": {
    "external_id":     { "type": "string", "maxLength": 191 },
    "type":            { "enum": ["person","company"] },
    "lifecycle_stage": { "enum": ["unknown","prospect","qualified","active",
                                  "recurring","dormant","lost"] },
    "name":     { "type": ["string","null"], "maxLength": 191, "x-jmf-pii": true },
    "email":    { "type": ["string","null"], "format": "email", "x-jmf-pii": true },
    "phone":    { "type": ["string","null"], "pattern": "^\\+[1-9]\\d{7,14}$", "x-jmf-pii": true },
    "document": { "type": ["string","null"], "maxLength": 32, "x-jmf-pii": true },
    "country":  { "type": ["string","null"], "pattern": "^[A-Z]{2}$" },
    "region":   { "type": ["string","null"], "maxLength": 64 },
    "attributes": { "type": "object" }
  }
}
```

PII entra aqui e **nunca sai** por API de leitura, nunca aparece em log, é cifrada em repouso e indexada apenas por hash (`§35.3`). `attributes` é validado contra o namespace de módulo registrado (`§6.5`).

### 26.4 Classe B — eventos de Intelligence (emitidos pela plataforma)

| Evento | Emitido por | Fase | Consumidores |
|---|---|---|---|
| `score.updated` | `PersistIntelligenceResultAction` | F3.1 | Invalidação de cache, detectores de oportunidade |
| `segment.assigned` | `AssignCustomerSegmentAction` | F3.3 | Leitura, detectores |
| `opportunity.detected` | Detector | F6.1 | Scoring, métricas |
| `opportunity.published` | Máquina de estados | F6.1 | Aplicação consumidora, measurement |
| `opportunity.reviewed` | Decisão humana | F7.2 | Feedback, calibração |
| `opportunity.acted` | **Aplicação consumidora** (único de entrada) | F6.5 | Measurement |
| `opportunity.expired` | `ExpireOpportunitiesJob` | F6.6 | Métricas |
| `opportunity.outcome_recorded` | `RecordPredictionOutcomeAction` | F8.4 | Analytics |

Não são ingeridos de fora — exceto `opportunity.acted`, que é justamente a aplicação reportando que agiu.

### 26.5 Classe C — eventos de Measurement

| Evento | Payload obrigatório | Fase |
|---|---|---|
| `impression.recorded` | `channel`, `occurred_at`, e **um** entre `opportunity_id`/`recommendation_id` | F8.1 |
| `click.recorded` | idem | F8.1 |
| `conversion.recorded` | `type`, `value`, `currency`, `occurred_at`, `channel` | F8.2 |
| `revenue.recorded` | `conversion_event_id`, `gross`, `net`, `commission`, `currency` | F8.2 |

**`click.recorded` com `channel: affiliate` substitui `affiliate.clicked`.** A palavra "afiliado" é um valor de dado, não um conceito de plataforma — verificado por teste em F8.1.

### 26.6 Classe D — eventos verticais

Namespace obrigatório `x.<vertical>.<entidade>.<ação>`. Regras (`§18.6`):

1. Gravado no **próprio módulo** (`mkt_vertical_events`), nunca em `event_records` do Core.
2. **Não altera estado canônico.** Quando há equivalência, o tradutor emite **também** o evento canônico.
3. O módulo dono publica o schema; o Core nunca registra evento `x.`.
4. Aparecer em vários módulos **não** promove ao canônico — a promoção segue os cinco critérios de `§36.3`.

Previstos para o piloto: `x.marketplace.cart.updated`, `x.marketplace.seller.followed`, `x.marketplace.product.shared`.

---

## 27. Registry, versionamento e evolução de schema

### 27.1 `EventSchemaRegistry`

Carrega os arquivos de `docs/events/v1/` na inicialização e os mantém em cache de processo. Não há tabela de schemas — **o contrato é arquivo versionado no repositório**, não linha de banco: ele precisa ser revisável em pull request e idêntico entre ambientes.

```php
interface EventSchemaRegistryInterface
{
    public function has(string $name, int $schemaVersion): bool;
    public function supportedVersions(string $name): array;      // [1, 2]
    public function isCanonical(string $name): bool;             // classe A
    public function ownerModule(string $name): string;           // 'core' | 'marketplace'
    public function validate(string $name, int $schemaVersion, array $payload): ValidationResult;
    public function catalog(?TenantId $tenant = null): array;    // filtra x.* por §8.3.1

    // classificação de PII — §7.4.1
    public function containsPii(string $name, int $schemaVersion): bool;
    /** @return string[] ponteiros JSON dos campos marcados com x-jmf-pii, ex.: ['/query'] */
    public function piiPointers(string $name, int $schemaVersion): array;
}
```

### 27.2 Fluxo de validação

```mermaid
flowchart LR
    A[Evento chega] --> B{name no catálogo?}
    B -->|não| R1["422 unknown_event"]
    B -->|sim| C{schema_version suportada?}
    C -->|não| R2["422 unsupported_schema_version"]
    C -->|sim| D[Valida payload contra JSON Schema]
    D -->|falha| R3["422 invalid_payload<br/>+ campo apontado"]
    D -->|ok| E[Aceita]
```

**A mensagem de erro aponta o campo, nunca ecoa o valor recebido** — o valor pode ser PII (`§35.5`).

### 27.3 Evolução

| Mudança | Efeito |
|---|---|
| Novo campo **opcional** | Mesma `schema_version` |
| Renomear, remover, mudar tipo, tornar obrigatório | **Nova** `schema_version` |
| Convivência | As duas versões aceitas simultaneamente por **≥ 6 meses** |
| Publicação | `GET /api/v1/schemas` sempre reflete o disco; teste garante a equivalência |

`GET /api/v1/schemas` devolve, por evento: `name`, `class`, `owner_module`, `versions[]`, `deprecated_versions[]`, `sunset_at`, `schema_url` e **`pii_fields[]`** — os ponteiros marcados com `x-jmf-pii` (`§7.4.1`). O integrador precisa saber, pelo contrato, o que a plataforma trata como dado pessoal e sela em repouso.

---

## 28. Ingestão

### 28.1 Regras operacionais

| Aspecto | Decisão |
|---|---|
| Modo | **Assíncrono por padrão** — `202` na aceitação; trabalho pesado no worker |
| Lote | Até **500** eventos por requisição; resposta **por item** |
| Validação | Duas fases: envelope (síncrona, rejeita na borda) + payload semântico (worker) |
| Armazenamento bruto | `event_records.payload` + `payload_sealed` preservam o original byte a byte, **com os campos `x-jmf-pii` selados** (`§7.4.1`) |
| PII | Selada na ingestão, **antes** do primeiro `INSERT`; nunca em claro no banco, em log, em `rejection_detail` ou em dead letter |
| Ordem | **Sem garantia de ordem global.** `occurred_at` decide semântica |
| Evento atrasado | Aceito até `late_event_window_days` (padrão 30); além disso, aceito e marcado `is_late = 1`, excluído de métrica em tempo real |
| Duplicata | `200` no item com `status: duplicate` — não invalida o lote |
| Tenant `suspended` / application `paused` | `403`, sem gravar |
| Falha de schema | `422` com campo apontado — nunca aceitar lixo em silêncio |
| Retenção do bruto | `tenants.event_retention_days` (padrão 180 — D-03) |

### 28.2 Orçamento de latência

| Operação | Meta |
|---|---|
| Aceitação de lote de 100 eventos (p95) | ≤ **300 ms** |
| Leitura de inteligência (p95, cache quente) | ≤ **200 ms** |
| Evento aceito → efeito canônico visível (p95) | ≤ 30 s |
| Evento aceito → score recomputado (p95) | ≤ 5 min (debounce de 60 s + fila) |

Metas de `ARCHITECTURE.md §19` e F0.4; verificadas em F10.2 sob carga.
---
---

# PARTE V — PROCESSAMENTO E PLATAFORMA

## 29. Filas, jobs, retry, failed jobs e dead letter

### 29.1 Filas

Backend **Redis** (`blpop`, sem polling). A Foundation opera com **duas** filas (D-15); as seis de `ARCHITECTURE.md §21` são `CAPABILITY`. O que **não** varia é o contrato do job — por isso separar depois é configuração, não refatoração.

| Fila | Foundation | Conteúdo | Timeout | Tentativas | Workers (dev) |
|---|:--:|---|---|:--:|:--:|
| `ingestion` | ✅ | Processamento de evento, entidades canônicas, identidade, tradução vertical | 60 s | 5 | 2 |
| `default` | ✅ | Features, scores, detecção, oportunidades, measurement, manutenção | 300 s | 3 | 2 |
| `critical` | [C] | Segurança e revogação | 30 s | 5 | — |
| `intelligence` | [C] | Recebe hoje o tráfego de `default` | 300 s | 3 | — |
| `measurement` | [C] | Idem | 60 s | 5 | — |
| `integrations` | [C] | Webhooks e conectores (não existem) | 60 s | 8 | — |
| `maintenance` | [C] | Retenção, agregação noturna | 900 s | 2 | — |

**Mapa de migração declarado:** cada job já declara a fila-alvo em constante (`QueueName::INTELLIGENCE`), resolvida hoje para `default` por configuração. Ligar as seis filas é alterar o mapa em `config/core.php` e o comando do container `queue` — nenhuma classe muda.

### 29.2 Contrato de job

Todo job estende `BaseTenantJob` e **declara explicitamente** (job sem declaração falha no teste de arquitetura, F1.11):

```php
abstract class BaseTenantJob implements ShouldQueue, ShouldBeUnique
{
    public int $tries;          // obrigatório
    public int $timeout;        // obrigatório
    public array $backoff;      // obrigatório — [10, 30, 120, 600, 1800] ± jitter 20%
    public int $uniqueFor;      // obrigatório

    public function __construct(public readonly int $tenantId, /* apenas identificadores */) {}

    abstract public function uniqueId(): string;
    abstract protected function handleWithTenant(): void;   // TenantContext já restabelecido
}
```

Regras (`ARCHITECTURE.md §22.1`):

1. **Idempotente** — rodar duas vezes produz o mesmo estado.
2. **Pequeno e específico** — lote grande vira orquestrador + jobs filhos, com chunk retomável.
3. **Carrega identificadores, não objetos** — `tenant_id` + `customer_profile_id`, nunca a entidade. Evita payload gigante e estado obsoleto.
4. **Restabelece o `TenantContext`** no início; **job sem tenant falha imediatamente**, sem adivinhar.
5. Declara `$tries`, `$backoff`, `$timeout`, `$uniqueFor`.
6. Registra início/fim/erro com `correlation_id`.
7. **Não abre transação que envolva rede externa.**
8. **Payload de job não contém PII nem segredo** — apenas identificadores.

### 29.3 Catálogo de jobs da Foundation

| Job | Fila | `uniqueId` | `tries` | Disparo |
|---|---|---|:--:|---|
| `ProcessEventJob` | `ingestion` | `event:{tenant}:{event_id}` | 5 | Por evento aceito, `afterCommit` |
| `HandleCustomerEventJob` | `ingestion` | `cust:{tenant}:{event_id}` | 5 | Roteamento de `ProcessEventJob` |
| `HandleProductEventJob` | `ingestion` | `prod:{tenant}:{event_id}` | 5 | Idem |
| `HandleTransactionEventJob` | `ingestion` | `tx:{tenant}:{event_id}` | 5 | Idem |
| `HandleBehavioralEventJob` | `ingestion` | `beh:{tenant}:{event_id}` | 5 | Idem |
| `TranslateFeiraEventJob` | `ingestion` | `feira:{tenant}:{source_event_id}` | 5 | Adapter (F2.11) |
| `ResolveIdentityJob` | `ingestion` | `idres:{tenant}:{customer_id}` | 3 | Upsert de cliente |
| `BuildCustomerFeaturesJob` | `default` | `feat:{tenant}:{profile_id}` | 3 | Debounce 60 s |
| `RecomputeCustomerScoresJob` | `default` | `score:{tenant}:{profile_id}` | 3 | Debounce 60 s |
| `DetectOpportunitiesJob` | `default` | `detect:{tenant}:{detector}` | 3 | Scheduler + `score.updated` |
| `ScoreOpportunitiesJob` | `default` | `oppscore:{tenant}:{opportunity_id}` | 3 | `opportunity.detected` |
| `HandleMeasurementEventJob` | `ingestion` | `meas:{tenant}:{event_id}` | 5 | Ingestão de measurement |
| `HandleConversionJob` | `default` | `conv:{tenant}:{conversion_id}` | 5 | `conversion.recorded` |
| `AttributeConversionJob` | `default` | `attr:{tenant}:{conversion_id}` | 5 | `afterCommit` da conversão |
| `ReconcileCustomerFeaturesJob` | `default` | `recon:{tenant}:{window}` | 2 | Scheduler noturno |
| `ExpireOpportunitiesJob` | `default` | `expire:{tenant}` | 2 | Scheduler |
| `ArchiveOpportunitiesJob` | `default` | `archive:{tenant}` | 2 | Scheduler |
| `ExpireStaleClaimsJob` | `default` | `claims:{tenant}` | 2 | Scheduler — **housekeeping preventivo**: preenche `released_at` **e** `status='expired'`. A liberação de um item vencido **não depende dele** — o `ClaimManager` corrige em linha (`§8.3.3`) |
| `ClosePredictionsJob` | `default` | `closepred:{tenant}` | 2 | Scheduler |
| `ReprocessEventsJob` | `ingestion` | `reproc:{tenant}:{batch_uuid}` | 2 | Console |
| `ApplyRetentionPolicyJob` | `default` | `retention:{tenant}` | 2 | Scheduler diário |
| `PurgeExpiredIdempotencyKeysJob` | `default` | `idempurge` | 2 | Scheduler horário |

**Debounce e coalescência (F3.7):** 50 eventos do mesmo perfil em 10 s produzem **uma** recomputação. Mecanismo: `ShouldBeUnique` com `uniqueFor = 60` sobre a chave `score:{tenant}:{profile_id}` + `delay(60s)`. É a diferença entre uma plataforma que escala e uma que se auto-DDoSa.

### 29.4 Retry

| Parâmetro | Valor |
|---|---|
| Backoff | Exponencial: 10 s · 30 s · 120 s · 600 s · 1800 s |
| Jitter | ±20% — evita thundering herd após incidente |
| Classificação | **Transitório** (timeout, deadlock, lock, 429, 5xx de dependência) → retry. **Permanente** (validação, 401/403, schema inválido, estado inválido) → dead letter **imediata** |
| Desconhecido | Tratado como transitório |
| Esgotado | `dead_letter_jobs` + alerta |
| Circuit breaker | [C] — não há conector externo na Foundation |

`JobFailureClassifier` é uma classe de `Domain` pura: recebe a exceção, devolve `FailureClass`. Testável sem infraestrutura.

### 29.5 Dead letter e replay

Três destinos, com papéis distintos:

| Tabela | Contém | Origem |
|---|---|---|
| `failed_jobs` | Mecanismo padrão do Laravel | Framework |
| `dead_letter_jobs` | Falha de job **inspecionável pela operação** | `JobFailureClassifier` |
| `dead_letter_events` | Evento que não pôde ser processado, com payload | `ProcessEventJob` |

Replay na Foundation (**simples**, por ID ou tipo — filtros combinados são TD-19):

```text
jmf:dead-letter:list  --tenant=<slug> [--class=ProcessEventJob] [--since=7d]
jmf:dead-letter:replay --id=<uuid> | --class=<job> --limit=<n>
jmf:events:reprocess  --tenant=<slug> [--name=catalog.searched] [--from=..] [--to=..]
```

**Replay respeita idempotência** — reprocessar 1.000 eventos não altera a contagem de entidades canônicas (critério de aceite de F2.10). Toda execução é auditada.

**Falha silenciosa nunca é aceitável.** O que foi adiado (TD-19) é a *ergonomia* de operar em massa; a *visibilidade* do problema é Foundation.

---

## 30. Scheduler

Container dedicado (`php artisan schedule:work`), mesma imagem. Toda tarefa usa `withoutOverlapping()` e `onOneServer()`.

| Tarefa | Frequência | Fila | Fase |
|---|---|---|:--:|
| `ReconcileCustomerFeaturesJob` | diária 03:00 UTC | `default` | F3.2 |
| `ReconcileIntelligenceJob` | diária 03:30 UTC | `default` | F3.7 |
| `EvaluateLifecycleStagesJob` | diária 04:00 UTC | `default` | F3.4 |
| `DetectOpportunitiesJob` | a cada 30 min | `default` | F6.3 |
| `ExpireOpportunitiesJob` | horária | `default` | F6.6 |
| `ArchiveOpportunitiesJob` | diária 05:00 UTC | `default` | F6.6 |
| `ExpireStaleClaimsJob` *(housekeeping — `§8.3.3`)* | a cada 5 min | `default` | F7.1 |
| `ClosePredictionsJob` | horária | `default` | F8.4 |
| `ApplyRetentionPolicyJob` | diária 02:00 UTC | `default` | F2.10 |
| `PurgeExpiredIdempotencyKeysJob` | horária | `default` | F1.10 |
| Heartbeat do scheduler em Redis | a cada 1 min | — | F1.1 |

**Iteração por tenant é explícita:** tarefas agendadas percorrem tenants ativos e despacham **um job por tenant**, cada um com seu `TenantContext`. Nenhuma tarefa agendada opera "global" sobre tabela multi-tenant — é assim que um tenant grande não bloqueia os demais e que a falha de um não derruba o ciclo dos outros.

---

## 31. Transações, commit e rollback

### 31.1 Fronteira

| Regra | Detalhe |
|---|---|
| Onde abre | **Application layer (Action)** — nunca em model, controller, job genérico ou repositório |
| Escopo | O menor possível: uma decisão de negócio, não um lote inteiro |
| Proibido dentro | Chamada HTTP, e-mail, `dispatch` direto (usar `afterCommit`), `sleep`, leitura remota |
| Isolamento | **`READ COMMITTED`** — evita gap locks desnecessários do `REPEATABLE READ` sob ingestão concorrente |
| Deadlock | Ordem consistente de acesso + retry específico de deadlock (até 3×) no nível da Action |
| Lote | Chunk fixo (500 eventos / 1.000 linhas), **uma transação por chunk**; falha de um chunk não desfaz os anteriores e isso é declarado no contrato do job |
| Lock | Pessimista apenas em contador crítico; preferir `INSERT … ON DUPLICATE KEY UPDATE` |

### 31.2 Sequência normativa

```mermaid
flowchart TB
    S[Início da Action] --> V{Validação de invariantes<br/>ANTES da transação}
    V -->|falha| E1["422 — nada foi tocado"]
    V -->|ok| T[BEGIN]
    T --> W1[Escritas do caso de uso]
    W1 --> AU1[Audit entry transacional<br/>quando a ação é crítica]
    AU1 --> C{Tudo ok?}
    C -->|sim| CM[COMMIT]
    C -->|não| RB[ROLLBACK]
    CM --> AF["afterCommit:<br/>dispatch de jobs · invalidação de cache · eventos"]
    RB --> LG["Log com correlation_id<br/>+ exceção tipada ao chamador"]
```

**Nenhum efeito colateral visível antes do commit.** Nada de cache aquecido, job despachado ou notificação otimista.

### 31.3 Transações normativas por caso de uso

| Caso de uso | Dentro da transação | Fora (após commit) |
|---|---|---|
| Ingestão de lote | `INSERT event_records` do chunk | `ProcessEventJob` por evento |
| Upsert de cliente | `customers` + `customer_identity_keys` | `ResolveIdentityJob`, `CustomerUpserted` |
| Processamento de evento | Efeito canônico **+** `event_records.status = processed` | Recomputação com debounce |
| Transação canônica | `transactions` + `transaction_items` + agregado do cliente | `TransactionCompleted` |
| Merge de identidade | perfil + links + `merge_records` + audit | `CustomersMerged` |
| Persistência de scores | **todos** os scores do perfil | `score.updated` (só se `inputs_digest` mudou) |
| Decisão humana | `opportunity_reviews` + transição + `AuditEntry` + `feedback_records` | `opportunity.reviewed` |
| Conversão | `conversions` + `revenue_records` | `AttributeConversionJob` |
| Atribuição | `attribution_records` + oportunidade → `measured` | `ConversionAttributed` |
| Outcome | `prediction_outcomes` + transição da oportunidade | `opportunity.outcome_recorded` |

**"Efeito canônico + marcação de processado na mesma transação"** (F2.4) elimina o estado "aplicou o efeito mas não marcou", que no retry viraria duplicação.
**"Decisão + audit + feedback atômicos"** (F7.2) elimina decisão registrada sem efeito — e vice-versa.

### 31.4 Outbox

`dispatch()->afterCommit()` é o padrão obrigatório. **A tabela `outbox` não é criada na Foundation** (D-16): não há efeito externo (webhook) que a justifique. Ela entra junto com o primeiro efeito externo real. Registrar isso aqui evita que alguém a construa "por completude".

---

## 32. Cache

### 32.1 Camadas

| Camada | Conteúdo | TTL | Invalidação |
|---|---|---|---|
| **L1 — request** | Tenant, application, permissões resolvidas | Duração da request | Automática |
| **L2 — Redis quente** | Credencial validada, settings do tenant | 60–300 s | Evento de mudança (revogação, update de settings) |
| **L3 — Redis de resultado** | Scores, segmentos, oportunidades ativas, sumário de measurement | 5–60 min | `score.updated` · nova `ruleset_version` |
| **L4 — materializado** | `customer_features`, agregados, snapshots | Persistente | Recomputação agendada |

### 32.2 Convenção de chave

```text
jmf:v{schema}:t{tenant_id}:{dominio}:{recurso}:{id}[:r{ruleset_version}]

jmf:v1:t42:auth:apikey:a1b2c3d4e5f6
jmf:v1:t42:customer:intelligence:991:rv2
jmf:v1:t42:opportunity:list:5f3c9a          # hash dos filtros
```

Tenant no prefixo **por segurança** (colisão entre tenants é impossível por construção) e `ruleset_version` na chave **por correção** (mudar regra invalida sem varredura). `v{schema}` permite invalidação global em mudança de formato: incrementa-se o número e todo o cache antigo se torna inalcançável.

### 32.3 Regras

1. **Cache é otimização, não fonte de verdade.** O sistema funciona, mais devagar, com Redis vazio — teste de integração obrigatório.
2. **Nunca cachear PII bruta.** Só resultado derivado.
3. Stampede: lock de recomputação + servir valor levemente obsoleto enquanto recalcula.
4. Rate limit e locks usam **namespace separado** (`jmf:rl:`, `jmf:lock:`) e, em produção, **banco Redis distinto** do cache — `FLUSHDB` acidental não pode derrubar controle de segurança.
5. Invalidação em massa por tenant é operação prevista e limitada: varredura por prefixo com `SCAN`, nunca `KEYS`.

---

## 33. Observabilidade e logging

### 33.1 Log estruturado

**JSON, um evento por linha, para `stdout`.** O container não gerencia arquivo de log.

```json
{ "timestamp": "2026-08-17T14:03:22.481Z", "level": "info",
  "message": "event.accepted", "correlation_id": "01J9K2M7T4QF3B8Z1XW6VYD0PA",
  "request_id": "01J9K2M7T4QF3B8Z1XW6VYD0PA", "tenant_id": 42, "application_id": 7,
  "actor": "api_key:a1b2c3d4e5f6", "component": "core.ingestion",
  "duration_ms": 84, "context": { "batch_size": 100, "accepted": 98, "duplicated": 2 } }
```

Campos fixos obrigatórios: `timestamp`, `level`, `message`, `correlation_id`, `tenant_id`, `component`. `message` é um **código estável** (`event.accepted`, `job.failed`), não uma frase — é o que permite agregação.

| Nível | Significado acordado |
|---|---|
| `error` | Alguém precisa agir |
| `warning` | Degradação tolerada |
| `info` | Marco de negócio |
| `debug` | Só fora de produção |

### 33.2 Redator de PII

Aplicado **no handler do Monolog**, não na chamada — é o único lugar onde a garantia é universal.

| Alvo | Ação |
|---|---|
| Chaves conhecidas (`email`, `phone`, `document`, `name`, `query`, `password`, `token`, `authorization`, `secret`) | Substituídas por `[redacted]`, em qualquer profundidade |
| Padrões (e-mail, CPF/CNPJ, telefone E.164, `jmf_live_…`) | Substituídos por `[redacted:<tipo>]` |
| Payload bruto de evento | **Nunca logado** |
| Mensagem de erro de validação | Aponta campo, nunca valor |

Teste obrigatório (`§34.2`, item 8): executar um fluxo completo com dado pessoal real de teste e varrer toda a saída de log — nenhuma ocorrência.

### 33.3 Métricas mínimas da Foundation

| Categoria | Métricas |
|---|---|
| Ingestão | recebidos, aceitos, rejeitados, duplicados, `is_late`; latência p50/p95/p99 |
| Filas | profundidade por fila (`QueueDepthGauge`), dead letters |
| Inteligência | scores computados, duração, **cobertura** (% de perfis com score fresco) |
| Oportunidades | detectadas, publicadas, revisadas, aprovadas, expiradas, **expiradas sem ação** |
| Measurement | impressions, clicks, conversões, receita atribuída, erro de predição |
| Plataforma | 4xx/5xx por rota, hit rate de cache, uso por tenant |

Exposição na Foundation: contadores em Redis + `GET /health/ready` com resumo. `/health/deep`, alertas e painel são F10.5 (**TD-17**).

### 33.4 Health checks

| Endpoint | Verifica | Consumidor |
|---|---|---|
| `/health/live` | Processo respondendo | `healthcheck` do Docker |
| `/health/ready` | MySQL + Redis + migrations aplicadas | Aceitação de tráfego |
| `/health/deep` **[E]** | Filas, scheduler, atraso de ingestão, conectores | Painel de operação (F10.5) |

`/health/ready` responde `503 service_unavailable` com o componente degradado nomeado — sem versão, sem hostname, sem detalhe explorável.

---

## 34. Audit log

### 34.1 Ações auditadas obrigatoriamente

| Grupo | Ações |
|---|---|
| Autenticação | `auth.login.success`, `auth.login.failed`, `api_key.created`, `api_key.rotated`, `api_key.revoked` |
| Estrutura | `tenant.created/suspended/archived`, `application.created/paused`, `membership.created/revoked`, `role.changed` |
| Configuração | `opportunity_type.configured`, `ruleset.changed` |
| **Decisão humana** | `opportunity.approved`, `opportunity.rejected`, `opportunity.adjusted` — **é dado de treino futuro**, não só compliance |
| Dado pessoal | `customer.pii_accessed`, `customer.exported`, `customer.anonymized`, `customers.merged`, `customers.unmerged` |
| Operação | `events.reprocessed`, `dead_letter.replayed`, `audit.read` |
| Negação | Toda resposta `403` e todo `429` (`result: denied`) |

### 34.2 Garantias

1. **Append-only** — o usuário MySQL da aplicação só tem `SELECT, INSERT` em `audit_entries`.
2. **PII redigida** em `changes` — mesmo redator do log.
3. **Não desativável por configuração de tenant.**
4. Ação crítica: audit **na mesma transação**. Ação informativa: via fila, com `dedupe_key`.
5. **Ler auditoria é auditado.**
6. Retenção mínima: **5 anos** para eventos de segurança.

---

## 35. Segurança

### 35.1 Superfícies e controles

| Camada | Controles |
|---|---|
| Borda | TLS obrigatório (F10.1), HSTS, limite de payload, rate limit em três dimensões, security headers |
| Aplicação | AuthN com comparação em tempo constante, AuthZ em três checagens, validação estrita com allowlist, erro sem detalhe interno |
| Dados | Cifra de PII em repouso, hash com sal por tenant para busca, global scope de tenant, backup cifrado (F10.7) |
| Operação | Segredos fora do repositório, dependências auditadas, audit append-only, scan de segredos no CI |

### 35.2 Segredos

| Item | Regra |
|---|---|
| `.env` | **Nunca** versionado. `.env.example` só com nomes e formatos |
| `APP_KEY`, `JMF_IDENTITY_PEPPER` | Variável de ambiente do host / secret manager |
| Credencial de provider | Não existe na Foundation (sem conector) |
| Segredo de API key | Exibido **uma vez**; irrecuperável depois |
| CI | `gitleaks` bloqueia o merge |

### 35.3 Cifra e hashing

| Dado | Mecanismo |
|---|---|
| Senha de usuário | **Argon2id** (`memory=64MB, time=4, threads=2`) |
| Segredo de API key | SHA-256, comparação em tempo constante |
| PII (`name`, `email`, `phone`, `document`, `query`) | Cifra autenticada do Laravel (`AES-256-GCM`) com `APP_KEY`; coluna `*_encrypted` |
| PII **dentro do evento bruto** | Selagem por campo na ingestão: `payload_sealed` com AEAD e AAD = `tenant_id\|event_id\|name\|schema_version` (`§7.4.1`) |
| Busca por PII | `HMAC-SHA256(valor_normalizado, JMF_IDENTITY_PEPPER ‖ tenants.identity_salt)` → `BINARY(32)` |
| `ip_hash`, `user_agent_hash` | **Hashados na borda pelo produtor** — nunca armazenados em claro (`§31.2`) |

**Por que sal por tenant:** impede correlacionar o mesmo titular entre dois tenants a partir do banco. É requisito de privacidade, não apenas de segurança — e é o que torna a unificação cross-tenant estruturalmente impossível (`§7.5`).

**Rotação de chave:** plano de re-cifragem em lote definido em F10.3; a coluna guarda o identificador da versão da chave no próprio payload cifrado do Laravel.

### 35.4 Autorização e isolamento

Já especificados em `§16`. Reforços: sem superusuário com bypass de tenant; acesso de suporte por papel dedicado e auditado; `404` entre tenants; teste parametrizado que percorre **todas as rotas registradas** e falha se alguma não tiver proteção (F1.7) — adicionar rota desprotegida quebra a suíte.

### 35.5 Erros e vazamento

Mensagem genérica ao cliente + detalhe no log correlacionado. Nunca no corpo do erro: nome de tabela/coluna, SQL, caminho de arquivo, stack, versão de dependência, valor recebido (pode ser PII), existência de recurso de outro tenant.

### 35.6 Banco

| Regra | Detalhe |
|---|---|
| Usuário de aplicação | Sem `DROP`, sem `GRANT`, sem `SUPER`. Apenas `SELECT, INSERT, UPDATE, DELETE` nas tabelas do schema |
| `audit_entries` | Apenas `SELECT, INSERT` |
| Usuário de migration | Separado, com DDL, usado **somente** no passo de deploy |
| Rede | MySQL e Redis **somente** na network interna; nenhuma porta publicada em produção |
| Redis | `requirepass` obrigatório; `FLUSHALL`/`FLUSHDB`/`KEYS`/`CONFIG` renomeados ou desabilitados em produção |

---

## 36. LGPD e retenção

### 36.1 Posição

**Tenant = controlador. JMF = operador.** Isso define quem responde ao titular e quem executa, e está refletido no produto: toda operação sobre dado pessoal é iniciada pelo tenant, executada pela plataforma e auditada.

### 36.2 Mecanismos estruturais já presentes na Foundation

| Princípio | O que já existe em F1–F8 |
|---|---|
| **Minimização** | `ip_hash`/`user_agent_hash` chegam hashados; endereço completo não é ingerido; campo desconhecido é rejeitado; "dado que só serve para operar não é ingerido" (`§1.8`) |
| **Classificação declarativa** | Campos pessoais são marcados com `x-jmf-pii` no JSON Schema do evento e **selados na ingestão** (`§7.4.1`) — a política de PII vale desde a primeira gravação, não só nas tabelas derivadas |
| **Segurança** | Cifra de PII em repouso, hash com sal por tenant, sem PII em log, sem PII em `reasons`/`evidence` |
| **Rastreabilidade** | `audit_entries` com todo acesso a PII |
| **Retenção** | `tenants.event_retention_days` (180 padrão) + `ApplyRetentionPolicyJob` desde F2.10 |
| **Eliminação** | `customers.anonymized_at` e `customer_profiles.anonymized_at` existem desde F2.5/F2.9 |

### 36.3 Anonimização — **[E]**, F10.4

Fluxo normativo:

```mermaid
sequenceDiagram
    participant TIT as Titular
    participant TEN as Tenant (controlador)
    participant JMF as JMF (operador)
    TIT->>TEN: solicita exclusão
    TEN->>JMF: DELETE /api/v1/customers/{id}/personal-data
    JMF->>JMF: valida escopo + AuditEntry + protocolo + agenda job
    JMF-->>TEN: 202 + protocolo rastreável
    JMF->>JMF: PII → anon:<hash>; identity_keys removidas
    JMF->>JMF: event_records/dead_letter_events do titular:<br/>payload_sealed = NULL, has_pii = 0 (§7.4.1)
    JMF->>JMF: preserva agregados estatísticos e auditoria
    JMF-->>TEN: protocolo concluído (webhook quando existir)
```

**Decisão explícita, declarada em contrato:** agregados estatísticos (`customer_features`, `prediction_outcomes`, `platform_metric_snapshots`) **sobrevivem** à anonimização, porque deixam de ser dado pessoal. É por isso que `§8.2` exige que features não contenham PII — a decisão de LGPD depende dessa propriedade, e ela é testada desde F3.2.

SLA: 15 dias. Varredura pós-anonimização sem nenhuma PII é critério de aceite de F10.4.

### 36.4 Matriz de retenção

| Categoria | Janela | Aplicada por |
|---|---|---|
| Eventos brutos (`event_records`, `dead_letter_events`) | **180 dias**, configurável por tenant (D-03) | `ApplyRetentionPolicyJob` (F2.10) |
| Agregados (`*_features`, snapshots, outcomes) | 5 anos | F10.4 |
| `audit_entries` | **5 anos** (mínimo, segurança) | F10.4 |
| `feedback_records` | 5 anos (alinhado à auditoria) | F7.4 |
| Logs de aplicação | 90 dias | Host (F10.1) |
| `idempotency_keys` | 24 h | `PurgeExpiredIdempotencyKeysJob` |
| `review_claims` liberados | 90 dias | Housekeeping |

**A purga do bruto preserva os derivados** — critério de aceite de F2.10, e a razão pela qual features são materializadas em vez de calculadas sob demanda a partir do evento.

---
---

# PARTE VI — FLUXOS DE REFERÊNCIA

## 37. Fluxos e diagramas

### 37.1 Diagrama 2 — Ingestão de eventos

```mermaid
sequenceDiagram
    autonumber
    participant APP as Feira Esquerda Livre
    participant NGX as nginx
    participant API as app (php-fpm)
    participant RDS as Redis
    participant DB as MySQL
    participant Q as queue: ingestion

    APP->>NGX: POST /api/v1/verticals/marketplace/events<br/>Authorization · Idempotency-Key · X-Request-Id
    NGX->>API: proxy (limite de corpo 2 MB)
    API->>API: RequestId → gera/propaga correlation_id
    API->>RDS: lookup de credencial por prefix (TTL 60s)
    API->>API: hash em tempo constante → TenantContext imutável
    API->>RDS: rate limit (api_key · tenant · ip)
    alt excedido
        API-->>APP: 429 rate_limited + Retry-After
    end
    API->>DB: idempotency_keys → INSERT ... ON DUPLICATE KEY
    alt mesma chave, corpo diferente
        API-->>APP: 409 idempotency_conflict
    else replay
        API-->>APP: resposta original + Idempotent-Replay: true
    end
    API->>API: Adapter traduz 7 eventos da Feira → canônicos (D-13: search → catalog.searched)
    API->>API: valida envelope (síncrono) contra JSON Schema
    API->>API: sela campos x-jmf-pii → payload_sealed (§7.4.1)<br/>PII nunca chega ao banco em claro
    loop chunk de até 500
        API->>DB: BEGIN · INSERT event_records (status=received) · COMMIT
        Note over API,DB: UNIQUE(tenant_id,event_id) resolve duplicata como 200, não erro
    end
    API->>Q: dispatch ProcessEventJob (afterCommit)
    API-->>APP: 202 { accepted, rejected, duplicated, results[] }
```

### 37.2 Diagrama 3 — Processamento de um evento

```mermaid
flowchart TB
    A["ProcessEventJob<br/>restabelece TenantContext"] --> B{status já processed?}
    B -->|sim| NOOP["no-op idempotente"]
    B -->|não| C{name no catálogo?}
    C -->|não| RJ1["status=rejected<br/>reason=unknown_event<br/>sem retry"]
    C -->|sim| D{schema_version suportada?}
    D -->|não| RJ2["rejected: unsupported_schema_version"]
    D -->|sim| E["abre payload selado em memória<br/>(SealedPayload::open — §7.4.1)"]
    E --> E2["valida payload (JSON Schema)"]
    E2 -->|falha| RJ3["rejected: invalid_payload<br/>campo apontado, sem eco de valor"]
    E2 -->|ok| F["EventHandlerRegistry → handler por nome"]
    F --> G1["customer.* → UpsertCustomerAction"]
    F --> G2["product.* → UpsertProductAction"]
    F --> G3["catalog.searched → RecordSearchQueryAction"]
    F --> G4["transaction.* → UpsertTransactionAction"]
    F --> G5["session.* / product.intent_* → RecordProductInteractionAction"]
    G1 & G2 & G3 & G4 & G5 --> T["BEGIN<br/>efeito canônico + status=processed<br/>COMMIT"]
    T --> H["afterCommit"]
    H --> I["ResolveIdentityJob (se cliente novo)"]
    H --> J["BuildCustomerFeaturesJob (debounce 60s)"]
    J --> K["RecomputeCustomerScoresJob (coalescido)"]
    T -.->|erro transitório| R["retry com backoff + jitter"]
    R -.->|tentativas esgotadas| DL["dead_letter_events + alerta"]
    T -.->|erro permanente| DL
```

### 37.3 Diagrama 4 — Geração de uma Opportunity

```mermaid
flowchart TB
    SC["intelligence_results atualizados<br/>churn_risk · propensity · reactivation · engagement"] --> EV["evento score.updated"]
    SCH["Scheduler (30 min)"] --> DET
    EV --> DET["DetectOpportunitiesJob<br/>por tenant, com debounce"]
    DET --> CFG{"opportunity_type_configs<br/>tipo habilitado para o tenant?"}
    CFG -->|não| SKIP["ignora — nenhuma oportunidade"]
    CFG -->|sim| D1["ReactivationDetector"]
    CFG --> D2["IntentNotConvertedDetector"]
    CFG --> D3["RetentionDetector"]
    D1 & D2 & D3 --> INS["INSERT com dedupe_hash<br/>(is_open = 1 participa do índice único)"]
    INS --> DD{"violação de uq_opp_dedupe_open?"}
    DD -->|sim, ER_DUP_ENTRY| UPD["ATUALIZA a oportunidade aberta<br/>(nunca duplica) — §8.3 · F6.6"]
    DD -->|não| CR["criada em status=detected<br/>reasons herdados do score"]
    CR --> SCJ["ScoreOpportunitiesJob"]
    UPD --> SCJ
    SCJ --> S1["opportunity.priority = f(força do sinal,<br/>valor potencial, urgência, confiança)"]
    S1 --> S2["estimated_value + value_basis explícito"]
    S2 --> S3["ReasonAggregator: reasons + e −"]
    S3 --> ST["status=scored"]
    ST --> PR["status=pending_review<br/>publication_mode = always_review<br/>ÚNICO caminho na Foundation"]
    PR --> HUM["curator do tenant (D-12)<br/>claim (is_active único) → approve/reject/adjust"]
    HUM -->|approve| PUB["status=published"]
    HUM -->|adjust| ADJ["status=adjusted → approved<br/>cada decisão é uma linha em opportunity_reviews"]
    ADJ --> PUB
    HUM -->|reject| REJ["status=rejected + reason_code<br/>+ FeedbackRecord + closed_at preenchido"]
    ST -.->|"[C] auto_with_limits / auto<br/>NÃO ativável na Foundation (§8.3.1.1)"| AUTO(["publicação automática<br/>capacidade futura"])
    AUTO -.-> PUB
    PUB --> API["GET /api/v1/opportunities<br/>ordenada por priority_score"]
    style PUB fill:#0b3d2e,color:#fff
    style AUTO stroke-dasharray: 6 4
```

**Leitura do diagrama:** o traço contínuo é o fluxo **efetivo da Foundation** — `scored → pending_review → curador → approved/rejected/adjusted`. O ramo tracejado é capacidade arquitetural prevista (`§8.3.1.1`), **sem caminho de ativação** enquanto a Foundation não estiver concluída: nenhuma oportunidade transita `scored → published` sem decisão humana, e a tentativa de configurar `publication_mode = auto`/`auto_with_limits` é recusada com `422 capability_not_available`.

### 37.4 Diagrama 5 — Measurement

```mermaid
sequenceDiagram
    autonumber
    participant APP as Aplicação consumidora
    participant API as JMF API
    participant Q as queue
    participant DB as MySQL

    APP->>API: POST /measurement/impressions (opportunity_id, channel)
    API->>DB: impressions (UNIQUE tenant+event_id)
    APP->>API: POST /measurement/clicks
    API->>DB: clicks
    APP->>API: POST /measurement/conversions (value, currency, transaction_external_id?)
    API->>DB: BEGIN · conversions + revenue_records · COMMIT
    API->>Q: AttributeConversionJob (afterCommit)
    Q->>DB: monta cadeia de touchpoints do MESMO tenant e perfil<br/>dentro das janelas (30d conversão · 7d click)
    alt existe touchpoint na janela
        Q->>DB: attribution_records model=last_touch<br/>+ cadeia COMPLETA + credited_opportunity_id
        Q->>DB: opportunity → status=measured
    else nenhum touchpoint
        Q->>DB: attribution_records model=organic (honestidade estatística)
    end
    Q->>DB: prediction_outcomes: actual_value, error, error_pct<br/>outcome=closed_won
    Note over Q,DB: sem conversão até closes_at → ClosePredictionsJob marca closed_lost
    APP->>API: GET /measurement/prediction-accuracy
    API-->>APP: erro médio e viés por score_type × ruleset_version
```

### 37.5 Diagrama 6 — Feedback loop

```mermaid
flowchart LR
    subgraph PRED["PREVISÃO"]
        S["scores + reasons<br/>ruleset_version"] --> O["Opportunity<br/>priority + estimated_value"]
    end
    subgraph HUM["DECISÃO HUMANA — curator do tenant (D-12)"]
        O --> RV["approve · reject · adjust<br/>+ reason_code obrigatório"]
        RV --> FR[("feedback_records<br/>snapshot do que o humano viu")]
    end
    subgraph REAL["REALIDADE"]
        O --> IM["impression → click → conversion"]
        IM --> AT["attribution_records<br/>cadeia completa"]
        AT --> PO[("prediction_outcomes<br/>predicted × actual × error")]
    end
    subgraph LEARN["APRENDIZADO — F9"]
        FR --> AR["accuracy_reports<br/>erro médio · viés · hit rate por faixa"]
        PO --> AR
        AR --> CS["CalibrationSuggester<br/>sugere ajuste de peso"]
        CS --> SIM["RulesetSimulator<br/>backtesting sobre o histórico"]
        SIM --> PROM{"promoção exige<br/>aprovação humana"}
        PROM -->|aprovado| NV["nova ruleset_version ativa<br/>resultados antigos preservados"]
        PROM -->|rejeitado| DISC["candidato descartado"]
    end
    NV -.->|calibra| S
    AR --> RH["rule_health_alerts<br/>healthy · degrading · unreliable"]
    AR --> ML["Relatório de prontidão para ML<br/>— e NENHUM ML implementado (D-22)"]
    style ML fill:#3d1b45,color:#fff
```

**O loop é o produto.** `PredictionOutcome` (realidade) e `FeedbackRecord` (julgamento humano) são as duas fontes independentes de correção; a calibração **sugere** e o humano **decide** (F9.2). Nenhuma regra se altera sozinha — é isso que mantém a plataforma auditável e é a pré-condição declarada para que ML um dia seja viável (D-22).
---
---

# PARTE VII — QUALIDADE

## 38. Testes, factories e seeders

### 38.1 Pirâmide e localização

```mermaid
flowchart TB
    E2E["Smoke / E2E — poucos<br/>tests/Smoke/FoundationCycleTest"]
    CT["Contract — OpenAPI ↔ implementação (Spectator)<br/>+ contratos entre módulos"]
    IT["Integration — API + MySQL + Redis + filas reais em container<br/>modules/*/Tests/Integration"]
    UT["Unit — maioria<br/>modules/*/Tests/Unit — Domain puro, sem banco"]
    AT["Architecture — Deptrac + léxico + fixtures de violação<br/>tests/Architecture"]
    UT --> IT --> CT --> E2E
    AT -.->|barreira transversal| UT & IT & CT & E2E
```

| Suíte | Onde | Dependências | Tempo alvo |
|---|---|---|---|
| Unit | `modules/*/Tests/Unit` | Nenhuma | < 30 s total |
| Integration | `modules/*/Tests/Integration` | MySQL + Redis do compose | < 5 min |
| Feature (HTTP) | `modules/*/Tests/Feature` | Idem | incluída acima |
| Contract | `tests/Contract` | OpenAPI + app | < 1 min |
| Architecture | `tests/Architecture` | Nenhuma | < 20 s |
| Smoke | `tests/Smoke` | Stack completa | < 3 min |

**Toda execução acontece dentro do container** (`docker compose exec app php artisan test`) — nunca no PHP do host. É metade do valor do Docker aqui: a suíte roda igual no Windows do desenvolvedor e no CI.

### 38.2 Testes obrigatórios e inegociáveis

Os oito de `ARCHITECTURE.md §34.2`, cada um com endereço fixo:

| # | Teste | Arquivo | Falha significa |
|---|---|---|---|
| 1 | **Isolamento multi-tenant por endpoint** — tenant A nunca vê dado de B (404) | `tests/Architecture/TenantIsolationTest` (parametrizado sobre **todas** as rotas registradas) | Incidente de segurança |
| 2 | **Idempotência** — mesmo evento 3× → 1 registro e 1 efeito | `modules/Core/Tests/Integration/EventIdempotencyTest` | Receita duplicada em relatório |
| 3 | **Explicabilidade** — todo score tem `reasons` não vazio | `modules/Intelligence/Customer/Tests/Unit/ReasonCollectionTest` + verificação na borda | Score inutilizável por humano |
| 4 | **Arquitetura** — as 14 proibições de `§9` | `tests/Architecture/DependencyTest` (Deptrac) | Reincidência do problema original |
| 5 | **Léxico do Core** — termos proibidos ausentes | `tests/Architecture/CoreLexiconTest` | Contaminação do núcleo |
| 6 | **Catálogo canônico fechado** — exatamente os 22 eventos da classe A | `tests/Architecture/CanonicalCatalogTest` | `proposal.accepted` volta ao Core |
| 7 | **Tradução vertical** — todo evento `x.` com projeção declarada produz o canônico | `modules/Verticals/Marketplace/Tests/Contract/TranslationTest` | ACL quebrado |
| 8 | **Sem PII em log** — fluxo com dado pessoal, varredura da saída | `tests/Integration/PiiLogLeakTest` | Incidente de LGPD |

**Fixtures de violação:** cada teste de arquitetura tem um arquivo propositalmente violador em `tests/Architecture/Fixtures/`, e existe um *teste do teste* que verifica que a regra realmente pega o erro. Regra que não reprova nada é regra decorativa.

### 38.3 Testes específicos que definem subfases

| Teste | Subfase | Por que é o teste que importa |
|---|---|---|
| `queue`/`scheduler` usam o **mesmo digest** de imagem que `app` | F1.1 | Prova "uma imagem, três papéis" |
| Rota nova sem proteção **quebra a suíte** | F1.7 | Impede o esquecimento silencioso |
| Duas requisições concorrentes, mesma `Idempotency-Key` → 1 execução | F1.10 | Corrida real, não teoria |
| 10 processos, mesmo `event_id` → 1 registro | F2.2 | Garantia é do índice único, não do código |
| Reconciliação: incremental ≡ recálculo completo | F3.2 | Sem isso, features divergem em silêncio |
| 50 eventos do mesmo perfil em 10 s → **1** recomputação | F3.7 | Diferença entre escalar e auto-DDoS |
| Soma dos pesos de `reasons` justifica o `value` | F3.5 / F6.4 | Explicação inconsistente é pior que nenhuma |
| Snapshot do score sobrevive a recálculo posterior | F7.4 | Sem isso não se sabe o que o humano viu |
| Cadeia completa de touchpoints preservada com last-touch | F8.3 | Trocar o modelo depois sem reprocessar |
| **Adapter removível**: sem `Verticals/Marketplace`, tudo compila e a suíte fica verde | F2.11 | Definição operacional de fronteira correta |
| `Smoke/FoundationCycleTest` verde a partir do dialeto da Feira | F8.5 | 🏁 Foundation concluída |

### 38.3.1 Testes das garantias estruturais (v1.0.1)

Cada correção desta revisão substitui uma afirmação por um teste que a prova. Todos são **obrigatórios**.

#### Concorrência — deduplicação de oportunidade (F6.3)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `OpportunityDedupeConcurrencyTest::two_detectors_same_hash` | Dois processos executam o mesmo detector simultaneamente para o mesmo `(tenant, dedupe_hash)` | **Exatamente 1** linha com `is_open = 1`; o perdedor captura `ER_DUP_ENTRY` e **atualiza** a existente; nenhuma exceção escapa do detector |
| `…::closed_allows_new_open` | Fecha a oportunidade (`closed_at` preenchido) e roda o detector de novo | Nova oportunidade aberta criada; **duas** linhas com o mesmo `dedupe_hash` coexistem — uma aberta, uma fechada |
| `…::history_is_unbounded` | Ciclo abrir/fechar 5× com o mesmo hash | 5 linhas fechadas + 1 aberta, sem violação de índice |
| `…::terminal_state_sets_closed_at` | Transição para cada estado terminal | `closed_at` preenchido na **mesma transação**; nenhum estado terminal com `closed_at IS NULL` |
| `…::generated_column_is_not_writable` | Tentar escrever `is_open` diretamente | Erro do banco — a coluna é derivada, nunca escrita pela aplicação |

#### Concorrência — claim de curadoria (F7.1)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `ReviewClaimConcurrencyTest::two_curators_same_opportunity` | Curador A e Curador B fazem claim simultâneo | Um recebe `200`; o outro, **`409 claim_conflict`**; **nunca** dois `is_active = 1` |
| `…::same_curator_renews` | Mesmo curador repete o claim | `200` idempotente, `expires_at` renovado, sem segunda linha ativa |
| `…::expiration_releases_the_item` | `ExpireStaleClaimsJob` sobre claim vencido | `released_at` **e** `status='expired'` preenchidos; item volta a ser reservável por outro curador |
| `…::expired_claim_never_blocks` | A reserva; `expires_at` movido para o passado; `released_at` continua `NULL`; **`ExpireStaleClaimsJob` NÃO é executado**; B tenta reservar | B recebe `200`. O claim de A fica `status='expired'` com `released_at != NULL` e `is_active = NULL`. **Exatamente uma** linha com `is_active = 1` (a de B). Nenhuma intervenção do scheduler foi necessária |
| `…::two_curators_race_on_expired_claim` | Claim vencido com `released_at IS NULL`; **B e C** tentam adquirir simultaneamente | O vencido é colhido **uma única vez** (só um `UPDATE` com `affected_rows = 1`); **um** novo claim ativo criado; vencedor `200`, perdedor **`409 claim_conflict`**; **nunca** duas linhas com `is_active = 1` |
| `…::race_winner_same_user_is_idempotent` | Mesmo curador, duas requisições concorrentes sobre claim vencido | Ambas `200`; uma linha ativa; `expires_at` renovado |
| `…::scheduler_downtime_does_not_freeze_queue` | `ExpireStaleClaimsJob` desabilitado por 1 h com vários claims vencidos | Todos os itens permanecem reserváveis; nenhuma fila travada — o job é housekeeping, não autoridade |
| `…::decision_releases_claim` | Decisão registrada | `released_at` preenchido na mesma transação da decisão |

#### Histórico de decisões (F7.2 / F7.4)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `OpportunityReviewHistoryTest::adjust_then_approve` | `adjusted` às 10:00, `approved` às 10:05 | **Duas** linhas em `opportunity_reviews` e **duas** em `feedback_records`, ambas presentes em `GET /opportunities/{id}/history`, em ordem cronológica |
| `…::snapshot_per_decision` | Score recalculado entre as duas decisões | Cada `feedback_record` preserva **o seu próprio** snapshot |
| `…::terminal_state_blocks_new_decision` | Decidir sobre oportunidade já rejeitada | `409 already_reviewed` — recusa da **máquina de estados**, não do banco |
| `…::no_unique_constraint_on_opportunity` | Inserir duas decisões válidas | Nenhuma violação de índice; o banco preserva todo fato ocorrido |

#### `event_id` determinístico do adapter (F2.11)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `DeterministicEventIdTest::same_input_same_id` | Mesma `application_uuid` + `source_event` + `source_event_id`, em execuções e processos diferentes | **Mesmo** `event_id`, bit a bit |
| `…::different_application_differs` | Só a `application_uuid` muda | `event_id` diferente |
| `…::different_source_event_differs` | Só o `source_event` muda | `event_id` diferente |
| `…::different_source_id_differs` | Só o `source_event_id` muda | `event_id` diferente |
| `…::is_uuid_v5` | Inspeção do identificador gerado | Campo de versão = **5**, variante RFC 9562; nunca v7 |
| `…::reprocess_is_stable` | Reprocessamento do mesmo lote 30 dias depois | `event_id` idêntico → duplicata detectada, **zero** entidades canônicas novas |
| `…::separator_is_unambiguous` | `source_event_id` contendo `":"` | Rejeitado por `FeiraPayloadValidator` antes da derivação |

#### PII em evento bruto (F2.1 / F2.10 / F10.4)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `SealedPayloadTest::query_is_never_stored_in_clear` | `catalog.searched` com `query = "meu cpf 123.456.789-00"` | Varredura por `SELECT` em `event_records` (todas as colunas), `dead_letter_events`, log e `rejection_detail`: **zero** ocorrências do texto |
| `…::structure_survives_sealing` | Mesmo evento | `payload.query = "[sealed]"`, `pii_fields = ["/query"]`, `has_pii = 1`, `results_count` legível |
| `…::processing_still_produces_derived_columns` | Processamento do evento | `search_queries.query_encrypted` e `query_normalized_hash` corretos — a selagem **não** degrada o resultado canônico |
| `…::validation_runs_on_complete_payload` | Payload com `query` inválida (vazia) | `422 invalid_payload` apontando `/query` — validação ocorre **antes** da selagem, e a mensagem não ecoa o valor |
| `…::reprocess_reconstitutes_original` | `ReprocessEventsJob` | Payload reconstituído idêntico ao recebido; efeito canônico idêntico |
| `…::aad_binds_to_row` | Copiar `payload_sealed` para outra linha/tenant | Decifra **falha** — o AAD não confere |
| `…::dead_letter_is_sealed` | Evento com PII que falha definitivamente | `dead_letter_events.payload` selado; `error_message` sem PII |
| `…::anonymization_clears_sealed` | Anonimização do titular (F10.4) | `payload_sealed = NULL`, `has_pii = 0`; estrutura e agregados preservados |
| `…::non_pii_events_are_not_sealed` | `product.viewed` | `has_pii = 0`, `payload_sealed = NULL` — nenhum custo de cifra |

#### Publicação automática bloqueada na Foundation (F6.2 / F7.3)

| Teste | Cenário | Resultado exigido |
|---|---|---|
| `PublicationModeTest::always_review_is_accepted` | `PATCH /opportunity-types/{type}` com `always_review` | `200` |
| `…::auto_is_rejected` | `PATCH` com `auto` | **`422 capability_not_available`** |
| `…::auto_with_limits_is_rejected` | `PATCH` com `auto_with_limits` | **`422 capability_not_available`** |
| `…::requires_review_cannot_be_disabled` | `PATCH` com `requires_review: false` | `422 capability_not_available` |
| `…::new_tenant_starts_in_always_review` | Criação de tenant + seeder | `publication_mode = always_review` em todos os tipos |
| `…::scored_never_publishes_directly` | Ciclo completo de detecção e scoring | Nenhuma transição `scored → published`; toda oportunidade passa por `pending_review` |
| `…::evaluator_is_tested_but_unwired` | `AutoPublicationEvaluator` isolado | Teto e piso corretos em teste unitário, **e** nenhuma referência a ele no fluxo ativo (teste de arquitetura) |

### 38.4 Metas de cobertura

| Escopo | Piso |
|---|---|
| `modules/*/Domain` | **90%** |
| `modules/*/Application` | **80%** |
| Global | **70%** |
| Fluxos críticos (ingestão, auth, tenant, idempotência, LGPD) | **100% de caminhos** |

Cobertura é **piso, não objetivo**: um teste que não falharia diante de um bug real não conta. PHPStan nível 8 em `Domain/` e `Application/` é gate separado e igualmente bloqueante.

### 38.5 Factories

Uma factory por model, em `modules/<Modulo>/Database/factories/`. Regras:

1. **Nenhuma factory inventa `tenant_id`** — recebe o tenant do contexto de teste, explicitamente. Factory que cria tenant por conta própria esconde exatamente o bug de isolamento que os testes procuram.
2. Estados nomeados representam cenários de negócio reais, não variações aleatórias:

| Factory | Estados |
|---|---|
| `TenantFactory` | `active`, `suspended`, `archived` |
| `ApplicationFactory` | `marketplace`, `sandbox`, `paused` |
| `ApiKeyFactory` | `ingestionOnly`, `readOnly`, `revoked`, `expired`, `ipRestricted` |
| `CustomerFactory` | `person`, `company`, `dormant`, `recurring`, `anonymized` |
| `ProductFactory` | `good`, `service`, `archived` |
| `TransactionFactory` | `completedSale`, `pendingOffer`, `cancelledNoShow`, `refunded` |
| `ProductInteractionFactory` | `view`, `intentCartAdded`, `intentCheckout`, `withdrawal` |
| `EventRecordFactory` | `received`, `processed`, `rejected`, `late`, `duplicate`, `withSealedPii` |
| `IntelligenceResultFactory` | `highChurn`, `lowConfidence`, `expired` |
| `OpportunityFactory` | `detected`, `pendingReview`, `published`, `expired`, `closedWon` — estados fechados **sempre** com `closed_at` preenchido (`§8.3`) |
| `ReviewClaimFactory` | `active`, `released`, `expired` — `expired` preenche `released_at` |
| `OpportunityReviewFactory` | `approved`, `rejected`, `adjusted` — encadeáveis na mesma oportunidade |
| `ConversionFactory` | `attributed`, `organic` |

3. **PII de factory é sintética e reconhecível** (`teste+<uuid>@example.invalid`) — para que o teste de vazamento de log tenha o que procurar sem usar dado real.

### 38.6 Seeders

| Seeder | Ambiente | Conteúdo |
|---|---|---|
| `PlatformDefaultsSeeder` | todos | Rulesets padrão, `segment_definitions` padrão, `lifecycle_rules` padrão, `opportunity_type_configs` padrão — **sempre `publication_mode = always_review` e `requires_review = true`**; nenhum seeder produz configuração automática (`§8.3.1.1`) |
| `DemoTenantSeeder` | dev/CI | 1 tenant, 1 application `marketplace`, 1 API key de ingestão, 1 de leitura, usuários `owner` e `curator` |
| `DemoFeiraDatasetSeeder` | dev/CI | 200 clientes, 500 produtos, 90 dias de navegação/busca/carrinho/compra **no dialeto da Feira**, para exercitar o adapter |
| `SyntheticEventGeneratorSeeder` | dev | D-25: gerador de eventos sintéticos **respeitando o mesmo contrato de entrada** do adapter — permite construir F3–F8 antes de a Feira estar pronta e trocar a origem depois sem alterar uma linha do tradutor |

**Nenhum seeder roda em produção.** `PlatformDefaultsSeeder` é a exceção controlada: é idempotente, não contém dado de negócio e é executado como passo explícito de deploy.

### 38.7 Pipeline de CI

```text
1. checkout
2. gitleaks                          → bloqueia se houver segredo
3. docker build (imagem jmf/app)     → mesma imagem de dev e produção
4. spectral lint docs/openapi/v1.yaml
5. pint --test
6. phpstan (nível 8)
7. deptrac                           → 14 proibições de §9
8. pest --testsuite=Unit,Architecture
9. pest --testsuite=Integration,Feature,Contract   (compose com mysql+redis)
10. pest --testsuite=Smoke                          (a partir de F8.5)
11. cobertura → falha abaixo do piso de §38.4
12. push da imagem versionada jmf/app:1.x.y
```

Todo passo de 2 a 11 é **bloqueante**. O artefato testado no passo 3 é o artefato implantado — rollback é troca de tag, nunca rebuild.

---
---

# PARTE VIII — EXECUÇÃO

## 39. Docker

### 39.1 Topologia

```mermaid
flowchart TB
    subgraph NET["network interna: jmf_internal"]
        NGX["nginx:1.27-alpine<br/>única porta exposta"]
        APP["app · jmf/app<br/>cmd: php-fpm"]
        QUE["queue · jmf/app (MESMA imagem)<br/>cmd: queue:work --queue=ingestion,default"]
        SCH["scheduler · jmf/app (MESMA imagem)<br/>cmd: schedule:work"]
        MSQ[("mysql:8.0<br/>volume jmf_mysql")]
        RDS[("redis:7-alpine<br/>volume jmf_redis · AOF")]
    end
    CLI[Clientes / Aplicações] -->|HTTPS| NGX
    NGX --> APP
    APP --> MSQ & RDS
    QUE --> MSQ & RDS
    SCH --> MSQ & RDS
```

### 39.2 Serviços

| Serviço | Imagem | Comando | Volume | Health check | Depende de |
|---|---|---|---|---|---|
| `nginx` | própria (alpine) | — | — | `curl -f localhost/health/live` | `app` (healthy) |
| `app` | **`jmf/app`** | `php-fpm` | `vendor` (nomeado, dev) | `php-fpm-healthcheck` | `mysql`, `redis` (healthy) |
| `queue` | **`jmf/app`** | `php artisan queue:work --queue=ingestion,default --tries=3 --max-time=3600` | — | heartbeat em Redis (< 60 s) | `mysql`, `redis` (healthy) |
| `scheduler` | **`jmf/app`** | `php artisan schedule:work` | — | heartbeat em Redis (< 120 s) | `mysql`, `redis` (healthy) |
| `mysql` | `mysql:8.0` | — | `jmf_mysql` | `mysqladmin ping` | — |
| `redis` | `redis:7-alpine` | — | `jmf_redis` | `redis-cli ping` | — |

**Uma imagem, três papéis.** `app`, `queue` e `scheduler` compartilham `jmf/app` e diferem **apenas no comando** — build único, versão idêntica, zero divergência entre o código que serve requisição e o que processa fila. Verificado por teste em F1.1 (comparação de digest).

`--max-time=3600` no worker recicla o processo de hora em hora: contorna vazamento de memória acumulado sem perder job (o worker termina o job corrente antes de sair).

### 39.3 Dockerfile — estratégia

Multi-stage, três estágios:

| Estágio | Faz | Cache |
|---|---|---|
| `composer-deps` | `composer install --no-dev --prefer-dist --no-scripts` a partir de `composer.json`+`composer.lock` | Reaproveitado enquanto o lock não muda |
| `runtime` | PHP 8.3-FPM alpine + extensões (`§2.1`) + configuração de opcache/php.ini + usuário **não-root** (`uid 1000`) | — |
| `app` | Copia `vendor/` do primeiro estágio e o código (produção) ou apenas prepara o mount (dev) | — |

`entrypoint.sh`, responsabilidades exatas:
1. aguardar MySQL e Redis saudáveis (com timeout e falha ruidosa);
2. validar variáveis obrigatórias — **ausência de `APP_KEY` ou de `JMF_IDENTITY_PEPPER` aborta o start**;
3. `config:cache`, `route:cache`, `event:cache` em produção;
4. `exec` do comando recebido — o processo do container é o processo real, não um filho de shell (sinais e `docker stop` funcionam corretamente).

**O entrypoint não aplica migrations.** `app`, `queue` e `scheduler` compartilham a imagem e podem ter réplicas (`--scale queue=N`); migrar no start faria N processos disputarem DDL simultaneamente. A migration é um **passo one-shot do deploy** (`§39.4.1`), com o usuário `DB_MIGRATION_USERNAME`, que é o único com DDL (`§35.6`). Os serviços de longa duração rodam com o usuário de aplicação, **sem DDL** — se uma migration faltar, `/health/ready` responde `503` e o deploy é interrompido, em vez de o container tentar corrigir o banco por conta própria.

#### 39.3.1 `.dockerignore` — obrigatório

Versionado junto do `Dockerfile`. **Não é otimização de build: é controle de segredo e de reprodutibilidade.** Sem ele, o `COPY` do estágio de produção leva para dentro de uma camada imutável e distribuível exatamente aquilo que `§35.2` proíbe.

| Excluído | Por quê |
|---|---|
| `.env`, `.env.*` (exceto `.env.example`) | **Segredo real na imagem** — anula o critério de aceite "nenhum segredo na imagem" (F10.1) |
| `.git/` | Histórico completo, incluindo segredo já removido do HEAD; infla a imagem |
| `vendor/`, `node_modules/` | Dependências do host contaminam o artefato; o `vendor/` válido vem do estágio `composer-deps` |
| `storage/logs/*`, `storage/framework/cache/*` | Log local pode conter dado de teste; cache de outro ambiente causa comportamento não reproduzível |
| `tests/`, `docs/`, `*.md` | Não pertencem ao artefato de runtime |
| `docker-compose*.yml`, `.github/`, `tools/ci/` | Configuração de orquestração e CI não pertence à imagem |

**Verificação (F1.1):** inspeção da imagem construída não encontra `.env`, `.git/` nem `storage/logs/` — critério de aceite, não recomendação.

### 39.4 Dev × Produção

| Aspecto | Dev (Windows) | Produção (VPS Linux) |
|---|---|---|
| Arquivo | `docker-compose.yml` | `docker-compose.prod.yml` |
| Código | Bind mount | **Copiado na imagem** (imutável) |
| `vendor/`, `node_modules` | **Volume nomeado** (bind mount degrada I/O no Windows) | Na imagem |
| Opcache | Desligado | Ligado, `validate_timestamps=0` |
| Debug | `APP_DEBUG=true`, Xdebug opcional | `APP_DEBUG=false`, sem Xdebug |
| Portas | MySQL 3306 e Redis 6379 expostos ao host para inspeção | **Somente 80/443** |
| Workers | 1–2 | Escalados por `--scale queue=N` conforme profundidade de fila |
| Migrations | Manuais (`docker compose exec app php artisan migrate`) | **Passo one-shot do deploy** (`§39.4.1`), com usuário DDL, antes das réplicas novas |
| Logs | stdout legível | stdout JSON coletado pelo host, com `max-size` e `max-file` declarados por serviço (`§39.4.2`) |
| Segredos | `.env` local, nunca versionado | Variáveis do host / secret manager |
| Restart | `unless-stopped` | `always` |
| Recursos | Livre | `limits` de CPU/memória por serviço |

#### 39.4.1 Sequência de deploy e rollback

```text
1. CI publica jmf/app:1.x.y            (artefato testado = artefato implantado)
2. migration one-shot:                 container efêmero da MESMA imagem,
   docker compose run --rm             usuário DB_MIGRATION_USERNAME (único com DDL),
     --entrypoint "" app                executado UMA vez, nunca por réplica
     php artisan migrate --force
3. sobe réplicas novas                 app · queue · scheduler na tag nova
4. verifica /health/ready              MySQL + Redis + migrations aplicadas
5. retira réplicas antigas
```

**Rollback** = subir a tag anterior (passo 3 com `1.x.y-1`), **sem rebuild**. Migration com `down()` testado é pré-requisito de F10.1; quando a migration não é reversível com segurança, ela é dividida em duas entregas compatíveis — expandir, migrar dados, contrair — e o rollback de código não exige rollback de schema.

**Por que a migration é one-shot e não está no entrypoint:** com `--scale queue=3`, o entrypoint rodaria três vezes em paralelo. Laravel não serializa DDL entre processos; o resultado seria erro intermitente de deploy, no melhor caso, e schema parcialmente aplicado no pior. Separar o passo é o que torna o deploy determinístico.

#### 39.4.2 Log de container

Cada serviço declara no compose o limite do driver de log:

| Parâmetro | Valor |
|---|---|
| `max-size` | `10m` por arquivo |
| `max-file` | `3` (≈ 30 MB por serviço) |

Sem esse limite, a retenção de 90 dias de `§36.4` não é cumprível: o que define o horizonte de log passa a ser o disco da VPS, e o primeiro incidente de volume derruba a plataforma inteira por falta de espaço. O log estruturado permanece em `stdout` (`§33.1`) — o limite é do coletor, não da aplicação.

#### 39.4.3 Backup e restauração com volume

`jmf_mysql` é volume nomeado, mas **backup não é cópia de arquivo do volume**: copiar o datadir do InnoDB com o servidor em execução produz backup inconsistente, que só se revela inútil na hora da restauração.

| Operação | Como |
|---|---|
| Backup | `mysqldump` executado **contra o serviço `mysql`** (transação consistente), comprimido e cifrado antes de sair do host (F10.7) |
| Restauração | Sobe um `mysql` limpo com volume novo, importa o dump, aponta a aplicação — o teste periódico de restauração de F10.7 usa exatamente este caminho |
| Redis | **Não** é backup de dado de negócio: cache e fila são reconstruíveis. O volume `jmf_redis` com AOF existe para não perder job enfileirado em restart, não para recuperação de desastre |

### 39.5 Catálogo de variáveis de ambiente

`.env.example` traz **nomes e formatos, jamais valores reais**.

| Variável | Exemplo/formato | Obrigatória | Segredo |
|---|---|:--:|:--:|
| `APP_ENV` | `local` \| `production` | ✅ | — |
| `APP_KEY` | `base64:…` (32 bytes) | ✅ | 🔒 |
| `APP_DEBUG` | `false` | ✅ | — |
| `APP_URL` | `https://api.jmf.example` | ✅ | — |
| `APP_TIMEZONE` | `UTC` (**fixo**) | ✅ | — |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` | `mysql` / `3306` / `jmf` | ✅ | — |
| `DB_USERNAME` / `DB_PASSWORD` | — | ✅ | 🔒 |
| `DB_MIGRATION_USERNAME` / `_PASSWORD` | usuário com DDL, só no deploy | ➖ | 🔒 |
| `REDIS_HOST` / `REDIS_PORT` / `REDIS_PASSWORD` | `redis` / `6379` / — | ✅ | 🔒 |
| `REDIS_CACHE_DB` / `REDIS_QUEUE_DB` / `REDIS_LOCK_DB` | `0` / `1` / `2` | ✅ | — |
| `QUEUE_CONNECTION` | `redis` | ✅ | — |
| `CACHE_STORE` | `redis` | ✅ | — |
| `JMF_IDENTITY_PEPPER` | 32 bytes base64 — HMAC de identity keys | ✅ | 🔒 |
| `JMF_EVENT_BATCH_MAX` | `500` | ➖ | — |
| `JMF_LATE_EVENT_WINDOW_DAYS` | `30` | ➖ | — |
| `JMF_RATE_LIMIT_KEY_PER_MIN` | `600` | ➖ | — |
| `JMF_RATE_LIMIT_TENANT_PER_MIN` | `1200` | ➖ | — |
| `JMF_QUEUE_MAP_INTELLIGENCE` | `default` (→ `intelligence` quando as 6 filas existirem) | ➖ | — |
| `LOG_DRIVER_MAX_SIZE` / `LOG_DRIVER_MAX_FILE` | `10m` / `3` — rotação do driver de log do container (`§39.4.2`) | ➖ | — |
| `LOG_CHANNEL` | `stdout_json` | ✅ | — |

### 39.6 Regras invioláveis

1. MySQL e Redis **nunca** dentro do container da aplicação.
2. Dado persistente **sempre** em volume nomeado.
3. **Nenhum segredo** em Dockerfile, compose ou repositório.
4. **Docker não contamina o domínio** — nenhuma classe de `Domain/` ou `Application/` conhece hostname de serviço, volume ou container. Configuração entra por variável de ambiente lida na `Infrastructure`. Verificado por teste de léxico (F1.2).
5. Networks internas; só o Nginx publica porta em produção.
6. Health checks em todos os serviços, com `depends_on: condition: service_healthy`.
7. Sem Kubernetes, service mesh ou microsserviços em nenhuma fase deste roadmap.
8. Containers rodam como **não-root**.
9. **O artefato testado é o artefato implantado**; rollback é troca de tag, nunca rebuild.
10. Toda execução de projeto passa por `docker compose exec` — nenhum comando exige PHP instalado no host.
11. **`.dockerignore` obrigatório e versionado** (`§39.3.1`) — controle de segredo, não otimização de build.
12. **Migration nunca no start de serviço escalável** — passo one-shot do deploy (`§39.4.1`).
13. **Log de container com `max-size` e `max-file` declarados** (`§39.4.2`) — sem isso a retenção de `§36.4` não é cumprível.

---
---

# ANEXOS

## Anexo A — Contratos publicados por módulo

Assinaturas normativas. **`Contracts/` é o único diretório importável de fora do módulo** (`§4.3`).

### A.1 `Jmf\Core\Contracts`

```php
interface TenantContextInterface {
    public function tenantId(): int;
    public function applicationId(): ?int;
    public function environment(): string;          // production | sandbox
    public function scopes(): array;                // string[]
    public function actor(): ActorDto;              // type + id
    public function isResolved(): bool;
}

interface EventIngestorInterface {
    /** @param EventEnvelopeDto[] $events (máx. 500) */
    public function ingest(array $events, string $idempotencyKey): IngestionResultDto;
}

interface EventSchemaRegistryInterface { /* §27.1 */ }

interface CustomerReaderInterface {
    public function findByExternalId(int $applicationId, string $externalId): ?CustomerDto;
    public function findProfile(int $profileId): ?CustomerProfileDto;
    /** @return iterable<CustomerProfileDto> */
    public function activeProfiles(FeatureWindow $window): iterable;
}

interface ProductReaderInterface {
    public function findByExternalId(int $applicationId, string $externalId): ?ProductDto;
}

interface TransactionReaderInterface {
    /** @return iterable<TransactionDto> */
    public function completedForProfile(int $profileId, DateRange $range): iterable;
}

interface InteractionReaderInterface {
    /** @return iterable<ProductInteractionDto> */
    public function interactionsForProfile(int $profileId, DateRange $range): iterable;
    public function searchCountForProfile(int $profileId, DateRange $range): int;  // catalog.searched
}

interface AuditLoggerInterface {
    public function record(AuditActionDto $action): void;            // fila
    public function recordTransactional(AuditActionDto $action): void; // mesma transação
}

interface CorrelationInterface {
    public function correlationId(): string;
    public function causationId(): ?string;
    public function withCausation(string $causationId): static;
}

interface CacheKeyFactoryInterface {
    public function forScore(int $tenantId, string $subjectType, int $subjectId,
                             string $scoreType, string $rulesetVersion): string;
    public function forList(int $tenantId, string $domain, string $resource,
                            array $filters): string;
}
```

### A.2 `Jmf\Intelligence\Customer\Contracts`

```php
interface CustomerIntelligenceReaderInterface {
    /** @return IntelligenceResultDto[] */
    public function scoresForProfile(int $profileId): array;
    public function score(int $profileId, string $scoreType): ?IntelligenceResultDto;
    public function segment(int $profileId): ?SegmentDto;
}

interface CustomerFeatureReaderInterface {
    public function features(int $profileId, FeatureWindow $window): ?CustomerFeatureDto;
}
```

### A.3 `Jmf\Intelligence\Opportunity\Contracts`

```php
interface OpportunityTypeRegistryInterface {
    public function register(OpportunityTypeDefinition $definition): void;  // pelo módulo dono
    public function all(): array;
    public function isEnabledFor(int $tenantId, string $type): bool;
}

interface OpportunityDetector {
    public function type(): string;
    public function subtype(): ?string;
    /** @return OpportunityCandidateDto[] */
    public function detect(int $tenantId, DetectionContext $context): array;
}

interface OpportunityReaderInterface {
    public function find(string $uuid): ?OpportunityDto;
    public function list(OpportunityQuery $query): CursorPage;
}
```

### A.4 `Jmf\Measurement\Contracts`

```php
interface MeasurementRecorderInterface {
    public function recordImpression(ImpressionDto $dto): void;
    public function recordClick(ClickDto $dto): void;
    public function recordConversion(ConversionDto $dto): ConversionResultDto;
}

interface AttributionModel {                       // ponto de extensão de §9.3
    public function name(): string;                // last_touch | first_touch | ...
    public function attribute(TouchpointChain $chain, ConversionDto $conversion): AttributionResult;
}

interface OutcomeReaderInterface {
    public function forPrediction(string $type, int $predictionId): ?PredictionOutcomeDto;
    public function accuracy(string $scoreType, string $rulesetVersion, DateRange $r): AccuracyDto;
}
```

### A.5 `Jmf\Verticals\Marketplace\Contracts`

```php
interface VerticalTranslator {
    public function supports(string $sourceEvent): bool;
    /** @return TranslationResult — 0..n eventos canônicos + 0..n eventos x.<vertical> */
    public function translate(array $sourcePayload): TranslationResult;
}
```

O adapter **consome** `EventIngestorInterface` e **publica** apenas `VerticalTranslator`. Nada mais atravessa a fronteira — é o que torna o teste de removibilidade (F2.11) possível.

---

## Anexo B — Rastreabilidade ROADMAP → SYSTEM_DESIGN

| Subfase | Onde este documento a especifica |
|---|---|
| F0.2 Glossário | `§4.4` (lista de termos proibidos e exceções) |
| F0.3 Catálogo de eventos | `§26` (22 eventos), `§26.3` (schemas), `§25` (envelope) |
| F0.5 OpenAPI | `§14`, `§17`, `§18`, `§19`, `§23` |
| F1.1 Docker + Laravel 12 | `§2.1`, `§39` |
| F1.2 Estrutura modular e testes de arquitetura | `§3`, `§4`, `§38.2` |
| F1.3 Tenant e TenantContext | `§6.3`, `§7.1`, Anexo A.1 |
| F1.4 Applications | `§7.1` |
| F1.5 API Keys | `§7.2`, `§15.1` |
| F1.6 Users e memberships | `§7.2`, `§15.2`, `§16.2` |
| F1.7 Autorização em três checagens | `§16` |
| F1.8 Audit Log | `§7.3`, `§34` |
| F1.9 Observabilidade | `§33` |
| F1.10 Envelope de API, rate limit, idempotência | `§17`, `§19`, `§21`, `§22`, `§7.3` |
| F1.11 Filas, jobs, dead letter | `§7.3`, `§29` |
| F2.1 Ingestão | `§7.4`, `§28`, `§37.1` |
| F2.2 Idempotência de eventos | `§7.4`, `§21.3` |
| F2.3 Registry e catálogo fechado | `§26`, `§27` |
| F2.4 Processamento assíncrono | `§29.3`, `§31.3`, `§37.2` |
| F2.5 Customer | `§7.5`, `§26.3` |
| F2.6 Product | `§7.5` |
| F2.7 Transaction | `§7.5` (máquina de estados) |
| F2.8 Session, Interaction, intenção | `§7.5` (inclui `catalog.searched` — D-13) |
| F2.9 Identity Resolution | `§7.5`, `§35.3` |
| F2.10 Reprocessamento e retenção | `§7.4`, `§29.5`, `§36.4` |
| F2.11 Vertical Pilot Adapter | `§11`, Anexo A.5 |
| F3.1 Contrato de inteligência | `§8.1` |
| F3.2 Features de cliente | `§8.2` |
| F3.3 RFM e segmentação | `§8.2` |
| F3.4 Engagement e ciclo de vida | `§8.2` |
| F3.5 Churn, propensão, retorno | `§8.2` (catálogo de `score_type`) |
| F3.6 API de leitura | `§17.4`, `§23.2`, `§24.2` |
| F3.7 Recomputação e debounce | `§29.3` |
| F4 · F5 | `§8.4` (forma reservada) |
| F6.1 Opportunity | `§8.3` |
| F6.2 Registry e rulesets | `§8.3.1` |
| F6.3 Detectores | `§8.3.2`, `§37.3` |
| F6.4 Scoring e prioridade | `§8.3`, `§24.3` |
| F6.5 API de oportunidades | `§23.2`, `§24.3` |
| F6.6 Expiração e housekeeping | `§8.3`, `§30` |
| F7.1 Fila de revisão | `§8.3.3` |
| F7.2 Aprovar/rejeitar/ajustar | `§8.3.3`, `§24.4`, `§31.3` |
| F7.3 Papel curator e auto-publicação | `§8.3.1`, `§16.2`, `§37.3` |
| F7.4 Feedback | `§9.5` |
| F8.1 Impressions e clicks | `§9.1` |
| F8.2 Conversions e revenue | `§9.2`, `§24.5` |
| F8.3 Attribution | `§9.3`, `§37.4` |
| F8.4 PredictionOutcome | `§9.4` |
| F8.5 API e cenário de aceite | `§23.2`, `§24.6`, `§38.3` |
| F9 | `§10`, `§37.5` |
| F10 | `§10`, `§12.3`, `§36.3`, `§39.4` |

---

## Anexo C — Decisões de design deste documento

Decisões que o `SYSTEM_DESIGN` precisou tomar porque `ARCHITECTURE.md` e `ROADMAP.md` definiram a forma, não o detalhe. Nenhuma reabre decisão arquitetural; onde uma lacuna foi encontrada, ela está declarada.

| # | Decisão | Alternativa rejeitada | Motivo |
|---|---|---|---|
| **SD-01** | PK interna `BIGINT` + `uuid` público | UUID como PK | Localidade do índice clusterizado + não expor volume por enumeração |
| **SD-02** | `CHAR(36)` para UUID, com reavaliação declarada em F10.2 | `BINARY(16)` desde já | Depuração por correlação vale mais que 20 bytes/linha nesta escala; UUID v7 preserva localidade |
| **SD-03** | Visibilidade de evento `x.` derivada do `type` das applications do tenant | Criar `ModuleActivation` agora | F1.7 adiou a tabela (**TD-16**), mas F2.3 precisa da regra. Solução determinística, sem tabela nova, descartável quando TD-16 for paga |
| **SD-04** | `VARCHAR` + enum PHP em vez de `ENUM` do MySQL | `ENUM` nativo | `ALTER TABLE` de `ENUM` bloqueia tabela grande; validade garantida por enum PHP e teste |
| **SD-05** | Sem `deleted_at` em nenhuma tabela | Soft delete padrão do Eloquent | "Existe mas não aparece" é onde nascem vazamento entre tenants e erro de agregação |
| **SD-06** | Sem FK física cruzando fronteira de módulo | FK em tudo | Preserva a estratégia de extração de módulo (`§36.4`) sem migração destrutiva |
| **SD-07** | Valores monetários como **string** no JSON | Número JSON | `float` de JSON perde precisão em trânsito; `DECIMAL` no banco não admite arredondamento |
| **SD-08** *(revista em 1.0.1)* | Deduplicação de oportunidade aberta por **coluna gerada sentinela**: `is_open = CASE WHEN closed_at IS NULL THEN 1 ELSE NULL END` + `UNIQUE (tenant_id, dedupe_hash, is_open)`; conflito tratado como atualização | `UNIQUE (tenant_id, dedupe_hash, closed_at)`; `UNIQUE (tenant_id, dedupe_hash)` puro; lock em Redis | A versão original **não funcionava**: em MySQL, `NULL` não colide em índice único, então N linhas com `closed_at IS NULL` conviveriam. O índice puro mataria o histórico. A sentinela usa a não-colisão de `NULL` a favor: aberta participa da unicidade, fechada sai dela |
| **SD-09** *(revista em 1.0.1; contrato completado em 1.0.2)* | Claim único por **coluna gerada sentinela**: `is_active = CASE WHEN released_at IS NULL THEN 1 ELSE NULL END` + `UNIQUE (opportunity_id, is_active)`; expiração **preenche `released_at`**. O `ClaimManager` colhe o claim temporalmente vencido **em linha**, por `UPDATE` condicional, e retenta o `INSERT` (`§8.3.3`) | `UNIQUE (opportunity_id, released_at)`; lock aplicacional; `status` como discriminador; depender do scheduler para liberar item vencido | Mesmo defeito de MySQL da SD-08 original. Além disso, o modelo anterior permitia claim `expired` com `released_at IS NULL`, que travaria o item para todos os curadores indefinidamente |
| **SD-21** *(1.0.2)* | Recuperação **síncrona** de claim vencido no `ClaimManager`: `ER_DUP_ENTRY` → se `expires_at ≤ now`, `UPDATE … WHERE released_at IS NULL AND expires_at <= NOW(3)` decide o colhedor por `affected_rows`, seguido de retentativa do `INSERT` (máx. 2 ciclos) | Deixar a liberação apenas para o `ExpireStaleClaimsJob`; `SELECT` prévio antes do `INSERT`; encurtar o intervalo do scheduler | Sem isso, um item vencido permanece bloqueado por até um ciclo inteiro do scheduler — e indefinidamente se o job falhar. `SELECT` prévio não sobrevive à concorrência: a constraint `UNIQUE` continua sendo a autoridade final, e o `UPDATE` condicional é o que serializa a colheita entre processos |
| **SD-22** *(1.0.2)* | Exceção restrita à regra "`tenant_id` primeiro": constraint `UNIQUE` de integridade cuja primeira coluna é **PK global já tenant-bound** pode omitir `tenant_id` (`§12.1.1`) | Adicionar `tenant_id` a `uq_rc_active` só para uniformidade visual | A coluna seria redundante: `opportunity_id` já identifica um único tenant, o índice não é usado para descoberta e o isolamento continua garantido pelo global scope. A exceção é restrita por cinco condições cumulativas e **não** vale para índice de consulta |
| **SD-10** | `feedback_records` no módulo Measurement | No módulo Opportunity | `ARCHITECTURE.md §7.2` a lista em Measurement, e F9.2 a consome por lá |
| **SD-11** | Uma linha vigente por `(sujeito, score_type)` em `intelligence_results` | Histórico completo de scores | O histórico necessário já vive em `feedback_records` e `prediction_outcomes`; versionar tudo cresce sem consumidor |
| **SD-12** | `error_pct = NULL` quando `predicted_value = 0` | `0` ou infinito | Número inventado contamina a média de erro — a métrica que dá sentido ao produto |
| **SD-13** | Escopo `webhooks:manage` **não** criado | Criar reservado | Scope existente sugere capacidade existente; webhooks são `CAPABILITY` |
| **SD-14** | Operações administrativas por console, sem HTTP | Endpoints administrativos | Ampliar superfície administrativa antes de MFA (TD-14) aumenta risco sem consumidor |
| **SD-15** | `renewal` permitido como **valor** de `ConversionType` | Proibir a palavra | Mesma regra de `§3.3`: vocabulário como dado é aceitável; como estrutura, não. `RenewalOpportunity` continua fora (D-24) |
| **SD-16** | Extensão PHP `sodium` adicionada à imagem | Só as extensões de `§37.3` | Comparação em tempo constante exigida por `§15` |
| **SD-17** *(1.0.1)* | `opportunity_reviews` **sem** unicidade por oportunidade; histórico multi-linha com `ix_orv_tenant_opportunity_time`. Domain decide se a decisão pode ocorrer; banco preserva o que ocorreu | `UNIQUE (opportunity_id)` | A constraint tornava `adjusted → approved` impossível de registrar e apagava o insumo de `/history`, das estatísticas de curadoria e da calibração de F9.2. Recusar decisão indevida é papel da máquina de estados (`409 already_reviewed`), não do índice |
| **SD-18** *(1.0.1)* | `event_id` de adapter derivado por **UUID v5 namespaced** (`uuid_v5(MKT_ADAPTER_NAMESPACE, application_uuid:source_event:source_event_id)`) | `uuidv7_from(sha256(...))`; hash truncado como UUID; UUID v4 aleatório | UUID v7 declara timestamp nos 48 bits iniciais — preenchê-los com hash produz identificador que mente sobre a própria versão e perde ordenação temporal. UUID v5 é o mecanismo padronizado (RFC 9562 §5.5) para identificador derivado de nome, e é o único que sobrevive a reprocessamento |
| **SD-19** *(1.0.1)* | PII **selada por campo** em `event_records`/`dead_letter_events`: classificação declarativa `x-jmf-pii` no JSON Schema, valores em `payload_sealed` (AEAD com AAD da linha), estrutura preservada em `payload` | Guardar payload em claro; cifrar o payload inteiro; não guardar o bruto | Guardar em claro contradizia a própria política de `§35.3` — `query` é PII e ficaria legível na maior tabela do sistema. Cifrar o payload inteiro impediria diagnóstico, métrica por evento e purga seletiva. A selagem por campo preserva validação, reprocessamento e auditoria, e torna a anonimização um `UPDATE` em vez de uma varredura de JSON |
| **SD-20** *(1.0.1)* | `PublicationMode` mantém os três valores no schema, mas **só `always_review` é ativável** na Foundation; `auto`/`auto_with_limits` → `422 capability_not_available`, sob feature flag de plataforma | Remover os valores do enum; permitir configuração livre | `ROADMAP.md` F7 exige supervisão humana em toda ação comercial relevante. Remover do schema custaria migration quando a capacidade for ligada; permitir configurar entregaria automação que a Foundation não validou. Schema preparado ≠ funcionalidade disponível |

### C.1 Pontos herdados que permanecem abertos

Este documento **não** os resolve — são decisões de produto, registradas no DECISION LOG do `ROADMAP.md`:

| Decisão | Efeito neste documento |
|---|---|
| **D-05** painel web | `§14` já garante que o painel é apenas mais um cliente da API — nenhum endpoint privilegiado existe |
| **D-19** RPO/RTO | `backup_records` tem forma definida (`§10`); os números são de F10.7 |
| **D-14** Seller Intelligence | **Adiada, não bloqueante.** Nenhum quinto Intelligence Domain; `Jmf\Intelligence\Seller` não é reservado; o adapter não a inclui |

**D-06 (modelo de cobrança) saiu desta lista — foi resolvida.** Decisão humana registrada em `ROADMAP.md` v1.1.2, bloco **F0.1-F**, e na ADR `0000-product-decisions-foundation.md`, §6: a métrica comercial principal é **ACP — Active Customer Profiles** (perfis canônicos de clientes únicos com atividade elegível processada no período de cobrança, **tenant-scoped**, contados **uma única vez** por período), e o **volume de eventos processados** é métrica **secundária**, de *fair use* e proteção operacional.

**Efeito deste fechamento neste documento: nenhuma mudança de contrato.** `quota_exceeded` continua documentado e **não emitido** (`§19.2`); `TenantQuota` continua **inexistente** (**TD-18**, cujo gatilho passou a ser a definição real de planos e monetização, e não mais o fechamento de D-06); a métrica de uso por tenant continua em **F10.5**, onde a definição operacional de *atividade elegível* será fechada. Nenhum schema, índice, rota, payload, evento, job ou limite operacional muda por causa de D-06.

### C.2 Inconsistência encontrada e resolvida

Uma única divergência entre `ROADMAP.md` e este documento foi identificada durante a especificação, e está resolvida acima:

> **F2.3** condiciona a visibilidade dos eventos `x.<vertical>.*` a `ModuleActivation`, mas **F1.7** reclassificou `ModuleActivation` como capacidade adiada (**TD-16**). Resolução: **SD-03**. Nenhuma tabela nova, nenhuma decisão arquitetural reaberta, e a regra desaparece naturalmente quando TD-16 for paga.

Registrada aqui para que a implementação de F2.3 não a redescubra como surpresa.

---

## Anexo D — Checklist de conformidade

Verificação final deste documento contra as fontes de verdade.

### D.1 Contra a diretriz obrigatória de Docker

- [x] App PHP/Laravel, Nginx, MySQL 8, Redis, **container dedicado de queue**, **container dedicado de scheduler** — `§39.2`
- [x] `app`, `queue` e `scheduler` reutilizam a **mesma imagem**, mudando apenas o comando — `§39.2`
- [x] Volumes persistentes nomeados, networks internas, health checks, variáveis de ambiente — `§39.1`, `§39.2`, `§39.5`
- [x] Configuração distinta para desenvolvimento (Windows) e produção (VPS Linux) — `§39.4`
- [x] MySQL/Redis **fora** do container da aplicação — `§39.6`, regra 1
- [x] Nenhum dado persistente em filesystem efêmero — `§39.6`, regra 2
- [x] Nenhum segredo em Dockerfile, compose ou repositório — `§35.2`, `§39.6` regra 3
- [x] Docker **não contamina o domínio** — `§5.1`, `§39.6` regra 4, teste em F1.2
- [x] Sem Kubernetes, service mesh ou microsserviços — `§39.6`, regra 7

### D.2 Contra a lista de itens exigidos

| Exigido | Seção |
|---|---|
| estrutura de diretórios · namespaces · domain boundaries | `§3`, `§4` |
| application layer · infrastructure layer · presentation/API layer | `§5` |
| IDs/UUIDs · timestamps · tenant_id · application_id | `§6.1`, `§6.2`, `§6.3` |
| autenticação · autorização · API token · scopes | `§15`, `§16` |
| versionamento `/api/v1` | `§14` |
| request padrão · response envelope · paginação · filtros · sorting | `§17`, `§18` |
| erros · códigos HTTP · validação | `§19`, `§20` |
| idempotency_key · correlation_id · causation_id | `§21`, `§25` |
| event_id · event_version · occurred_at · received_at · payload · metadata | `§25.1`, `§25.2` |
| retry · queues · failed jobs · dead letter strategy | `§29` |
| logging · observabilidade | `§33` |
| transações · commit · rollback | `§31` |
| índices · foreign keys | `§12` |
| cache · audit · LGPD · retenção | `§32`, `§34`, `§36` |
| testes · factories · seeders | `§38` |
| **6 diagramas Mermaid** | `§1.4` (1 · arquitetura geral), `§37.1` (2 · ingestão), `§37.2` (3 · processamento), `§37.3` (4 · Opportunity), `§37.4` (5 · measurement), `§37.5` (6 · feedback loop) |

### D.3 Contra as decisões resolvidas do ROADMAP

- [x] **D-01** vertical piloto Marketplace/Feira — `§11`
- [x] **D-03** retenção 180 dias configurável — `§7.1`, `§36.4`
- [x] **D-04** janelas 30 d / 7 d — `§7.1.1`, `§9.3`
- [x] **D-09** `product.intent_signaled` graduado — `§7.5`, `§26.3`
- [x] **D-12** curadoria operada pelo **tenant**, papel `curator`, sem acesso cross-tenant — `§7.2`, `§8.3.3`, `§16.2`
- [x] **D-13** evento canônico **`catalog.searched`**; nenhuma referência a `product.searched` — `§26.2`, `§26.3`, `§11.1`
- [x] **D-14** Seller Intelligence adiada e não bloqueante; nenhum quinto domínio — `§4.2`, `§11.1`
- [x] **D-15** duas filas com contrato de job invariável — `§29.1`
- [x] **D-16** sem tabela `outbox` — `§31.4`
- [x] **D-17** identity resolution por chave única, reversível — `§7.5`
- [x] **D-20** sandbox como flag em `applications` — `§7.1`
- [x] **D-21** código em inglês, documentação em português — todo o documento
- [x] **D-22** nenhum ML — `§2.2` (dependências rejeitadas), `§37.5`
- [x] **D-24** apenas `customer` e `retention` em `OpportunityType` — `§8.3`
- [x] **D-25** gerador de eventos sintéticos com o mesmo contrato do adapter — `§38.6`

### D.4 Contra os princípios inegociáveis da arquitetura

- [x] Core sem vocabulário de vertical — `§4.4`, com exceções explicitamente listadas
- [x] Dependência aponta para dentro — `§4.3` (Deptrac)
- [x] Todo dado pertence a um tenant — `§6.3`
- [x] Toda escrita externa é idempotente — `§21`
- [x] Todo score é explicável — `§5.4` (`ReasonCollection`), `§8.1.1`
- [x] Toda previsão é confrontável com resultado — `§9.4`
- [x] Regras determinísticas primeiro — `§8.1`, `§8.3.2`
- [x] Docker é execução, não domínio — `§39.6`
- [x] Complexidade progressiva — marcação `[F]`/`[E]`/`[C]` em todo o documento
- [x] Uma vertical de cada vez — `§11`

### D.5 Garantias estruturais revisadas na v1.0.1

- [x] Unicidade de oportunidade aberta **funciona em MySQL** — coluna gerada `is_open`, não `closed_at` nulo — `§8.3`, SD-08
- [x] Unicidade de claim ativo **funciona em MySQL** — coluna gerada `is_active`; expiração preenche `released_at` — `§8.3.3`, SD-09
- [x] Claim vencido **não depende do scheduler** para voltar à fila — `ClaimManager` colhe em linha, com `UPDATE` condicional e retentativa; `UNIQUE` continua a autoridade final — `§8.3.3`, SD-21 *(1.0.2)*
- [x] Histórico de decisões humanas **preservado** — sem `UNIQUE (opportunity_id)`; `adjusted → approved` registra dois fatos — `§8.3.3`, `§9.5`, SD-17
- [x] `event_id` de adapter **determinístico e formalmente especificado** — UUID v5 namespaced, estável em reprocessamento — `§6.1.1`, `§11.1.1`, SD-18
- [x] **Nenhuma PII em claro** em `event_records`, `dead_letter_events`, log, `rejection_detail` ou `error_message` — selagem por campo com classificação `x-jmf-pii` — `§7.4.1`, SD-19
- [x] **Nenhuma publicação automática** na Foundation — `always_review` é o único modo ativável; `auto`/`auto_with_limits` respondem `422 capability_not_available` — `§8.3.1.1`, `§37.3`, SD-20
- [x] Cada garantia acima tem teste obrigatório correspondente — `§38.3.1`

---

**Fim do SYSTEM_DESIGN.md — versão 1.0.4.**

Próximo passo: **F0.1 — Fechamento das decisões de produto pendentes** (`ROADMAP.md`). Nenhuma linha de código antes da aprovação deste documento.

> Este documento é a última etapa documental. A partir daqui, cada subfase do `ROADMAP.md` tem, neste arquivo, o schema, o contrato e o limite que precisa respeitar — e o teste que prova que respeitou.
