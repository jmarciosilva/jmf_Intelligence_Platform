# JMF Intelligence Platform — ARCHITECTURE

**Status:** Arquitetura Técnica — Fundação
**Versão:** 1.1.2
**Data:** 17/08/2026
**Stack:** PHP 8.3+ · Laravel 12 · MySQL 8 · Redis · Nginx · Docker / Docker Compose
**Fonte de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md`
**Documento seguinte:** `ROADMAP.md` → `SYSTEM_DESIGN.md`

**Histórico de revisões**

| Versão | Data | Alteração |
|---|---|---|
| 1.0 | 17/08/2026 | Versão inicial da arquitetura |
| 1.1.2 | 17/08/2026 | **F0.1 — ratificação das decisões de produto.** Catálogo canônico alinhado a **D-13**: o evento de busca passa a ser `catalog.searched`, em grupo próprio (`Catalog`), saindo de `product.*` — total de 22 eventos da classe A preservado. Referências em §4.2 e §5.2 atualizadas; Seller Intelligence marcado como capacidade futura fora da Foundation (**D-14**) |
| 1.1.1 | 17/08/2026 | **Revisão da estratégia Docker (§37), sem alteração de arquitetura.** Comando do worker alinhado às duas filas da Foundation (D-15) em vez das seis nomeadas; `.dockerignore` tornado obrigatório (regra 10); migration retirada do entrypoint de serviço escalável e definida como passo one-shot do deploy (regra 11); limite e rotação de log de container exigidos no compose (regra 12) |
| 1.1 | 17/08/2026 | Stack corrigida para Laravel 12; catálogo canônico de eventos depurado de semântica vertical; regra de promoção ao Core endurecida; princípio de Complexidade Progressiva; escopo de Foundation/MVP; adoção progressiva de verticais; independência dos produtos consumidores reforçada |

> Este documento define **estrutura, limites e regras**. Não define schema final de tabelas, rotas definitivas nem payloads finais — isso pertence ao `SYSTEM_DESIGN.md`. Nenhuma linha de código de aplicação é criada nesta etapa.

---

## Índice

1. [Visão arquitetural geral](#1-visão-arquitetural-geral)
   - 1.5 [Complexidade progressiva — capacidade ≠ requisito](#15-complexidade-progressiva--capacidade-arquitetural--requisito-de-implementação)
   - 1.6 [Foundation / MVP — o menor núcleo que prova o ciclo](#16-foundation--mvp--o-menor-núcleo-que-prova-o-ciclo)
   - 1.7 [Adoção progressiva das verticais](#17-adoção-progressiva-das-verticais)
   - 1.8 [Independência dos produtos consumidores](#18-independência-dos-produtos-consumidores)
2. [Bounded Contexts](#2-bounded-contexts)
3. [Core](#3-core)
4. [Intelligence Domains](#4-intelligence-domains)
5. [Vertical Modules](#5-vertical-modules)
6. [Integration Layer](#6-integration-layer)
7. [Measurement Layer](#7-measurement-layer)
8. [Dependências permitidas](#8-dependências-permitidas)
9. [Dependências proibidas](#9-dependências-proibidas)
10. [Multi-tenancy](#10-multi-tenancy)
11. [Tenant / Organization](#11-tenant--organization)
12. [Applications](#12-applications)
13. [Users e memberships](#13-users-e-memberships)
14. [API Keys](#14-api-keys)
15. [Autenticação](#15-autenticação)
16. [Autorização](#16-autorização)
17. [Event Ingestion](#17-event-ingestion)
18. [Modelo universal de eventos](#18-modelo-universal-de-eventos)
19. [Comunicação síncrona](#19-comunicação-síncrona)
20. [Comunicação assíncrona](#20-comunicação-assíncrona)
21. [Filas](#21-filas)
22. [Jobs](#22-jobs)
23. [Idempotência](#23-idempotência)
24. [Transactions](#24-transactions)
25. [Commit / Rollback](#25-commit--rollback)
26. [Retry](#26-retry)
27. [Audit Log](#27-audit-log)
28. [Observabilidade](#28-observabilidade)
29. [Cache](#29-cache)
30. [Segurança](#30-segurança)
31. [LGPD](#31-lgpd)
32. [API First](#32-api-first)
33. [Versionamento de API](#33-versionamento-de-api)
34. [Estratégia de testes](#34-estratégia-de-testes)
35. [Estrutura sugerida de diretórios](#35-estrutura-sugerida-de-diretórios)
36. [Estratégia para módulos futuros](#36-estratégia-para-módulos-futuros)
37. [Docker desde a fundação](#37-docker-desde-a-fundação)
38. [Decisões arquiteturais (ADR resumido)](#38-decisões-arquiteturais-adr-resumido)

---

## 1. Visão arquitetural geral

### 1.1 Estilo arquitetural escolhido

**Monólito modular, orientado a domínio, API-first, containerizado.**

| Dimensão | Decisão | Motivo |
|---|---|---|
| Topologia | Monólito modular (1 codebase, 1 banco lógico, múltiplos processos) | Time pequeno, domínio ainda em descoberta. Microsserviços aqui seriam custo sem benefício. |
| Runtime | **PHP 8.3+ · Laravel 12** | Produtividade, ecossistema de filas/schedule/testes maduro. Projeto novo iniciado em 2026 nasce na versão corrente do framework, não em uma anterior. |
| Persistência | MySQL 8 (transacional + analítico leve) | Simples, previsível, suficiente até volume real existir. |
| Estado efêmero | Redis (cache, filas, locks, rate limit) | Um único componente resolve quatro necessidades. |
| Borda | Nginx | Terminação HTTP, arquivos estáticos, limites de request. |
| Assíncrono | Laravel Queue sobre Redis, workers em container próprio | Desacopla ingestão de processamento sem broker adicional. |
| Modularização | Pacotes PSR-4 locais em `modules/`, um Service Provider por módulo | Fronteiras explícitas e verificáveis por ferramenta. |
| Escala futura | Um módulo pode ser extraído para serviço próprio **porque** já possui contrato explícito | Evolução incremental, não big-bang. |

**O que deliberadamente NÃO entra na fundação:** Kubernetes, service mesh, message broker dedicado (Kafka/RabbitMQ), event sourcing, CQRS com bancos separados, data warehouse, Machine Learning, repositórios genéricos, interfaces sem segundo implementador.

#### Stack oficial do projeto

| Componente | Versão definida |
|---|---|
| Linguagem | **PHP 8.3+** |
| Framework | **Laravel 12** |
| Banco de dados | **MySQL 8** |
| Cache / filas / locks | **Redis 7** |
| Servidor web | **Nginx** |
| Execução | **Docker + Docker Compose** |

Esta é a stack de referência do JMF Intelligence Platform. Qualquer divergência em outra seção deste documento deve ser lida como erro de redação e corrigida para esta tabela.

### 1.2 Camadas macro

```mermaid
flowchart TB
    subgraph EXT["Aplicações externas (produtos independentes)"]
        A1[LucraOne / PDV]
        A2[Corretora Seguros]
        A3[CRM]
        A4[Feira Esquerda Livre]
        A5[Clube do Salão]
        A6[Curadoria / Afiliados]
    end

    subgraph JMF["JMF INTELLIGENCE PLATFORM"]
        direction TB
        IL["Integration Layer<br/>REST API · SDK · Webhooks · Importers · Connectors"]

        subgraph VM["Vertical Modules"]
            direction LR
            VR[Retail] --- VI[Insurance] --- VC[CRM] --- VMK[Marketplace] --- VB[Beauty] --- VA[Affiliate/Curator]
        end

        subgraph ID["Intelligence Domains"]
            direction LR
            CI[Customer<br/>Intelligence]
            PI[Product<br/>Intelligence]
            MI[Market<br/>Intelligence]
            OI[Opportunity<br/>Intelligence]
        end

        ML["Measurement & Attribution"]

        CORE["CORE<br/>Identity · Multi-Tenancy · Applications · API Keys · AuthN/AuthZ<br/>Event Ingestion · Canonical Entities · Audit · Jobs · Observability"]
    end

    EXT -->|dados e sinais| IL
    IL --> VM
    VM --> CORE
    VM --> ID
    ID --> CORE
    ID --> ML
    ML --> CORE
    IL -->|inteligência consultada| EXT
```

### 1.3 Fluxo de valor (o pipeline do produto)

```mermaid
flowchart LR
    D[DADOS<br/>e SINAIS] --> E[ENTENDIMENTO<br/>normalização + identidade]
    E --> I[INTELIGÊNCIA<br/>scores, segmentos, tendências]
    I --> O[OPORTUNIDADE<br/>score + explicação]
    O --> H{Human<br/>in the loop}
    H -->|aprova/ajusta| AC[AÇÃO]
    H -->|rejeita| FB
    AC --> R[RESULTADO<br/>click, conversão, receita]
    R --> M[MENSURAÇÃO<br/>attribution]
    M --> FB[FEEDBACK<br/>prediction vs reality]
    FB -.->|calibra regras| I
```

### 1.4 Princípios inegociáveis

1. **O Core não conhece nenhuma vertical.** Nem por nome, nem por conceito, nem por coluna.
2. **Dependência aponta para dentro.** Vertical → Intelligence → Core. Nunca o inverso.
3. **Todo dado pertence a um tenant.** Não existe leitura sem contexto de tenant resolvido.
4. **Toda escrita vinda de fora é idempotente.** Reenvio nunca duplica.
5. **Todo score é explicável.** Score sem `reasons` é bug, não feature.
6. **Toda previsão deve ser confrontável com resultado real.** Sem measurement, a inteligência não tem valor.
7. **Regras determinísticas primeiro.** ML só depois de dataset confiável.
8. **Docker é execução, não domínio.** Nenhuma classe de domínio sabe que existe container.
9. **Complexidade progressiva.** Prever uma capacidade não é obrigação de implementá-la agora (§1.5).
10. **Uma vertical de cada vez.** A arquitetura prevê seis módulos; a implementação prova um (§1.7).

### 1.5 Complexidade progressiva — capacidade arquitetural ≠ requisito de implementação

Este documento descreve mecanismos como Transactional Outbox, Identity Resolution, Feature Store, Attribution multi-modelo, PredictionOutcome, Circuit Breaker, Feature Flags, seis filas nomeadas, dead letter com replay, webhooks assinados e versionamento de ruleset. **Todos são corretos e permanecem na arquitetura.** Nenhum deles é, por isso, requisito de entrada em produção.

A arquitetura distingue formalmente dois status para toda capacidade descrita aqui:

| Status | Significado | Obrigação de quem implementa |
|---|---|---|
| **ARCHITECTURAL CAPABILITY** | A arquitetura reserva o lugar, o nome e a fronteira. A decisão de *como* já está tomada; a de *quando* não. | **Não implementar agora.** Apenas não fechar a porta: não criar acoplamento que impeça a introdução futura. |
| **IMMEDIATE IMPLEMENTATION REQUIREMENT** | Faz parte do menor núcleo capaz de provar o ciclo ponta a ponta (§1.6). | **Implementar na Foundation**, com teste. |

**Como ler este documento corretamente:**

> A presença de um mecanismo no ARCHITECTURE.md significa *"quando existir, será assim"*.
> Significa `IMMEDIATE IMPLEMENTATION REQUIREMENT` **apenas** quando listado em §1.6.

**Por que esta distinção existe.** Sem ela, o ROADMAP tende a ler os 38 capítulos como um checklist de pré-requisitos e a Foundation nunca termina. O risco real de uma plataforma de inteligência não é ser simples demais no início — é passar meses construindo infraestrutura sofisticada sem nunca provar que o ciclo `dado → oportunidade → resultado` funciona com dados reais.

**Regra de aplicação:**

1. Toda capacidade marcada como CAPABILITY entra no `ROADMAP.md` com fase declarada — nunca fica implícita.
2. Simplificar uma capacidade na Foundation é permitido; **violar a fronteira arquitetural para simplificar, não**. Exemplo: começar com uma fila só em vez de seis é simplificação legítima; fazer o Core importar um vertical para "resolver rápido" nunca é.
3. Antecipar uma capacidade exige justificativa por dor observada, não por elegância.

**Exemplos de simplificação legítima na Foundation:**

| Capacidade | Forma completa (arquitetura) | Forma mínima aceitável (Foundation) |
|---|---|---|
| Filas | 6 filas nomeadas com workers dedicados | 2 filas (`ingestion`, `default`), mesmo contrato de job |
| Attribution | Modelo plugável, multi-touch | Last-touch fixo, mas gravando a cadeia de touchpoints |
| Identity Resolution | Merge multi-chave, reversível, auditado | Chave única (e-mail ou documento), sem merge automático |
| Feature Store | Tabelas de agregado + snapshots versionados | Consulta direta com cache, contrato de saída idêntico |
| Circuit Breaker | Por conector, com half-open | Timeout + retry limitado |
| Feature Flags | Serviço com escopo por tenant | Configuração por ambiente |
| Webhooks | Entrega assinada com fila própria e replay | **Não implementar** — leitura por API basta |
| Outbox | Relay transacional dedicado | `dispatch()->afterCommit()` |

### 1.6 Foundation / MVP — o menor núcleo que prova o ciclo

O objetivo da primeira implementação **não é cobrir a arquitetura**. É provar, ponta a ponta e com dados reais de **uma** vertical, que este ciclo se fecha:

```mermaid
flowchart LR
    D[DADOS] --> IG[INGESTÃO] --> NO[NORMALIZAÇÃO] --> IN[INTELIGÊNCIA]
    IN --> OP[OPORTUNIDADE] --> AC[AÇÃO] --> RE[RESULTADO]
    RE --> ME[MENSURAÇÃO] --> FB[FEEDBACK]
    FB -.->|calibra| IN
    style D fill:#0b3d2e,color:#fff
    style FB fill:#3d1b45,color:#fff
```

**Enquanto esse ciclo não fecha uma vez, nenhuma capacidade adicional é prioridade.** Um ciclo fechado com poucas capacidades vale mais que dez capacidades sem ciclo.

#### Escopo `IMMEDIATE IMPLEMENTATION REQUIREMENT`

| Área | Mínimo exigido | Referência |
|---|---|---|
| Multi-tenancy | `tenant_id` em toda tabela, contexto resolvido da credencial, global scope, teste de isolamento | §10 |
| Tenant / Application | CRUD mínimo das duas entidades | §11, §12 |
| Autenticação | API Key com hash, escopo por application | §14, §15 |
| Autorização | Checagem de tenant + scope (policies granulares podem vir depois) | §16 |
| Event Ingestion | `POST /v1/events`, envelope validado, store bruto, `202` | §17 |
| Idempotência | `event_id` único + upsert por `external_id` (camadas 2 e 3) | §23 |
| Entidades canônicas | `Customer`, `Product`, `Transaction` — o que a vertical piloto exigir | §3.2 |
| Assíncrono | Fila mínima + worker + retry com backoff | §20, §21, §26 |
| Intelligence | **Um** domínio funcional de ponta a ponta | §4 |
| Explicabilidade | `reasons[]` obrigatório em todo score — **sem simplificação** | §4.1 |
| Opportunity | Detecção, score, publicação, registro de decisão humana | §4.5 |
| Measurement | `conversion.recorded` + `PredictionOutcome` — o suficiente para confrontar previsão e realidade | §7 |
| Audit Log | Eventos de segurança e decisões humanas | §27 |
| Observabilidade | Log estruturado, `correlation_id`, `/health/live`, `/health/ready` | §28 |
| Segurança | TLS, hash de credencial, rate limit básico, sem PII em log | §30 |
| Testes | Isolamento multi-tenant, idempotência, explicabilidade, arquitetura, léxico do Core | §34.2 |
| Docker | app + nginx + mysql + redis + queue + scheduler, imagem única | §37 |

#### Fora do escopo da Foundation (CAPABILITY)

SDK, webhooks de saída, batch import, conectores externos, os outros três Intelligence Domains, atribuição multi-modelo, Feature Store materializado, merge de identidade multi-chave, feature flags por tenant, circuit breaker, seis filas, dead letter com replay em lote, painel web completo, ML de qualquer natureza.

> **Isto não é redução de escopo do produto.** É ordem de construção. Tudo acima permanece na arquitetura e será introduzido pelo `ROADMAP.md`.

### 1.7 Adoção progressiva das verticais

A presença dos seis módulos — Retail, Insurance, CRM, Marketplace, Beauty, Affiliate/Curator — **não significa que serão implementados simultaneamente, nem que existirão como código na Foundation.**

Eles são **bounded contexts previstos**: fronteiras já desenhadas, nomes já reservados, contratos já definidos. Isso é o que impede que a primeira vertical construída "vaze" para dentro do Core por falta de um lugar próprio para morar.

**Regra de sequência:**

```mermaid
flowchart LR
    F["Foundation<br/>Core + 1 Intelligence Domain<br/>+ Opportunity + Measurement mínimo"] --> V1["Vertical piloto<br/>— UMA, real, com dados reais"]
    V1 --> P{"O Core atendeu<br/>sem precisar aprender<br/>vocabulário do setor?"}
    P -->|não| FIX["Corrigir o Core ANTES<br/>de acoplar a segunda vertical"]
    FIX --> V1
    P -->|sim| V2["Segunda vertical<br/>— valida a generalidade"]
    V2 --> VN["Demais verticais<br/>conforme Roadmap"]
```

1. **A Foundation constrói uma vertical, não seis.** As outras cinco existem como decisão arquitetural documentada, não como diretório com código.
2. **A segunda vertical é o verdadeiro teste da arquitetura.** A primeira sempre parece caber; é a segunda que revela se o canônico é realmente universal ou se foi moldado para um setor.
3. **Se a vertical piloto exigir que o Core aprenda vocabulário de setor, o problema é do canônico** — corrige-se o canônico (§36.3) antes de acoplar a próxima.
4. **Nenhuma vertical é acoplada "para constar".** Módulo sem consumidor real é código morto que exige manutenção e distorce decisões.

> A escolha de *qual* vertical é a piloto é decisão de produto e pertence ao `ROADMAP.md`. A arquitetura apenas exige que seja **uma só**, e que tenha dados reais disponíveis.

### 1.8 Independência dos produtos consumidores

**LucraOne, a aplicação da corretora, o CRM, a Feira Esquerda Livre, o Clube do Salão e os sistemas de curadoria/afiliados não fazem parte do JMF Intelligence Platform.** São produtos externos, independentes, com ciclo de vida, banco de dados e roadmap próprios. Eles **alimentam** e **consomem** a plataforma — não vivem dentro dela.

```mermaid
flowchart LR
    subgraph PROD["PRODUTOS INDEPENDENTES — fora da plataforma"]
        P1[LucraOne<br/>PDV · estoque · fiscal · pagamentos]
        P2[Corretora<br/>apólices · cotações · renovações]
        P3[CRM<br/>pipeline · tarefas · funil]
        P4[Feira Esquerda Livre<br/>catálogo · checkout · vendedores]
        P5[Clube do Salão<br/>agenda · profissionais]
        P6[Curadoria/Afiliados<br/>links · providers]
    end
    subgraph JMF["JMF INTELLIGENCE PLATFORM"]
        J["Recebe sinais · interpreta · pontua<br/>detecta oportunidade · recomenda ação · mede resultado"]
    end
    PROD -->|dados e sinais| JMF
    JMF -->|inteligência, oportunidades, recomendações| PROD
    style JMF fill:#0b3d2e,color:#fff
```

**O JMF Intelligence Platform NÃO deve se tornar:**

| ❌ Não é | Porque isso pertence a |
|---|---|
| ERP ou PDV | LucraOne |
| CRM operacional | O CRM |
| Sistema de corretora | A aplicação da corretora |
| Marketplace | Feira Esquerda Livre |
| Sistema de agendamento | Clube do Salão |
| Plataforma operacional de afiliados | Os sistemas de curadoria |
| CMS ou plataforma de publicação | Nenhum destes |

**Teste prático diante de qualquer requisito novo:**

> *"Isto é interpretar dados, ou é operar o negócio?"*
> Operar → pertence à aplicação consumidora. Interpretar → pode pertencer ao JMF.

Casos concretos: emitir NFC-e, controlar estoque, marcar horário na agenda, mover card no funil, emitir apólice e processar pagamento são **operação** — ficam fora. Dizer que este cliente tem 82% de risco de churn, que esta categoria cresceu 40% em sete dias e que existe uma oportunidade de R$ 3.400 nesta base é **interpretação** — é o JMF.

**Consequência arquitetural direta:** o JMF nunca é a fonte de verdade operacional de nada. Ele guarda uma *projeção canônica* dos dados que recebe, o suficiente para interpretar. Se um dado só serve para operar e nunca para interpretar, ele **não deve ser ingerido** — princípio que também sustenta a minimização exigida pela LGPD (§31).

---

## 2. Bounded Contexts

Cada contexto tem **linguagem própria**, **dono único do seu dado** e **contrato público explícito**. Nada de banco compartilhado entre contextos por acesso direto a tabelas alheias — a comunicação interna acontece por *contratos de aplicação* (interfaces publicadas), não por join oportunista.

```mermaid
flowchart TB
    subgraph L3["L3 — VERTICAL CONTEXTS (tradutores de negócio)"]
        RET[Retail]
        INS[Insurance]
        CRM[CRM]
        MKT[Marketplace]
        BEA[Beauty]
        AFF[Affiliate / Curator]
    end

    subgraph L2["L2 — INTELLIGENCE CONTEXTS"]
        CUS[Customer Intelligence]
        PRO[Product Intelligence]
        MAR[Market Intelligence]
        OPP[Opportunity Intelligence]
        MEA[Measurement & Attribution]
    end

    subgraph L1["L1 — CORE CONTEXTS"]
        IDN[Identity & Access]
        TEN[Tenancy]
        ING[Ingestion]
        CAN[Canonical Data]
        PLT[Platform Services<br/>audit · jobs · cache · observability]
    end

    L3 --> L2
    L3 --> L1
    L2 --> L1
    CUS --> OPP
    PRO --> OPP
    MAR --> OPP
    OPP --> MEA
    MEA --> CUS
    MEA --> PRO
    MEA --> MAR
```

### 2.1 Mapa de contextos

| Contexto | Camada | Responsabilidade | Não é responsável por |
|---|---|---|---|
| **Tenancy** | Core | Tenant, Application, isolamento, quotas | Regras de negócio de qualquer vertical |
| **Identity & Access** | Core | Users, memberships, API Keys, AuthN, AuthZ | Perfis comerciais, funil de vendas |
| **Ingestion** | Core | Receber, validar, deduplicar e enfileirar eventos/dados | Interpretar semântica de negócio vertical |
| **Canonical Data** | Core | Entidades canônicas: Customer, Product, Transaction, Signal, Session, Identity resolution | Apólice, NFC-e, agenda, SKU de marketplace |
| **Platform Services** | Core | Audit log, jobs, cache, feature flags, observabilidade, outbox | Qualquer decisão de negócio |
| **Customer Intelligence** | Intelligence | 360, RFM, segmentos, engagement, churn, LTV, propensão, NBA | Onde o cliente foi cadastrado |
| **Product Intelligence** | Intelligence | Performance, afinidade, matching, recomendação, demanda | Estoque, preço operacional, fiscal |
| **Market Intelligence** | Intelligence | Sinais externos, watchlists, trends, purchase intent, sazonalidade | Fonte específica (é conector) |
| **Opportunity Intelligence** | Intelligence | Oportunidade, scoring, prioridade, explicação, lifecycle, curadoria humana | Executar a ação comercial |
| **Measurement & Attribution** | Intelligence/Measurement | Impressions, clicks, conversions, revenue, commission, attribution, feedback | Emitir cobrança ou pagar comissão |
| **Verticais (6)** | Vertical | Traduzir vocabulário do produto ↔ linguagem canônica; regras específicas do setor | Alterar semântica do Core |

### 2.2 Relações entre contextos (padrões DDD aplicados)

| Relação | Padrão | Implicação prática |
|---|---|---|
| Aplicação externa → Vertical | **Anti-Corruption Layer** | O vertical traduz `Apólice`/`NFC-e`/`Agendamento` para `transaction`, `customer`, `product`. O termo estrangeiro morre na fronteira. |
| Vertical → Core | **Conformist** | O vertical se adapta ao modelo canônico do Core. O Core não negocia. |
| Vertical → Intelligence | **Customer/Supplier** | O vertical consome scores/oportunidades por contrato versionado. |
| Intelligence → Core | **Shared Kernel mínimo** | Apenas value objects e contratos publicados em `Core\Contracts`. |
| Opportunity → Customer/Product/Market | **Customer/Supplier** | Opportunity consome sinais, nunca lê tabelas internas dos outros. |
| Measurement → Intelligence | **Published Language** | Eventos de resultado alimentam a calibração. |

---

## 3. Core

### 3.1 Composição

```mermaid
flowchart TB
    subgraph CORE["JMF INTELLIGENCE CORE"]
        direction TB
        subgraph T["Tenancy"]
            T1[Tenant / Organization]
            T2[Application]
            T3[Quotas & Limits]
        end
        subgraph I["Identity & Access"]
            I1[User]
            I2[Membership]
            I3[Role / Permission]
            I4[API Key / Token]
        end
        subgraph G["Ingestion"]
            G1[Event Endpoint]
            G2[Envelope Validator]
            G3[Idempotency Guard]
            G4[Raw Event Store]
            G5[Dispatcher]
        end
        subgraph C["Canonical Data"]
            C1[Customer]
            C2[Product]
            C3[Transaction / TransactionItem]
            C4[Session]
            C5[ExternalSignal]
            C6[Interaction]
            C7[Identity Resolution]
        end
        subgraph P["Platform Services"]
            P1[Audit Log]
            P2[Job Runtime]
            P3[Outbox]
            P4[Cache Registry]
            P5[Observability]
            P6[Feature Flags]
        end
    end
```

### 3.2 Entidades canônicas do Core

| Entidade | Chave natural | Observação |
|---|---|---|
| `Tenant` | `slug` | Raiz de isolamento. |
| `Application` | `tenant_id` + `slug` | Um produto conectado (LucraOne, CRM, etc.). |
| `User` | `email` global | Pessoa física; participa de tenants via membership. |
| `Membership` | `tenant_id` + `user_id` | Papel do usuário dentro do tenant. |
| `ApiKey` | `prefix` | Credencial de máquina, sempre ligada a uma Application. |
| `Customer` | `tenant_id` + `application_id` + `external_id` | Pessoa/empresa do cliente do tenant. Identidade resolvida por `identity_keys`. Carrega `lifecycle_stage` genérico — é o que absorve "lead"/"prospect" sem importar o termo. |
| `Product` | `tenant_id` + `application_id` + `external_id` | Item ofertável genérico: bem, serviço, plano, contrato ou procedimento. |
| `Transaction` | `tenant_id` + `application_id` + `external_id` | Troca econômica, em qualquer estágio (`status`) e natureza (`kind`). É o que absorve cotação, proposta, venda, atendimento e contrato. |
| `Interaction` | `tenant_id` + `application_id` + `external_id` | Contato registrado entre a empresa e o cliente, com `channel` e `direction`. Presente em 5 das 6 verticais previstas, com semântica idêntica. |
| `Session` | `tenant_id` + `session_id` | Agrupa eventos comportamentais. |
| `ExternalSignal` | `tenant_id` + `source` + `signal_key` + `captured_at` | Sinal de fora da empresa. |
| `EventRecord` | `tenant_id` + `event_id` | Registro imutável de ingestão. |
| `AuditEntry` | `id` | Append-only. |

**Regra de vocabulário do Core.** O Core só admite substantivos **universais**. A presença do conceito em três ou mais verticais é condição *necessária*, não *suficiente* — o critério completo está em §36.3. Teste prático de primeira barreira: *"Isto faria sentido para um PDV, uma corretora e um salão de beleza, com o mesmo significado?"* Se for preciso explicar o termo citando um setor, o conceito é do módulo.

### 3.3 Termos proibidos dentro de `modules/Core`

**Vocabulário de setor (produtos e operações):**
`nfce`, `nfe`, `sped`, `apolice`, `policy` **(proibição semântica — somente no sentido de apólice de seguro; ver notas de exceção)**, `sinistro`, `cobertura`, `plano_saude`, `corretor`, `agendamento_salao`, `profissional_salao`, `magalu`, `amazon`, `mercadolivre`, `shopee`, `afiliado`, `affiliate`, `comissao_afiliado`, `vendedor_marketplace`, `seller`, `pipeline`, `funil`.

**Vocabulário de processo comercial de setor** *(adicionado na v1.1, ao depurar o catálogo de eventos — §18.3)*:
`lead`, `proposal`, `proposta`, `quote`, `cotacao`, `appointment`, `agendamento`, `cart`, `carrinho`, `checkout`, `wishlist`, `renewal`, `renovacao`, `claim`.

> Isto será verificado por **teste automatizado de arquitetura** (ver §34.4), não por revisão humana. A verificação cobre nomes de classe, tabela, coluna, evento canônico, rota e constante dentro de `modules/Core`.
> Notas de exceção, todas justificadas:
> - `commission` existe no **Measurement** como métrica genérica de receita de terceiro; o que é proibido é a *regra de comissionamento de um provider específico*.
> - `offer` é permitido como **valor** de `transaction.kind`, porque descreve um estágio econômico universal — não é o substantivo "proposta comercial de seguro".
> - `quote_requested` é permitido como **valor** de `intent_type` pelo mesmo motivo: é um dado, não um conceito estrutural do Core.
> - `cart_added` é permitido como **valor** de `intent_type`, pela mesma regra (**D-10**). O que permanece proibido é `cart` como **conceito ou estrutura** — classe, tabela, coluna ou evento canônico.
> - **`policy` — a proibição é *semântica*, não lexical.** O que está proibido é `policy` no sentido de **apólice de seguro**, e esse sentido já é barrado lexicalmente por `apolice`. A palavra permanece **permitida** no sentido técnico de política da plataforma, inclusive dentro de `modules/Core`: `Policy` de autorização por recurso (§16), `CustomerPolicy`, `TenantPolicy`, `ApplyRetentionPolicyJob`, `retention_policies`. Por isso `policy` **não** consta de `docs/glossary/forbidden-core-terms.txt` — ausência deliberada, não omissão.
> - A regra vale para **nomes de conceito**, não para valores de enum preenchidos pelo tenant. Vocabulário como dado é aceitável; vocabulário como estrutura, não.

### 3.4 Extensibilidade sem contaminação

Quando um vertical precisa guardar algo que o Core não tem:

| Necessidade | Solução | Não fazer |
|---|---|---|
| Campo extra em Customer | `attributes` JSON versionado por *namespace do módulo* (`{"insurance": {...}}`) | Adicionar coluna `apolice_numero` no Core |
| Entidade inteiramente própria | Tabela no próprio módulo, com FK para o ID canônico | Estender a tabela do Core |
| Evento próprio | Evento com namespace `x.<vertical>.` | Poluir o catálogo canônico |
| Score próprio do setor | `score_type` registrado pelo módulo no Scoring Registry | Hardcode de tipo no Core |

---

## 4. Intelligence Domains

Todos os domínios de inteligência seguem o **mesmo esqueleto**, o que reduz custo cognitivo e torna a plataforma previsível:

```mermaid
flowchart LR
    IN[Inputs<br/>eventos + entidades canônicas] --> FE[Feature Builders<br/>agregações determinísticas]
    FE --> ST[Feature Store<br/>tabelas de agregado + snapshots]
    ST --> SC[Scorers / Rules<br/>determinísticos e versionados]
    SC --> OUT[Outputs<br/>score + reasons + confidence + computed_at]
    OUT --> API[Read API]
    OUT --> EV[Domain Events<br/>score.updated]
```

### 4.1 Contrato comum de um resultado de inteligência

Todo resultado produzido por qualquer domínio carrega, obrigatoriamente:

| Campo | Descrição |
|---|---|
| `subject_type` / `subject_id` | Sobre quem/o quê é o resultado |
| `score_type` | Ex.: `customer.churn_risk`, `market.trend`, `opportunity.priority` |
| `value` | Número normalizado 0–100 (ou faixa declarada) |
| `confidence` | 0–1, derivado de volume e recência de dados |
| `reasons[]` | Lista `{code, label, direction(+/-), weight, evidence}` |
| `ruleset_version` | Versão do conjunto de regras que produziu o valor |
| `inputs_digest` | Hash das features usadas — permite reprodutibilidade |
| `computed_at` / `valid_until` | Frescor e expiração |

**Sem `reasons` não existe resultado publicável.** Esta é a materialização da *Explainable Intelligence* da visão (§12 do PRODUCT_VISION).

### 4.2 Customer Intelligence

- **Inputs (somente canônicos — §18.4):** `customer.*`, `transaction.*` (todos os `kind`, inclusive `service` e `contract`), `product.viewed`, `catalog.searched`, `product.intent_signaled`, `customer.interaction_recorded`, `session.*`.
- **Features:** recência, frequência, valor monetário, ticket médio, intervalo médio entre compras, diversidade de categorias, engajamento por canal, tempo desde última interação.
- **Saídas:** `customer.rfm`, `customer.engagement`, `customer.churn_risk`, `customer.purchase_propensity`, `customer.ltv`, `customer.return_forecast`, `customer.segment`, `customer.next_best_action`, `customer.next_best_product`, `customer.reactivation`, `customer.product_affinity`.
- **Nota de fundação:** LTV inicial é **histórico + projeção simples por coorte**, não modelo probabilístico.

### 4.3 Product Intelligence

- **Inputs (somente canônicos — §18.4):** `product.*`, `transaction.*`, catálogo canônico.
- **Features:** views, funil `viewed → intent_signaled → transaction.completed`, velocidade de venda, coocorrência em cesta, curva de crescimento, elasticidade observada.
- **Saídas:** `product.performance`, `product.popularity`, `product.affinity`, `product.related`, `product.emerging`, `product.cross_sell`, `product.upsell`, `product.demand`, `product.match`.
- **Product Matching:** normalização de texto → chaves de bloqueio (marca+modelo+atributos) → similaridade (trigram/Jaccard + regras) → score de match + revisão humana acima de ambiguidade. Sem embeddings/ML na fundação.

### 4.4 Market Intelligence

- **Inputs:** `ExternalSignal` (keywords, hashtags, buscas, catálogos, fontes públicas, providers autorizados) + comparação com sinais internos.
- **Features:** volume, crescimento (Δ 7/30/90d), recorrência, estabilidade, sazonalidade, aceleração.
- **Saídas:** `market.trend`, `market.purchase_intent`, `market.seasonality`, `market.watchlist_alert`, `market.internal_vs_external_gap`.
- **Snapshots:** toda métrica de mercado é gravada como *snapshot temporal imutável* — tendência exige série histórica.

### 4.5 Opportunity Intelligence

O domínio de convergência. **Consome os três domínios anteriores + os resultados do Measurement (§8.1) — e nada mais.** Em particular, nunca consome um vertical.

```mermaid
stateDiagram-v2
    [*] --> detected: regra dispara
    detected --> scored: score + reasons + value
    scored --> pending_review: exige humano
    scored --> published: auto-publicável (tipo de baixo risco)
    pending_review --> approved
    pending_review --> rejected
    pending_review --> adjusted
    adjusted --> approved
    approved --> published
    published --> acted: ação registrada
    acted --> measured: resultado atribuído
    measured --> closed_won
    measured --> closed_lost
    published --> expired: valid_until vencido
    rejected --> [*]
    closed_won --> [*]
    closed_lost --> [*]
    expired --> [*]
```

**Anatomia obrigatória de uma Opportunity** (responde às 7 perguntas da visão):

| Pergunta | Campo |
|---|---|
| WHAT | `type`, `title`, `summary` |
| WHY | `reasons[]`, `ruleset_version`, `evidence[]` |
| WHO | `subject_type`, `subject_id`, `related[]` |
| WHEN | `urgency`, `valid_until`, `detected_at` |
| VALUE | `estimated_value`, `currency`, `value_basis` |
| ACTION | `recommended_action`, `action_channel`, `action_payload` |
| RESULT | `outcome`, `measured_result_id`, `prediction_vs_reality` |

**Tipos suportados na Foundation — exatamente dois (D-24):**

| Tipo | Valor de `OpportunityType` | Subtipos |
|---|---|---|
| `CustomerOpportunity` | `customer` | `reactivation` · `intent_not_converted` |
| `RetentionOpportunity` | `retention` | — |

**Fora da Foundation, como capacidade futura:** `ProductOpportunity`, `SalesOpportunity`, `RenewalOpportunity`, `CrossSellOpportunity`, `UpsellOpportunity`, `RecommendationOpportunity` e `TrendOpportunity`. Dependem de F4/F5 ou de consumidor que ainda não existe e, por decisão de **D-24**, **não existem na Foundation — nem como valor de enum, nem como classe vazia "para o futuro"**.

O catálogo é **registrável**: um módulo declara um tipo novo pelo `OpportunityTypeRegistry`, sem alterar o Core, quando o tipo tiver consumidor real.

### 4.6 Onde ficam as regras

Regras de scoring vivem em **rulesets versionados e declarativos** (arquivo de configuração do domínio + classe de avaliação), nunca espalhadas em controllers ou jobs. Trocar peso de regra é mudança de configuração + nova `ruleset_version`, com resultados antigos preservados para comparação.

---

## 5. Vertical Modules

### 5.1 Papel de um módulo vertical

Um vertical é, essencialmente, **três coisas**:

1. **Tradutor (ACL):** vocabulário do produto → linguagem canônica.
2. **Enriquecedor:** regras e features específicas do setor, guardadas no próprio módulo.
3. **Apresentador:** endpoints e payloads no dialeto que aquele produto entende.

```mermaid
flowchart LR
    APP[Aplicação externa] -->|payload no dialeto do setor| TR[Translator / ACL<br/>do módulo vertical]
    TR -->|eventos e entidades canônicas| CORE[Core Ingestion]
    CORE --> INT[Intelligence Domains]
    INT --> PRES[Presenter do módulo vertical]
    PRES -->|resposta no dialeto do setor| APP
    TR -.->|dados específicos do setor| MOD[(Tabelas próprias<br/>do módulo)]
    MOD --> PRES
```

### 5.2 Os seis módulos

> **Previstos, não simultâneos.** Os seis módulos abaixo são *bounded contexts reservados* (§1.7). A Foundation implementa **uma** vertical piloto; as demais existem aqui como fronteira documentada — nome, tradução e propriedade de dados já decididos — para que a primeira construída não vaze para o Core por falta de lugar próprio. Um módulo só passa a existir como código quando tem consumidor real e dados reais.

| Módulo | Produto de referência | Traduz para canônico | Guarda no próprio módulo | Entrega |
|---|---|---|---|---|
| **Retail Intelligence** | LucraOne / SaaS PDV | Customer, Product, Sale→Transaction, SaleItem, Price, Payment, Store→Application/Location | Estoque de referência, dados fiscais que forem necessários | Customer Score, RFM, segmentação, produtos relacionados, propensão de recompra, churn, NBP, cross/upsell, tendências, oportunidades |
| **Insurance Intelligence** | Corretoras / planos de saúde | Lead→`customer` (`stage: prospect`), Company→`customer` (PJ), Quote/Proposal→`transaction` (`kind: offer`, `status: pending`), Policy→`transaction` (`kind: contract`), Renewal→novo `transaction`, Interaction→`customer.interaction_recorded`, Commission→Measurement | Apólice, cobertura, vigência, sinistro, plano, corretor, `x.insurance.*` | Lead Score, propensão de fechamento, produto recomendado, cross/upsell, risco de perda, probabilidade de renovação, gaps de cobertura, prioridade comercial |
| **CRM Intelligence** | CRM operacional | Lead→`customer` (`stage: prospect`), Contact→`customer`, Interaction→`customer.interaction_recorded`, Salesperson→ator do evento | Pipeline, stage, task, ownership, `x.crm.*` | Lead Score, Opportunity Score, propensão, prioridade, NBA, risco de abandono, recomendação, segmentação |
| **Marketplace Intelligence** | Feira Esquerda Livre | view→`product.viewed`, search→`catalog.searched`, favorite/cart/checkout→`product.intent_signaled` (graduado), remoção→`product.intent_withdrawn`, purchase→`transaction.completed` | Seller, carrinho, catálogo e categorias próprias, `x.marketplace.*` | Recomendação, tendências do marketplace, **Seller Intelligence** *(capacidade futura do módulo completo — D-14, fora da Foundation)*, gargalos de conversão, oportunidades |
| **Beauty Intelligence** | Clube do Salão | Customer, Salon→Application/Location, Service→`product` (`type: service`), Appointment→`transaction` (`kind: service`), Purchase→`transaction`, Cancellation/no-show→`transaction.cancelled` + `cancellation_reason` | Profissional, agenda, duração, cadeira/sala, `x.beauty.*` | Previsão de retorno, risco de abandono, reativação, próximo serviço provável, produto recomendado, frequência, ticket médio, LTV, cross-sell |
| **Affiliate / Curator Intelligence** | Curadoria e afiliados | `signal.captured`, `product.*` (catálogo do provider), `click.recorded` / `conversion.recorded` com `channel: affiliate` | Provider, credenciais, deep links, regras de comissão, fila de curadoria, `x.affiliate.link.generated` | Product Opportunity, matching, recomendação curada, link, click, conversão, receita/comissão, feedback |

### 5.3 Providers de afiliados

Magalu, Amazon, Mercado Livre, Shopee e catálogos próprios são **implementações de uma interface `ProviderConnector` do módulo Affiliate**, registradas em runtime. Adicionar um provider é adicionar uma classe + configuração — **zero alteração no Core, zero migration no Core**.

```mermaid
flowchart TB
    PC[ProviderConnector<br/>interface do módulo Affiliate]
    PC --> P1[MagaluConnector]
    PC --> P2[AmazonConnector]
    PC --> P3[MercadoLivreConnector]
    PC --> P4[ShopeeConnector]
    PC --> P5[OwnCatalogConnector]
    P1 & P2 & P3 & P4 & P5 --> REG[Provider Registry<br/>por tenant, com credenciais cifradas]
```

### 5.4 Anatomia interna padrão de um módulo

Todo módulo — Core, Intelligence ou Vertical — tem a mesma forma:

```
modules/<Nome>/
├── Contracts/          # o que o módulo PUBLICA (interfaces + DTOs). Único ponto importável por outros.
├── Domain/             # entidades, value objects, regras puras. Sem framework, sem HTTP, sem Eloquent.
├── Application/        # casos de uso, handlers, orquestração, transações
├── Infrastructure/     # persistência, clientes HTTP, adapters, cache
├── Http/               # controllers, requests, resources, rotas do módulo
├── Console/            # comandos artisan do módulo
├── Jobs/               # jobs enfileiráveis
├── Database/           # migrations e seeders do módulo
├── Config/             # configuração e rulesets
├── Tests/              # unit, integration, contract
└── <Nome>ServiceProvider.php
```

**Regra de importação:** um módulo só pode importar de `OutroModulo\Contracts\*`. Importar `Domain`, `Application` ou `Infrastructure` alheios é violação de arquitetura e falha o build.

---

## 6. Integration Layer

### 6.1 Superfícies de integração

```mermaid
flowchart LR
    subgraph IN["ENTRADA"]
        R1[REST API<br/>write]
        R2[Batch Import<br/>CSV/NDJSON]
        R3[Connectors<br/>pull agendado]
        R4[SDK]
    end
    subgraph GATE["BORDA DA PLATAFORMA"]
        AUTH[AuthN + AuthZ]
        RL[Rate Limit]
        VAL[Schema Validation]
        IDEM[Idempotency Guard]
    end
    subgraph OUT["SAÍDA"]
        Q1[REST API<br/>read]
        Q2[Webhooks]
        Q3[Export]
        Q4[SDK]
    end
    IN --> GATE --> CORE[(Core)]
    CORE --> OUT
```

| Superfície | Quando usar | Fase |
|---|---|---|
| **REST API (write)** | Eventos e entidades em tempo quase-real | Fundação |
| **REST API (read)** | Consulta de scores, segmentos, oportunidades | Fundação |
| **Batch Import** | Carga inicial, backfill, catálogos grandes | Fase 2 |
| **Webhooks (out)** | Notificar aplicação quando oportunidade/score muda | Fase 6 |
| **Connectors (pull)** | Fontes externas de mercado e providers | Fase 4 |
| **SDK** | Conveniência sobre a REST API — **não** um canal próprio | Fase 10 |

**O SDK nunca terá capacidade que a API não tenha.** Ele é açúcar, não porta dos fundos.

### 6.2 Contrato de saída de webhook

Entrega assinada (HMAC-SHA256 sobre o corpo, header `X-JMF-Signature`), com `event_id`, timestamp e retentativa exponencial. O consumidor deve tratar entrega **at-least-once** — a assinatura + `event_id` permitem deduplicação do lado dele. Fila própria, isolada do restante do sistema, para que um consumidor lento não afete ingestão.

### 6.3 Regra de ouro da camada de integração

> A Integration Layer é a **única** parte da plataforma autorizada a conhecer formatos estrangeiros. Um JSON no dialeto de um cliente jamais atravessa a borda inalterado.

---

## 7. Measurement Layer

### 7.1 Por que é camada de primeira classe

A visão define a métrica de sucesso como *"a previsão estava correta?"*. Isso só é respondível se o resultado real for capturado com a mesma seriedade que o dado de entrada. Measurement é, portanto, **camada estrutural**, não relatório.

```mermaid
flowchart LR
    PRED[Prediction<br/>score + reasons + valor estimado] --> ACT[Action<br/>oportunidade publicada / usada]
    ACT --> IMP[Impression]
    IMP --> CLK[Click]
    CLK --> CNV[Conversion]
    CNV --> REV[Revenue / Commission]
    REV --> ATR[Attribution]
    ATR --> PVR[Prediction vs Reality]
    PVR --> CAL[Calibração de rulesets]
    CAL -.-> PRED
```

### 7.2 Entidades

| Entidade | Conteúdo |
|---|---|
| `Impression` | oportunidade/recomendação exibida, contexto, timestamp |
| `Click` | interação, origem, destino, sessão |
| `Conversion` | transação atribuída, valor, moeda, tipo |
| `RevenueRecord` | receita bruta, líquida, comissão (genérica) |
| `AttributionRecord` | `touchpoints[]`, modelo aplicado, crédito por touchpoint |
| `PredictionOutcome` | `prediction_id`, `predicted_value`, `actual_value`, `error`, janela |
| `FeedbackRecord` | decisão humana (aprovou/rejeitou/ajustou) + motivo |

### 7.3 Modelo de atribuição

Fundação: **last-touch com janela configurável por tenant** (padrão 30 dias para conversão, 7 dias para click). O modelo é **plugável** (`AttributionModel` interface) — first-touch, linear e time-decay entram depois **sem** alterar as tabelas, porque o `AttributionRecord` guarda a cadeia de touchpoints inteira, não apenas o vencedor.

### 7.4 Feedback loop

`PredictionOutcome` agregado por `score_type` + `ruleset_version` produz calibração (erro médio, viés, taxa de acerto por faixa). Isso é o que, mais tarde, torna ML viável e **auditável** — sem esse histórico, ML seria adivinhação com prestígio.

---

## 8. Dependências permitidas

```mermaid
flowchart TB
    V["Vertical Modules<br/>(Retail, Insurance, CRM, Marketplace, Beauty, Affiliate)"]
    I["Intelligence Domains<br/>(Customer, Product, Market, Opportunity)"]
    M["Measurement & Attribution"]
    C["Core"]

    V -->|✅| I
    V -->|✅| M
    V -->|✅| C
    I -->|✅| C
    I -->|✅ Opportunity → Customer/Product/Market| I
    M -->|✅| C
    I -->|✅ leitura de outcomes| M
    C -->|❌ nunca| V
    C -->|❌ nunca| I
    C -->|❌ nunca| M

    style C fill:#0b3d2e,color:#fff
    style V fill:#3d2e0b,color:#fff
```

### 8.1 Matriz de dependência (linha depende de coluna)

| ↓ depende de → | Core | Customer I. | Product I. | Market I. | Opportunity I. | Measurement | Verticais |
|---|:--:|:--:|:--:|:--:|:--:|:--:|:--:|
| **Core** | — | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Customer Intelligence** | ✅ | — | ❌ | ❌ | ❌ | ✅ (outcomes) | ❌ |
| **Product Intelligence** | ✅ | ❌ | — | ❌ | ❌ | ✅ (outcomes) | ❌ |
| **Market Intelligence** | ✅ | ❌ | ❌ | — | ❌ | ✅ (outcomes) | ❌ |
| **Opportunity Intelligence** | ✅ | ✅ | ✅ | ✅ | — | ✅ | ❌ |
| **Measurement** | ✅ | ❌ | ❌ | ❌ | ✅ (referência de predição) | — | ❌ |
| **Verticais** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ entre si |

✅ = permitido, **sempre e apenas via `Contracts`**.

### 8.2 Comunicação lateral entre iguais

`Customer Intelligence` e `Product Intelligence` **não se importam mutuamente**. Quando precisam se cruzar (ex.: afinidade cliente-produto), o cruzamento acontece:

- por **eventos de domínio** (`customer.score_updated`, `product.score_updated`) consumidos por um builder próprio; ou
- por **orquestração no Opportunity Intelligence**, que é o ponto legítimo de convergência.

Verticais **não conversam entre si**. Se dois verticais precisam do mesmo comportamento, esse comportamento subiu de nível: vira Intelligence ou Core.

---

## 9. Dependências proibidas

| # | Proibição | Por quê | Como é detectado |
|---|---|---|---|
| 1 | Core importar qualquer `modules/Verticals/*` | Inverte a arquitetura | Teste de arquitetura (build falha) |
| 2 | Core importar qualquer Intelligence Domain | Core precisa ser instalável sozinho | Teste de arquitetura |
| 3 | Core conter vocabulário vertical (§3.3) | Contamina o núcleo | Teste lexical em `modules/Core` |
| 4 | Vertical importar `Domain`/`Infrastructure` de outro módulo | Acoplamento invisível | Teste de arquitetura |
| 5 | Vertical importar outro Vertical | Cria grafo emaranhado | Teste de arquitetura |
| 6 | Domain importar Eloquent, Facade, Request, Job, Cache | Domínio deve ser puro e testável sem framework | Teste de arquitetura |
| 7 | Qualquer código de domínio referenciar Docker/infra | Docker é execução (diretriz obrigatória) | Revisão + teste lexical |
| 8 | Query sem contexto de tenant em tabela multi-tenant | Vazamento entre tenants | Global scope + teste de isolamento |
| 9 | Migration de vertical alterando tabela do Core | Quebra o contrato de propriedade de dados | Convenção + revisão de migrations por diretório |
| 10 | Controller conter regra de negócio | Impede teste e reuso | Revisão + limite de complexidade |
| 11 | Chamada HTTP externa dentro de transação de banco | Trava conexão e corrompe atomicidade | Revisão + teste de integração |
| 12 | Segredo real em Dockerfile/compose/repositório | Vazamento de credencial | Scanner de segredos no CI |
| 13 | PII em log | LGPD | Redator de logs + teste |
| 14 | Provider de afiliado citado no Core | Vertical no núcleo | Teste lexical |

### 9.1 Exemplo concreto do erro que estamos prevenindo

```mermaid
flowchart LR
    subgraph ERRADO["❌ ERRADO — o que não repetiremos"]
        CO1[Core] --> AP[Tabela apolices]
        CO1 --> NF[Serviço NFC-e]
        CO1 --> MG[MagaluClient]
    end
    subgraph CERTO["✅ CERTO"]
        CO2[Core<br/>Transaction · Customer · Product] 
        INS2[Insurance Module] --> CO2
        INS2 --> AP2[Tabela apolices<br/>dentro do módulo]
        RET2[Retail Module] --> CO2
        RET2 --> NF2[NFC-e fica no LucraOne<br/>fora da plataforma]
        AFF2[Affiliate Module] --> CO2
        AFF2 --> MG2[MagaluConnector<br/>dentro do módulo]
    end
```

---

## 10. Multi-tenancy

### 10.1 Estratégia

**Banco único, schema único, discriminador `tenant_id` em toda tabela de dados.**

| Alternativa | Avaliação | Decisão |
|---|---|---|
| Banco por tenant | Isolamento máximo, custo operacional e de migration alto | ❌ Não na fundação |
| Schema por tenant | Migrations multiplicadas, MySQL não favorece | ❌ |
| **Coluna discriminadora** | Simples, um conjunto de migrations, isolamento por disciplina + teste | ✅ **Escolhido** |

Um tenant que futuramente exija isolamento físico (contrato enterprise) é atendido por **deploy dedicado da mesma imagem**, não por reescrita.

### 10.2 Camadas de defesa do isolamento

```mermaid
flowchart TB
    RQ[Request] --> A1["1. Resolver tenant<br/>(API key ou membership) — nunca do body"]
    A1 --> A2["2. TenantContext imutável<br/>preenchido uma vez por request/job"]
    A2 --> A3["3. Global scope automático<br/>em todo model multi-tenant"]
    A3 --> A4["4. Preenchimento automático de tenant_id na escrita"]
    A4 --> A5["5. Índice composto (tenant_id, ...) em toda tabela"]
    A5 --> A6["6. Chaves de cache prefixadas por tenant"]
    A6 --> A7["7. Job carrega tenant_id no payload e reconstrói o contexto"]
    A7 --> A8["8. Teste de isolamento obrigatório por endpoint"]
```

**Regra dura:** `tenant_id` **nunca** vem do corpo da requisição. Sempre é derivado da credencial autenticada. Enviar `tenant_id` no payload é erro 422, não um atalho.

### 10.3 Contexto em processamento assíncrono

O `TenantContext` não sobrevive à serialização de um job por acidente — ele é **explícito**: todo job enfileirado carrega `tenant_id` e o restabelece no `handle()`. Um job sem tenant resolvido falha imediatamente, sem tentar adivinhar.

### 10.4 Quotas e limites por tenant

Dimensões que a plataforma sabe limitar por tenant: `events/min`, `events/mês`, `API requests/min`, retenção de eventos brutos, número de applications, número de conectores. Excedente → `429` com `Retry-After` e evento de auditoria, **nunca** descarte silencioso.

**Esta lista descreve capacidade de limitação, não política comercial em vigor.** As duas naturezas não se confundem:

| Natureza | O que é | Status |
|---|---|---|
| **Rate limit técnico** — `events/min`, `API requests/min`, por API key, por tenant e por IP | **Proteção da plataforma**: impede que um cliente com bug ou em loop degrade os demais | **Ativo, e preservado sem alteração.** É invariante de segurança, não item comercial |
| **Retenção de eventos brutos** | Política de dado (LGPD, `§31`), não política de preço | Ativa — 180 dias, configurável por tenant |
| **Quota comercial** — `events/mês` como franquia de plano, nº de applications e de conectores como limite contratado, `TenantQuota`, evento `QuotaExceeded` | **Materialização de um plano comercial** | **Capacidade futura, não implementada.** Registrada como **TD-18** |

**Rate limit técnico ≠ quota comercial.** Nenhum tenant é bloqueado por **consumo comercial** enquanto não existir plano real: o único bloqueio ativo é o de **proteção**, e ele responde `429 rate_limited`, não `quota_exceeded` — este último permanece documentado e **não emitido**.

**D-06 está resolvida** — a métrica comercial principal é **ACP — Active Customer Profiles**, tenant-scoped, com volume de eventos processados como métrica secundária de *fair use*. **Fechá-la não ativou quota comercial:** preço, plano, franquia e *enforcement* permanecem adiados (**TD-18**), e a medição de uso por tenant é escopo de F10.5. Ver `ROADMAP.md`, bloco **F0.1-F**.

---

## 11. Tenant / Organization

```mermaid
erDiagram
    TENANT ||--o{ APPLICATION : possui
    TENANT ||--o{ MEMBERSHIP : possui
    TENANT ||--o{ TENANT_SETTING : configura
    TENANT ||--o{ MODULE_ACTIVATION : ativa
    USER ||--o{ MEMBERSHIP : participa
    APPLICATION ||--o{ API_KEY : autentica
    APPLICATION ||--o{ EVENT_RECORD : produz
    TENANT ||--o{ CUSTOMER : contem
    TENANT ||--o{ PRODUCT : contem
    TENANT ||--o{ TRANSACTION : contem
```

| Conceito | Definição |
|---|---|
| **Tenant / Organization** | Unidade de isolamento, cobrança, governança e configuração. É o dono legal dos dados (controlador, na linguagem LGPD). |
| **Tenant Settings** | Fuso, moeda, janelas de atribuição, políticas de retenção, thresholds de score, canais de notificação. |
| **Module Activation** | Quais módulos verticais estão habilitados para o tenant. Módulo desativado não expõe rotas nem processa jobs daquele tenant. |
| **Status** | `active`, `suspended`, `archived`. Suspenso: leitura permitida, ingestão bloqueada. |

Um tenant **não** é uma aplicação. Uma organização conecta PDV, CRM e e-commerce ao **mesmo** contexto de inteligência — este é o diferencial descrito na visão (§17) e a razão de `Application` ser entidade separada.

---

## 12. Applications

| Atributo | Descrição |
|---|---|
| `tenant_id` | Dono |
| `slug` / `name` | Identificação |
| `type` | `pdv`, `crm`, `marketplace`, `insurance`, `beauty`, `affiliate`, `custom` |
| `vertical_module` | Módulo que traduz seus dados (opcional) |
| `environment` | `production`, `sandbox` |
| `status` | `active`, `paused` |
| `settings` | Mapeamentos de campo, timezone de origem, política de identidade |

**Papéis de uma Application:**

1. **Origem de dados** — todo evento e entidade canônica carrega `application_id`.
2. **Namespace de IDs externos** — `external_id` é único por (tenant, application), o que permite que PDV e CRM tenham "cliente 123" diferentes sem colisão.
3. **Escopo de credencial** — toda API key pertence a exatamente uma application.
4. **Fronteira de sandbox** — ambiente sandbox não mistura dados com produção.

### 12.1 Identity Resolution entre applications

Cliente "João" existe no PDV e no CRM com IDs distintos. A unificação acontece no Core, por `identity_keys` (email normalizado, telefone E.164, documento — todos **hashados** para busca), com regra explícita por tenant:

```mermaid
flowchart LR
    E1[Customer PDV<br/>external_id=123] --> IK1[identity_key<br/>hash email]
    E2[Customer CRM<br/>external_id=A-99] --> IK1
    IK1 --> UP[Unified Profile<br/>customer_profile_id]
    UP --> CI[Customer Intelligence<br/>opera no perfil unificado]
```

A unificação é **reversível e auditada** — merge errado é um dos erros mais caros em plataformas assim, então cada merge registra origem, regra aplicada e permite desfazer.

---

## 13. Users e memberships

```mermaid
erDiagram
    USER ||--o{ MEMBERSHIP : tem
    TENANT ||--o{ MEMBERSHIP : concede
    MEMBERSHIP }o--|| ROLE : recebe
    ROLE ||--o{ PERMISSION : agrega
```

- **User** é global (um e-mail, uma conta) e pode pertencer a vários tenants.
- **Membership** liga user↔tenant e carrega o papel. **Todo poder do usuário é derivado da membership do tenant ativo.**
- Não existe "usuário do sistema" com acesso implícito a todos os tenants. Suporte/operação usa papel dedicado, com **acesso registrado em audit log** e, quando aplicável, aprovação explícita.

### 13.1 Papéis iniciais

| Papel | Pode |
|---|---|
| `owner` | Tudo no tenant, inclusive faturamento e exclusão |
| `admin` | Configurar módulos, applications, API keys, usuários |
| `analyst` | Ler inteligência, criar watchlists, exportar |
| `curator` | Revisar/aprovar/rejeitar oportunidades (human-in-the-loop) |
| `integrator` | Gerenciar credenciais e conectores, ver logs de ingestão |
| `viewer` | Somente leitura |

Papéis são **fixos na fundação**. Papéis customizados por tenant entram depois, sem mudar o modelo (permissões já são granulares).

---

## 14. API Keys

| Atributo | Regra |
|---|---|
| Formato | `jmf_<env>_<prefix>_<secret>` — ex.: `jmf_live_a1b2c3_…` |
| Armazenamento | **Somente hash** (SHA-256) + `prefix` indexado. O segredo é exibido **uma única vez**. |
| Escopo | Sempre ligada a `tenant_id` + `application_id` |
| Permissões | Lista de scopes: `events:write`, `customers:write`, `products:write`, `intelligence:read`, `opportunities:read`, `opportunities:write`, `measurement:write`, `webhooks:manage` |
| Restrições opcionais | Allowlist de IP/CIDR, data de expiração, ambiente |
| Rotação | Duas chaves ativas simultâneas permitidas → rotação sem downtime |
| Revogação | Imediata, com invalidação de cache de autenticação |
| Telemetria | `last_used_at`, contadores de uso, alerta de chave inativa há 90 dias |

**Chave de ingestão nunca é chave de leitura por padrão.** Um PDV que só envia dados recebe apenas `events:write` — se essa chave vazar, ninguém lê a base de inteligência com ela.

---

## 15. Autenticação

Três caminhos, três finalidades:

```mermaid
flowchart TB
    subgraph M2M["Máquina → Plataforma"]
        K[API Key no header<br/>Authorization: Bearer jmf_...] --> KV[Lookup por prefix → hash compare<br/>+ cache curto]
        KV --> CTX1[Contexto: tenant + application + scopes]
    end
    subgraph HUM["Humano → Painel"]
        S[Sessão/Token de usuário<br/>Laravel Sanctum] --> MF[MFA opcional obrigatório para owner/admin]
        MF --> CTX2[Contexto: user + tenant ativo + role]
    end
    subgraph SDK["SDK / Browser"]
        P[Chave pública restrita<br/>somente eventos comportamentais<br/>origem validada] --> CTX3[Contexto: tenant + application, escopo mínimo]
    end
```

Regras:

- **TLS obrigatório.** Requisição em texto claro é rejeitada na borda.
- Comparação de hash em **tempo constante**.
- Falha de autenticação nunca revela *qual* parte falhou.
- Rate limit **mais agressivo** em endpoints de autenticação que no restante.
- Chave pública de browser (§ SDK) jamais recebe scope de leitura de inteligência.

---

## 16. Autorização

Modelo em **três checagens encadeadas**, todas obrigatórias:

```mermaid
flowchart LR
    R[Request autenticado] --> C1{1. Tenant<br/>o recurso pertence<br/>ao tenant do contexto?}
    C1 -->|não| D1[404 — não 403]
    C1 -->|sim| C2{2. Scope<br/>a credencial tem<br/>o scope exigido?}
    C2 -->|não| D2[403]
    C2 -->|sim| C3{3. Policy<br/>o papel/regra permite<br/>esta ação neste recurso?}
    C3 -->|não| D3[403]
    C3 -->|sim| OK[Executa]
```

- **404 em vez de 403 para recurso de outro tenant.** Não confirmamos a existência de dados alheios.
- **Módulo desativado ⇒ rota inexistente** para aquele tenant.
- Autorização vive em **Policies** por recurso, nunca em `if` dentro de controller.
- Ação sensível (criar API key, exportar dados, apagar dados, aprovar oportunidade de alto valor) exige `owner`/`admin` **e** gera audit entry.

---

## 17. Event Ingestion

### 17.1 Fluxo

```mermaid
sequenceDiagram
    participant APP as Aplicação externa
    participant NGX as Nginx
    participant API as API (container app)
    participant RDS as Redis
    participant DB as MySQL
    participant WRK as Queue Worker

    APP->>NGX: POST /api/v1/events (batch, Idempotency-Key)
    NGX->>API: proxy
    API->>API: AuthN (API key) → tenant + application
    API->>API: Rate limit + tamanho de payload
    API->>API: Valida envelope + schema do evento
    API->>DB: Verifica (tenant_id, event_id) — dedupe
    alt duplicado
        API-->>APP: 200 {status: duplicate, accepted: false}
    else novo
        API->>DB: INSERT event_records (raw, status=received)
        API->>RDS: enqueue ProcessEventJob (after commit)
        API-->>APP: 202 {accepted: n, rejected: m, results[]}
    end
    WRK->>RDS: dequeue
    WRK->>DB: normaliza → entidades canônicas
    WRK->>DB: marca status=processed
    WRK->>RDS: enfileira recomputações de inteligência (debounced)
    Note over WRK,DB: erro → retry com backoff → dead letter
```

### 17.2 Decisões de ingestão

| Aspecto | Decisão |
|---|---|
| Modo | **Assíncrono por padrão.** A API aceita e responde `202`; o processamento pesado é do worker. |
| Batch | Até **500 eventos** por requisição, resposta **por item** (sucesso parcial é normal e explícito). |
| Validação | Duas fases: envelope (síncrona, rejeita na borda) + payload semântico (no worker, pode gerar `rejected` com motivo consultável). |
| Armazenamento bruto | `event_records` guarda o payload original — permite reprocessar quando uma regra muda. |
| Ordem | **Não** garantimos ordem global. Cada evento carrega `occurred_at`; agregações são reprocessáveis e tolerantes a chegada fora de ordem. |
| Eventos atrasados | Aceitos até janela configurável (padrão 30 dias); fora disso, aceitos mas marcados `late` e excluídos de métricas em tempo real. |
| Falha de schema | `422` com apontamento do campo. Nunca aceitar lixo silenciosamente. |
| Retenção do bruto | Configurável por tenant (padrão 180 dias), depois agregação + descarte (ver §31). |

### 17.3 Por que não Event Sourcing

Guardamos o log de ingestão como **registro de proveniência**, não como fonte de verdade do estado. O estado canônico vive em tabelas normais, atualizáveis. Event sourcing completo traria projeções, versionamento de eventos, replay obrigatório e complexidade de consistência — custo alto para um domínio ainda em descoberta. **O que preservamos do ES é o que interessa aqui:** rastreabilidade e capacidade de reprocessar.

---

## 18. Modelo universal de eventos

### 18.1 Envelope canônico

```json
{
  "event_id": "9f1c…-uuid-v7",
  "name": "product.viewed",
  "schema_version": 1,
  "occurred_at": "2026-08-17T14:03:22.481Z",
  "source": { "application_id": "app_pdv_01", "sdk": "php/1.0.0" },
  "subject": { "type": "customer", "external_id": "C-123" },
  "context": {
    "session_id": "s_88a…",
    "channel": "web",
    "locale": "pt-BR",
    "ip_hash": "sha256:…",
    "user_agent_hash": "sha256:…"
  },
  "payload": { "product_external_id": "SKU-9", "price": 129.9, "currency": "BRL" },
  "labels": { "store": "matriz" },
  "idempotency_key": "pdv-view-2026-08-17-C123-SKU9"
}
```

`tenant_id` **não aparece no envelope** — é derivado da credencial (§10.2).

### 18.2 Convenção de nomes

`<entidade>.<ação_no_passado>` — minúsculas, `snake_case` na entidade e na ação, ponto como separador. Evento é fato consumado, por isso passado.

### 18.3 Critério de admissão no catálogo canônico

> **Correção arquitetural (v1.1).** A versão 1.0 deste documento admitia no catálogo canônico eventos com semântica claramente setorial — `lead.*`, `proposal.*`, `appointment.*`, `affiliate.*`, `product.added_to_cart`. Isso violava o princípio 1 de §1.4 ("o Core não conhece nenhuma vertical"): o Core não pode conter a *entidade* `Apólice` e simultaneamente conter o *evento* `proposal.accepted`, porque um evento é vocabulário tanto quanto uma tabela. O catálogo foi depurado abaixo.

Antes de entrar no catálogo canônico, todo evento é classificado em uma de quatro categorias:

| Classe | Significado | Onde vive | Quem pode emitir |
|---|---|---|---|
| **A — Canônico (Core)** | Fato universal sobre entidade canônica; faz sentido em qualquer vertical | Catálogo do Core | Aplicações externas, via tradutor do vertical |
| **B — Intelligence** | Fato produzido *pela plataforma* ao interpretar dados | Catálogo do domínio de inteligência | Somente a plataforma |
| **C — Measurement** | Fato sobre resultado real de uma ação | Catálogo do Measurement | Aplicações externas + plataforma |
| **D — Vertical** | Fato com semântica de setor | Namespace `x.<vertical>.*` do módulo | Somente o vertical dono |

**Teste de admissão à classe A** — o evento só é canônico se passar nos cinco critérios de §36.3. Na prática, a pergunta é: *"este verbo descreve algo que um PDV, uma corretora, um CRM, um marketplace e um salão fazem — com o mesmo significado?"* Se for preciso explicar o termo citando um setor, o evento é classe D.

### 18.4 Catálogo canônico da plataforma (fundação)

#### A — Eventos canônicos do Core

| Grupo | Eventos | Justificativa de universalidade |
|---|---|---|
| **Customer** | `customer.created`, `customer.updated`, `customer.identified`, `customer.stage_changed`, `customer.interaction_recorded`, `customer.merged`, `customer.deleted` | Toda vertical possui pessoas/empresas atendidas, ciclo de vida e contatos registrados |
| **Product** | `product.created`, `product.updated`, `product.archived`, `product.viewed`, `product.intent_signaled`, `product.intent_withdrawn` | Toda vertical possui um catálogo de coisas ofertáveis (bem, serviço, plano, apólice, procedimento) e sinais graduados de interesse sobre ele |
| **Catalog** | `catalog.searched` | Toda vertical possui busca sobre o próprio catálogo. O sujeito é o **catálogo**, não um produto específico — por isso o evento não pertence ao grupo `product.*` (**D-13**) |
| **Transaction** | `transaction.created`, `transaction.updated`, `transaction.completed`, `transaction.cancelled`, `transaction.refunded` | Toda vertical possui trocas econômicas, em estágios (`status`) e naturezas (`kind`) diferentes |
| **Session** | `session.started`, `session.ended` | Agrupamento comportamental é neutro de setor |
| **Signal** | `signal.captured` | Sinal externo de mercado, sem vínculo com setor |

**Campos que substituem eventos setoriais** — a generalização acontece no *payload*, não no *nome*:

| Campo canônico | Valores (extensíveis por tenant) | Absorve |
|---|---|---|
| `customer.lifecycle_stage` | `unknown`, `prospect`, `qualified`, `active`, `recurring`, `dormant`, `lost` | Lead, prospect, cliente ativo, cliente perdido |
| `transaction.status` | `pending`, `confirmed`, `completed`, `cancelled`, `refunded` | Cotação, proposta, pedido, venda, apólice emitida |
| `transaction.kind` | `sale`, `service`, `subscription`, `contract`, `offer` | Venda de PDV, atendimento, plano recorrente, apólice, proposta |
| `transaction.cancellation_reason` | livre, normalizado por tenant | Recusa de proposta, cancelamento, falta (`no_show`) |
| `product.intent_signaled.intent_type` | `saved`, `cart_added`, `checkout_started`, `quote_requested`, `contact_requested` | Favorito, carrinho, início de checkout, pedido de cotação |
| `product.intent_signaled.intent_strength` | `1`–`5` | Gradação de interesse comparável entre verticais |
| `customer.interaction_recorded.channel` | `call`, `message`, `email`, `in_person`, `support`, `other` | Atendimento, contato, interação comercial |

> `product.intent_signaled` é a única abstração **nova** introduzida nesta revisão. Ela existe porque Product Intelligence precisa medir o funil `visualização → interesse → conversão` **sem depender de nenhum vertical** (§9, proibição 2). Sem ela, o sinal de carrinho ficaria preso no módulo Marketplace e a inteligência de produto seria cega — ou o Core teria que conhecer o conceito de carrinho.

#### B — Eventos de Intelligence (emitidos pela plataforma)

| Grupo | Eventos |
|---|---|
| Scoring | `score.updated`, `segment.assigned` |
| Opportunity | `opportunity.detected`, `opportunity.published`, `opportunity.reviewed`, `opportunity.acted`, `opportunity.expired`, `opportunity.outcome_recorded` |

Estes eventos **não são ingeridos de fora** (exceto `opportunity.acted`, que a aplicação consumidora reporta). São o mecanismo interno de propagação e a base do webhook de saída.

#### C — Eventos de Measurement

| Grupo | Eventos |
|---|---|
| Resultado | `impression.recorded`, `click.recorded`, `conversion.recorded`, `revenue.recorded` |

Todos carregam `channel` (`affiliate`, `store`, `crm`, `email`, `app`, …) e `opportunity_id` quando originados de uma oportunidade. **É isto que substitui `affiliate.clicked` / `affiliate.converted`:** um clique de afiliado é um `click.recorded` com `channel: affiliate` — a palavra "afiliado" vira um *valor de dado*, não um *conceito de plataforma*.

#### D — Eventos verticais (`x.<vertical>.*`)

Vivem no módulo, alimentam apenas o módulo, e **nunca** alteram estado canônico diretamente. Exemplos previstos:

```text
x.retail.nfce.issued              x.marketplace.cart.updated
x.retail.inventory.adjusted       x.marketplace.seller.followed
x.insurance.policy.issued         x.marketplace.product.shared
x.insurance.policy.renewed        x.beauty.appointment.scheduled
x.insurance.claim.opened          x.beauty.appointment.no_show
x.crm.pipeline.stage_changed      x.beauty.professional.changed
x.crm.task.completed              x.affiliate.link.generated
```

### 18.5 Tabela de tradução — o que saiu do Core e para onde foi

Esta tabela é normativa: define como cada evento removido do catálogo canônico continua sendo capturado, sem que o Core aprenda vocabulário de setor.

| Evento removido do Core (v1.0) | Classe | Emitido agora como | Projetado no canônico como |
|---|---|---|---|
| `lead.created` | D | `x.crm.lead.created`, `x.insurance.lead.created` | `customer.created` com `lifecycle_stage: prospect` |
| `lead.qualified` | D | `x.crm.lead.qualified` | `customer.stage_changed` → `qualified` |
| `proposal.created` | D | `x.insurance.proposal.created`, `x.crm.proposal.created` | `transaction.created` com `kind: offer`, `status: pending` |
| `proposal.accepted` | D | `x.insurance.proposal.accepted` | `transaction.completed` |
| `proposal.rejected` | D | `x.insurance.proposal.rejected` | `transaction.cancelled` com `cancellation_reason` |
| `appointment.created` | D | `x.beauty.appointment.scheduled` | `transaction.created` com `kind: service`, `status: pending` |
| `appointment.completed` | D | `x.beauty.appointment.completed` | `transaction.completed` |
| `appointment.cancelled` | D | `x.beauty.appointment.cancelled` | `transaction.cancelled` |
| `appointment.no_show` | D | `x.beauty.appointment.no_show` | `transaction.cancelled` com `cancellation_reason: no_show` |
| `affiliate.clicked` | C | — (era duplicata) | `click.recorded` com `channel: affiliate` |
| `affiliate.converted` | C | — (era duplicata) | `conversion.recorded` com `channel: affiliate` |
| `product.favorited` | A (reformulado) | — | `product.intent_signaled` com `intent_type: saved` |
| `product.added_to_cart` | D | `x.marketplace.cart.updated` | `product.intent_signaled` com `intent_type: cart_added` |
| `product.removed_from_cart` | D | `x.marketplace.cart.updated` | `product.intent_withdrawn` |

```mermaid
flowchart LR
    subgraph APP["Aplicação externa (vocabulário do setor)"]
        A1["proposal.accepted"]
        A2["appointment.no_show"]
        A3["add_to_cart"]
        A4["affiliate click"]
    end
    subgraph VER["Vertical Module — Translator / ACL"]
        T["registra x.&lt;vertical&gt;.* no próprio módulo<br/>+ projeta no canônico"]
    end
    subgraph CORE["Core / Measurement (vocabulário universal)"]
        C1["transaction.completed"]
        C2["transaction.cancelled<br/>reason = no_show"]
        C3["product.intent_signaled<br/>type = cart_added"]
        C4["click.recorded<br/>channel = affiliate"]
    end
    A1 & A2 & A3 & A4 --> T
    T --> C1 & C2 & C3 & C4
    T -.-> MOD[("Tabelas do módulo<br/>apólice, agenda, carrinho, link")]
```

### 18.6 Eventos de extensão — regras

1. Namespace obrigatório: `x.<vertical>.<entidade>.<ação>`.
2. Evento `x.` **não altera estado canônico**. Ele é gravado, alimenta o próprio módulo e, quando relevante, o tradutor emite **também** o evento canônico correspondente (§18.5).
3. O módulo é dono do schema do seu evento `x.` e o publica em `/api/v1/schemas`.
4. Um evento `x.` **não é promovido automaticamente** ao catálogo canônico por aparecer em vários módulos — a promoção segue os cinco critérios de §36.3, e a heurística das "3 verticais" é condição *necessária*, jamais *suficiente*.

### 18.7 Evolução de schema

- `schema_version` por nome de evento.
- Mudança **aditiva** (novo campo opcional) → mesma versão.
- Mudança **quebrante** (renomear/remover/mudar tipo) → nova versão, com **as duas aceitas simultaneamente** durante o período de depreciação (mínimo 6 meses).
- Registro de schemas versionado em repositório, servido em `/api/v1/schemas` — o contrato é público e consultável.

```mermaid
flowchart LR
    A[Evento chega] --> B{name conhecido?}
    B -->|não| R1[422 unknown_event]
    B -->|sim| C{schema_version suportada?}
    C -->|não| R2[422 unsupported_schema_version]
    C -->|sim| D[Valida payload]
    D -->|falha| R3[422 com campo apontado]
    D -->|ok| E[Aceita]
```

---

## 19. Comunicação síncrona

Usada **apenas** quando o chamador precisa da resposta agora.

| Caso | Síncrono? |
|---|---|
| Consultar score de cliente | ✅ (cache + tabela de resultado, sem cálculo na request) |
| Listar oportunidades | ✅ |
| Obter recomendação para exibir em tela | ✅ (pré-computada; fallback determinístico se ausente) |
| Enviar evento | ⚠️ Aceita síncrono, **processa** assíncrono |
| Recalcular todos os scores do tenant | ❌ Sempre assíncrono, com job id rastreável |
| Importar catálogo | ❌ Assíncrono |

**Regras:**

- Endpoint de leitura de inteligência **nunca** calcula sob demanda. Ele lê o resultado já computado. Se não existir, responde `available: false` + `reason` — jamais deixa a request pendurada calculando.
- Orçamento de latência: p95 ≤ 200 ms em leitura, p95 ≤ 300 ms na aceitação de eventos.
- Timeout de qualquer chamada externa: 5 s, com circuit breaker por conector.
- Chamada síncrona entre módulos internos acontece por **injeção de contrato** (`Contracts\...`), não por HTTP interno. Não existe rede entre módulos — é um monólito.

---

## 20. Comunicação assíncrona

```mermaid
flowchart TB
    subgraph SYNC["Transação síncrona"]
        W[Escrita no banco] --> OB[(outbox)]
    end
    W --> CM{Commit}
    CM -->|sucesso| DP[Dispatcher pós-commit]
    CM -->|rollback| X[Nada é publicado]
    DP --> Q1[[queue: ingestion]]
    DP --> Q2[[queue: intelligence]]
    DP --> Q3[[queue: measurement]]
    DP --> Q4[[queue: integrations]]
    Q1 & Q2 & Q3 & Q4 --> WK[Workers]
    WK --> DLQ[(dead letter)]
```

**Padrão adotado: Transactional Outbox.** Efeitos que precisam ocorrer *depois* de um commit bem-sucedido (webhooks, notificações, publicações) são gravados na mesma transação e despachados por um relay pós-commit. Isso elimina a classe de bug "gravou no banco mas não notificou" e "notificou mas o banco reverteu".

Para jobs internos, `dispatch()->afterCommit()` é o padrão obrigatório.

> **Status (§1.5):** o relay de outbox dedicado é `ARCHITECTURAL CAPABILITY`. Na Foundation, `dispatch()->afterCommit()` cobre o caso, porque os únicos efeitos externos previstos (webhooks) ainda não existem. A tabela `outbox` entra junto com o primeiro efeito externo real.

Eventos de domínio internos (`ScoreUpdated`, `OpportunityDetected`) são publicados pelo event bus do framework e consumidos por listeners **enfileirados**, nunca síncronos, exceto para invalidação de cache.

---

## 21. Filas

| Fila | Conteúdo | Prioridade | Workers (dev) | Timeout | Tentativas |
|---|---|---|---|---|---|
| `critical` | Autenticação diferida, revogações, alertas de segurança | 1 | 1 | 30 s | 5 |
| `ingestion` | Normalização de eventos, resolução de identidade | 2 | 2 | 60 s | 5 |
| `intelligence` | Cálculo de features, scores, oportunidades | 3 | 2 | 300 s | 3 |
| `measurement` | Impressions, clicks, conversões, atribuição | 3 | 1 | 60 s | 5 |
| `integrations` | Webhooks de saída, conectores, providers | 4 | 1 | 60 s | 8 |
| `maintenance` | Retenção, anonimização, agregações noturnas, exports | 5 | 1 | 900 s | 2 |

Princípios:

- **Isolamento por classe de falha.** Um provider externo fora do ar afeta `integrations` e nada mais.
- Backend **Redis** com `blpop` — sem polling desperdiçado.
- Fila é dimensionada por **container próprio**, permitindo escalar workers sem escalar a API.
- Métrica-guarda: profundidade da fila e idade do job mais antigo. Alerta antes do usuário perceber.

> **Status (§1.5):** as seis filas são `ARCHITECTURAL CAPABILITY`. A Foundation pode começar com **duas** (`ingestion` e `default`) — o que **não** pode variar é o contrato do job (§22.1): nome de fila declarado explicitamente, `$tries`/`$backoff`/`$timeout` definidos e idempotência garantida. Assim, separar as filas depois é mudança de configuração, não refatoração.

---

## 22. Jobs

### 22.1 Regras de um job

1. **Idempotente.** Rodar duas vezes produz o mesmo estado.
2. **Pequeno e específico.** Um job faz uma coisa. Lote grande vira job orquestrador + jobs filhos.
3. **Carrega identificadores, não objetos.** Serializa `tenant_id` + `customer_id`, não a entidade inteira (evita estado obsoleto e payload gigante).
4. **Restabelece o TenantContext no início.**
5. **Declara `$tries`, `$backoff`, `$timeout`, `$uniqueFor` explicitamente.** Nada de padrão implícito.
6. **Registra início/fim/erro com `correlation_id`.**
7. **Não abre transação que envolva rede externa.**

### 22.2 Tipos de job

| Tipo | Exemplo | Disparo |
|---|---|---|
| Ingestão | `ProcessEventJob` | Por evento aceito |
| Recomputação pontual | `RecomputeCustomerScoresJob` | Debounce por cliente (janela 60 s) |
| Agregação | `BuildDailyProductMetricsJob` | Scheduler |
| Detecção | `DetectOpportunitiesJob` | Scheduler + gatilho por mudança relevante |
| Integração | `DeliverWebhookJob`, `SyncProviderCatalogJob` | Outbox / scheduler |
| Manutenção | `ApplyRetentionPolicyJob`, `AnonymizeCustomerJob` | Scheduler |
| Mensuração | `AttributeConversionJob` | Por conversão |

### 22.3 Debounce e coalescência

Um cliente com 50 eventos em 10 segundos **não** dispara 50 recomputações. `uniqueFor` + chave `tenant:customer:score` colapsam em uma execução por janela. Esta é a diferença entre uma plataforma que escala e uma que se auto-DDoSa.

### 22.4 Scheduler

Container dedicado. Tarefas: agregações diárias, snapshots de mercado, detecção de oportunidades, expiração, retenção/LGPD, health de conectores, relatório de calibração, limpeza de idempotência. Toda tarefa usa `withoutOverlapping()` e `onOneServer()`.

---

## 23. Idempotência

Idempotência não é um recurso — é **condição de existência** para uma plataforma que recebe dados de terceiros com rede instável.

```mermaid
flowchart TB
    L1["Camada 1 — HTTP<br/>header Idempotency-Key em toda escrita<br/>resposta original é replayed por 24h"]
    L2["Camada 2 — Evento<br/>UNIQUE (tenant_id, event_id)<br/>e (tenant_id, idempotency_key)"]
    L3["Camada 3 — Entidade<br/>UPSERT por (tenant_id, application_id, external_id)"]
    L4["Camada 4 — Job<br/>chave única + lock Redis durante execução"]
    L5["Camada 5 — Efeito externo<br/>webhook/click/conversão com chave de deduplicação"]
    L1 --> L2 --> L3 --> L4 --> L5
```

| Camada | Mecanismo | Janela |
|---|---|---|
| HTTP | Tabela `idempotency_keys` (chave, hash do request, status, resposta) | 24 h |
| Evento | Índice único no banco | Permanente (enquanto o evento existir) |
| Entidade | Upsert determinístico | — |
| Job | `ShouldBeUnique` + lock Redis | Duração do job |
| Externo | `event_id` na entrega + assinatura | Responsabilidade compartilhada |

**Detalhe que evita bug sutil:** se a mesma `Idempotency-Key` chegar com um **corpo diferente**, respondemos `409 Conflict`. Repetir a chave com conteúdo novo é erro do cliente, e mascará-lo causaria perda silenciosa de dados.

---

## 24. Transactions

| Regra | Detalhe |
|---|---|
| Fronteira | A transação é aberta e fechada no **caso de uso (Application layer)**, nunca em model, controller ou job genérico. |
| Escopo | O menor possível. Uma transação cobre uma decisão de negócio, não um lote inteiro. |
| Proibido dentro | Chamada HTTP, envio de e-mail, publicação em fila (usar outbox/afterCommit), `sleep`, leitura de arquivo remoto. |
| Isolamento | `READ COMMITTED` como padrão (evita gap locks desnecessários do `REPEATABLE READ` em cargas de ingestão concorrente). |
| Deadlock | Ordem consistente de acesso a tabelas + retry específico de deadlock (até 3×) no nível do caso de uso. |
| Lote | Chunk de tamanho fixo, uma transação por chunk. Falha de um chunk não desfaz os anteriores — o processo é retomável, e isso é declarado no contrato do job. |
| Lock | Pessimista apenas em contadores críticos; preferir `INSERT … ON DUPLICATE KEY UPDATE` e operações atômicas. |

---

## 25. Commit / Rollback

```mermaid
flowchart TB
    S[Início do caso de uso] --> V{Validação de invariantes<br/>ANTES de abrir transação}
    V -->|falha| E1[422 — nada foi tocado]
    V -->|ok| T[BEGIN]
    T --> W1[Escrita 1]
    W1 --> W2[Escrita N]
    W2 --> OB[Grava outbox]
    OB --> C{Tudo ok?}
    C -->|sim| CM[COMMIT]
    C -->|não| RB[ROLLBACK]
    CM --> AF[afterCommit: dispatch de jobs + relay de outbox]
    CM --> AU[Audit entry: sucesso]
    RB --> AU2[Audit/Log: falha com correlation_id]
    RB --> ER[Erro tipado ao chamador]
```

Princípios:

- **Validar antes de abrir transação.** Transação é para consistência, não para validação.
- **Nenhum efeito colateral visível antes do commit.** Nada de webhook, cache aquecido ou notificação otimista.
- **Rollback é silencioso para o dado, ruidoso para o log.** O erro sempre gera registro correlacionável.
- **Falha parcial em batch é comunicada item a item.** O cliente sabe exatamente o que entrou e o que não.
- Erros de domínio são **exceções tipadas** mapeadas para códigos de erro estáveis da API — não strings.

---

## 26. Retry

```mermaid
flowchart TB
    F[Falha] --> T{Classe do erro}
    T -->|Transitório<br/>timeout, 429, 5xx, deadlock, lock| R[Retry com backoff exponencial + jitter]
    T -->|Permanente<br/>422, 401, 403, schema inválido| N[Sem retry → dead letter imediata]
    T -->|Desconhecido| R
    R --> A{Tentativas esgotadas?}
    A -->|não| W[Aguarda e reexecuta]
    A -->|sim| D[(Dead Letter)]
    D --> AL[Alerta + registro inspecionável]
    AL --> RP[Replay manual ou em lote após correção]
```

| Parâmetro | Valor |
|---|---|
| Backoff | Exponencial: 10 s, 30 s, 120 s, 600 s, 1800 s |
| Jitter | ±20% — evita thundering herd após incidente |
| Máximo | Por fila (§21) |
| Circuit breaker | Por conector/provider: 5 falhas consecutivas → aberto por 60 s → half-open |
| Dead letter | Tabela própria com payload, erro, stack resumido, tentativas, `correlation_id` |
| Replay | Comando `artisan` com filtro por tenant/tipo/janela, **respeitando idempotência** |

**Retry sem idempotência é duplicação com passos extras.** Por isso §23 vem antes.

---

## 27. Audit Log

### 27.1 O que é auditado (obrigatoriamente)

- Autenticação: sucesso, falha, revogação, criação/rotação de API key.
- Mudanças de tenant, application, membership, papel, permissão.
- Ativação/desativação de módulo e alteração de ruleset.
- Toda decisão humana sobre oportunidade (aprovar/rejeitar/ajustar) — **é dado de treino futuro**, não só compliance.
- Operações sobre dados pessoais: acesso a PII, exportação, anonimização, exclusão, atendimento a titular.
- Acesso administrativo/suporte a dados de tenant.
- Reprocessamento e replay de dead letter.

### 27.2 Formato

| Campo | Conteúdo |
|---|---|
| `id`, `occurred_at` | Identidade temporal |
| `tenant_id` | Escopo |
| `actor_type` / `actor_id` | `user`, `api_key`, `system`, `job` |
| `action` | `api_key.created`, `opportunity.approved`, `customer.anonymized` |
| `entity_type` / `entity_id` | Alvo |
| `changes` | Diff **com PII redigida** |
| `context` | IP, user agent, `correlation_id`, `request_id` |
| `result` | `success` / `denied` / `failed` |

Características: **append-only** (sem UPDATE/DELETE pela aplicação), retenção mínima de 5 anos para eventos de segurança, particionamento mensal, e — importante — **auditoria não pode ser desativada por configuração de tenant**.

---

## 28. Observabilidade

```mermaid
flowchart LR
    subgraph P["Pilares"]
        L[Logs estruturados JSON]
        M[Métricas]
        T[Tracing leve por correlation_id]
        H[Health checks]
    end
    R[Request/Job] -->|correlation_id propagado| L & M & T
    H --> LB[Nginx / orquestrador]
```

### 28.1 Logs

- **JSON estruturado**, um evento por linha, para stdout (o container não gerencia arquivo de log).
- Campos fixos: `timestamp`, `level`, `message`, `correlation_id`, `tenant_id`, `application_id`, `actor`, `component`, `duration_ms`.
- **Nunca**: e-mail, telefone, documento, endereço, token, corpo bruto com PII. Redator central aplicado no handler, não na chamada.
- Níveis com significado acordado: `error` = alguém precisa agir; `warning` = degradação tolerada; `info` = marco de negócio; `debug` = só fora de produção.

### 28.2 Métricas mínimas da fundação

| Categoria | Métricas |
|---|---|
| Ingestão | eventos recebidos/aceitos/rejeitados/duplicados, latência p50/p95/p99 |
| Filas | profundidade, idade do job mais antigo, throughput, taxa de falha, dead letters |
| Inteligência | scores computados, duração do cálculo, cobertura (% de clientes com score fresco) |
| Oportunidades | detectadas, publicadas, revisadas, aprovadas, expiradas |
| Measurement | impressions, clicks, conversões, receita atribuída, erro de predição |
| Plataforma | erro 4xx/5xx por rota, uso de conexões, hit rate de cache, uso por tenant |

### 28.3 Health checks

| Endpoint | Verifica | Uso |
|---|---|---|
| `/health/live` | Processo respondendo | Docker `healthcheck` |
| `/health/ready` | MySQL + Redis + migrations aplicadas | Aceitar tráfego |
| `/health/deep` (autenticado) | Filas, scheduler, conectores, atraso de ingestão | Painel de operação |

### 28.4 Correlação ponta a ponta

`X-Request-Id` aceito ou gerado na borda → propagado ao job → propagado ao webhook de saída. Um problema relatado pelo cliente é rastreável da requisição original até o efeito final com uma única busca.

---

## 29. Cache

| Camada | Conteúdo | TTL | Invalidação |
|---|---|---|---|
| **L1 — request** | Tenant, application, permissões resolvidas | Duração da request | Automática |
| **L2 — Redis quente** | Credencial validada, settings do tenant, feature flags | 60–300 s | Por evento de mudança |
| **L3 — Redis de resultado** | Scores, segmentos, recomendações, oportunidades ativas | 5–60 min | Por `score.updated` + versão de ruleset |
| **L4 — materializado em banco** | Agregados diários, snapshots de mercado, features | Persistente | Recomputação agendada |

### 29.1 Convenção de chave

```
jmf:v{schema}:t{tenant_id}:{dominio}:{recurso}:{id}:r{ruleset_version}
```

Tenant no prefixo **por segurança** (impossível colidir entre tenants) e ruleset na chave **por correção** (mudar regra invalida sem varredura). Invalidação em massa por tenant = varrer prefixo, operação prevista e limitada.

### 29.2 Regras

- Cache é **otimização, não fonte de verdade**. O sistema funciona (mais devagar) com Redis vazio.
- **Nunca** cachear PII bruta; cachear resultado derivado.
- Stampede: lock de recomputação + servir valor levemente obsoleto enquanto recalcula.
- Rate limit e locks distribuídos usam Redis, mas em **namespace separado** do cache — `FLUSHDB` acidental não pode derrubar controle de segurança.

---

## 30. Segurança

### 30.1 Superfícies e controles

```mermaid
flowchart TB
    subgraph BORDA["Borda"]
        TLS[TLS obrigatório · HSTS]
        RL[Rate limit por chave, IP e tenant]
        SZ[Limite de tamanho de payload]
        HD[Security headers]
    end
    subgraph APP["Aplicação"]
        AU[AuthN forte · hash constante]
        AZ[AuthZ em 3 checagens]
        VA[Validação de entrada estrita · allowlist]
        OU[Saída escapada · sem PII em erro]
    end
    subgraph DADOS["Dados"]
        EN[Cifra de campos sensíveis]
        HS[Hash de identificadores para busca]
        SC[Global scope de tenant]
        BK[Backup cifrado e testado]
    end
    subgraph OPS["Operação"]
        SE[Secrets fora do repositório]
        DP[Dependências auditadas]
        AL[Audit log append-only]
        MN[Monitoramento e alerta]
    end
    BORDA --> APP --> DADOS
    OPS -.-> BORDA & APP & DADOS
```

### 30.2 Decisões concretas

| Item | Decisão |
|---|---|
| Segredos | Somente variáveis de ambiente/secret manager. `.env` **nunca** versionado; `.env.example` sem valores reais. |
| Credenciais de provider | Cifradas no banco (chave da aplicação), decifradas apenas em execução do conector. |
| Senhas de usuário | Argon2id. |
| API keys | Hash SHA-256; segredo irrecuperável. |
| PII | Cifra em repouso para documento/telefone/e-mail; busca por hash determinístico com sal por tenant. |
| Rate limit | Por API key **e** por tenant **e** por IP — as três, porque cada uma protege de um abuso diferente. |
| Uploads/imports | Tipo, tamanho e conteúdo validados; processamento isolado; nunca executáveis. |
| SSRF | Conectores só acessam hosts em allowlist por provider. |
| Dependências | Lock file versionado, auditoria automatizada no CI, atualização de segurança priorizada. |
| Erros | Mensagem genérica ao cliente + detalhe no log correlacionado. |
| Superusuário | Não existe bypass de tenant. Suporte usa papel auditado e temporário. |

---

## 31. LGPD

### 31.1 Posição da plataforma

O **tenant é o controlador** dos dados que envia. O **JMF é operador**. Isso define quem responde ao titular e quem executa — e precisa estar refletido em contrato e em produto, não só em documento.

### 31.2 Mecanismos estruturais

| Princípio LGPD | Implementação |
|---|---|
| **Finalidade** | Cada categoria de dado declara finalidade no catálogo de dados; ingestão fora do declarado é rejeitada. |
| **Necessidade / minimização** | IP e user agent são **hashados na borda** — nunca armazenados em claro. Campos livres desnecessários não são aceitos. |
| **Base legal e consentimento** | Registro de consentimento por titular, por finalidade, com origem, timestamp e versão do texto. Revogação propaga bloqueio de processamento. |
| **Transparência** | Endpoint de exportação de dados do titular (JSON + CSV) e relatório de origem do dado. |
| **Correção** | Atualização via API reflete em todas as agregações no próximo ciclo. |
| **Eliminação** | Anonimização irreversível: PII substituída por `anon:<hash>`, eventos brutos com PII purgados, agregados estatísticos preservados (não identificam mais ninguém). SLA de 15 dias. |
| **Retenção** | Política por categoria e por tenant: eventos brutos 180 dias (padrão), agregados 5 anos, audit 5 anos, logs 90 dias. Job agendado aplica automaticamente. |
| **Rastreabilidade** | Todo acesso a PII é auditado (§27). |
| **Segurança** | §30. |
| **Incidente** | Runbook de resposta, com detecção, contenção, avaliação de risco e comunicação ao controlador em até 24 h. |

### 31.3 Fluxo de exclusão

```mermaid
sequenceDiagram
    participant TIT as Titular
    participant TEN as Tenant (controlador)
    participant JMF as JMF (operador)
    TIT->>TEN: solicita exclusão
    TEN->>JMF: DELETE /api/v1/customers/{id}/personal-data
    JMF->>JMF: valida escopo + registra audit + agenda job
    JMF->>JMF: anonimiza Customer + identity_keys
    JMF->>JMF: purga PII de event_records
    JMF->>JMF: preserva agregados anônimos e registro de auditoria
    JMF-->>TEN: 202 + protocolo rastreável
    JMF-->>TEN: webhook customer.anonymized ao concluir
```

**Decisão explícita:** agregados estatísticos e métricas de mensuração **sobrevivem** à exclusão, porque deixam de ser dado pessoal após a anonimização. Isso é declarado em contrato, não deduzido.

---

## 32. API First

### 32.1 O que "API first" significa aqui

1. **O contrato é escrito antes do código.** OpenAPI 3.1 no repositório é a fonte; o código a implementa.
2. **Toda funcionalidade existe na API.** O painel web é apenas mais um cliente — sem endpoints privilegiados.
3. **O SDK deriva do contrato**, não o contrário.
4. **Testes de contrato** garantem que a implementação não divirja da especificação.

### 32.2 Convenções

| Tema | Padrão |
|---|---|
| Base | `/api/v1/...` |
| Formato | JSON, `snake_case`, UTF-8, timestamps ISO-8601 em UTC |
| Autenticação | `Authorization: Bearer <api_key ou token>` |
| Escritas | Exigem `Idempotency-Key` |
| Paginação | Cursor (`cursor` + `limit`), estável sob escrita concorrente |
| Filtros | Whitelist explícita por endpoint |
| Erros | Envelope estável `{error: {code, message, details[], request_id}}` com `code` textual estável |
| Códigos | 200/201/202/400/401/403/404/409/422/429/5xx com semântica fixa |
| Rate limit | Headers `X-RateLimit-*` e `Retry-After` |
| Correlação | `X-Request-Id` aceito e devolvido |

### 32.3 Grupos de endpoint da fundação

```
POST   /api/v1/events                      ingestão (batch)
POST   /api/v1/customers                   upsert
POST   /api/v1/products                    upsert
POST   /api/v1/transactions                upsert
GET    /api/v1/customers/{id}/intelligence  scores + reasons
GET    /api/v1/products/{id}/intelligence
GET    /api/v1/opportunities                lista filtrável
POST   /api/v1/opportunities/{id}/review    aprovar/rejeitar/ajustar
POST   /api/v1/measurement/impressions|clicks|conversions
GET    /api/v1/schemas                      catálogo de eventos
GET    /health/live | /health/ready
```

> URLs, campos e payloads definitivos são responsabilidade do `SYSTEM_DESIGN.md`. Acima está a **forma**, não o contrato final.

---

## 33. Versionamento de API

| Regra | Definição |
|---|---|
| Estratégia | Versão **na URL** (`/api/v1`) — explícita, cacheável, trivial de rotear |
| Compatível | Adicionar endpoint, adicionar campo opcional, adicionar valor de enum **em campo de saída documentado como extensível**, relaxar validação |
| Quebrante | Remover/renomear campo, mudar tipo, tornar campo obrigatório, mudar semântica, endurecer validação, mudar código de erro |
| Nova versão | Só para mudanças quebrantes acumuladas — evitamos `v2` cosmético |
| Convivência | Mínimo **12 meses** de sobreposição entre versões |
| Depreciação | Headers `Deprecation` e `Sunset` + aviso no painel + notificação por e-mail aos integradores |
| Eventos | Versionados independentemente (`schema_version`) — um evento pode evoluir sem quebrar a API |
| Rulesets | Versionados independentemente; resposta de score sempre informa `ruleset_version` |
| Changelog | Obrigatório e público, com data de efeito |

```mermaid
timeline
    title Ciclo de vida de uma versão de API
    Lançamento : v1 ativa
    Anúncio    : v2 lançada · v1 marcada Deprecation
    Convivência: v1 e v2 ativas por >= 12 meses · headers Sunset
    Encerramento: v1 responde 410 Gone com link de migração
```

---

## 34. Estratégia de testes

```mermaid
flowchart TB
    E2E["E2E / Smoke — poucos<br/>fluxo evento→score→oportunidade→measurement"]
    CT["Contract Tests<br/>OpenAPI ↔ implementação · contratos entre módulos"]
    IT["Integration Tests<br/>API + MySQL + Redis + filas reais em container"]
    UT["Unit Tests — maioria<br/>Domain puro: regras, scoring, features, VOs"]
    AT["Architecture Tests<br/>dependências, camadas, léxico do Core"]
    UT --> IT --> CT --> E2E
    AT -.->|barreira transversal| UT & IT & CT & E2E
```

### 34.1 Por camada

| Camada | O que testa | Dependências |
|---|---|---|
| **Domain** | Regras de scoring, cálculo de RFM, elegibilidade de oportunidade, value objects | Nenhuma — sem banco, sem framework |
| **Application** | Casos de uso, transação, idempotência, autorização | Banco em container |
| **Infrastructure** | Repositórios, conectores (com HTTP fakes), cache | Container |
| **HTTP** | Status, formato, validação, headers, rate limit | Container |
| **Jobs/Filas** | Idempotência, retry, dead letter, debounce | Redis real |

### 34.2 Testes obrigatórios e inegociáveis

1. **Isolamento multi-tenant:** para cada endpoint, tenant A **nunca** enxerga dado de tenant B (esperado: 404).
2. **Idempotência:** enviar o mesmo evento 3× produz 1 registro e 1 efeito.
3. **Explicabilidade:** todo score retornado tem `reasons` não vazio.
4. **Arquitetura:** dependências proibidas (§9) falham o build.
5. **Léxico do Core:** termos verticais (§3.3) não aparecem em `modules/Core` — em nome de classe, tabela, coluna, rota ou constante.
6. **Catálogo canônico fechado:** o registro de eventos do Core contém **exatamente** os eventos de §18.4-A. Qualquer nome fora dessa lista, ou com prefixo `x.`, registrado no Core falha o build. *(Este é o teste que impede a regressão corrigida em v1.1 — sem ele, `proposal.accepted` volta ao Core na primeira pressa.)*
7. **Tradução vertical:** para cada vertical implementado, todo evento `x.` que tem projeção canônica declarada em §18.5 produz o evento canônico correspondente.
8. **Sem PII em log:** teste que executa fluxo com dado pessoal e varre a saída de log.

### 34.3 Metas

| Escopo | Cobertura mínima |
|---|---|
| `modules/*/Domain` | 90% |
| `modules/*/Application` | 80% |
| Global | 70% |
| Fluxos críticos (ingestão, auth, tenant, idempotência, LGPD) | 100% de caminhos |

Cobertura é **piso, não objetivo**. Um teste que não falharia diante de um bug real não conta.

### 34.4 Ferramentas

Pest/PHPUnit (testes), Deptrac ou PHPAT (arquitetura), PHPStan nível 8 em `Domain` e `Application`, Laravel Pint (estilo), Rector (modernização controlada). Tudo roda em container — **a suíte executa igual na máquina do dev e no CI**, o que é metade do valor de Docker aqui.

---

## 35. Estrutura sugerida de diretórios

```
F:\PROJETO-JMF-INLELLIGENCE-PLATFORM
│
├── ARCHITECTURE.md
├── PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md
├── ROADMAP.md                       # próxima etapa
├── SYSTEM_DESIGN.md                 # etapa seguinte
│
├── docker/
│   ├── app/
│   │   ├── Dockerfile               # imagem única: app, queue, scheduler
│   │   └── entrypoint.sh
│   ├── nginx/
│   │   ├── Dockerfile
│   │   └── conf.d/app.conf
│   ├── mysql/
│   │   └── conf.d/jmf.cnf
│   └── redis/
│       └── redis.conf
├── docker-compose.yml               # desenvolvimento
├── docker-compose.prod.yml          # produção (VPS Linux)
├── .dockerignore                    # obrigatório (§37.5, regra 10)
├── .env.example                     # SEM segredos reais
│
├── app/                             # casca fina do Laravel
│   ├── Providers/
│   ├── Http/Middleware/             # apenas middleware transversal
│   └── Exceptions/
│
├── modules/
│   ├── Core/
│   │   ├── Contracts/               # ÚNICO ponto importável por outros módulos
│   │   ├── Tenancy/
│   │   ├── Identity/
│   │   ├── Ingestion/
│   │   ├── CanonicalData/
│   │   ├── Platform/                # audit, jobs, cache, observability, outbox
│   │   ├── Database/migrations/
│   │   ├── Tests/
│   │   └── CoreServiceProvider.php
│   │
│   ├── Intelligence/
│   │   ├── Customer/
│   │   │   ├── Contracts/
│   │   │   ├── Domain/
│   │   │   ├── Application/
│   │   │   ├── Infrastructure/
│   │   │   ├── Http/
│   │   │   ├── Jobs/
│   │   │   ├── Config/rulesets/
│   │   │   ├── Database/migrations/
│   │   │   ├── Tests/
│   │   │   └── CustomerIntelligenceServiceProvider.php
│   │   ├── Product/
│   │   ├── Market/
│   │   └── Opportunity/
│   │
│   ├── Measurement/
│   │   ├── Contracts/ Domain/ Application/ Infrastructure/ Http/ Jobs/
│   │   ├── Attribution/
│   │   ├── Database/migrations/
│   │   └── MeasurementServiceProvider.php
│   │
│   ├── Integration/
│   │   ├── Api/                     # versionamento, envelope de erro, paginação
│   │   ├── Webhooks/
│   │   ├── Importers/
│   │   ├── Connectors/
│   │   └── IntegrationServiceProvider.php
│   │
│   └── Verticals/
│       ├── Retail/
│       │   ├── Contracts/ Translators/ Domain/ Application/ Http/ Jobs/
│       │   ├── Database/migrations/
│       │   ├── Tests/
│       │   └── RetailServiceProvider.php
│       ├── Insurance/
│       ├── Crm/
│       ├── Marketplace/
│       ├── Beauty/
│       └── Affiliate/
│           └── Providers/           # MagaluConnector, AmazonConnector, ...
│
├── routes/
│   ├── api_v1.php                   # agrega rotas publicadas pelos módulos
│   └── health.php
│
├── database/
│   ├── migrations/                  # apenas infraestrutura do framework
│   └── seeders/
│
├── tests/
│   ├── Architecture/                # regras de dependência e léxico
│   ├── Integration/
│   └── Smoke/
│
├── docs/
│   ├── adr/                         # decisões arquiteturais datadas
│   ├── openapi/                     # contrato da API
│   ├── events/                      # schemas versionados
│   └── runbooks/
│
└── tools/
    └── ci/
```

### 35.1 Por que `modules/` e não `app/`

`app/` é território do framework; `modules/` é território do produto. Um módulo é um pacote PSR-4 autônomo com migrations, rotas, jobs e testes próprios — o que torna **fisicamente visível** a fronteira que o teste de arquitetura verifica logicamente. Ler a árvore de diretórios deve bastar para entender a arquitetura.

### 35.2 Registro de módulos

Cada módulo publica um `ServiceProvider` que registra bindings de contrato, rotas, migrations, comandos e agendamentos. Ativar um módulo por tenant não é carregar código diferente — é **verificar `ModuleActivation`** antes de expor rota e antes de processar job.

---

## 36. Estratégia para módulos futuros

### 36.1 Checklist para criar um módulo novo

```mermaid
flowchart TB
    Q1{"Existe vocabulário próprio<br/>e regras próprias de setor?"} -->|não| N1[Não é módulo. É feature de um existente.]
    Q1 -->|sim| Q2{"Precisa de conceito que passe<br/>nos 5 critérios de §36.3?"}
    Q2 -->|sim| N2[Promover esse conceito ao Core/Intelligence<br/>ANTES de criar o módulo — via ADR]
    Q2 -->|não| Q3{"Consegue expressar sua entrada<br/>na linguagem canônica de eventos?"}
    Q3 -->|não| N3[Ou o catálogo canônico evolui,<br/>ou usa eventos x.namespace]
    Q3 -->|sim| Q4{"Consegue ser removido<br/>sem quebrar nada?"}
    Q4 -->|não| N4[Fronteira errada. Redesenhar.]
    Q4 -->|sim| OK[Criar módulo]
```

### 36.2 Passos padronizados

1. Criar `modules/Verticals/<Nome>/` com a anatomia padrão (§5.4).
2. Definir `Contracts/` **primeiro** — o que o módulo publica e o que consome.
3. Implementar `Translators/` (ACL) mapeando o vocabulário do setor para o canônico.
4. Migrations **exclusivamente** de tabelas próprias, prefixadas (`ins_`, `bea_`, `aff_`).
5. Registrar tipos de oportunidade e score no registry, sem tocar no Core.
6. Escrever testes de contrato e de tradução antes da lógica.
7. Adicionar ao teste de arquitetura (nenhuma dependência lateral).
8. Documentar no `docs/` e no changelog.

### 36.3 Critérios de promoção ao Core

> **Esta é a regra que protege a plataforma do erro que motivou a reescrita.** Ela é deliberadamente difícil de satisfazer. Um Core que cresce por conveniência volta a ser a mistura de sistemas que a visão rejeita.

**Um conceito NÃO entra no Core apenas porque dois módulos precisam dele.** Dois módulos precisando da mesma coisa é a situação *normal* — é o que se espera de uma plataforma multivertical, não um sinal de que o Core deve crescer.

A promoção só é permitida quando **todos os cinco critérios** forem verdadeiros:

| # | Critério | Pergunta de verificação |
|---|---|---|
| 1 | **Universalidade real** | O conceito tem significado próprio independente de qualquer setor? Consigo defini-lo sem citar um mercado? |
| 2 | **Presença multivertical** | Faz sentido em múltiplas verticais — heurística de **três ou mais**, com semântica *idêntica*, não apenas parecida? |
| 3 | **Ausência de semântica setorial** | O nome sobrevive ao teste de vocabulário de §3.3? Se o termo carrega jargão de mercado, reprovado. |
| 4 | **Não representável pelo canônico existente** | Já existe entidade ou evento canônico que expresse isso, talvez com um campo a mais? Se sim, **usa-se o existente** — a resposta correta é quase sempre esta. |
| 5 | **Reduz duplicação sem aumentar acoplamento** | A promoção elimina código repetido *real* (não hipotético) sem fazer o Core depender de comportamento de módulo? |

**A heurística das "3 verticais" é condição necessária, jamais suficiente.** Ela é o primeiro filtro, não a justificativa.

#### Caso de referência — por que `Lead` não é um conceito do Core

CRM e Insurance usam "Lead". Pelo critério ingênuo ("dois módulos precisam"), Lead entraria no Core. Aplicando os cinco critérios:

| Critério | Avaliação |
|---|---|
| 1 — Universalidade | ❌ "Lead" é jargão de venda consultiva. Um salão de beleza não tem leads; tem clientes que ainda não voltaram. |
| 2 — Multivertical | ⚠️ Aparece em 2 de 6, com semântica *parecida* mas não idêntica (lead de corretora ≠ lead de CRM B2B). |
| 3 — Sem jargão | ❌ Reprovado em §3.3. |
| 4 — Já representável | ❌ **Sim, é representável:** `Customer` com `lifecycle_stage: prospect`. |
| 5 — Reduz duplicação | ❌ Não reduz nada que o campo `lifecycle_stage` já não resolva. |

**Conclusão:** Lead permanece vocabulário de CRM e Insurance (`x.crm.lead.*`, `x.insurance.lead.*`), traduzido para `customer.created` + `customer.stage_changed`. O mesmo raciocínio foi aplicado a `proposal`, `appointment`, `cart` e `affiliate` em §18.5.

**Ordem de preferência ao encontrar uma necessidade compartilhada:**

```mermaid
flowchart TB
    N["Dois ou mais módulos precisam da mesma coisa"] --> O1{"1. Um campo/valor em entidade<br/>canônica existente resolve?"}
    O1 -->|sim| R1["✅ Usar o canônico existente<br/>— resposta correta na maioria dos casos"]
    O1 -->|não| O2{"2. É comportamento de<br/>interpretação, não de dado?"}
    O2 -->|sim| R2["✅ Vai para um Intelligence Domain,<br/>não para o Core"]
    O2 -->|não| O3{"3. É sobre resultado real<br/>de uma ação?"}
    O3 -->|sim| R3["✅ Vai para Measurement"]
    O3 -->|não| O4{"4. Passa nos 5 critérios?"}
    O4 -->|não| R4["✅ Fica duplicado nos módulos.<br/>Duplicação honesta é mais barata<br/>que abstração errada no Core."]
    O4 -->|sim| R5["✅ Promover ao Core<br/>— migração planejada e documentada"]
```

**Promoção é migração planejada e documentada:** exige ADR em `docs/adr/`, período de convivência entre o evento `x.` e o canônico, e atualização de §18.4 e §3.2. Nunca acontece dentro de uma tarefa de implementação de feature.

### 36.4 Estratégia de saída (extração para serviço)

Se um módulo um dia exigir escala independente, a extração já está preparada: ele tem contrato explícito, tabelas próprias, filas próprias e nenhuma dependência lateral. A troca é substituir a injeção do contrato local por um cliente HTTP do mesmo contrato. **Não é decisão desta fase** — é a garantia de que a decisão de hoje não fecha portas.

### 36.5 Módulos previstos, não construídos

Duas listas distintas, com status distintos:

| Lista | Módulos | Status |
|---|---|---|
| **Verticais previstos** (§1.7) | Retail, Insurance, CRM, Marketplace, Beauty, Affiliate/Curator | Bounded contexts reservados. Fronteira e tradução já definidas; **um** é implementado na Foundation, os demais entram pelo `ROADMAP.md`. |
| **Módulos futuros** | Fraud Intelligence, Marketing Automation, Content Intelligence, AI Assistants, Advanced Connectors | `ARCHITECTURAL CAPABILITY` (§1.5). Sem fronteira detalhada ainda; entram como **módulos**, nunca como extensão do Core. |

Em ambos os casos vale a mesma regra: **módulo sem consumidor real não é criado**. Código sem uso não gera aprendizado, mas gera manutenção e distorce decisões de arquitetura.

---

## 37. Docker desde a fundação

### 37.1 Topologia

```mermaid
flowchart TB
    subgraph NET["network interna: jmf_internal"]
        NGX["nginx<br/>:80/:443<br/>única porta exposta"]
        APP["app (php-fpm)<br/>imagem jmf/app"]
        QUE["queue worker<br/>MESMA imagem jmf/app<br/>cmd: queue:work"]
        SCH["scheduler<br/>MESMA imagem jmf/app<br/>cmd: schedule:work"]
        MSQ[("mysql:8<br/>volume jmf_mysql")]
        RDS[("redis:7<br/>volume jmf_redis")]
    end
    CLI[Clientes / Aplicações] -->|HTTPS| NGX
    NGX --> APP
    APP --> MSQ & RDS
    QUE --> MSQ & RDS
    SCH --> MSQ & RDS
    APP -. healthcheck /health/ready .-> NGX
```

### 37.2 Serviços

| Serviço | Imagem | Comando | Persistência | Health check |
|---|---|---|---|---|
| `nginx` | própria (nginx alpine) | — | não | `curl -f localhost/health/live` |
| `app` | **`jmf/app`** | `php-fpm` | não | `php-fpm-healthcheck` / socket |
| `queue` | **`jmf/app`** (mesma) | `php artisan queue:work --queue=<filas ativas>` — na Foundation, `ingestion,default` (§21, D-15); a forma com as seis filas nomeadas é a da capacidade completa | não | processo vivo + heartbeat em Redis |
| `scheduler` | **`jmf/app`** (mesma) | `php artisan schedule:work` | não | heartbeat em Redis |
| `mysql` | `mysql:8` | — | volume `jmf_mysql` | `mysqladmin ping` |
| `redis` | `redis:7-alpine` | — | volume `jmf_redis` (AOF) | `redis-cli ping` |

**Uma imagem, três papéis.** `app`, `queue` e `scheduler` compartilham `jmf/app` e diferem apenas no comando — build único, versão idêntica, zero divergência entre o código que serve requisição e o que processa fila.

### 37.3 Dockerfile — estratégia

Multi-stage: `composer-deps` (dependências, cache aproveitável) → `runtime` (**PHP 8.3+ FPM** + extensões: pdo_mysql, redis, bcmath, intl, opcache, pcntl) → usuário **não-root** → `entrypoint.sh` que aguarda dependências saudáveis, valida as variáveis obrigatórias e executa o comando recebido.

O build ignora tudo o que não pertence ao artefato por meio de um **`.dockerignore`** obrigatório (§37.5, regra 10): `.env`, `.git/`, `vendor/`, `node_modules/`, `storage/logs/`, arquivos de teste e documentação não entram na imagem. Sem ele, um `COPY` de produção levaria segredo real para dentro de uma camada imutável e distribuível — e o critério "nenhum segredo na imagem" deixaria de ser verificável.

**Migrations não são responsabilidade do entrypoint de um serviço escalável.** `app`, `queue` e `scheduler` compartilham a imagem e podem ter várias réplicas; aplicar migration no início de cada processo criaria corrida de DDL entre réplicas. A migration é um **passo one-shot do deploy**, executado em um container efêmero da mesma imagem, com o usuário de banco que possui DDL, antes de as novas réplicas entrarem em serviço (§37.4).

A imagem carrega a aplicação **Laravel 12** (§1.1). A versão de PHP e a de framework são fixadas na imagem, não no host — é isso que torna o ambiente reproduzível entre o Windows do desenvolvedor e a VPS Linux.

### 37.4 Dev × Produção

| Aspecto | Desenvolvimento (Windows) | Produção (VPS Linux) |
|---|---|---|
| Arquivo | `docker-compose.yml` | `docker-compose.prod.yml` |
| Código | Bind mount (edição instantânea) | **Copiado na imagem** (imutável) |
| Opcache | Desligado | Ligado, com `validate_timestamps=0` |
| Debug | `APP_DEBUG=true`, Xdebug opcional | `APP_DEBUG=false`, sem Xdebug |
| Portas expostas | MySQL/Redis expostos ao host para inspeção | **Somente 80/443** |
| Workers | 1–2 por fila | Escalados por `--scale` conforme profundidade |
| Migrations | Manuais | **Passo one-shot** do deploy, antes de as novas réplicas entrarem em serviço; reversível (§37.3) |
| Logs | stdout legível | stdout JSON coletado pelo host, com **limite de tamanho e rotação** no driver de log |
| Segredos | `.env` local, nunca versionado | Variáveis do host / secret manager |
| Restart | `unless-stopped` | `always` |
| Recursos | Livre | `limits` de CPU/memória por serviço |

**Nota Windows:** bind mount de `vendor/` e `node_modules` no Windows degrada I/O severamente. Esses diretórios ficam em **volume nomeado**, não em bind mount — decisão pequena com impacto grande no dia a dia.

### 37.5 Regras invioláveis (da diretriz obrigatória)

1. **MySQL e Redis nunca dentro do container da aplicação.** Serviços separados, sempre.
2. **Dados persistentes sempre em volume nomeado.** Filesystem de container é descartável por definição.
3. **Nenhum segredo real em Dockerfile, compose ou repositório.** `.env.example` traz apenas nomes e formatos.
4. **Docker não contamina o domínio.** Nenhuma classe de `Domain/` ou `Application/` sabe que existe container, hostname de serviço ou volume. A configuração entra por variável de ambiente lida na camada de infraestrutura.
5. **Networks internas.** Só o Nginx publica porta em produção.
6. **Health checks em todos os serviços**, com `depends_on: condition: service_healthy` — a aplicação não sobe antes do banco estar pronto.
7. **Sem Kubernetes, service mesh ou microsserviços nesta fase.**
8. **Containers rodam como usuário não-root** sempre que a imagem base permitir.
9. **O artefato testado é o artefato implantado**, e rollback é troca de tag — nunca rebuild.
10. **`.dockerignore` obrigatório**, versionado junto do `Dockerfile`. Ele é o que impede que `.env`, `.git/`, `vendor/` de host, `node_modules/` e logs entrem na imagem — é parte do controle de segredo (regra 3) e da reprodutibilidade (regra 9), não uma otimização de build.
11. **Migration nunca roda no start de serviço escalável** — é passo one-shot do deploy (§37.3).
12. **Log de container tem limite de tamanho e rotação declarados no compose.** Sem isso, a política de retenção de logs (§31.2) não é cumprível e o disco da VPS é o limite de fato.

> **Status (§1.5): `IMMEDIATE IMPLEMENTATION REQUIREMENT`.** Docker é a única capacidade "de infraestrutura" que **não** admite adiamento. Ele é pré-requisito de reprodutibilidade — a suíte de testes que sustenta todas as regras deste documento precisa executar igual no Windows do desenvolvedor e no CI desde a primeira linha de código. Introduzir containerização depois é retrabalho garantido; os seis serviços de §37.2 sobem na Foundation.

### 37.6 Ciclo de trabalho

```mermaid
flowchart LR
    subgraph DEV["Windows + Docker Compose"]
        D1[docker compose up] --> D2[Ambiente idêntico ao de todos]
        D2 --> D3[Testes na mesma imagem]
    end
    D3 --> CI[CI: build + testes + scan de segredos]
    CI --> IMG[("Imagem versionada<br/>jmf/app:1.x.y")]
    IMG --> PRD["VPS Linux<br/>docker compose -f docker-compose.prod.yml up -d"]
    PRD --> RB[Rollback = tag anterior]
```

O mesmo artefato testado é o artefato implantado. Rollback é trocar tag, não refazer deploy.

---

## 38. Decisões arquiteturais (ADR resumido)

| # | Decisão | Alternativa rejeitada | Motivo |
|---|---|---|---|
| 1 | Monólito modular | Microsserviços | Domínio em descoberta; custo operacional injustificado |
| 2 | MySQL único com `tenant_id` | Banco por tenant | Simplicidade de migrations; isolamento por disciplina + teste |
| 3 | Redis para cache, fila, lock e rate limit | Kafka/RabbitMQ | Um componente resolve quatro necessidades nesta escala |
| 4 | Ingestão assíncrona com store bruto | Processamento síncrono | Protege latência e permite reprocessamento |
| 5 | Sem event sourcing | ES completo | Complexidade alta, benefício baixo agora; proveniência já garantida |
| 6 | Regras determinísticas versionadas | ML desde o início | Sem dataset confiável, ML é adivinhação não auditável |
| 7 | Contratos como única superfície entre módulos | Acesso direto a classes | Fronteira verificável automaticamente |
| 8 | Explicabilidade obrigatória em todo score | Score como número puro | Sem explicação, humano não confia nem corrige |
| 9 | Measurement como camada estrutural | Relatório posterior | A métrica de sucesso da visão depende disso |
| 10 | Outbox transacional | Dispatch direto | Elimina divergência entre estado e efeito |
| 11 | 404 em vez de 403 entre tenants | 403 explícito | Não confirmar existência de dado alheio |
| 12 | Imagem única para app/queue/scheduler | Três imagens | Elimina divergência de versão; build único |
| 13 | Versionamento na URL | Header de versão | Explícito, cacheável, trivial de rotear e depurar |
| 14 | `Domain/` sem framework | Eloquent no domínio | Testabilidade e portabilidade do núcleo de regras |
| 15 | **Laravel 12** *(v1.1)* | Laravel 11 | Projeto novo iniciado em 2026 nasce na versão corrente, não em uma anterior |
| 16 | **Catálogo canônico sem vocabulário de setor** *(v1.1)* | `lead.*`, `proposal.*`, `appointment.*`, `affiliate.*` como eventos canônicos | Evento é vocabulário tanto quanto tabela; admiti-los recriaria a mistura de sistemas que motivou a reescrita |
| 17 | **Generalização no payload, não no nome do evento** *(v1.1)* | Um evento canônico por variação de setor | `status`/`kind`/`intent_type` absorvem a variação sem multiplicar o catálogo nem ensinar setor ao Core |
| 18 | **`product.intent_signaled` graduado** *(v1.1)* | Manter `added_to_cart` no Core, ou deixar o sinal preso no vertical | Product Intelligence precisa do funil sem depender de vertical (§9, proibição 2) |
| 19 | **Promoção ao Core exige 5 critérios cumulativos** *(v1.1)* | Heurística "3+ verticais" como justificativa suficiente | Presença múltipla é o filtro inicial, não a prova de universalidade — ver caso `Lead` em §36.3 |
| 20 | **Duplicação honesta entre módulos > abstração errada no Core** *(v1.1)* | Promover ao Core na primeira repetição | Abstração prematura no núcleo é irreversível na prática; duplicação é reversível |
| 21 | **Complexidade progressiva: CAPABILITY ≠ REQUIREMENT** *(v1.1)* | Tratar todo o documento como checklist de pré-requisitos | Sem a distinção, a Foundation nunca fecha o ciclo `dado → oportunidade → resultado` |
| 22 | **Uma vertical piloto na Foundation** *(v1.1)* | Construir as seis verticais em paralelo | A segunda vertical é o teste real da generalidade do canônico; seis ao mesmo tempo reproduzem o problema original |

---

## Anexo A — Diagrama consolidado da plataforma

```mermaid
flowchart TB
    subgraph APPS["APLICAÇÕES (independentes)"]
        L[LucraOne] & C[CRM] & S[Corretora] & F[Feira Esquerda Livre] & B[Clube do Salão] & A[Curadoria/Afiliados]
    end

    subgraph EDGE["BORDA"]
        NG[Nginx] --> AUTH[AuthN/AuthZ + Rate Limit + Idempotency]
    end

    subgraph VERT["VERTICAL MODULES — tradução"]
        VR[Retail] & VC[CRM] & VI[Insurance] & VM[Marketplace] & VB[Beauty] & VA[Affiliate]
    end

    subgraph CORE["CORE"]
        TEN[Tenancy] & IDT[Identity] & ING[Ingestion] & CAN[Canonical Data] & PLT[Platform Services]
    end

    subgraph INTEL["INTELLIGENCE"]
        CI[Customer] & PI[Product] & MI[Market]
        OI[Opportunity]
    end

    MEA[MEASUREMENT & ATTRIBUTION]
    HUM[HUMAN CURATION]

    APPS --> NG
    AUTH --> VERT
    VERT --> CORE
    CORE --> INTEL
    CI & PI & MI --> OI
    OI --> HUM
    HUM --> MEA
    MEA --> INTEL
    INTEL --> AUTH
    AUTH -->|inteligência| APPS

    style CORE fill:#0b3d2e,color:#fff
    style INTEL fill:#123a5c,color:#fff
    style VERT fill:#4a3410,color:#fff
    style MEA fill:#3d1b45,color:#fff
```

## Anexo B — Rastreabilidade Visão → Arquitetura

| Item do PRODUCT_VISION | Onde está atendido |
|---|---|
| §3 Princípio arquitetural | §1, §2, §8, §9 |
| §4 O que o JMF **não** será | **§1.8** |
| §5 Quatro pilares | §4 |
| §6 Core | §3 |
| §7 Modelo de integração | §6 |
| §8 Módulos verticais | §5 |
| §9 Internal × External signals | §3.2, §4.4 |
| §10 Modelo universal de eventos | §18 (catálogo depurado de semântica vertical em v1.1 — §18.3 a §18.6) |
| §11 Opportunity central | §4.5 |
| §12 Explainable Intelligence | §4.1 |
| §13 Measurement & Feedback | §7 |
| §14 Human-in-the-loop | §4.5, §13 (papel `curator`), §27 |
| §15 ML só com dados | §4.6, §38 (decisão 6) |
| §16 Arquitetura modular | §2, §35 |
| §17 Multi-tenancy | §10, §11 |
| §18 API First | §32 |
| §19 Segurança e governança | §30, §31, §27, §23 |
| §20 Roadmap macro | **§1.5, §1.6, §1.7** — base e limites para o `ROADMAP.md` |
| §21 Evoluções futuras | §1.5 (CAPABILITY), §36.5 |
| §22 Estratégia de reescrita | §1.6 (Foundation mínima), §1.7 |
| §23 Critérios de entrada no Core | §3.2, §3.3, **§36.3** |
| §24 Métrica de sucesso | §7.4, §1.6 (o ciclo é o critério de conclusão da Foundation) |
| §25 Definição final — produtos independentes | **§1.8** |
| Diretriz obrigatória Docker | §37 |

---

**Fim do ARCHITECTURE.md — versão 1.1.2.**
Próximo documento: `ROADMAP.md` (fases, entregáveis e critérios de aceite), seguido de `SYSTEM_DESIGN.md` (schema, contratos e payloads definitivos).

> **Ao escrever o `ROADMAP.md`, ler antes §1.5, §1.6 e §1.7.** Este documento descreve a arquitetura completa; apenas §1.6 descreve o que a primeira entrega precisa conter.
