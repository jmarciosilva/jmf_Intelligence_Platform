# JMF Intelligence Platform — ROADMAP

**Status:** Roadmap Técnico de Implementação
**Versão:** 1.1.2
**Data:** 18/08/2026
**Stack:** PHP 8.3+ · Laravel 12 · MySQL 8 · Redis 7 · Nginx · Docker / Docker Compose
**Vertical piloto:** Marketplace — Feira Esquerda Livre (D-01)
**Fontes de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md` · `ARCHITECTURE.md` (v1.1)
**Documento seguinte:** `SYSTEM_DESIGN.md`

**Histórico de revisões**

| Versão | Data | Alteração |
|---|---|---|
| 1.0 | 17/08/2026 | Versão inicial — 11 fases, 71 subfases |
| 1.1.2 | 18/08/2026 | **D-06 (modelo de cobrança) fechada por decisão humana**: métrica comercial principal = **Active Customer Profiles (ACP)**, com **volume de eventos processados** como métrica secundária de *fair use*. Bloco **F0.1-F** reescrito como decisão tomada; DECISION LOG, **TD-18**, F1.10, F10.5 e resumo quantitativo atualizados. **F0.1 concluída.** Sem alteração de fases, subfases, caminho crítico ou escopo de implementação |
| 1.1.1 | 17/08/2026 | **Revisão da estratégia Docker**, sem alteração de fases, subfases ou caminho crítico: `.dockerignore` obrigatório em F1.1 (escopo, segurança e critério de aceite); comando do worker fixado nas duas filas da Foundation; migration definida como passo one-shot do deploy e ordem de deploy declarada em F10.1; rotação de log de container e backup via serviço `mysql` explicitados |
| 1.1 | 17/08/2026 | D-01 resolvida (vertical piloto: Marketplace/Feira Esquerda Livre); D-23 corrigida; **F2.11 — Vertical Pilot Adapter** criada; Foundation reduzida por complexidade progressiva (6 capacidades reclassificadas); tipos de oportunidade da Foundation restritos; caminho crítico, dependências, riscos, dívidas e resumo quantitativo recalculados |

> Este documento transforma a arquitetura em **unidades pequenas de implementação**. Ele não reabre decisões arquiteturais — quando uma decisão faltava, ela está registrada no [DECISION LOG](#decision-log) com sua resolução. Nenhuma linha de código é criada nesta etapa.

---

## Como ler este documento

### Legenda de status

| Símbolo | Significado |
|---|---|
| ⬜ | Não iniciado |
| 🚧 | Em andamento |
| ✅ | Concluído |
| ⚠️ | Bloqueado |

**F0.1 está ✅ Concluída** — todo o escopo declarado da subfase tem registro, incluindo **D-06** (modelo de cobrança), respondida por **decisão humana** em 18/08/2026: métrica comercial principal **ACP — Active Customer Profiles**, com volume de eventos como métrica secundária de *fair use*. **F0.2 está ✅ Concluída** — `docs/GLOSSARY.md` e `docs/glossary/forbidden-core-terms.txt` produzidos em 18/08/2026, com os três critérios de aceite atendidos. **F0.3 está ✅ Concluída** — 23 JSON Schemas (1 envelope + 22 eventos da classe A) em `docs/events/v1/`, com README do catálogo e 101 exemplos, produzidos em 18/08/2026. **F0.4 está ✅ Concluída** — `docs/FOUNDATION_ACCEPTANCE.md` produzido em 18/08/2026: cenário de aceite ponta a ponta determinístico, 18 condições PASS/FAIL, matriz de rastreabilidade sem lacunas e SLOs extraídos das fontes. **F0.5 está ✅ Concluída** — `docs/openapi/v1.yaml` produzido em 18/08/2026: OpenAPI 3.1 com **45 paths** e **46 operações**, exatamente as rotas de `SYSTEM_DESIGN §23.2`, nenhuma a mais e nenhuma a menos. **A FASE 0 está ✅ CONCLUÍDA** — as cinco subfases F0.1 a F0.5 entregues e validadas. **F1.1 está ✅ Concluída** — ambiente Docker de 6 serviços no ar com health checks verdes, Laravel 12.67 sobre PHP 8.3.33, `/health/live` e `/health/ready` respondendo, suíte de 15 testes verde **dentro do container** e CI configurado (build + testes + lint OpenAPI + scan de segredos). **F1.2 está ✅ Concluída** — estrutura modular com 5 módulos principais, 13 ServiceProviders registrados, Deptrac 0 violações, PHPStan nível 8 limpo, 14/14 barreiras arquiteturais com ProhibitionFixturesTest executáveis, 47 testes com 157 assertions, Reactor/Pint/CI estendido. **F1.3 está ✅ Concluída, e só passou a estar depois da F1.3.1** — a subfase foi declarada concluída em 18/08/2026 sem que a migration de `tenants` fosse descoberta pelo `migrate` e com o contexto de tenant em estado estático de processo; a auditoria de 21/08/2026 apurou, e a **F1.3.1 — Multi-Tenant Foundation Hardening** fechou: 106 testes verdes em ambiente limpo, Deptrac avaliando 81 dependências reais, barreiras arquiteturais falháveis e suíte hermética em banco dedicado. **F1.4-0 — Core Tenancy namespace alignment está ✅ Concluída** (21/08/2026): decisão **D-27** aprovada e implementada, com os 13 artefatos de tenancy migrados do layout plano para `Jmf\Core\Tenancy`, barreira arquitetural contra regressão e **nenhuma alteração funcional**. **F1.4-A — schema e migration de `applications` está ✅ Concluída** (21/08/2026): tabela fiel ao DDL de `§7.1`, descoberta automaticamente, reversível, 38 testes contra o MySQL real e três provas de mutação sobre as constraints — **sem model, action, evento ou endpoint**. **F1.4-B — model, enums e invariantes está ✅ Concluída** (21/08/2026): model `Application` com `BelongsToTenant`, os três enums de `§7.1`, UUID v7 imutável, proteção de mass assignment, 74 testes e quatro provas de mutação — desbloqueada pela decisão **D-28**, e **sem action, evento, comando ou endpoint**. A **FASE 1** está 🚧 Em andamento com F1.1, F1.2, F1.3, F1.3.1, F1.4-0, F1.4-A e F1.4-B concluídas; **a F1.4 permanece 🚧 em andamento** — F1.4-C (casos de uso) não foi iniciada — e F1.5 a F1.11 permanecem em **⬜ Não iniciado**. O status é atualizado **neste arquivo** conforme a execução avança — o ROADMAP é documento vivo, não fotografia.

### Contrato de uma subfase

Cada subfase é uma unidade de trabalho que satisfaz três condições:

1. **Cabe em uma sessão de implementação** — escopo pequeno, entregável verificável.
2. **Não exige decisão arquitetural nova** — tudo o que precisa ser decidido já está em `ARCHITECTURE.md` ou no DECISION LOG abaixo.
3. **Termina com testes verdes e build limpo** — incluindo os testes de arquitetura (`§34.2` da arquitetura).

Se durante a implementação surgir uma decisão arquitetural não prevista, a regra é: **parar, registrar no DECISION LOG, decidir, e só então continuar.** Improvisar arquitetura dentro de uma tarefa de implementação é exatamente o que produziu o sistema que estamos reescrevendo.

### Campos documentados por subfase

Objetivo · Justificativa · Dependências · Escopo · Fora do escopo · Entidades · Migrations · Models · Enums · Services · Actions/Use cases · Controllers · Endpoints · Events · Jobs · Queues · Policies · Autorização · Regras multi-tenant · Idempotência · Transações · Testes unitários · Testes feature · Testes integração · Segurança · Critérios de aceite · Definition of Done · Documentação.

Campos marcados com `—` são **deliberadamente vazios** naquela subfase, não esquecidos.

### Convenções de nomenclatura

| Item | Convenção | Exemplo |
|---|---|---|
| Namespace de módulo | `Jmf\<Modulo>` | `Jmf\Core\Tenancy` |
| Tabela do Core | `snake_case` plural, sem prefixo | `customers` |
| Tabela de vertical | prefixo de 3 letras | `ins_policies` |
| Migration | timestamp + intenção | `2026_01_01_000000_create_tenants_table` |
| Action / Use case | verbo no imperativo + `Action` | `IngestEventAction` |
| Job | verbo + `Job` | `ProcessEventJob` |
| Evento de domínio | substantivo + particípio | `ScoreUpdated` |
| Evento canônico da API | `<entidade>.<ação_passada>` | `customer.created` |
| Rota | `/api/v1/<recurso>` kebab-case | `/api/v1/customers` |
| Código de erro | `snake_case` estável | `unsupported_schema_version` |

### Definition of Done — padrão global

Vale para **toda** subfase, além do DoD específico de cada uma:

- [ ] Código na estrutura modular correta (`ARCHITECTURE.md §35`), sem violar `§8`/`§9`.
- [ ] Testes da subfase passando; suíte completa verde.
- [ ] Testes de arquitetura e de léxico do Core passando.
- [ ] PHPStan nível 8 limpo em `Domain/` e `Application/`; Pint aplicado.
- [ ] Migrations reversíveis (`down()` testado).
- [ ] Nenhum segredo em código, compose ou repositório.
- [ ] Nenhuma PII em log.
- [ ] OpenAPI atualizado quando houver endpoint novo.
- [ ] `CHANGELOG.md` atualizado.
- [ ] Status desta subfase atualizado neste ROADMAP.
- [ ] Tudo executado dentro do Docker (`docker compose exec app ...`), nunca no PHP do host.

---

## Mapa geral das fases

| Fase | Nome | Subfases | Bloco | Entregável central |
|---|---|:--:|---|---|
| **0** | Product Definition | 5 | Definição | Decisões pendentes fechadas, glossário, catálogo de eventos, contrato inicial |
| **1** | Foundation | 11 | **Foundation** | Plataforma multi-tenant autenticada, containerizada, observável |
| **2** | Event Intelligence | **11** | **Foundation** | Ingestão idempotente → entidades canônicas → **Vertical Pilot Adapter** |
| **3** | Customer Intelligence | 7 | **Foundation** | Primeiro domínio de inteligência funcional e explicável |
| **4** | Market Intelligence | 6 | Expansão | Sinais externos, tendências, purchase intent |
| **5** | Product Intelligence | 6 | Expansão | Performance, afinidade, matching, recomendação |
| **6** | Opportunity Intelligence | 6 | **Foundation** | Oportunidade com score, explicação e lifecycle |
| **7** | Human Curation | 4 | **Foundation** | Aprovar/rejeitar/ajustar com auditoria |
| **8** | Measurement & Attribution | 5 | **Foundation** | Resultado real atribuído à previsão |
| **9** | Analytics & Feedback | 4 | Expansão | Prediction vs Reality e calibração |
| **10** | Production Hardening | 7 | Produção | Deploy previsível, LGPD operacional, SDK |
| | **Total** | **72** | | |

### O bloco Foundation não é o bloco "fases 0 e 1"

`ARCHITECTURE.md §1.6` define a Foundation pelo **ciclo fechado**, não pela numeração. O ciclo `dado → inteligência → oportunidade → ação → resultado → feedback` só fecha quando existe measurement. Por isso as fases 4, 5 e 9 são **atravessadas parcialmente** e retomadas depois:

```mermaid
flowchart LR
    F0[F0 Definition] --> F1[F1 Foundation]
    F1 --> F2[F2 Event Intelligence]
    F2 --> ADP["F2.11<br/>Vertical Pilot Adapter<br/>Feira Esquerda Livre"]
    ADP --> F3[F3 Customer Intelligence]
    F3 --> F6[F6 Opportunity]
    F6 --> F7[F7 Human Curation]
    F7 --> F8[F8 Measurement]
    F8 --> MVP{{"CICLO FECHADO<br/>fim da Foundation"}}
    MVP --> F4[F4 Market]
    MVP --> F5[F5 Product]
    F4 & F5 --> F9[F9 Analytics & Feedback]
    F9 --> F10[F10 Hardening]
    style ADP fill:#4a3410,color:#fff
    style MVP fill:#0b3d2e,color:#fff
```

**Marco de fim da Foundation:** um evento real da Feira Esquerda Livre entra pelo Vertical Pilot Adapter, é traduzido para a linguagem canônica, produz um score explicável, gera uma oportunidade, um humano a aprova, uma conversão é registrada e o sistema consegue dizer se a previsão estava certa. **Uma vez.** Esse é o critério — não a contagem de features.

### Por que existe um Vertical Pilot Adapter na Foundation

A versão 1.0 deste roadmap continha uma contradição circular: D-23 afirmava que **nenhuma** vertical seria implementada antes de F8.5, enquanto F8.5 exigia **dados reais de uma vertical** para validar a Foundation. O ciclo era impossível de fechar.

A correção separa dois conceitos que a v1.0 tratava como um só:

| | **Vertical Pilot Adapter** (F2.11) | **Módulo Marketplace Intelligence completo** |
|---|---|---|
| Está na Foundation? | ✅ Sim | ❌ Não |
| O que é | Anti-Corruption Layer mínimo: traduz eventos da Feira para a linguagem canônica | Módulo vertical completo com Seller Intelligence, tendências de marketplace, regras próprias do setor |
| Tamanho | Contratos + tradutores + validação + testes | Domínio, persistência própria, endpoints no dialeto do setor |
| Por que agora | Sem ele, não há dado real para provar o ciclo — e o ACL nunca é testado | Não é necessário para fechar o ciclo |
| Quando | Antes de F3 | Roadmap próprio, após F8.5 |

**O adapter não é uma vertical implementada — é a prova de que a fronteira funciona.** Se o ACL estiver errado, é melhor descobrir agora, com 7 eventos, do que depois, com um módulo inteiro construído sobre a premissa errada.

---

## Diretriz de execução — Docker desde a fundação

Restrições permanentes, válidas de **F1.1 até F10.7**, derivadas de `ARCHITECTURE.md §37`:

| Regra | Consequência prática no roadmap |
|---|---|
| Containerização desde o início | F1.1 é a **primeira** subfase de código. Nenhuma outra começa antes dela. |
| `app`, `queue` e `scheduler` compartilham a imagem `jmf/app` | Um único Dockerfile. Diferença apenas no comando do compose. |
| MySQL e Redis nunca dentro do container da aplicação | Serviços separados no compose desde F1.1. |
| Dados persistentes em volume nomeado | `jmf_mysql`, `jmf_redis`. Nunca no filesystem do container. |
| Networks internas; só Nginx publica porta em produção | `docker-compose.prod.yml` (F10.1) expõe apenas 80/443. |
| Health checks em todos os serviços | `depends_on: condition: service_healthy` desde F1.1. |
| Variáveis de ambiente; segredos fora do repositório | `.env.example` sem valores reais; **`.dockerignore` obrigatório** desde F1.1 (`§37.5`, regra 10) impedindo `.env`, `.git/`, `vendor/` e logs na imagem; scan de segredos no CI (F1.1). |
| Migration não roda no start de serviço escalável | Passo **one-shot** do deploy (`§37.5`, regra 11) — detalhado em F10.1. |
| Log de container com limite e rotação | Declarado no compose (`§37.5`, regra 12); sem isso a retenção de 90 dias não é cumprível. |
| Dev no Windows / Prod em VPS Linux, mesma imagem | Bind mount só em dev; `vendor/` em volume nomeado. |
| Docker não contamina o domínio | Teste de arquitetura em F1.2 proíbe referência a infra em `Domain/`/`Application/`. |
| Sem Kubernetes, service mesh ou microsserviços | Fora do escopo de todas as fases deste roadmap. |
| Toda execução dentro do container | Comandos, testes, migrations e artisan sempre via `docker compose exec`. |

---
---

# FASE 0 — Product Definition ✅ CONCLUÍDA

**Objetivo da fase:** fechar as decisões que o `ARCHITECTURE.md` deixou explicitamente em aberto e produzir os artefatos de linguagem que as fases seguintes vão consumir. **Nenhuma linha de código.**

**Por que existe:** as decisões abertas (vertical piloto, cold start, retenção, cobrança) não são detalhes — elas mudam o que se constrói em F3, F6 e F8. Resolvê-las depois significa retrabalho garantido.

**Critério de saída da fase:** todo item do DECISION LOG marcado como `ABERTA` tem resolução registrada, ou está formalmente adiado com data e responsável.

> **✅ Critério de saída atendido em 18/08/2026.** Restam **2** decisões abertas — **D-05** (painel web, fecha em F10.6) e **D-19** (RPO/RTO, fecha em F10.7) —, ambas com subfase de resolução registrada e **nenhuma bloqueando a Foundation**. **D-14** permanece formalmente adiada e não bloqueante. **D-06**, a única aberta que pertencia ao escopo desta fase, foi fechada por decisão humana em F0.1.
>
> **Artefatos entregues pela FASE 0:** `docs/adr/0000-product-decisions-foundation.md` (F0.1) · `docs/GLOSSARY.md` e `docs/glossary/forbidden-core-terms.txt` (F0.2) · `docs/events/README.md`, `docs/events/v1/` com 23 schemas e `docs/events/examples/` com 23 arquivos (F0.3) · `docs/FOUNDATION_ACCEPTANCE.md` (F0.4) · `docs/openapi/v1.yaml` (F0.5). **Nenhuma linha de código, migration, container ou dependência foi produzida em toda a fase.**

---

#### F0.1 — Fechamento das decisões de produto pendentes ✅ CONCLUÍDA

**Objetivo:** transformar as decisões abertas de `ARCHITECTURE.md` em decisões registradas, com justificativa e consequência.

**Justificativa:** F1.1 pode começar sem elas, mas F3 (qual domínio de inteligência), F6 (quais tipos de oportunidade) e F8 (janelas de atribuição) não podem. Fechar cedo evita construir para o cenário errado.

**Dependências:** aprovação do `ARCHITECTURE.md` v1.1.

**Escopo:**
- Escolher a **vertical piloto** (uma só — `ARCHITECTURE.md §1.7`).
- Definir a estratégia de **cold start**: o que a plataforma responde nos primeiros 30–90 dias sem dados.
- Confirmar **retenção padrão** de eventos brutos e **janelas de atribuição**.
- Ratificar a **curadoria humana operada pelo próprio tenant**, via papel `curator` (**D-12 resolvida**).
- Ratificar os pontos deixados para o arquiteto na revisão v1.1: modelagem de `Transaction` como abstração de proposta/apólice/agendamento; promoção de `Interaction` ao Core; vocabulário setorial como valor de enum; nome do evento canônico de busca — resolvido como `catalog.searched` (**D-13**); lugar do "Seller Intelligence" — adiado como capacidade futura e **não bloqueante** (**D-14**).
- Definir **modelo de cobrança** em linhas gerais (afeta quotas e granularidade de métrica) — **fechado por decisão humana: ACP como métrica comercial principal** (**D-06**), bloco **F0.1-F**.

**Fora do escopo:** precificação comercial detalhada; contrato jurídico; decisão sobre verticais 2 a 6.

**Entidades / Migrations / Models / Enums / Services / Actions / Controllers / Endpoints / Events / Jobs / Queues / Policies:** — *(subfase documental)*

**Autorização:** — · **Multi-tenant:** — · **Idempotência:** — · **Transações:** —

**Testes:** —

**Segurança:** a decisão de cobrança e de retenção tem impacto direto em LGPD (`ARCHITECTURE.md §31`) — registrar a base legal assumida.

**Critérios de aceite:**
- [x] Vertical piloto escolhida e justificada em uma frase. — D-01, bloco **F0.1-B**
- [x] Estratégia de cold start descrita com o que a API responde quando não há dado suficiente. — D-02, bloco **F0.1-C** (volume mínimo por `score_type` fechado)
- [x] Retenção e janelas de atribuição confirmadas ou alteradas. — D-03 e D-04 confirmadas sem alteração, bloco **F0.1-D**
- [x] Os 6 pontos da revisão v1.1 ratificados ou alterados. — bloco **F0.1-A** (D-07, D-08, D-10, D-12, D-13, D-14; mais D-09)
- [x] Cada decisão registrada no DECISION LOG deste arquivo. — tabela do DECISION LOG e blocos F0.1-A a F0.1-F
- [x] **Modelo de cobrança definido em linhas gerais.** — **D-06 fechada por decisão humana** (18/08/2026): métrica comercial principal **ACP — Active Customer Profiles**, tenant-scoped; **volume de eventos processados** como métrica secundária de *fair use* e proteção operacional. Preço, planos, franquias e faturamento permanecem **explicitamente fora** desta etapa. Bloco **F0.1-F**.

**Definition of Done:** DECISION LOG atualizado ✅; `ARCHITECTURE.md` corrigido ✅ — a ratificação de **D-13** exigiu alinhar §4.2, §5.2 e §18.4-A (evento de busca fora do grupo `product.*`, grupo `Catalog` criado, total de 22 eventos preservado) e marcar Seller Intelligence como capacidade futura em §5.2 (**D-14**). ADR consolidada em `docs/adr/0000-product-decisions-foundation.md` ✅ — atualizada em 18/08/2026 com o fechamento de **D-06**. **Subfase CONCLUÍDA:** nenhum item do escopo declarado permanece em aberto. Nenhuma linha de código, migration, container ou dependência foi produzida.

**Documentação:** DECISION LOG (neste arquivo); ADR em `docs/adr/` para cada decisão estrutural.

---

#### F0.2 — Glossário e linguagem ubíqua ✅ CONCLUÍDA

**Objetivo:** produzir `docs/GLOSSARY.md` com a definição única de cada termo do Core, dos Intelligence Domains e do Measurement.

**Justificativa:** o problema original do sistema legado foi vocabulário misturado. Um glossário explícito é a barreira mais barata contra a reincidência — e é o que permite a um implementador saber, sem perguntar, se `Lead` pode aparecer no Core (não pode).

**Dependências:** F0.1.

**Escopo:**
- Definir cada entidade canônica de `ARCHITECTURE.md §3.2`, incluindo `Interaction`.
- Definir os termos de inteligência: score, reason, confidence, ruleset, feature, snapshot, opportunity, touchpoint, attribution.
- Registrar a **lista de termos proibidos no Core** (`§3.3`) com o motivo e o substituto canônico de cada um.
- Registrar o mapa `termo de setor → termo canônico` (base de `§18.5`).
- Definir o vocabulário de `lifecycle_stage`, `transaction.status`, `transaction.kind`, `intent_type`, `interaction.channel`.

**Fora do escopo:** vocabulário interno dos módulos verticais (pertence a cada módulo, quando existir).

**Entidades … Policies:** — *(documental)*

**Autorização / Multi-tenant / Idempotência / Transações:** —

**Testes:** o glossário alimenta o teste de léxico de F1.2 — a lista de termos proibidos é a fonte daquele teste.

**Segurança:** —

**Critérios de aceite:**
- [x] Todo substantivo usado em `ARCHITECTURE.md §3.2` e `§18.4` está definido. — as **13** entidades de `§3.2` (mais `CustomerProfile`, `ProductCategory`, `TransactionItem`, `ProductInteraction`, `SearchQuery`, `MergeRecord`, `CustomerIdentityKey`, `Identity Resolution` e `Role`) em `GLOSSARY §2`; os **22** eventos canônicos da classe A e os campos que substituem eventos setoriais em `GLOSSARY §6` e `§7`. Conferência automatizada: nenhuma ausência.
- [x] Cada termo proibido tem substituto canônico indicado. — `GLOSSARY §10.2`: **35** termos, cada um com vertical de origem, motivo e substituto canônico **ou** justificativa explícita de ausência de substituto direto.
- [x] Nenhuma definição do Core cita um setor específico. — `GLOSSARY §2` verificado termo a termo: **zero** ocorrências de vocabulário setorial. As três ocorrências em `§3`/`§4` estão em linhas **"Não é"** (negação) ou descrevem `affiliate` como **valor** de canal.

**Definition of Done:** `docs/GLOSSARY.md` criado ✅ — 13 capítulos, **113** termos definidos, cada conceito relevante com *é* / *não é* / *onde vive*. Lista de termos proibidos exportada em formato consumível por teste ✅ — `docs/glossary/forbidden-core-terms.txt`, **35** termos, um por linha, UTF-8, ordem alfabética, sem duplicidade e sem comentários, **sincronizado** com `GLOSSARY §10.2` (verificado automaticamente). **Subfase documental: nenhuma linha de código, JSON Schema, migration, container ou dependência foi produzida.**

**Documentação:** `docs/GLOSSARY.md` · `docs/glossary/forbidden-core-terms.txt`.

> **Pendências levantadas por F0.2 — todas ✅ RESOLVIDAS por ratificação humana em 18/08/2026** (`GLOSSARY §13`), em correção documental posterior à aprovação da subfase. **Nenhuma decisão nova foi criada** — cada uma tornou explícito o que já estava implícito nas fontes de verdade:
> 1. **`policy`** — **permanece fora** do arquivo machine-readable. A proibição de `ARCHITECTURE.md §3.3` é **semântica** e alcança apenas o sentido de **apólice de seguro**, já barrado lexicalmente por `apolice`. No sentido técnico de política da plataforma (`Policy` de autorização de `§16`, `ApplyRetentionPolicyJob`, `retention_policies`) a palavra é **permitida**, inclusive no Core. Registrado em `ARCHITECTURE.md §3.3` e `SYSTEM_DESIGN.md §4.4`.
> 2. **`cart_added`** — **permitido como valor** canônico de `IntentType` (**D-10**), acrescentado à tabela de exceções declaradas de `SYSTEM_DESIGN.md §4.4` ao lado de `quote_requested` e `checkout_started`. **`cart` continua proibido** como estrutura e permanece no arquivo.
> 3. **Tipos de oportunidade** — `ARCHITECTURE.md §4.5` foi alinhado a **D-24**: **exatamente dois** na Foundation (`customer`, `retention`); os sete demais ficam registrados como capacidade futura.
>
> `docs/glossary/forbidden-core-terms.txt` permanece com os **mesmos 35 termos** — nenhuma inclusão, nenhuma remoção.

---

#### F0.3 — Catálogo canônico de eventos v1 ✅ CONCLUÍDA

**Objetivo:** especificar formalmente, em JSON Schema, os eventos da classe A (Core) e o envelope, conforme `ARCHITECTURE.md §18`.

**Justificativa:** é o contrato mais importante da plataforma. F2 inteira depende dele. Escrito antes do código, ele vira teste; escrito depois, vira documentação desatualizada.

**Dependências:** F0.2.

**Escopo:**
- JSON Schema do **envelope** (`§18.1`), com todos os campos obrigatórios e opcionais.
- JSON Schema de cada evento da classe A: `customer.*` (7), `product.*` (6), `catalog.searched` (1), `transaction.*` (5), `session.*` (2), `signal.captured`.
- Definição dos enums de payload: `lifecycle_stage`, `status`, `kind`, `cancellation_reason`, `intent_type`, `intent_strength`, `channel`.
- Convenção de `schema_version` e política de evolução (`§18.7`).
- Exemplos válidos e inválidos por evento — os inválidos viram casos de teste.

**Fora do escopo:** eventos classe B (Intelligence, definidos em F6), classe C (Measurement, em F8) e classe D (verticais).

**Entidades … Policies:** — *(documental)*

**Idempotência:** especificar aqui a semântica de `event_id` e `idempotency_key`; a implementação é F2.2.

**Testes:** cada exemplo inválido deve ter o código de erro esperado (`unknown_event`, `unsupported_schema_version`, `invalid_payload`).

**Segurança:** proibir campos de PII livre no envelope; `ip_hash` e `user_agent_hash` já chegam hashados (`§31`).

**Critérios de aceite:**
- [x] 22 schemas de evento + 1 de envelope escritos e válidos como JSON Schema. — **23 arquivos** em `docs/events/v1/`, todos **Draft 2020-12**, com `$id`, `title`, `type: object`, `additionalProperties: false`, `required` e `properties`; todo item de `required` existe em `properties`.
- [x] Nenhum nome de evento fora da lista de `ARCHITECTURE.md §18.4-A`. — catálogo fechado conferido: **22 = 22**, nenhum a mais, nenhum a menos; `product.searched` inexistente (**D-13**); nenhuma classe B, C ou D materializada.
- [x] Nenhum campo com nome pertencente à lista de termos proibidos. — **136** nomes estruturais e valores de enum conferidos contra `docs/glossary/forbidden-core-terms.txt`: **0 violações**. Em uso apenas as exceções aprovadas (`cart_added`, `checkout_started`, `quote_requested`, `offer`, `contract`), conforme **D-10**.
- [x] Cada evento tem ao menos 1 exemplo válido e 2 inválidos. — **34 válidos** e **67 inválidos** em `docs/events/examples/`, cada inválido com `expected_error` e `expected_field` declarados.

**Definition of Done:** `docs/events/v1/*.schema.json` versionados ✅ — 23 arquivos, caminho e `$id` conforme `SYSTEM_DESIGN.md §26.3`. Índice em `docs/events/README.md` ✅ — 14 capítulos, cobrindo envelope, catálogo, classes A–D, `schema_version` e política de evolução, PII/`x-jmf-pii`, `event_id`, `idempotency_key`, `correlation_id`, `causation_id`, códigos de erro e procedência de cada schema. **Subfase documental: nenhum código PHP, JSON Schema fora da classe A, migration, container ou dependência foi produzido.**

**Documentação:** `docs/events/README.md` · `docs/events/v1/` (23 schemas) · `docs/events/examples/` (23 arquivos).

> **Validação executada com ferramentas locais** (não há validador JSON Schema instalado, e instalá-lo exigiria dependência que a subfase proíbe): parse JSON 23/23; conformidade estrutural 23/23; catálogo fechado ✅; léxico 0 violações; **15 enums** conferidos contra as fontes, 0 divergências; `x-jmf-pii` exato em `customer.created`, `customer.updated`, `customer.identified` e `catalog.searched`; **34/34** exemplos válidos aceitos e **65/65** exemplos inválidos rejeitados pelo schema — os 2 restantes (`unknown_event`, `unsupported_schema_version`) são decididos pelo registry, não pelo JSON Schema (`SYSTEM_DESIGN.md §27.2`). A validação com validador certificado entra em F1.2/F2.1, quando o ambiente PHP existir.
>
> **Correção final aplicada em 18/08/2026, após aprovação humana.** As duas divergências levantadas por F0.3 foram **corrigidas na fonte**, e a subespecificação remanescente foi **formalmente fechada**:
> 1. ✅ `SYSTEM_DESIGN.md §24.1` mostrava `catalog.searched` com `subject: {type: "customer"}`, contra `§26.2`. O exemplo foi corrigido para `subject: {type: "catalog"}`, com nota registrando que é o **único** evento da classe A com `external_id` opcional (**D-13**).
> 2. ✅ `SYSTEM_DESIGN.md §26.3` chamava de `unknown_field` o campo desconhecido **dentro do payload**. Corrigido para **`invalid_payload`**, conforme `§27.2`, com nota separando as duas camadas: `unknown_field` permanece exclusivamente como `details[].code` de `422 validation_failed` no **envelope**.
> 3. ✅ **`signal.captured` — subespecificação fechada.** `§26.2` declarava os cinco campos obrigatórios sem declarar tipos, e não havia enum de `signal_type` em fonte alguma. Contrato v1 fixado por decisão humana: `signal_type` é **string livre não vazia**; `value` é **escalar — `string` · `number` · `boolean`** (`object`, `array` e `null` rejeitados), para suportar volume, taxa, estado booleano ou classificação textual sem trazer estrutura de provider para o Core; `unit` segue opcional. Nenhum campo novo foi criado. **Apenas `signal.captured.schema.json` mudou** — os outros 22 schemas permanecem byte a byte idênticos.

---

#### F0.4 — Métricas de sucesso e critério de conclusão da Foundation ✅ CONCLUÍDA

**Objetivo:** definir, de forma verificável, quando a Foundation está pronta.

**Justificativa:** `ARCHITECTURE.md §1.6` define o critério qualitativamente ("o ciclo fecha uma vez"). Sem instrumentação combinada, "fechou" vira opinião.

**Dependências:** F0.1.

**Escopo:**
- Definir o **cenário de aceite ponta a ponta** da Foundation: dados de entrada, score esperado, oportunidade esperada, ação, conversão, comparação previsão × realidade.
- Definir as métricas de plataforma a acompanhar desde F1 (`ARCHITECTURE.md §28.2`).
- Definir metas de latência (p95 de leitura ≤ 200 ms; p95 de aceitação de evento ≤ 300 ms).
- Definir o que **não** será medido na Foundation, para evitar instrumentação prematura.

**Fora do escopo:** dashboards de negócio; métricas de produto (adoção, retenção de tenant).

**Entidades … Policies:** — *(documental)*

**Testes:** o cenário de aceite descrito aqui **se torna** o teste `Smoke/FoundationCycleTest` de F8.5.

**Critérios de aceite:**
- [x] Cenário ponta a ponta descrito com dados concretos e resultado esperado. — `FOUNDATION_ACCEPTANCE §6` a `§13`: fixtures determinísticas (tenant `acc-feira`, application `app-feira-acc` `type: marketplace`, `C-ACC-001`, 3 produtos, 4 perfis de fundo para o mínimo de quintis de **F0.1-C**), **11 eventos no dialeto da Feira** cobrindo os seis tipos exigidos por F8.5, tradução para os canônicos, `CustomerOpportunity` `subtype: intent_not_converted`, aprovação por `curator` do tenant, ação reportada, conversão real e **`PredictionOutcome` com `error = 49.9000`**.
- [x] Lista de métricas mínimas fechada. — `FOUNDATION_ACCEPTANCE §14.2`: as **seis** categorias de `SYSTEM_DESIGN §33.3`, com valores esperados por métrica no cenário (`§14.3`), o que **não** será medido (`§14.5`) e as **9** métricas sem threshold nas fontes registradas como tal (`§14.4`), sem número inventado.
- [x] Metas de latência registradas. — `FOUNDATION_ACCEPTANCE §14.1`: p95 de aceitação de lote de 100 eventos ≤ **300 ms**; p95 de leitura de inteligência ≤ **200 ms**; evento aceito → efeito canônico ≤ **30 s**; evento aceito → score recomputado ≤ **5 min**; suíte `Smoke` < **3 min**. Todas com fonte citada.

**Definition of Done:** `docs/FOUNDATION_ACCEPTANCE.md` criado ✅ — 21 capítulos, definição formal de "Foundation concluída" em **18 condições** (`C1`–`C18`), evidência e critério PASS/FAIL por condição, 5 situações de reprovação imediata e o que explicitamente **não** reprova. Referenciado por F8.5 ✅ — correspondência **11 de 11** com os passos do `Smoke/FoundationCycleTest`. **Subfase documental: nenhuma implementação, nenhum teste, nenhum código.**

**Documentação:** `docs/FOUNDATION_ACCEPTANCE.md`.

> **Matriz de rastreabilidade sem lacunas.** As 43 etapas do cenário mapeiam para subfases existentes do caminho crítico (F1.3 → F8.5). **Nenhuma lacuna de roadmap encontrada**, nenhuma subfase nova foi criada e nenhuma etapa depende de F4, F5, F9 ou F10.
>
> **ACP separado do aceite técnico** (`FOUNDATION_ACCEPTANCE §14.6`): **D-06** define ACP como métrica **comercial**, implementada em **F10.5**, fora da Foundation — ela **não participa** do aceite. Registrada a lacuna, não bloqueante, de que a definição operacional de *"atividade elegível"* pertence a F10.5 e não está especificada nas fontes.
>
> **Nenhuma decisão humana/arquitetural necessária** e **nenhuma inconsistência documental nova** foram encontradas nesta subfase.

---

#### F0.5 — Esqueleto do contrato OpenAPI v1 ✅ CONCLUÍDA

**Objetivo:** escrever o contrato OpenAPI 3.1 dos endpoints previstos para a Foundation, **antes** da implementação (`ARCHITECTURE.md §32.1`).

**Justificativa:** API-first significa contrato antes de código. Além disso, o contrato escrito cedo revela inconsistências de payload que custam caro depois de existir integração.

**Dependências:** F0.3.

**Escopo:**
- Envelope de erro padrão `{error: {code, message, details[], request_id}}`.
- Cabeçalhos comuns: `Authorization`, `Idempotency-Key`, `X-Request-Id`, `X-RateLimit-*`, `Retry-After`.
- Paginação por cursor.
- Endpoints da Foundation (`ARCHITECTURE.md §32.3`), ainda sem implementação.
- Catálogo de códigos de erro estáveis.

**Fora do escopo:** endpoints de Market e Product Intelligence (F4/F5); webhooks (fora da Foundation); SDK (F10.6).

**Entidades … Jobs / Queues / Policies:** —

**Endpoints:** especificados, **não implementados**.

**Segurança:** documentar esquema de autenticação e escopos por endpoint; nenhum exemplo com credencial real.

**Critérios de aceite:**
- [x] Arquivo OpenAPI válido (lint sem erro). — `docs/openapi/v1.yaml`, **OpenAPI 3.1.0**, YAML parseado por inteiro (6.100 linhas lógicas), **round-trip idêntico** ao documento de origem, **0** `operationId` duplicado, **0** path duplicado, **52** referências internas todas resolvidas e **4** referências externas aos schemas de F0.3, todas existentes.
- [x] Todo endpoint da Foundation presente com request/response de exemplo. — **46 operações em 45 paths**, batendo exatamente com `SYSTEM_DESIGN §23.2`: **0 faltando, 0 excedente**, e **nenhuma** rota de fase posterior (`§23.3`) antecipada. Todas as **16** operações com corpo trazem exemplo de requisição; todas as respostas trazem exemplo, **exceto as duas que respondem `204 No Content`** (`authLogout`, `releaseReviewItem`), que por definição não têm corpo.
- [x] Catálogo de erros completo. — os **36** códigos de `SYSTEM_DESIGN §19.2` estão no enum de `components.schemas.Error`, **nenhum inventado e nenhum renomeado**, incluindo os oito exigidos por este critério. `quota_exceeded` foi deliberadamente **omitido**: é reservado e não emitido na Foundation (**TD-18**).

**Definition of Done:** `docs/openapi/v1.yaml` versionado ✅ — caminho exatamente como especificado aqui. Validado no CI a partir de F1.1 ⬜ — pendente porque o CI só existe em F1.1; a validação desta subfase foi feita com ferramentas locais, sem instalar dependência. **Contrato, não implementação: nenhum endpoint existe em código, e cada operação declara em `x-jmf-phase` a subfase que a implementará.**

**Documentação:** `docs/openapi/v1.yaml`.

> **Conformidade verificada contra as fontes.** Scopes: os **9** de `§16.1`, nenhum inventado; `webhooks:manage` ausente, como manda a fonte. Papéis e ator (`M`, `H`, `M/H`) conforme `§23.2`; as **6** operações de curadoria são exclusivamente humanas (**D-12**), e API key nelas responde `403 human_actor_required`. Idempotência: **17** escritas exigem `Idempotency-Key`, sem divergência com `§23.2`. Multi-tenancy: `tenant_id` **não aparece** como parâmetro nem em nenhum schema de requisição. PII: o schema público de `Customer` **não** expõe `name`, `email`, `phone` nem `document`; `payload_sealed`, `identity_salt` e `secret_hash` não são expostos. Léxico: **222** nomes estruturais conferidos contra `forbidden-core-terms.txt`, **0 violações**. `OpportunityType` = `customer` · `retention` (**D-24**); `publication_mode` aceita **somente `always_review`** no `PATCH` (**SD-20**). Paginação por cursor, com allowlist de filtro e de ordenação por endpoint conforme `§18`.
>
> **Reuso dos schemas de F0.3.** OpenAPI 3.1 usa JSON Schema 2020-12, o mesmo dialeto de F0.3, então os contratos de evento são referenciados por `$ref` relativo a `../events/v1/*.schema.json` — **nenhum schema foi copiado nem alterado**, e não existe segunda versão conflitante dentro do OpenAPI. Ferramenta que não resolva `$ref` externo precisa de um passo de *bundling*, e essa é a única concessão: o contrato não se dobra à ferramenta.
>
> **Duas lacunas registradas, não bloqueantes**, ambas marcadas com `x-jmf-gap` no próprio arquivo: o schema completo do payload por evento do dialeto da vertical piloto pertence a **F2.11**; e a duração da janela de reserva de curadoria (`expires_at`) não tem valor definido nas fontes — a coluna existe, o número não —, e pertence a **F7.1**.

---
---

# FASE 1 — Foundation 🚧

**Objetivo da fase:** entregar uma plataforma multi-tenant autenticada, autorizada, auditada, observável e containerizada — **sem nenhuma inteligência ainda**. É o alicerce sobre o qual tudo é construído.

**Por que existe antes de qualquer inteligência:** um score calculado sobre dados sem isolamento de tenant não é um score errado — é um incidente de segurança. Isolamento e identidade vêm primeiro, sempre.

**Critério de saída da fase:** é possível criar um tenant, uma application e uma API key; autenticar com ela; receber `404` ao tentar acessar dado de outro tenant; e ver o request rastreado de ponta a ponta por `correlation_id` — tudo rodando em containers.

---

#### F1.1 — Ambiente Docker e esqueleto Laravel 12 ✅ CONCLUÍDA

**Objetivo:** subir o ambiente completo de desenvolvimento em containers, com a aplicação Laravel 12 respondendo, antes de qualquer código de domínio.

**Justificativa:** `ARCHITECTURE.md §37` trata Docker como `IMMEDIATE IMPLEMENTATION REQUIREMENT`. A suíte de testes que sustenta todas as regras deste projeto precisa executar igual no Windows do desenvolvedor e no CI desde a primeira linha. Containerizar depois é retrabalho garantido.

**Dependências:** F0.5 (para o lint de OpenAPI no CI). Nenhuma dependência de código.

**Escopo:**
- `docker/app/Dockerfile` multi-stage: `composer-deps` → `runtime` (PHP 8.3+ FPM, extensões `pdo_mysql`, `redis`, `bcmath`, `intl`, `opcache`, `pcntl`), usuário **não-root**, `entrypoint.sh`.
- `docker/nginx/` com `conf.d/app.conf`.
- `docker-compose.yml` (dev) com **6 serviços**: `nginx`, `app`, `queue`, `scheduler`, `mysql`, `redis`.
- `queue` e `scheduler` reutilizam a imagem `jmf/app`, mudando **apenas o comando**.
- Volumes nomeados `jmf_mysql`, `jmf_redis`; `vendor/` em volume nomeado (I/O no Windows).
- Network interna `jmf_internal`.
- Health checks nos 6 serviços + `depends_on: condition: service_healthy`.
- `.env.example` sem valores reais e **`.dockerignore`** versionado (`.env`, `.git/`, `vendor/`, `node_modules/`, `storage/logs/`, testes e documentação fora da imagem).
- Comando do worker com as **filas da Foundation**: `queue:work --queue=ingestion,default` (D-15).
- Laravel 12 instalado; rotas `/health/live` e `/health/ready`.
- CI: build da imagem, execução da suíte dentro do container, lint de OpenAPI, **scan de segredos**.

**Fora do escopo:** `docker-compose.prod.yml` (F10.1); Xdebug obrigatório; qualquer entidade de domínio; TLS (F10.1).

**Entidades:** — · **Migrations:** — · **Models:** — · **Enums:** —

**Services:** `HealthCheckService` (verifica MySQL e Redis).

**Actions:** —

**Controllers:** `HealthController`.

**Endpoints:** `GET /health/live` · `GET /health/ready`.

**Events / Jobs / Queues / Policies:** —

**Autorização:** `/health/live` e `/health/ready` públicos, sem dado sensível na resposta. `/health/deep` fica para F1.9.

**Regras multi-tenant:** — *(ainda não existe tenant)*

**Idempotência:** — · **Transações:** —

**Testes unitários:** `HealthCheckService` com dependências mockadas (saudável, MySQL fora, Redis fora).

**Testes feature:** `GET /health/live` → 200; `GET /health/ready` → 200 com serviços no ar, 503 com MySQL parado.

**Testes integração:** `docker compose up` sobe os 6 serviços; `queue` e `scheduler` iniciam com a mesma imagem; container da app roda como não-root; volumes persistem dados após `docker compose restart`.

**Segurança:** nenhum segredo em Dockerfile/compose/repo; container não-root; MySQL e Redis fora do container da app; `.env` no `.gitignore` **e no `.dockerignore`**; scan de segredos bloqueia o merge.

**Critérios de aceite:**
- [x] `docker compose up` sobe tudo com health checks verdes. — **6/6 serviços `(healthy)`**: `nginx`, `app`, `queue`, `scheduler`, `mysql`, `redis`, com `depends_on: condition: service_healthy` encadeado.
- [x] `/health/ready` responde 503 quando o MySQL está parado e 200 quando volta. — ciclo executado: `200` → `docker compose stop mysql` → **`503`** `{"status":"fail","components":{"mysql":"fail","redis":"ok"}}` → `docker compose start mysql` → **`200`**. Ambiente restaurado.
- [x] `app`, `queue` e `scheduler` usam a mesma imagem — verificável pelo digest. — os três em `sha256:b6b695c5e3f6…`, idêntico; diferem apenas no comando.
- [x] Dados do MySQL sobrevivem a `docker compose down && up` (sem `-v`). — tabela técnica temporária gravada, `down` + `up`, valor relido idêntico, tabela removida. Nenhum dado de domínio envolvido.
- [x] Suíte de testes executa **dentro** do container. — `docker compose exec app php artisan test`: **15 testes, 29 asserções, verde**. Nenhum comando exige PHP no host.
- [x] **`.dockerignore` presente e eficaz.** — inspeção da imagem: `.env` ausente, `.git/` ausente, `storage/logs/` vazio, `tests/` e `docs/` ausentes, nenhum `*.md`, `vendor/` proveniente do estágio `composer-deps`. Varredura por segredo do `.env` local dentro da imagem: nenhuma ocorrência.
- [x] CI: build + testes + lint OpenAPI + scan de segredos. — `.github/workflows/ci.yml` com três jobs. Validado **localmente**, em container, sem instalar nada no host: **spectral** → *"No results with a severity of 'error' found"* sobre `docs/openapi/v1.yaml`; **gitleaks** → *"no leaks found"* sobre tudo que é versionado. **CI remoto validado com sucesso no commit d6d2bb2: spectral ✅, gitleaks ✅, build ✅**.

**Definition of Done:** README com instruções de subida no Windows ✅. Pipeline de CI ativo ✅ — validado com sucesso no primeiro push (commit d6d2bb2): spectral, gitleaks e build todos passaram. Nenhum comando do projeto exigindo PHP instalado no host ✅ — Composer e PHP 8.3.33 vivem na imagem; `laravel/tinker` foi removido por não constar de `SYSTEM_DESIGN §2.2`.

**Documentação:** `README.md` (setup, comandos, troubleshooting, Windows) · `docs/runbooks/local-environment.md` (topologia, volumes, sanidade, procedimentos, diagnóstico por sintoma).

> **Desvio de implementação registrado.** `SYSTEM_DESIGN §39.4` prevê bind mount do código em dev e `vendor/` em volume nomeado. No Docker Desktop em Windows o bind mount entrega os subdiretórios como `root:root 0755`, e o container roda como **não-root** (regra inviolável 8) — o Laravel não consegue escrever em `bootstrap/cache` e o container morre no boot. `storage/` e `bootstrap/cache` passaram a volumes nomeados (`jmf_storage`, `jmf_bootstrap_cache`) pelo **mesmo motivo já aprovado para `vendor/`**. São artefatos gerados, não código-fonte, e o log da aplicação vai para stdout (`§33.1`). Nenhuma regra inviolável foi relaxada.
>
> **Migrations padrão do esqueleto Laravel — decisão humana pendente, não bloqueante.** O esqueleto trouxe três migrations (`users`/`password_reset_tokens`/`sessions`, `cache`, `jobs`). Elas **não foram executadas** (`migrate:status` → *"Migration table not found"*) e os arquivos foram deixados como vieram: `SYSTEM_DESIGN §7` especifica `users` com forma própria para **F1.6**, e a plataforma usa Redis para cache e fila — `cache` e `jobs` não têm consumidor. Aplicá-las criaria schema que contradiz o design aprovado e antecipa F1.6. Registrado em `docs/runbooks/local-environment.md §8`.

---

#### F1.2 — Estrutura modular e testes de arquitetura ✅ Concluída

**Objetivo:** criar o esqueleto `modules/` e as barreiras automatizadas que impedem a violação das regras de dependência e de léxico.

**Justificativa:** as regras de `ARCHITECTURE.md §8`, `§9` e `§3.3` só valem se falharem o build. Regra verificada por revisão humana é regra que será violada sob pressão de prazo. **Esta subfase é a mais importante da fase 1** — ela é o que impede a reincidência do problema original.

**Dependências:** F1.1, F0.2 (lista de termos proibidos).

**Escopo:**
- Diretórios de `ARCHITECTURE.md §35`: `modules/Core/`, `modules/Intelligence/{Customer,Product,Market,Opportunity}/`, `modules/Measurement/`, `modules/Integration/`, `modules/Verticals/`.
- Autoload PSR-4 por módulo no `composer.json`.
- `ServiceProvider` por módulo, registrado explicitamente.
- Anatomia padrão (`§5.4`) criada vazia em cada módulo, com `.gitkeep`.
- Carregamento de migrations e rotas por módulo.
- **Testes de arquitetura** (Deptrac ou PHPAT) cobrindo as 14 proibições de `§9`.
- **Teste de léxico** varrendo `modules/Core` contra `docs/glossary/forbidden-core-terms.txt`.
- **Teste anti-Docker no domínio**: `Domain/` e `Application/` não referenciam infra.
- PHPStan nível 8 configurado para `Domain/` e `Application/`; Pint; Rector.

**Fora do escopo:** qualquer entidade; o teste de catálogo canônico fechado (F2.3, quando o registry existir); as regras de arquitetura específicas do Vertical Pilot Adapter (F2.11, quando o adapter existir).

> **Ponto de extensão declarado:** a suíte de testes de arquitetura criada aqui é o lugar onde F2.11 registrará as regras do adapter (Core não importa o adapter; adapter importa apenas `Contracts`; adapter é removível). O mecanismo nasce aqui; as regras entram quando o alvo existir.

**Entidades … Policies:** —

**Autorização / Multi-tenant / Idempotência / Transações:** —

**Testes unitários:** —

**Testes feature:** —

**Testes integração / arquitetura:**
- Core não importa Intelligence, Measurement ou Verticals.
- Módulo não importa `Domain`/`Application`/`Infrastructure` de outro módulo — só `Contracts`.
- Vertical não importa vertical.
- `Domain/` não importa Eloquent, Facade, Request, Job, Cache.
- Termos proibidos ausentes em `modules/Core`.
- **Teste do teste:** um arquivo de fixture propositalmente violando cada regra faz o respectivo teste falhar.

**Segurança:** —

**Critérios de aceite:**
- [x] Estrutura de diretórios idêntica a `ARCHITECTURE.md §35` — ✅ validada 18/08/2026
- [x] As 14 proibições de `§9` têm teste correspondente — ✅ 14/14 ProhibitionFixturesTest executáveis validadas
- [x] Fixtures de violação provam que cada teste realmente pega o erro — ✅ cada fixture escaneia e detecta real
- [x] Build falha ao introduzir `use Jmf\Verticals\...` dentro de `modules/Core` — ✅ Deptrac rule enforced
- [x] Build falha ao criar uma classe chamada `Lead` em `modules/Core` — ✅ CoreLexicalTest detecta "Lead"
- [x] PHPStan nível 8 limpo — ✅ [OK] No errors

**Artefatos entregues:**
- Estrutura modular com PSR-4 autoloading
- 13 ServiceProviders registrados (1 Core + 4 Intelligence + 1 Measurement + 1 Integration + 6 Verticals)
- Deptrac.yaml com matriz de dependências de §8.1 enforçada
- PHPStan nível 8 configurado (phpstan.neon)
- Rector 2.0 com regras PHP_83 (rector.php)
- Pint configurado com Laravel preset
- ProhibitionFixturesTest com 14 testes executáveis de barreiras
- ModuleStructureTest, CoreLexicalTest, DomainPurityTest, ArchitectureBarrierTest
- 47 testes totais com 157 assertions, 0 falhas
- CI estendido com architecture job includindo Deptrac, PHPStan, Pint, Rector
- Documentação em docs/adr/0001-modular-boundaries.md e docs/runbooks/architecture-tests.md

**Definition of Done:** testes de arquitetura no CI como gate obrigatório; documento explicando como adicionar uma regra nova — ✅ implementado

**Documentação:** `docs/adr/0001-modular-boundaries.md`; `docs/runbooks/architecture-tests.md` — ✅ produzidos

---

#### F1.3 — Tenant e TenantContext ✅ CONCLUÍDA *(fechada pela F1.3.1)*

> **Registro histórico, preservado de propósito.** Esta subfase foi marcada como concluída em 18/08/2026 com os quatro critérios de aceite assinalados, e **não estava**: a migration da tabela `tenants` não era carregada por nenhum ServiceProvider, o `TenantContext` mantinha estado estático de processo, e o teste que deveria provar a necessidade do global scope não provava. A auditoria de 21/08/2026 apurou isso sobre o commit `0e1f8e6`, e a **F1.3.1** corrigiu. O texto abaixo permanece como foi escrito; os critérios só passam a valer somando-se a F1.3.1.

**Objetivo:** implementar a raiz de isolamento e o mecanismo que a torna automática.

**Justificativa:** `ARCHITECTURE.md §10` define 8 camadas de defesa. As camadas 2, 3 e 4 (contexto, global scope, preenchimento automático) precisam existir **antes** da primeira tabela com dado de cliente — retroajustar isolamento é onde vazamentos nascem.

**Dependências:** F1.2.

**Escopo:**
- Entidade `Tenant` com settings.
- `TenantContext` imutável, preenchido uma vez por request/job.
- Trait/global scope `BelongsToTenant`: filtra leitura e preenche `tenant_id` na escrita.
- Exceção `TenantContextMissingException` — falha ruidosa, nunca silenciosa.
- Migration base com `tenant_id` + índice composto como padrão obrigatório documentado.

**Fora do escopo:** endpoints de gestão de tenant (painel administrativo é F10); quotas (F1.10); cobrança.

**Entidades:** `Tenant`.

**Migrations:** `create_tenants_table` (`id`, `slug` único, `name`, `status`, `settings` JSON, timestamps).

**Models:** `Tenant`.

**Enums:** `TenantStatus` (`active`, `suspended`, `archived`).

**Services:** `TenantContext`, `TenantResolver`.

**Actions:** `CreateTenantAction`, `SuspendTenantAction`, `ArchiveTenantAction`.

**Controllers:** — · **Endpoints:** — *(criação via comando artisan nesta fase)*

**Events:** `TenantCreated`, `TenantSuspended`.

**Jobs / Queues:** —

**Policies:** —

**Autorização:** operações de tenant restritas a comando de console nesta fase; sem superfície HTTP.

**Regras multi-tenant:** `Tenant` é a **única** tabela sem `tenant_id`. `TenantContext` nunca é preenchido a partir do corpo da requisição. Todo model multi-tenant usa `BelongsToTenant`.

**Idempotência:** `CreateTenantAction` é idempotente por `slug`.

**Transações:** criação de tenant + settings padrão em uma transação.

**Testes unitários:** `TenantContext` imutável após definido; `TenantStatus` e transições válidas.

**Testes feature:** —

**Testes integração:** model com `BelongsToTenant` sem contexto → exceção; com contexto → filtra corretamente; escrita preenche `tenant_id` automaticamente; tentativa de sobrescrever `tenant_id` manualmente é ignorada ou rejeitada.

**Segurança:** tenant `suspended` bloqueia ingestão e permite leitura (`§11`); tentativa de acesso a tenant arquivado registra evento.

**Critérios de aceite:**
- [x] Nenhuma query em tabela multi-tenant executa sem contexto.
- [x] Global scope aplicado automaticamente, sem `where` manual.
- [x] Teste que prova que remover o global scope faz um teste de isolamento falhar.
- [x] Comando `artisan jmf:tenant:create` funcional.

**Definition of Done:** padrão de migration multi-tenant documentado e seguido por todas as tabelas subsequentes.

**Documentação:** `docs/adr/0002-multi-tenancy-strategy.md`.

---

#### F1.3.1 — Multi-Tenant Foundation Hardening ✅ CONCLUÍDA

> **Subfase corretiva.** Não estava no plano original: nasceu da **auditoria técnica de 21/08/2026**, executada sobre o commit `0e1f8e6` logo após a F1.3 ser marcada como concluída. A auditoria confrontou o status documentado com o comportamento real do sistema e encontrou divergências que **invalidavam** a conclusão da F1.3 — inclusive dois critérios de aceite assinalados `[x]` que não se sustentavam em ambiente limpo.
>
> Esta subfase existe para fechar a F1.3, não para ampliá-la. Nenhum escopo de F1.4 foi antecipado.

**Objetivo:** tornar verdadeiro o que a F1.3 declarava — isolamento multi-tenant que funciona em ambiente novo, sobrevive a um worker de fila e é verificado por barreiras que podem falhar.

**Dependências:** F1.3.

---

##### O que a auditoria encontrou

| ID | Problema | Gravidade | Evidência |
|---|---|---|---|
| **P0.1** | `modules/Core/Database/migrations/2026_08_18_000001_create_tenants_table.php` nunca era carregada. Nenhum ServiceProvider chamava `loadMigrationsFrom()`, e o diretório não é o `database/migrations` padrão do Laravel. | Crítica | `migrate:status` listava só as 3 migrations do esqueleto; 20 dos 48 testes falhavam com `Table 'jmf.tenants' doesn't exist`; CI vermelho em `main`. |
| **P0.2** | `TenantContext` guardava o tenant em `private static ?int`. Em `queue:work` — processo longo que executa jobs de tenants diferentes — o valor sobrevivia ao fim de cada job. | Crítica | Um job sem `set()` próprio herdava o tenant do job anterior, sem exceção, sem log e sem sintoma. Risco **R2**, camada 2 de `ARCHITECTURE.md §10.2`. |
| **P1.1** | A suíte não usava `RefreshDatabase` e escrevia no banco de **desenvolvimento**. | Alta | 32 linhas remanescentes em `tenants` após duas execuções; a segunda execução dependia da primeira. |
| **P1.2** | Corrida na subida do Docker: `app`, `queue` e `scheduler` partiam juntos disputando a população inicial dos volumes nomeados compartilhados. | Alta | `failed to mkdir .../storage/framework: file exists`; explica o job `architecture` falhando de forma intermitente no CI (falha em `1d235a4`, passa em `caaefed`, falha em `0e1f8e6`). |
| **P1.3** | `tests/Architecture` não estava registrado no `phpunit.xml`. O CI invocava os 5 arquivos por caminho explícito. | Alta | `composer test` nunca rodava os testes de arquitetura; um teste de arquitetura novo não rodaria até alguém editar o workflow. |
| **P2.1** | `test_prohibition_8_tenant_context_structure` era `assertTrue(true)` — e a proibição #8 é justamente a de query sem contexto de tenant. Outras seis barreiras verificavam a presença de **frases de comentário** dentro de `deptrac.yaml`. | Média | Renomear a descrição de uma regra quebrava o teste; uma violação real não quebrava. |
| **P2.2** | Deptrac reportava `Violations 0 / Allowed 0 / Uncovered 0`. Os coletores usavam `^modules/...`, que nunca casa com o caminho absoluto que o Deptrac entrega, e o `ruleset` estava num formato que o Deptrac não lê. | Média | Verde por ausência de análise. A primeira dependência **legítima** de §8.1 seria reprovada. |
| **P2.3** | A regra "Measurement pode importar Opportunity Contracts" estava escrita como `layer: OpportunityIntelligence, dependsOn: OpportunityContracts` — não mencionava Measurement. | Média | A permissão pretendida não estava codificada. |
| **P3.1** | O `docker-compose.yml` montava o diretório do projeto sobre `/var/www/html` sem volume nomeado para `vendor/`. | **Crítica no CI** | Num checkout limpo o host não tem `vendor/`: o bind mount mascarava o `vendor/` da imagem e `queue` e `scheduler` morriam em `require vendor/autoload.php`. Invisível em dev, onde o host tinha `vendor/`. Derrubou os dois jobs de `677518b`. |
| **P3.2** | `docker/mysql/initdb/01-create-test-database.sh` usava `set -euo pipefail` e estava versionado com modo `100644`. | **Crítica no CI** | O entrypoint do MySQL faz `source` de scripts não executáveis; o `set -u` vazava para ele e a inicialização abortava em `MYSQL_ONETIME_PASSWORD: unbound variable`. No Windows o Docker Desktop reporta 0755 para qualquer arquivo em bind mount, então o caminho `source` só ocorria no runner Linux. |
| **P2.4** | O critério de aceite *"teste que prova que remover o global scope faz um teste de isolamento falhar"* estava `[x]`, mas o teste consultava via `DB::table()`, que nunca teve escopo. | Média | O teste não demonstrava o que o nome afirmava. |
| **P2.5** | `CreateTenantAction` gravava `identity_salt` como `random_bytes(255)` cru, em campo `$fillable` e fora de `$hidden`. | Alta | `json_encode()` sobre o model falhava com *Malformed UTF-8*; um payload externo podia plantar o sal; e o sal era elegível a sair em resposta JSON. |

---

##### Soluções adotadas

**P0.1 — descoberta de migrations modulares.**
`CoreServiceProvider::boot()` passa a chamar `loadMigrationsFrom(__DIR__.'/Database/migrations')`, e o mesmo registro foi aplicado aos **12 demais ServiceProviders de módulo** — inclusive nos que hoje só têm `.gitkeep`. Registrar antes de existir migration é deliberado: é o que impede a próxima subfase de repetir o defeito. `modules/Integration/Database/migrations/` foi criado para que a anatomia de `§5.4` valha para todos os módulos.

**P0.2 — ciclo de vida do contexto de tenant.**
O estado saiu da propriedade estática e passou a viver numa **instância registrada com `scoped()`** no container. A fachada estática (`TenantContext::set()`, `::tenantId()`) foi preservada: é a API documentada na ADR-0002 e a única forma de o global scope de `BelongsToTenant` alcançar o contexto de dentro do closure de boot de um model.

Sobre isso, `Jmf\Core\Tenancy\Infrastructure\Queue\TenantContextLifecycle` escuta os **quatro** eventos de job:

```
JobProcessing        → guarda o contexto vigente e ZERA
JobProcessed         → ZERA e restaura o guardado
JobExceptionOccurred → ZERA e restaura o guardado
JobFailed            → ZERA e restaura o guardado
```

Zerar **antes** é o que dá a garantia dura: nenhum job começa com contexto herdado, independentemente de como o anterior terminou. Restaurar **depois** é o que mantém o driver `sync` correto — nele o job roda dentro da requisição que o despachou. Escutar os três eventos de saída — e não só o caminho feliz — é o que mantém o contexto limpo justamente no caso de falha.

Foi acrescentado `TenantContext::runFor(int $tenantId, Closure $operation)`: o ciclo `resolve → set → executar → clear` numa expressão, com `finally`, para que um job não possa esquecer a limpeza.

**P1.1 — testes herméticos.**
`RefreshDatabase` em `tests/TestCase.php`, e um **banco dedicado** `jmf_testing`, criado por `docker/mysql/initdb/01-create-test-database.sh`. O engine é o mesmo de produção de propósito: testar em SQLite e servir em MySQL esconde divergência de DDL.

O ambiente da suíte passou para `tests/bootstrap.php`. A razão é específica: o container exporta `DB_*` e `QUEUE_CONNECTION` como variáveis de ambiente reais via `env_file`, elas chegam em `$_SERVER`, e é de `$_SERVER` que o `env()` do Laravel lê — enquanto o `<env force="true">` do PHPUnit escreve apenas em `putenv()` e `$_ENV`. Sem esse bootstrap a suíte rodava com a configuração de **desenvolvimento**, e os jobs iam para o Redis real em vez de executarem inline.

A tabela de apoio dos testes de isolamento saiu do DDL cru dentro do teste e virou migration em `tests/Support/migrations/`, registrada no migrator por `beforeRefreshingDatabase()`. Ela segue o padrão obrigatório da ADR-0002 e **não** aparece em `migrate:status` de produção.

**P1.2 — subida determinística do Docker.**
`queue` e `scheduler` passam a declarar `depends_on: app: condition: service_healthy`. Os três sobem da mesma imagem e compartilham os volumes nomeados; serializar o start elimina a disputa pela população inicial sem abrir mão dos volumes.

**P1.3 — arquitetura como suite de primeira classe.**
`tests/Architecture` registrado no `phpunit.xml`. O CI passou a rodar `php artisan test --testsuite=Architecture` em vez de enumerar arquivos. Todos os jobs ganharam `timeout-minutes`.

**P2.1 — barreiras que podem falhar.**
A proibição #8 virou **seis** testes estruturais reais, e foi acrescentada uma meta-barreira: `test_architecture_barriers_are_not_tautological` varre `tests/Architecture` e reprova `assertTrue(true)`, `doesNotPerformAssertions` e `markTestSkipped()` sem motivo. Comentários são removidos por `token_get_all()` antes da varredura — um docblock que explica a correção não é tautologia. O `markTestSkipped` de `DomainPurityTest` virou asserção: um Domain ausente agora acusa, em vez de passar como "pulado".

**P2.2 / P2.3 — Deptrac que analisa de verdade.**
`qossmic/deptrac-shim` (abandonado, e cujo parser não entende PHP 8.3) foi substituído por `qossmic/deptrac ^2.0`. Os coletores foram corrigidos, o Core foi decomposto nas camadas de `§5.4`, uma camada `Framework` foi criada para que a proibição #6 seja verificada por ferramenta, e o `ruleset` foi reescrito na sintaxe que o Deptrac lê. `app/` entrou nos paths.

| | Antes | Depois |
|---|---|---|
| Violations | 0 | 0 |
| **Allowed** | **0** | **81** |
| **Uncovered** | **0** | **0** |

**P2.4 — prova por mutação.**
`test_removing_the_global_scope_reveals_the_other_tenant` agora executa a **mesma** consulta com e sem o escopo: com escopo enxerga 1 linha, sem escopo enxerga 2. Acrescentado `test_finding_a_row_of_another_tenant_by_id_returns_nothing`, que cobre o caso de IDOR — o vazamento costuma acontecer no `find()`, não no `all()`.

**P2.5 — `identity_salt` seguro.**
O campo é o sal por tenant do HMAC de identity keys (`SYSTEM_DESIGN §35.3`) e existe para impedir correlacionar o mesmo titular entre dois tenants a partir do banco. Três correções somadas:

| | Antes | Depois |
|---|---|---|
| Geração | `random_bytes(255)` cru na Action | `random_bytes(32)` no `creating` do model, fora do mass assignment |
| Armazenamento | bytes crus em `BLOB` | envelope **cifrado** em `VARBINARY(512)` |
| `$fillable` | presente | **ausente** — material criptográfico não é campo de entrada |
| `$hidden` | ausente | **presente** — `toArray()` filtra antes de decifrar |
| Alteração | livre | **rejeitada**: trocar o sal invalida todas as identity keys já gravadas |

**P3.1 e P3.2 — o CI remoto de `677518b`.**
As correções anteriores foram validadas em ambiente Docker local zerado, e mesmo assim os dois jobs que constroem imagem falharam no runner. As duas causas eram a mesma classe de erro: **o Windows mascarava semântica de Linux**, e a validação local não podia enxergá-las.

| | Local (Windows) | CI (Linux, checkout limpo) |
|---|---|---|
| `vendor/` no host | existe, de um `composer install` anterior | **não existe** |
| Bind mount sobre `/var/www/html` | traz o `vendor/` do host | mascara o `vendor/` da imagem com nada |
| Modo do script de init | Docker Desktop reporta 0755 → entrypoint **executa** | modo git 644 → entrypoint faz **source** |
| `set -euo pipefail` no script | isolado no subprocesso | **vaza** para o entrypoint |

Correções: o `vendor/` voltou a ser volume nomeado no compose base — volume vazio é populado pelo Docker a partir da IMAGEM, então o container sempre enxerga o vendor do artefato construído, independente do host. A corrida de população que motivara sua remoção continua resolvida pela ordem de start (`queue` e `scheduler` esperam `app` healthy). O `docker-compose.override.yml` foi removido: com o base correto, ele era redundante. O script de init deixou de usar `set` — passou a proteger cada expansão com `${VAR:-}` e a checar erro explicitamente — e foi versionado com modo `100755`; qualquer um dos dois isolado já bastaria, e ter os dois é o que torna o script correto tanto executado quanto sourced.

Proteção contra regressão em três camadas: `tests/Architecture/ContainerDependencyIntegrityTest.php` reprova, em tempo de teste, um compose que monte o projeto sobre `/var/www/html` sem volume nomeado em `vendor/`; um passo do CI verifica `vendor/autoload.php` nos três papéis **antes** de qualquer suíte; e `pull_policy: build` elimina a consulta a um registry inexistente, que produzia `pull access denied` e escondia erro real.

O tamanho e a coluna foram decididos e registrados em **D-26** — a decisão precisou existir porque `VARBINARY(255)` e `-- cifrado`, ambos escritos em `§7.1`, não podiam valer ao mesmo tempo para um sal de 32 bytes: o envelope ocupa 256 caracteres. `SYSTEM_DESIGN §7.1` foi atualizado para `VARBINARY(512)` por decisão humana, depois da implementação validada, e as cinco fontes — `§7.1`, D-26, ADR-0002, migration e CHANGELOG — estão coerentes. A migration foi editada no lugar, sem migration corretiva, por não haver dado real a preservar nesta fase.

---

##### Testes adicionados

| Arquivo | O que prova |
|---|---|
| `tests/Feature/Tenancy/QueueTenantIsolationTest.php` | 7 casos: job não herda tenant do anterior; segundo job começa limpo e só enxerga o próprio dado; contexto limpo após exceção; query sem contexto falha ruidosamente; contexto de quem despachou é restaurado; ciclo real de worker (`queue:work --once` duas vezes no mesmo processo); `runFor` restaura mesmo lançando. |
| `tests/Feature/Tenancy/ModuleMigrationDiscoveryTest.php` | 5 casos: `tenants` existe após `migrate:fresh`; o caminho do Core está no migrator; **todo** módulo com `Database/migrations` está registrado; `migrate:status` lista a migration; o migrator resolve o arquivo. |
| `tests/Feature/Tenancy/MigrationReversibilityTest.php` | Ciclo `fresh → rollback → migrate` — o `down()` que o DoD global exigia desde a F1.1 e nunca fora exercitado. |
| `tests/Architecture/DeptracEnforcementTest.php` | Que o Deptrac avalia dependências reais (`Allowed > 0`, `Uncovered == 0`) **e** que uma dependência proibida o faz reprovar. A violação sintética é criada num diretório temporário e destruída no `tearDown` — nunca entra no código versionado. |
| `tests/Architecture/ProhibitionFixturesTest.php` | Proibição #8 reescrita em 6 testes; proibições #1/#2 e #4/#5 passam a **interpretar o ruleset** em vez de procurar frases; meta-barreira anti-tautologia. |
| `tests/Feature/Tenancy/BelongsToTenantTest.php` | Reescrito sobre fixture portável: prova de mutação do global scope e caso de IDOR por `find()`. |
| `tests/Feature/Tenancy/TenantIdentitySaltTest.php` | 15 casos: geração automática em qualquer caminho de criação; entropia (12 tenants, 12 sais distintos); ciclo `create → banco → reload` byte a byte; coluna guarda envelope cifrado e não o sal; envelope cabe na coluna; payload externo e mass assignment não plantam sal; sal imutável após criação; `json_encode()` funciona; sal ausente do JSON, inclusive em coleção. |
| `tests/Architecture/ContainerDependencyIntegrityTest.php` | 5 casos: o bind mount nunca mascara o `vendor/` da imagem; os três papéis declaram a MESMA imagem; artefatos gerados não vêm do host; `queue` e `scheduler` esperam `app` healthy; imagem local nunca é buscada em registry. |

**Prova de que os testes detectam a regressão.** Duas mutações foram aplicadas e revertidas durante a execução:

| Mutação | Resultado |
|---|---|
| Remover a assinatura do `TenantContextLifecycle` | **6 de 7** casos de `QueueTenantIsolationTest` falham |
| Trocar `private ?int $tenantId` por `private static ?int $tenantId` | `test_prohibition_8_tenant_context_is_not_process_global_state` falha |
| Voltar `identity_salt` ao desenho anterior (255 bytes crus, `$fillable`, sem `$hidden`, sem cifra) | **5 de 15** casos de `TenantIdentitySaltTest` falham |
| Remover o volume nomeado de `vendor/` do compose | `ContainerDependencyIntegrityTest` falha; e num checkout sem `vendor/` os containers morrem em `require vendor/autoload.php` |
| Voltar `set -euo pipefail` ao script de init do MySQL | sourcing no shell do entrypoint injeta `u` em `$-` e aborta em `MYSQL_ONETIME_PASSWORD: unbound variable` — reproduzido em container |

---

##### Critérios de aceite

- [x] `migrate:fresh` cria `tenants` automaticamente, sem passo manual e sem estado prévio.
- [x] Ambiente Docker completamente novo (`down -v` → `up`) sobe com os 6 serviços healthy na primeira tentativa.
- [x] Ambiente reproduzido como o CI o cria — clone limpo, **sem `vendor/` no host** e **sem override** (`-f docker-compose.yml`) — sobe com os 6 serviços healthy, e os três papéis enxergam o `vendor/` da imagem.
- [x] 100% dos testes passam em ambiente limpo — **106 testes, 348 assertions**.
- [x] Três execuções consecutivas da suíte produzem resultado idêntico.
- [x] Zero registros remanescentes: `jmf_testing.tenants` vazio após 3 execuções; banco de desenvolvimento intocado.
- [x] `TenantContext` é limpo entre jobs — provado com o worker real, não só com `sync`.
- [x] `TenantContext` é limpo após exceção em job.
- [x] Existe teste automatizado provando isolamento A → B, e ele falha sem a correção.
- [x] Nenhuma barreira de arquitetura usa `assertTrue(true)` — e há meta-barreira impedindo a volta.
- [x] Deptrac analisa classes reais: 81 dependências avaliadas, 0 uncovered.
- [x] Violação arquitetural sintética faz o Deptrac reprovar (verificado em teste automatizado).
- [x] `Tenant` serializa em JSON sem erro, e `identity_salt` não aparece na serialização.
- [x] `identity_salt` não pode ser definido por mass assignment externo, e continua criptograficamente adequado (32 bytes, cifrado em repouso).
- [x] PHPStan nível 8 limpo · Pint · Rector · Spectral · Gitleaks · Architecture Tests.

**Definition of Done:** migrations de módulo descobertas por convenção registrada e protegida por teste; contexto de tenant sem estado global de processo; suíte hermética; barreiras arquiteturais falháveis.

**Documentação:** `docs/adr/0002-multi-tenancy-strategy.md` (ciclo de vida do contexto revisto), `docs/runbooks/architecture-tests.md`, `docs/runbooks/local-environment.md`, `CHANGELOG.md`.

**Dívida contraída:** **TD-20** — `Application` do Core depende diretamente do model Eloquent em `Infrastructure`. `ARCHITECTURE.md §5.4` restringe importação *entre* módulos, não dentro de um; a dependência é legítima hoje e está declarada explicitamente no `ruleset` do Deptrac. Gatilho de pagamento: o segundo consumidor de `Tenant` fora do Core, ou o primeiro teste que precise substituir a persistência.

**Risco residual conhecido:** `SYSTEM_DESIGN §35.3` especifica `AES-256-GCM` para a cifra autenticada, e `config/app.php` usa `AES-256-CBC` — o padrão do Laravel. A divergência é anterior a esta subfase e não é específica do sal: atinge toda a cifra de PII prevista para F2.x. Registrada em **D-26** para decisão própria antes de F2.9.

---

#### F1.4 — Applications ⬜

> **Progresso por subetapa:**
> - **F1.4-0 — Core Tenancy namespace alignment: ✅ concluída** (D-27). O submódulo `Jmf\Core\Tenancy` existe e os artefatos da F1.3 vivem nele.
> - **F1.4-A — schema e migration de `applications`: ✅ concluída** (21/08/2026). Tabela criada fiel ao DDL de `SYSTEM_DESIGN §7.1`, descoberta automaticamente, reversível, com 34 testes de esquema contra o MySQL real e três provas de mutação sobre as constraints. **Só persistência** — não há model, action, evento nem endpoint.
> - **F1.4-B — model, enums e invariantes: ✅ concluída** (21/08/2026). Model `Application` com `BelongsToTenant`, os três enums de `§7.1`, UUID v7 imutável, proteção de mass assignment e 74 testes. Desbloqueada por **D-28**. **Sem action, evento, comando ou endpoint.**
> - **F1.4-C — casos de uso: ⬜ não iniciada.**
>
> **A F1.4 como um todo permanece ⬜ não concluída.**
>
> Ratificado no planejamento: **G2** não implementar transição `paused → active`; **G3** `settings` sem contrato de chaves; **G4** não criar `vertical_module`, ausente do DDL de `§7.1`; **G5** não criar `ApplicationPaused`. Ver também **TD-22** (a F1.4 usa `Str::uuid7()`) e **TD-23** (a F1.4 não copia a idempotência não-concorrente do Tenant).

**Objetivo:** implementar `Application` como origem de dados, namespace de IDs externos e escopo de credencial.

**Justificativa:** `ARCHITECTURE.md §12` — sem `Application`, "cliente 123" do PDV colide com "cliente 123" do CRM. A separação precisa existir antes da primeira entidade canônica (F2.5).

**Dependências:** F1.3.

**Escopo:**
- Entidade `Application` vinculada a `Tenant`.
- Tipo, ambiente (`production`/`sandbox`), status, settings.
- Regra de unicidade `(tenant_id, slug)`.
- Fundamento de `external_id` único por `(tenant_id, application_id, external_id)`.

**Fora do escopo:** `ModuleActivation` (F1.7); mapeamento de campos personalizado (F2.5).

**Entidades:** `Application`.

**Migrations:** `create_applications_table` (`tenant_id`, `slug`, `name`, `type`, `environment`, `status`, `settings` JSON; único `(tenant_id, slug)`).

**Models:** `Application`.

**Enums:** `ApplicationType` (`pdv`, `crm`, `marketplace`, `insurance`, `beauty`, `affiliate`, `custom`), `ApplicationEnvironment` (`production`, `sandbox`), `ApplicationStatus` (`active`, `paused`).

**Services:** `ApplicationResolver`.

**Actions:** `CreateApplicationAction`, `PauseApplicationAction`.

**Controllers / Endpoints:** — *(gestão via console nesta fase)*

**Events:** `ApplicationCreated`.

**Jobs / Queues / Policies:** —

**Autorização:** console apenas.

**Regras multi-tenant:** `Application` usa `BelongsToTenant`; nunca é resolvida por slug sem tenant no contexto.

**Idempotência:** `CreateApplicationAction` idempotente por `(tenant_id, slug)`.

**Transações:** criação em transação única.

**Testes unitários:** enums e transições de status.

**Testes feature:** —

**Testes integração:** duas applications do mesmo tenant com slugs distintos; slug repetido no mesmo tenant falha; slug igual em tenants diferentes é permitido; application de outro tenant é invisível.

**Segurança:** `sandbox` nunca compartilha dado com `production` — garantido por `application_id` nas queries de entidade canônica (validado em F2.5).

##### F1.4-A — Schema e migration ✅ CONCLUÍDA *(21/08/2026)*

Primeira subetapa: **exclusivamente** a camada de persistência. Nenhum model, action, evento,
endpoint ou regra de negócio foi criado.

**Migration:** `modules/Core/Database/migrations/2026_08_21_000001_create_applications_table.php` —
mantida no nível do Core, e não em `Core/Tenancy/Database`, porque `SYSTEM_DESIGN §4` posiciona
`Database/` por módulo, não por submódulo (confirmado em **D-27**).

**Esquema entregue**, verificado contra `SHOW CREATE TABLE` e não contra a intenção da migration:

| Objeto | Definição | Fonte |
|---|---|---|
| 11 colunas | `id · uuid · tenant_id · slug · name · type · environment · status · settings · created_at · updated_at` | `§7.1` |
| `uuid` | `CHAR(36)` charset `ascii`, collation `ascii_bin` | `§6.1` |
| `type` · `environment` · `status` | `VARCHAR ascii` + enum PHP em F1.4-B — nunca `ENUM` do MySQL | `§6.4` |
| Defaults | `environment='production'` · `status='active'` | `§7.1` · D-20 |
| `uq_applications_uuid` | UNIQUE **global** — exceção de constraint de `§12.1.1` | `§7.1` |
| `uq_applications_tenant_slug` | UNIQUE **composta** — chave natural | `§7.1` · GLOSSARY §2.1 |
| `ix_applications_tenant_status` | índice de acesso, `tenant_id`-first | `§7.1` · `§12.1` |
| `fk_applications_tenant` | FK → `tenants(id)`, **`ON DELETE RESTRICT`** e **`ON UPDATE RESTRICT`** | `§6.4`: *"RESTRICT por padrão; CASCADE apenas ... configuração do próprio tenant"* — `§7.1` é silencioso, e é explícito onde quer CASCADE |

**Ausências deliberadas:** `deleted_at` (`§6.4`, SD-05 — soft delete não é usado em tabela alguma) ·
`vertical_module` (**G4** — está em `ARCHITECTURE §12` e não no DDL normativo) · default em
`settings` (**G3**, e o MySQL não aceita default literal em coluna JSON).

**Testes adicionados — 38, todos contra o MySQL real:**

| Arquivo | Cobertura |
|---|---|
| `tests/Feature/Applications/ApplicationsSchemaTest.php` | 34 casos: tabela existe; **as 11 colunas e nenhuma a mais**; tipo, nulabilidade e default de cada coluna lidos de `information_schema`; charset `ascii` e collation `ascii_bin`; ausência de `deleted_at` e de `vertical_module`; as 4 chaves e nenhuma a mais; unicidade global do `uuid`; unicidade composta por tenant; índice de acesso começando por `tenant_id`; FK com `RESTRICT` nos dois sentidos; defaults aplicados quando a coluna é omitida; mesmo slug em tenants diferentes; slug duplicado no mesmo tenant rejeitado; `uuid` duplicado rejeitado entre tenants; tenant inexistente rejeitado; **tenant com application não pode ser apagado**; e 6 casos de coluna obrigatória recusando `NULL` |
| `ModuleMigrationDiscoveryTest` *(estendido)* | 4 casos: tabela existe após `migrate:fresh`; `migrate:status` lista a migration; o migrator resolve o arquivo; a migration está no caminho do Core e **não** em `Core/Tenancy/Database` |
| `MigrationReversibilityTest` *(estendido)* | Ciclo `fresh → rollback → migrate` cobrindo `applications`. Como ela tem FK para `tenants`, o rollback passar prova que a ordem de reversão respeita a dependência |

**Provas por mutação**, aplicadas e revertidas:

| Mutação | Testes que reprovam |
|---|---|
| Remover `uq_applications_tenant_slug` | 3 |
| Remover `fk_applications_tenant` | 3 |
| Tornar `tenant_id` nullable | 2 |

**Critérios de aceite:**
- [x] Migration descoberta automaticamente — sem `--path`, sem execução manual, sem estado prévio.
- [x] `migrate:fresh` cria `applications`; `migrate:status` a lista; `rollback` a remove; `migrate` a recria.
- [x] FK para `tenants` com `RESTRICT` verificado em `information_schema`.
- [x] Unicidades oficiais funcionam, provadas por violação real e por mutação.
- [x] Colunas obrigatórias recusam `NULL`; defaults conferem com `§7.1`.
- [x] Nenhum campo não especificado; `vertical_module` não criado.
- [x] Nenhum model, action, evento ou endpoint; OpenAPI inalterado.

**Fora do escopo, para F1.4-B em diante:** model `Application` e uso de `BelongsToTenant`; os três
enums; geração de `uuid` com `Str::uuid7()`; `$fillable` restrito; actions; `ApplicationResolver`;
evento `ApplicationCreated`; comandos de console.

---

##### F1.4-B — Model, enums e invariantes ✅ CONCLUÍDA *(21/08/2026)*

Representação de domínio e persistência. **Nenhum caso de uso**: sem action, evento, comando ou
endpoint — isso é F1.4-C.

**Desbloqueio.** A subfase parou antes da primeira classe: `ApplicationType` inclui o valor
`affiliate` por `§7.1`, e `§4.4` o proibia em `modules/Core` sem constar da allowlist. Resolvido por
**D-28**, que também corrigiu duas falhas reais da barreira lexical — ver o detalhamento da decisão.

**Artefatos**, todos em `Jmf\Core\Tenancy` (**D-27**):

| Artefato | Responsabilidade |
|---|---|
| `Infrastructure/Models/Application.php` | Model com `BelongsToTenant`, casts, UUID v7, invariantes |
| `Infrastructure/Enums/ApplicationType.php` | 7 valores de `§7.1` |
| `Infrastructure/Enums/ApplicationEnvironment.php` | `production` · `sandbox` (**D-20**) |
| `Infrastructure/Enums/ApplicationStatus.php` | `active` · `paused` |

**Invariantes implementadas**, cada uma com fonte:

| Invariante | Mecanismo | Fonte |
|---|---|---|
| `tenant_id` vem do contexto, nunca do payload | `BelongsToTenant` + fora de `$fillable` | `§6.3` |
| `tenant_id` não muda entre tenants | hook `updating` do trait | ADR-0002 |
| `uuid` é gerado pela plataforma, versão **7** | hook `creating` com `Str::uuid7()` | `§6.1.1` |
| `uuid` não é mass assignable | fora de `$fillable` | `§6.1` |
| `uuid` é **imutável** após a criação | hook `updating` | derivada de `§6.1` — trocar o identificador público repontaria toda referência externa; mesma natureza da imutabilidade de `identity_salt` |
| `type`, `environment` e `status` só assumem valores normativos | enums PHP backed | `§6.4`, `§7.1` |

**Decisões de implementação registradas:**

- **Defaults têm fonte única — o banco.** `§7.1` declara `status='active'` e
  `environment='production'` na coluna, e o model **não** os duplica. Consequência observável e
  testada: antes de reler, os atributos não existem; depois do reload, valem os defaults. F1.4-C
  informará os valores explicitamente na Action, como `CreateTenantAction` já faz.
- **Sem `$hidden`.** Não há campo sensível nesta entidade. O `Tenant` esconde `identity_salt` porque
  é material criptográfico; criar `$hidden` vazio "por padrão" esconderia a ausência de decisão.
- **`settings` sem contrato de chaves** (**G3**), com cast `json`. Apurado e documentado em teste: o
  tipo JSON do MySQL **não preserva a ordem das chaves** — quem consumir `settings` não pode depender
  dela, e F2.5 precisa saber disso ao escrever o contrato.
- **Sem lifecycle.** Nenhum `pause()`, `activate()` ou `archive()`. **G2** permanece ratificada: a
  transição `paused → active` não é especificada em fonte alguma.

**Testes adicionados — 74:**

| Arquivo | Cobertura |
|---|---|
| `ApplicationEnumsTest` | 7 casos: cada enum tem **exatamente** os valores normativos e nenhum extra; helpers; `tryFrom` recusa `web`, `staging`, `inactive`; round-trip de todos os valores |
| `ApplicationModelTest` | Geração de UUID, **versão 7 verificada pelo nibble**, unicidade, ordenação temporal, imutabilidade; casts para os três enums; hidratação a partir de string crua gravada por Query Builder; round-trip de `settings`; defaults; relacionamento com `Tenant` sem eager loading; serialização e timestamps |
| `ApplicationTenantIsolationTest` | `tenant_id` do contexto; `tenant_id` e `uuid` não mass assignable; reassignment cross-tenant rejeitado e sem efeito; listagem escopada; **IDOR por `find()` com id conhecido**; resolução por `uuid` e por `slug` de outro tenant; mesmo slug em dois tenants resolvendo certo; `count()` escopado; mutação do global scope; e leitura, `find()` e escrita **sem contexto** falhando ruidosamente |
| `CoreSubmoduleLayoutTest` *(estendido)* | Os 4 artefatos no submódulo correto; **barreira nova**: todo model multi-tenant usa `BelongsToTenant`, exceto `Tenant` |

**Provas por mutação**, aplicadas e revertidas:

| Mutação | Resultado |
|---|---|
| `Str::uuid7()` → `Str::uuid()` | 2 testes reprovam — versão e ordenação temporal |
| Remover `use BelongsToTenant` | **33** testes reprovam |
| Acrescentar `tenant_id` e `uuid` ao `$fillable` | 2 testes reprovam |
| Remover a guarda de imutabilidade do `uuid` | 1 teste reprova |

**Deptrac subiu de 81 para 91 dependências avaliadas**, com `Uncovered` em 0 — confirmação de que a
classe nova entrou na análise, e não passou por omissão.

**Fora do escopo, para F1.4-C:** `CreateApplicationAction` (idempotente por `(tenant_id, slug)`, em
transação, **sem repetir TD-23**), `PauseApplicationAction`, `ApplicationResolver`, evento
`ApplicationCreated` e os comandos `jmf:application:create|pause`.

---

**Critérios de aceite:**
- [ ] `(tenant_id, slug)` único e testado.
- [ ] Application `paused` rejeita ingestão (verificado em F2.1).
- [ ] Comando `artisan jmf:application:create` funcional.

**Definition of Done:** relação Tenant → Application documentada no glossário.

**Documentação:** `docs/GLOSSARY.md` atualizado.

---

#### F1.5 — API Keys e autenticação máquina-a-máquina ⬜

**Objetivo:** implementar credenciais de máquina com hash, escopos e revogação.

**Justificativa:** é a porta de entrada de todo dado da plataforma (`ARCHITECTURE.md §14`, `§15`). Precisa existir antes da ingestão (F2.1) e ser feita corretamente na primeira vez — credencial mal implementada é vazamento, não bug.

**Dependências:** F1.4.

**Escopo:**
- Geração no formato `jmf_<env>_<prefix>_<secret>`; segredo exibido **uma única vez**.
- Armazenamento **somente do hash SHA-256** + `prefix` indexado.
- Escopos: `events:write`, `customers:write`, `products:write`, `intelligence:read`, `opportunities:read`, `opportunities:write`, `measurement:write`.
- Middleware de autenticação: lookup por prefix → comparação em **tempo constante** → contexto (tenant + application + scopes).
- Cache curto de credencial validada (60 s), invalidado na revogação.
- Rotação: duas chaves ativas simultâneas.
- Revogação imediata; `last_used_at`.
- Restrições opcionais: allowlist de IP/CIDR, expiração.

**Fora do escopo:** autenticação humana (F1.6); chave pública de browser (fora da Foundation); OAuth.

**Entidades:** `ApiKey`.

**Migrations:** `create_api_keys_table` (`tenant_id`, `application_id`, `name`, `prefix` único indexado, `secret_hash`, `scopes` JSON, `ip_allowlist` JSON nullable, `expires_at` nullable, `last_used_at`, `revoked_at`).

**Models:** `ApiKey`.

**Enums:** `ApiScope`.

**Services:** `ApiKeyGenerator`, `ApiKeyAuthenticator`, `CredentialCache`.

**Actions:** `CreateApiKeyAction`, `RevokeApiKeyAction`, `RotateApiKeyAction`.

**Controllers:** — *(gestão via console nesta fase)*

**Endpoints:** — · **Events:** `ApiKeyCreated`, `ApiKeyRevoked`.

**Jobs / Queues:** —

**Policies:** —

**Autorização:** criação e revogação exigem console (papel humano vem em F1.6/F1.7).

**Regras multi-tenant:** a chave **é** a fonte do `tenant_id` do request. `tenant_id` no corpo da requisição → `422` (`§10.2`).

**Idempotência:** criação de chave **não** é idempotente por natureza (cada chamada gera segredo novo) — documentado explicitamente.

**Transações:** criação da chave + audit entry na mesma transação.

**Testes unitários:** formato do token; hash irreversível; comparação em tempo constante; validação de escopo; expiração; allowlist de IP.

**Testes feature:** requisição sem `Authorization` → 401; token inválido → 401; token revogado → 401; token expirado → 401; token válido mas sem o escopo exigido → 403; IP fora da allowlist → 401.

**Testes integração:** revogação invalida o cache imediatamente; duas chaves ativas funcionam durante a rotação; `last_used_at` é atualizado sem gerar contenção.

**Segurança:** segredo nunca persistido nem logado; resposta de falha de autenticação **não** revela qual parte falhou; rate limit mais agressivo no caminho de autenticação; chave de ingestão não recebe escopo de leitura por padrão.

**Critérios de aceite:**
- [ ] Segredo impossível de recuperar após a criação (teste que tenta).
- [ ] Nenhum log contém o segredo — teste que varre a saída.
- [ ] Rotação sem downtime demonstrada em teste.
- [ ] Escopos negam corretamente.

**Definition of Done:** runbook de rotação e revogação de credencial escrito.

**Documentação:** `docs/runbooks/api-keys.md`; OpenAPI com o esquema de segurança.

---

#### F1.6 — Users, memberships e papéis ⬜

**Objetivo:** implementar identidade humana e vínculo com tenant.

**Justificativa:** `ARCHITECTURE.md §13`. A curadoria humana (F7) exige usuário com papel; a auditoria exige ator identificado. Sem isso, F7 não existe.

**Dependências:** F1.5.

**Escopo (reduzido na v1.1 — complexidade progressiva):**
- `User` global (e-mail único), senha **Argon2id**.
- `Membership` (tenant + user + role), com tenant ativo por sessão.
- Papéis fixos: `owner`, `admin`, `analyst`, `curator`, `integrator`, `viewer`.
- Autenticação humana via Laravel Sanctum (token/sessão).
- **Criação direta de usuário e membership por comando de console** — suficiente para o conjunto pequeno de usuários que opera a curadoria na Foundation.

**Fora do escopo:** papéis customizados por tenant; SSO/SAML; painel web (F10.6).

> **Reclassificado para Hardening na v1.1** — nenhuma capacidade foi removida da arquitetura, apenas do caminho crítico:
>
> | Capacidade | Novo destino | Motivo | Dívida |
> |---|---|---|---|
> | **MFA obrigatório para `owner`/`admin`** | F10.3 | A Foundation opera com usuários internos conhecidos, sem exposição administrativa pública. Autenticação humana básica já basta para F7 operar. | **TD-14** |
> | **Fluxo completo de convite e aceite** (token de uso único, expiração, e-mail, reenvio) | F10.6 | Criar membership por console atende enquanto o número de usuários é pequeno e todos são internos. | **TD-15** |
>
> **O que permanece não adiável:** Argon2id, rate limit severo no login, impossibilidade de enumerar e-mails, regra do último `owner`, e o papel `curator` — sem ele F7 não existe.

**Entidades:** `User`, `Membership`.

**Migrations:** `create_users_table`, `create_memberships_table` (único `(tenant_id, user_id)`), `create_personal_access_tokens_table`.

**Models:** `User`, `Membership`.

**Enums:** `Role`, `MembershipStatus` (`active`, `revoked`).

**Services:** `AuthService`, `ActiveTenantResolver`.

**Actions:** `RegisterUserAction`, `CreateMembershipAction`, `ChangeRoleAction`, `RevokeMembershipAction`, `SwitchActiveTenantAction`.

**Controllers:** `AuthController`, `MembershipController`.

**Endpoints:** `POST /api/v1/auth/login` · `POST /api/v1/auth/logout` · `GET /api/v1/me` · `GET /api/v1/memberships`.

**Events:** `UserRegistered`, `MembershipCreated`, `MembershipRevoked`, `RoleChanged`.

**Jobs:** — · **Queues:** —

**Policies:** `MembershipPolicy`.

**Autorização:** apenas `owner`/`admin` gerenciam membership; ninguém altera o próprio papel; o último `owner` não pode ser removido.

**Regras multi-tenant:** `User` é global; **todo poder é derivado da membership do tenant ativo**. Não existe usuário com acesso implícito a todos os tenants. Trocar de tenant ativo troca o contexto inteiro.

**Idempotência:** criar membership já existente é no-op com o papel preservado.

**Transações:** criação de membership + audit em transação única.

**Testes unitários:** hierarquia de papéis; regra do último owner.

**Testes feature:** login válido/inválido; usuário de tenant A não vê memberships de tenant B (404); troca de tenant ativo muda o escopo dos dados.

**Testes integração:** usuário em dois tenants com papéis diferentes tem permissões distintas conforme o tenant ativo.

**Segurança:** Argon2id; rate limit severo no login; enumeração de e-mail impedida (resposta idêntica para existente e inexistente). **MFA adiado para F10.3 (TD-14)** — aceitável apenas enquanto o acesso administrativo não estiver exposto publicamente e todos os usuários forem internos; o gatilho de pagamento da dívida é exatamente a quebra dessa condição.

**Critérios de aceite:**
- [ ] Usuário em 2 tenants opera nos dois sem vazamento.
- [ ] Remoção do último owner bloqueada.
- [ ] Nenhuma resposta permite enumerar e-mails cadastrados.
- [ ] Papel `curator` criável por console — pré-requisito de F7.

**Definition of Done:** matriz papel × permissão documentada e refletida em teste.

**Documentação:** `docs/AUTHORIZATION.md`.

---

#### F1.7 — Autorização em três checagens e ativação de módulos ⬜

**Objetivo:** implementar o encadeamento tenant → scope → policy e o controle de módulos ativos por tenant.

**Justificativa:** `ARCHITECTURE.md §16`. As três checagens precisam ser infraestrutura, não `if` em controller — caso contrário serão esquecidas em um endpoint e ninguém notará até o incidente.

**Dependências:** F1.6.

**Escopo (reduzido na v1.1 — complexidade progressiva):**
- Middleware encadeado: verificação de tenant → verificação de scope → policy do recurso.
- **`404` em vez de `403`** para recurso de outro tenant (`§16`).
- Base de policies por recurso.
- Helper de teste que garante que todo endpoint novo tenha teste de isolamento.

**Fora do escopo:** permissões granulares customizadas; ABAC; `ModuleActivation` (ver abaixo).

> **Reclassificado para Capability na v1.1:**
>
> | Capacidade | Novo destino | Motivo | Dívida |
> |---|---|---|---|
> | **`ModuleActivation` por tenant** (tabela, enum, actions, endpoint, policy, "módulo desativado ⇒ rota inexistente") | F10.5 ou quando existir o 2º módulo ativável | Na Foundation existe **um** conjunto de módulos, ativo para todos os tenants: Core + Customer Intelligence + Opportunity + Measurement. Ligar e desligar módulo por tenant é infraestrutura sem consumidor — o primeiro caso real aparece quando o módulo Marketplace Intelligence completo existir, fora deste roadmap. | **TD-16** |
>
> **Consequência prática:** F6.2 (`OpportunityTypeConfig`) continua existindo — a granularidade que a Foundation precisa é de **tipo de oportunidade** por tenant, não de **módulo** por tenant. F2.3 (catálogo de eventos `x.`) usa a mesma configuração de tipo em vez de `ModuleActivation`.

**Entidades:** —

**Migrations:** —

**Models:** —

**Enums:** —

**Services:** `AuthorizationGate`.

**Actions:** —

**Controllers / Endpoints:** —

**Events:** —

**Jobs / Queues:** —

**Policies:** classe base `TenantScopedPolicy`.

**Autorização:** as três checagens são infraestrutura de middleware, não `if` em controller.

**Regras multi-tenant:** a checagem de tenant é a **primeira** e é inescapável; um recurso de outro tenant nunca chega à checagem de scope.

**Idempotência:** — · **Transações:** —

**Testes unitários:** ordem das três checagens; resolução de policy.

**Testes feature:** recurso de outro tenant → 404; escopo ausente → 403; papel insuficiente → 403.

**Testes integração:** **teste parametrizado sobre todos os endpoints registrados** verificando isolamento — falha automaticamente se alguém adicionar rota sem proteção.

**Segurança:** `404` não confirma existência de dado alheio; toda negação é auditada com motivo (F1.8).

**Critérios de aceite:**
- [ ] Teste que enumera as rotas e prova isolamento em cada uma.
- [ ] Adicionar rota desprotegida faz a suíte falhar.
- [ ] As três checagens ocorrem sempre na ordem correta.

**Definition of Done:** `docs/AUTHORIZATION.md` completo com a matriz de escopos por endpoint.

**Documentação:** `docs/AUTHORIZATION.md`; ADR sobre 404 vs 403.

---

#### F1.8 — Audit Log ⬜

**Objetivo:** implementar registro append-only de ações sensíveis.

**Justificativa:** `ARCHITECTURE.md §27`. Além de compliance, as decisões humanas registradas aqui são **dado de treino futuro** (`§15` da visão) — perder esse histórico no início inviabiliza a calibração de F9.

**Dependências:** F1.7.

**Escopo:**
- `AuditEntry` append-only (sem UPDATE/DELETE pela aplicação).
- Ator polimórfico: `user`, `api_key`, `system`, `job`.
- Diff `changes` com **PII redigida**.
- Contexto: IP, user agent, `correlation_id`, `request_id`.
- Auditoria automática dos eventos de F1.3–F1.7.
- Particionamento mensal previsto (implementação simples: índice por `occurred_at`).
- **Auditoria não pode ser desativada por configuração de tenant.**

**Fora do escopo:** UI de consulta (F10.6); exportação para SIEM.

**Entidades:** `AuditEntry`.

**Migrations:** `create_audit_entries_table` (`tenant_id` nullable, `occurred_at`, `actor_type`, `actor_id`, `action`, `entity_type`, `entity_id`, `changes` JSON, `context` JSON, `result`).

**Models:** `AuditEntry` (sem métodos de update/delete).

**Enums:** `AuditActorType`, `AuditResult` (`success`, `denied`, `failed`).

**Services:** `AuditLogger`, `PiiRedactor`.

**Actions:** `RecordAuditEntryAction`.

**Controllers:** `AuditController` (leitura). **Endpoints:** `GET /api/v1/audit` (paginado, filtro por período/ação/ator).

**Events:** — *(consome os eventos das subfases anteriores via listeners)*

**Jobs:** `RecordAuditEntryJob` para gravações não-críticas. **Queues:** `default`.

**Policies:** `AuditPolicy` — leitura restrita a `owner`/`admin`.

**Autorização:** leitura de auditoria é ação privilegiada e **ela própria é auditada**.

**Regras multi-tenant:** entradas escopadas por tenant; eventos de plataforma (sem tenant) só visíveis a operação interna.

**Idempotência:** entrada de auditoria é append; reprocessar um job não duplica (chave de deduplicação por `correlation_id` + `action` + `entity_id`).

**Transações:** auditoria de ação crítica grava **na mesma transação** da ação; auditoria informativa vai para fila.

**Testes unitários:** `PiiRedactor` remove e-mail, telefone, documento, token; diff correto.

**Testes feature:** criação de API key gera entrada; negação de autorização gera entrada com `denied`; leitura de auditoria de outro tenant → 404.

**Testes integração:** tentativa de UPDATE/DELETE em `audit_entries` pela aplicação falha; auditoria sobrevive a rollback da ação principal quando é informativa e **não** sobrevive quando é transacional (comportamento esperado documentado).

**Segurança:** append-only; PII redigida; retenção mínima de 5 anos para eventos de segurança; leitura auditada.

**Critérios de aceite:**
- [ ] Todas as ações de `§27.1` aplicáveis até aqui geram entrada.
- [ ] Nenhum campo de PII aparece em `changes` — teste que injeta PII e verifica.
- [ ] Model não expõe caminho de update/delete.

**Definition of Done:** lista de ações auditadas documentada e sincronizada com `§27.1`.

**Documentação:** `docs/AUDIT.md`.

---

#### F1.9 — Observabilidade mínima ⬜

**Objetivo:** logs estruturados, correlação ponta a ponta e health checks completos.

**Justificativa:** `ARCHITECTURE.md §28`. Depurar ingestão assíncrona sem `correlation_id` é adivinhação. Instrumentar antes de existir carga é barato; depois, é arqueologia.

**Dependências:** F1.8.

**Escopo (reduzido na v1.1 — complexidade progressiva):**
- Log **JSON estruturado** para stdout, com campos fixos (`timestamp`, `level`, `message`, `correlation_id`, `tenant_id`, `application_id`, `actor`, `component`, `duration_ms`).
- **Redator central de PII** aplicado no handler, não na chamada.
- `X-Request-Id` aceito ou gerado na borda, propagado a jobs e efeitos.
- Níveis com significado acordado (`error` = alguém precisa agir).
- Contadores base: requests por rota, 4xx/5xx, latência p50/p95/p99.

**Fora do escopo:** APM externo; tracing distribuído (OpenTelemetry) — `CAPABILITY`; dashboards (F10.5).

> **Reclassificado para Hardening na v1.1:**
>
> | Capacidade | Novo destino | Motivo | Dívida |
> |---|---|---|---|
> | **`/health/deep`** (filas, scheduler, conectores, atraso de ingestão, policy dedicada) | F10.5 | `/health/live` e `/health/ready` bastam para o Docker orquestrar e para o ciclo fechar. Diagnóstico operacional profundo só tem valor com operação real e plantão — que é exatamente o escopo de F10.5. | **TD-17** |
>
> **O que permanece não adiável:** log JSON estruturado, redator de PII, `correlation_id` ponta a ponta, `/health/live` e `/health/ready`. Sem `correlation_id` desde o início, depurar ingestão assíncrona é adivinhação; sem o redator, PII vaza em log e vira incidente.

**Entidades / Migrations / Models:** —

**Enums:** `LogLevel` (se necessário).

**Services:** `CorrelationIdManager`, `StructuredLogger`, `PiiLogRedactor`.

**Actions:** —

**Controllers / Endpoints:** — *(`/health/live` e `/health/ready` já existem desde F1.1)*

**Events / Jobs / Queues:** —

**Policies:** —

**Autorização:** —

**Regras multi-tenant:** `tenant_id` presente em todo log de request autenticado; log **nunca** contém dado de negócio de outro tenant.

**Idempotência:** — · **Transações:** —

**Testes unitários:** redator remove PII em estruturas aninhadas; geração e propagação de `correlation_id`.

**Testes feature:** `X-Request-Id` enviado é devolvido; ausente é gerado.

**Testes integração:** **fluxo com PII completo → varredura da saída de log sem nenhuma ocorrência** (teste obrigatório de `§34.2`); `correlation_id` do request aparece no log do job disparado por ele.

**Segurança:** nenhuma PII, token ou payload bruto em log.

**Critérios de aceite:**
- [ ] Todo log é JSON válido de uma linha.
- [ ] Teste de PII em log passa.
- [ ] Rastrear um request da borda até o job usando um único `correlation_id`.

**Definition of Done:** runbook "como investigar um problema relatado por um tenant" escrito.

**Documentação:** `docs/OBSERVABILITY.md`; `docs/runbooks/investigate-incident.md`.

---

#### F1.10 — Envelope de API v1, rate limit e idempotência HTTP ⬜

**Objetivo:** implementar a camada de borda comum a todos os endpoints.

**Justificativa:** `ARCHITECTURE.md §23` (camada 1), `§30`, `§32.2`. Padronizar erro, paginação e idempotência **antes** do primeiro endpoint de negócio evita ter que reescrever todos depois.

**Dependências:** F1.9, F0.5.

**Escopo (reduzido na v1.1 — complexidade progressiva):**
- Envelope de erro estável `{error: {code, message, details[], request_id}}` com `code` textual.
- Handler global mapeando exceções de domínio para códigos estáveis.
- Paginação por **cursor**, estável sob escrita concorrente.
- **Rate limit de segurança em três dimensões**: por API key, por tenant e por IP; headers `X-RateLimit-*` e `Retry-After`.
- **Idempotência HTTP**: tabela `idempotency_keys`, janela de 24 h, replay da resposta original.
- **`409 Conflict`** quando a mesma chave chega com corpo diferente.
- Limite de tamanho de payload.

**Fora do escopo:** endpoints de negócio; webhooks; SDK; quotas comerciais (ver abaixo).

> **Reclassificado para Capability na v1.1:**
>
> | Capacidade | Novo destino | Motivo | Dívida |
> |---|---|---|---|
> | **Quotas comerciais por tenant** (`TenantQuota`, limites de `events/mês`, nº de applications, nº de conectores, evento `QuotaExceeded`) | Quando existirem **planos e monetização reais**. **D-06 já fechou a unidade comercial — ACP**, com volume de eventos como métrica secundária de *fair use*, **mas não definiu preço, plano nem franquia** | Quota comercial é a materialização de um plano que ainda não existe. Modelar limites antes de saber o que se cobra produz um modelo que será jogado fora. | **TD-18** |
>
> **Distinção que precisa ficar clara:** *rate limit* é **proteção** e permanece na Foundation — é o que impede que um cliente com bug derrube a plataforma para os demais. *Quota* é **comercial** e depende de plano e monetização, que ainda não existem. As duas coisas foram tratadas como uma só na v1.0. **O fechamento de D-06 não apaga a distinção: rate limit técnico ≠ quota comercial.**

**Entidades:** `IdempotencyKey`.

**Migrations:** `create_idempotency_keys_table` (`tenant_id`, `key`, `request_hash`, `status`, `response_code`, `response_body`, `expires_at`; único `(tenant_id, key)`).

**Models:** `IdempotencyKey`.

**Enums:** `IdempotencyStatus` (`in_progress`, `completed`), `ErrorCode`.

**Services:** `IdempotencyGuard`, `RateLimiter`, `CursorPaginator`, `ErrorResponseFactory`.

**Actions:** —

**Controllers:** — *(middleware e infraestrutura)*

**Endpoints:** — · **Events:** —

**Jobs:** `PurgeExpiredIdempotencyKeysJob`. **Queues:** `maintenance` (ou `default` na Foundation).

**Policies:** —

**Autorização:** limites de rate limit configuráveis apenas por operação interna.

**Regras multi-tenant:** chave de idempotência escopada por tenant; rate limit por tenant impede que um tenant afete outro; chaves de cache prefixadas por tenant (`§29.1`).

**Idempotência:** **esta subfase é a camada 1** de `§23`. Toda escrita exige `Idempotency-Key`. Replay devolve a resposta original com o mesmo status.

**Transações:** registro da chave e execução da operação coordenados para que falha não deixe chave órfã em `in_progress` (timeout de liberação).

**Testes unitários:** hash de request; janela de expiração; cálculo de rate limit; cursor.

**Testes feature:** mesma chave + mesmo corpo → resposta idêntica sem reexecutar; mesma chave + corpo diferente → **409**; sem `Idempotency-Key` em escrita → 422; excedeu rate limit → 429 com `Retry-After`; payload acima do limite → 413.

**Testes integração:** duas requisições concorrentes com a mesma chave — apenas uma executa; paginação por cursor estável com inserções concorrentes.

**Segurança:** rate limit no caminho de autenticação mais agressivo; erro nunca vaza detalhe interno; `request_id` sempre presente para correlação.

**Critérios de aceite:**
- [ ] Teste de concorrência prova execução única.
- [ ] 409 em conflito de corpo — comportamento documentado no OpenAPI.
- [ ] Rate limit excedido devolve 429 com `Retry-After` e gera auditoria.
- [ ] Todos os erros seguem o envelope único.

**Definition of Done:** OpenAPI reflete exatamente os códigos implementados; teste de contrato compara os dois.

**Documentação:** `docs/openapi/v1.yaml`; `docs/API_CONVENTIONS.md`.

---

#### F1.11 — Runtime de filas, jobs e dead letter ⬜

**Objetivo:** estabelecer o contrato de job e o comportamento de retry/falha antes do primeiro job de negócio.

**Justificativa:** `ARCHITECTURE.md §21`, `§22`, `§26`. O contrato do job é o que permite começar com 2 filas e crescer para 6 por configuração (`§1.5`). Definir isso depois significa refatorar todo job existente.

**Dependências:** F1.10.

**Escopo (reduzido na v1.1 — complexidade progressiva):**
- Classe base de job com `tenant_id` obrigatório no payload e **restabelecimento do `TenantContext`**.
- `$tries`, `$backoff`, `$timeout`, `$uniqueFor` **explícitos e obrigatórios** — job sem declaração falha em teste de arquitetura.
- Backoff exponencial com **jitter ±20%**: 10 s, 30 s, 120 s, 600 s, 1800 s.
- **Classificação de erro**: transitório (retry) × permanente (dead letter imediata).
- Tabela `dead_letter_jobs` com payload, erro, tentativas, `correlation_id` — **falha sempre visível e inspecionável**.
- Comando de replay **simples**, por ID ou por tipo de job.
- Filas iniciais: `ingestion` e `default` (as 6 de `§21` são `CAPABILITY`).
- Container `queue` consumindo; container `scheduler` ativo com `withoutOverlapping()` e `onOneServer()`.
- Métrica básica: profundidade da fila.

**Fora do escopo:** as 6 filas nomeadas; circuit breaker (`CAPABILITY`); Horizon; gestão avançada de dead letter (ver abaixo).

> **Reclassificado para Hardening na v1.1:**
>
> | Capacidade | Novo destino | Motivo | Dívida |
> |---|---|---|---|
> | **Replay com múltiplos filtros** (tenant + tipo + janela combinados), **métricas avançadas de fila** (idade do job mais antigo, throughput, taxa de falha por tipo) e **console de gestão de dead letter** | F10.5 | Com volume baixo e um tenant piloto, replay por ID e profundidade de fila resolvem. Ferramental de operação em massa só se justifica quando a operação manual deixa de dar conta. | **TD-19** |
>
> **O que permanece não adiável:** retry com backoff, classificação transitório × permanente, `failed_jobs`, dead letter **visível**, idempotência de job e replay simples. Falha silenciosa nunca é aceitável — o que se adia é a ergonomia de operar em massa, não a capacidade de enxergar o problema.

**Entidades:** `DeadLetterJob`.

**Migrations:** `create_jobs_table`, `create_failed_jobs_table`, `create_dead_letter_jobs_table`.

**Models:** `DeadLetterJob`.

**Enums:** `QueueName` (`ingestion`, `default`), `FailureClass` (`transient`, `permanent`).

**Services:** `JobFailureClassifier`, `DeadLetterService`, `QueueDepthGauge`.

**Actions:** `ReplayDeadLetterAction` *(replay por ID ou por tipo — filtros combinados em F10.5)*.

**Controllers:** — · **Endpoints:** — *(operação via console nesta fase)*

**Events:** `JobDeadLettered`.

**Jobs:** `BaseTenantJob` (abstrata). **Queues:** `ingestion`, `default`.

**Policies:** —

**Autorização:** replay é comando de console, auditado.

**Regras multi-tenant:** **job sem tenant resolvido falha imediatamente**, sem tentar adivinhar (`§10.3`). O contexto é restabelecido no `handle()`, nunca herdado por acaso.

**Idempotência:** camada 4 de `§23` — `ShouldBeUnique` + lock Redis durante a execução. Replay não duplica efeito.

**Transações:** job não abre transação que envolva rede externa (`§9`, proibição 11) — regra verificada em revisão e por teste onde possível.

**Testes unitários:** classificador de falha; cálculo de backoff com jitter dentro da faixa; validação de declaração obrigatória de `$tries`/`$backoff`/`$timeout`.

**Testes feature:** —

**Testes integração:** job sem `tenant_id` falha imediatamente; erro transitório reexecuta com o backoff esperado; erro permanente vai direto para dead letter; replay reexecuta sem duplicar efeito; dois workers não executam o mesmo job único simultaneamente.

**Segurança:** payload de job **não** carrega PII nem segredo — apenas identificadores (`§22.1`, regra 3); dead letter não expõe dado sensível.

**Critérios de aceite:**
- [ ] Teste de arquitetura reprova job sem parâmetros declarados.
- [ ] Job sem tenant falha ruidosamente.
- [ ] Replay demonstradamente idempotente.
- [ ] Métrica de profundidade de fila disponível.

**Definition of Done:** runbook de dead letter (diagnóstico e replay) escrito; contrato de job documentado como referência para todas as fases seguintes.

**Documentação:** `docs/JOBS.md`; `docs/runbooks/dead-letter.md`.

---
---

# FASE 2 — Event Intelligence ⬜

**Objetivo da fase:** receber dados do mundo exterior de forma segura, idempotente e assíncrona, transformá-los em entidades canônicas — e provar, com uma aplicação real, que o Anti-Corruption Layer funciona.

**Por que existe antes de qualquer inteligência:** inteligência sobre dado duplicado, fora de ordem ou mal atribuído produz conclusões erradas com aparência de precisão — o pior resultado possível para uma plataforma cujo produto é confiança na interpretação.

**Critério de saída da fase:** a Feira Esquerda Livre envia eventos no seu próprio dialeto; o Vertical Pilot Adapter os traduz para a linguagem canônica; reenviar o mesmo lote não duplica nada; e **nenhum termo do marketplace atravessou a fronteira do Core**.

---

#### F2.1 — Endpoint de ingestão e validação de envelope ⬜

**Objetivo:** implementar `POST /api/v1/events` com validação de envelope e armazenamento bruto.

**Justificativa:** `ARCHITECTURE.md §17`. É a porta de entrada de todo dado. A validação em duas fases (envelope síncrono, semântica assíncrona) protege a latência sem aceitar lixo.

**Dependências:** F1.11, F0.3.

**Escopo:**
- `POST /api/v1/events` aceitando **lote de até 500 eventos**.
- Validação síncrona do envelope contra o JSON Schema de F0.3.
- Rejeição de `tenant_id` no corpo → `422` (`§10.2`).
- `EventRecord` com payload **original preservado** (permite reprocessar quando regra muda).
- Resposta `202` com resultado **por item** — sucesso parcial é normal e explícito.
- Application `paused` ou tenant `suspended` → ingestão bloqueada.
- Aceite de eventos atrasados até 30 dias; fora disso, aceitos e marcados `late`.

**Fora do escopo:** processamento (F2.4); dedupe (F2.2); validação semântica do payload (F2.3).

**Entidades:** `EventRecord`.

**Migrations:** `create_event_records_table` (`tenant_id`, `application_id`, `event_id`, `name`, `schema_version`, `occurred_at`, `received_at`, `status`, `payload` JSON, `envelope` JSON, `idempotency_key`, `correlation_id`, `is_late`; índices `(tenant_id, event_id)` único, `(tenant_id, name, occurred_at)`, `(tenant_id, status)`).

**Models:** `EventRecord`.

**Enums:** `EventStatus` (`received`, `processing`, `processed`, `rejected`, `failed`), `EventRejectionReason`.

**Services:** `EnvelopeValidator`, `EventIngestionService`, `LateEventDetector`.

**Actions:** `IngestEventBatchAction`.

**Controllers:** `EventIngestionController`.

**Endpoints:** `POST /api/v1/events`.

**Events:** `EventBatchReceived`.

**Jobs:** — *(enfileiramento em F2.4)* · **Queues:** —

**Policies:** `EventIngestionPolicy`.

**Autorização:** exige escopo `events:write`. Chave de ingestão não tem escopo de leitura.

**Regras multi-tenant:** `tenant_id` e `application_id` **sempre** derivados da credencial. `EventRecord` usa `BelongsToTenant`.

**Idempotência:** apenas a camada 1 (HTTP) nesta subfase; a camada 2 (evento) vem em F2.2.

**Transações:** inserção do lote em chunks, uma transação por chunk; falha de um chunk não desfaz os anteriores e o resultado por item reflete isso.

**Testes unitários:** validador de envelope contra os exemplos válidos e inválidos de F0.3; detector de evento atrasado.

**Testes feature:** lote válido → 202 com resultado por item; envelope inválido → 422 apontando o campo; `tenant_id` no corpo → 422; sem escopo `events:write` → 403; lote acima de 500 → 422; application pausada → 403; tenant suspenso → 403.

**Testes integração:** payload original recuperável byte a byte; lote com 3 válidos e 2 inválidos grava 3 e reporta 2 com motivo.

**Segurança:** limite de tamanho de payload; nenhum log do payload bruto (pode conter PII); erro não vaza estrutura interna.

**Critérios de aceite:**
- [ ] p95 de aceitação ≤ 300 ms para lote de 100 eventos.
- [ ] Resultado por item com código de erro estável.
- [ ] Payload bruto preservado para reprocessamento.
- [ ] Nenhum evento aceito sem tenant derivado da credencial.

**Definition of Done:** OpenAPI atualizado; teste de contrato verde.

**Documentação:** `docs/INGESTION.md`.

---

#### F2.2 — Idempotência de eventos ⬜

**Objetivo:** garantir que reenvio de evento nunca duplique registro nem efeito.

**Justificativa:** `ARCHITECTURE.md §23`, camadas 2 e 3. Aplicações externas com rede instável **vão** reenviar. Sem isso, uma queda de rede vira receita duplicada em relatório de measurement.

**Dependências:** F2.1.

**Escopo:**
- Índice único `(tenant_id, event_id)`.
- Índice único `(tenant_id, idempotency_key)` quando informada.
- Detecção de duplicata **antes** da inserção, com resposta `{status: duplicate, accepted: false}` e HTTP `200`.
- Comportamento em lote: duplicatas não invalidam o lote inteiro.
- Métrica de taxa de duplicação por application (indicador de problema de integração do cliente).

**Fora do escopo:** deduplicação semântica ("dois eventos diferentes que significam a mesma coisa") — não é responsabilidade da plataforma.

**Entidades:** — *(reusa `EventRecord`)*

**Migrations:** `add_idempotency_indexes_to_event_records`.

**Models / Enums:** —

**Services:** `EventIdempotencyGuard`.

**Actions:** — *(estende `IngestEventBatchAction`)*

**Controllers / Endpoints:** — · **Events:** `DuplicateEventDetected`.

**Jobs / Queues / Policies:** —

**Autorização:** —

**Regras multi-tenant:** a unicidade é **por tenant** — o mesmo `event_id` em tenants diferentes é legítimo e não colide.

**Idempotência:** **esta é a subfase central da camada 2**. A garantia é do banco (índice único), não da aplicação — corrida entre processos concorrentes não pode furar.

**Transações:** captura de violação de índice único tratada como duplicata, não como erro.

**Testes unitários:** guard classifica corretamente novo × duplicado.

**Testes feature:** mesmo evento 3× → 1 registro, 2 respostas de duplicata; lote com duplicata interna → processa 1.

**Testes integração:** **teste de concorrência** — 10 processos enviando o mesmo `event_id` simultaneamente produzem exatamente 1 registro; mesmo `event_id` em 2 tenants → 2 registros.

**Segurança:** resposta de duplicata não revela quando o original foi recebido nem por qual application (evita sondagem entre integrações).

**Critérios de aceite:**
- [ ] Teste de concorrência passa de forma determinística.
- [ ] Teste obrigatório de `§34.2` ("enviar 3× produz 1 registro e 1 efeito") verde.
- [ ] Métrica de duplicação disponível por application.

**Definition of Done:** comportamento de duplicata documentado no OpenAPI com exemplo.

**Documentação:** `docs/IDEMPOTENCY.md`.

---

#### F2.3 — Registry de schemas e catálogo canônico fechado ⬜

**Objetivo:** implementar o registro de schemas de evento e o **teste que impede a regressão corrigida na v1.1 da arquitetura**.

**Justificativa:** `ARCHITECTURE.md §18.3–18.7` e `§34.2` item 6. Sem um catálogo fechado e verificado, `proposal.accepted` volta ao Core na primeira pressa — exatamente o erro que a revisão v1.1 corrigiu.

**Dependências:** F2.2, F0.3.

**Escopo:**
- `EventSchemaRegistry` carregando os schemas de `docs/events/v1/`.
- Validação semântica do payload por nome + `schema_version`.
- Suporte a versões simultâneas durante depreciação.
- `GET /api/v1/schemas` público-por-credencial, servindo o catálogo.
- Erros estáveis: `unknown_event`, `unsupported_schema_version`, `invalid_payload` com o campo apontado.
- **Teste de catálogo fechado:** o registry do Core contém **exatamente** os eventos de `ARCHITECTURE.md §18.4-A`; qualquer nome fora dessa lista ou com prefixo `x.` registrado no Core falha o build.
- Suporte a namespace `x.<vertical>.*` registrado pelo módulo dono, **nunca** pelo Core.

**Fora do escopo:** eventos classe B (F6) e C (F8) no registry — entram nas suas fases; UI de exploração de schemas.

**Entidades:** — *(schemas são arquivos versionados, não linhas de banco)*

**Migrations:** —

**Models:** — · **Enums:** `CanonicalEventName`.

**Services:** `EventSchemaRegistry`, `PayloadValidator`, `SchemaVersionResolver`.

**Actions:** `ValidateEventPayloadAction`.

**Controllers:** `SchemaController`. **Endpoints:** `GET /api/v1/schemas`, `GET /api/v1/schemas/{name}`.

**Events:** — · **Jobs / Queues:** —

**Policies:** `SchemaPolicy` — leitura por qualquer credencial autenticada do tenant.

**Autorização:** catálogo canônico é igual para todos; eventos `x.` só aparecem para tenants com o módulo ativo.

**Regras multi-tenant:** o catálogo canônico não varia por tenant; a lista de eventos `x.` varia conforme `ModuleActivation`.

**Idempotência:** — · **Transações:** —

**Testes unitários:** resolução de versão; validação contra cada exemplo válido/inválido de F0.3; mensagem de erro aponta o campo correto.

**Testes feature:** evento desconhecido → 422 `unknown_event`; versão não suportada → 422 `unsupported_schema_version`; payload inválido → 422 com campo; `GET /api/v1/schemas` lista o catálogo.

**Testes integração / arquitetura:**
- **Catálogo fechado:** registrar `proposal.accepted` no Core faz o build falhar.
- Registrar evento com prefixo `x.` no Core faz o build falhar.
- Registrar `x.beauty.appointment.no_show` a partir do módulo Beauty é permitido.
- Todo evento de `§18.4-A` tem schema correspondente em disco.

**Segurança:** schema não expõe estrutura interna de banco; mensagens de validação não vazam valores recebidos (podem conter PII).

**Critérios de aceite:**
- [ ] Teste de catálogo fechado implementado e falhando corretamente nas fixtures de violação.
- [ ] Os 22 eventos canônicos validados.
- [ ] `GET /api/v1/schemas` consistente com `docs/events/`.

**Definition of Done:** política de evolução de schema (`§18.7`) documentada com exemplo de mudança aditiva e quebrante.

**Documentação:** `docs/events/README.md`; `docs/adr/0003-canonical-event-catalog.md`.

---

#### F2.4 — Processamento assíncrono de eventos ⬜

**Objetivo:** implementar o worker que transforma `EventRecord` em efeito canônico.

**Justificativa:** `ARCHITECTURE.md §17.1`. Separar aceitação de processamento é o que permite responder em 300 ms enquanto o trabalho pesado acontece atrás — e o que permite reprocessar sem pedir reenvio ao cliente.

**Dependências:** F2.3.

**Escopo:**
- `ProcessEventJob` despachado **após commit** da ingestão.
- Roteamento por nome de evento para o handler correspondente.
- Transições de status: `received` → `processing` → `processed` | `rejected` | `failed`.
- Tratamento de evento fora de ordem: `occurred_at` decide, não a ordem de chegada.
- Rejeição semântica registra motivo consultável.
- Falha de processamento segue a classificação de F1.11.

**Fora do escopo:** os handlers de entidade em si (F2.5–F2.8); recomputação de inteligência (F3.7).

**Entidades:** — · **Migrations:** `add_processing_columns_to_event_records` (`processed_at`, `rejection_reason`, `attempts`).

**Models:** — · **Enums:** — *(reusa `EventStatus`)*

**Services:** `EventDispatcher`, `EventHandlerRegistry`.

**Actions:** `ProcessEventAction`.

**Controllers:** — · **Endpoints:** `GET /api/v1/events/{event_id}` (status e motivo de rejeição — depuração do integrador).

**Events:** `EventProcessed`, `EventRejected`.

**Jobs:** `ProcessEventJob`. **Queues:** `ingestion`.

**Policies:** `EventPolicy` — leitura exige `events:write` ou papel `integrator`.

**Autorização:** integrador consulta o status dos próprios eventos; nunca de outra application sem permissão.

**Regras multi-tenant:** o job carrega `tenant_id` e restabelece o contexto (`§10.3`); handler nunca opera fora do tenant do evento.

**Idempotência:** o job é idempotente — reprocessar um `EventRecord` já `processed` é no-op. `ShouldBeUnique` por `event_id`.

**Transações:** o efeito canônico e a marcação de `processed` acontecem **na mesma transação** — evita o estado "aplicou o efeito mas não marcou", que causaria duplicação no retry.

**Testes unitários:** roteamento por nome; transições de status válidas e inválidas.

**Testes feature:** `GET /api/v1/events/{id}` mostra status e motivo; evento de outro tenant → 404.

**Testes integração:** evento ingerido é processado pelo worker; reprocessar não duplica efeito; erro transitório reexecuta; erro permanente marca `rejected` sem retry; eventos fora de ordem produzem estado final correto.

**Segurança:** motivo de rejeição não ecoa o payload recebido.

**Critérios de aceite:**
- [ ] Evento aceito é processado sem intervenção manual.
- [ ] Reprocessamento comprovadamente idempotente.
- [ ] Fora de ordem tratado corretamente por `occurred_at`.

**Definition of Done:** runbook de reprocessamento escrito.

**Documentação:** `docs/INGESTION.md` atualizado; `docs/runbooks/reprocess-events.md`.

---

#### F2.5 — Entidade canônica Customer ⬜

**Objetivo:** implementar `Customer` com `lifecycle_stage`, atributos por namespace de módulo e upsert idempotente.

**Justificativa:** `ARCHITECTURE.md §3.2`. É a entidade central de Customer Intelligence e a que absorve "lead"/"prospect" sem importar o vocabulário (`§36.3`).

**Dependências:** F2.4.

**Escopo:**
- `Customer` com `external_id` único por `(tenant_id, application_id, external_id)`.
- `lifecycle_stage` genérico: `unknown`, `prospect`, `qualified`, `active`, `recurring`, `dormant`, `lost`.
- Campo `attributes` JSON **versionado por namespace de módulo** (`{"insurance": {...}}`) — `§3.4`.
- PII cifrada em repouso; `identity_keys` hashados para busca (`§30.2`).
- Handlers de `customer.created`, `customer.updated`, `customer.stage_changed`, `customer.deleted`.
- Upsert determinístico (camada 3 de `§23`).

**Fora do escopo:** `customer.merged` e resolução de identidade (F2.9); scores (F3); endpoints de leitura de inteligência (F3.6).

**Entidades:** `Customer`, `CustomerIdentityKey`.

**Migrations:** `create_customers_table` (`tenant_id`, `application_id`, `external_id`, `type` PF/PJ, `lifecycle_stage`, `name_encrypted`, `email_encrypted`, `phone_encrypted`, `document_encrypted`, `attributes` JSON, `first_seen_at`, `last_seen_at`; único `(tenant_id, application_id, external_id)`), `create_customer_identity_keys_table` (`tenant_id`, `customer_id`, `key_type`, `key_hash`; índice `(tenant_id, key_type, key_hash)`).

**Models:** `Customer`, `CustomerIdentityKey`.

**Enums:** `LifecycleStage`, `CustomerType` (`person`, `company`), `IdentityKeyType` (`email`, `phone`, `document`).

**Services:** `CustomerUpsertService`, `PiiEncryptor`, `IdentityKeyHasher`.

**Actions:** `UpsertCustomerAction`, `ChangeCustomerStageAction`.

**Controllers:** `CustomerController`. **Endpoints:** `POST /api/v1/customers` (upsert direto, alternativa ao evento), `GET /api/v1/customers/{external_id}`.

**Events:** `CustomerUpserted`, `CustomerStageChanged`.

**Jobs:** `HandleCustomerEventJob`. **Queues:** `ingestion`.

**Policies:** `CustomerPolicy`.

**Autorização:** escrita exige `customers:write`; leitura exige `intelligence:read` ou papel humano com permissão.

**Regras multi-tenant:** `BelongsToTenant`; `external_id` isolado por application — "cliente 123" do PDV e do CRM **não** colidem (`§12`).

**Idempotência:** upsert por chave natural; reenviar `customer.created` atualiza em vez de duplicar; `updated_at` não muda se nada mudou de fato.

**Transações:** upsert + `identity_keys` + evento de domínio em uma transação; despacho de efeitos com `afterCommit()`.

**Testes unitários:** transições de `lifecycle_stage`; cifra/decifra de PII; hash de identity key determinístico com sal por tenant.

**Testes feature:** upsert cria; segundo upsert atualiza; `GET` de cliente de outro tenant → 404; sem escopo → 403.

**Testes integração:** mesmo `external_id` em 2 applications do mesmo tenant → 2 clientes distintos; PII armazenada cifrada (verificar diretamente na tabela); busca por hash de e-mail encontra o cliente.

**Segurança:** PII nunca em claro no banco, em log ou em mensagem de erro; `attributes` de um módulo não sobrescreve o de outro; validação impede injeção de namespace arbitrário.

**Critérios de aceite:**
- [ ] Query direta na tabela não revela e-mail nem documento em claro.
- [ ] Namespace de `attributes` isolado por módulo.
- [ ] Upsert idempotente comprovado.
- [ ] Nenhum campo com nome de termo proibido (`lead`, `prospect` como coluna própria).

**Definition of Done:** padrão de PII cifrada documentado e reutilizado nas entidades seguintes.

**Documentação:** `docs/CANONICAL_ENTITIES.md`; `docs/PII_HANDLING.md`.

---

#### F2.6 — Entidade canônica Product ⬜

**Objetivo:** implementar `Product` como item ofertável genérico (bem, serviço, plano, contrato, procedimento).

**Justificativa:** `ARCHITECTURE.md §3.2`. A generalidade aqui é o que permite que o mesmo Product Intelligence sirva a um PDV e a um salão sem o Core aprender "serviço de salão".

**Dependências:** F2.5.

**Escopo:**
- `Product` com `external_id` único por `(tenant_id, application_id, external_id)`.
- `type`: `good`, `service`, `plan`, `contract`, `procedure`.
- Categoria, marca, preço de referência, atributos por namespace de módulo.
- Handlers de `product.created`, `product.updated`, `product.archived`.
- Normalização de texto preparada para o matching de F5.4 (sem implementar matching).

**Fora do escopo:** matching (F5.4); catálogo de provider externo (módulo Affiliate); estoque (é operação, não interpretação — `§1.8`).

**Entidades:** `Product`, `ProductCategory`.

**Migrations:** `create_products_table` (`tenant_id`, `application_id`, `external_id`, `type`, `name`, `name_normalized`, `brand`, `category_id`, `reference_price`, `currency`, `status`, `attributes` JSON; único `(tenant_id, application_id, external_id)`), `create_product_categories_table`.

**Models:** `Product`, `ProductCategory`.

**Enums:** `ProductType`, `ProductStatus` (`active`, `archived`).

**Services:** `ProductUpsertService`, `TextNormalizer`.

**Actions:** `UpsertProductAction`, `ArchiveProductAction`.

**Controllers:** `ProductController`. **Endpoints:** `POST /api/v1/products`, `GET /api/v1/products/{external_id}`.

**Events:** `ProductUpserted`, `ProductArchived`.

**Jobs:** `HandleProductEventJob`. **Queues:** `ingestion`.

**Policies:** `ProductPolicy`.

**Autorização:** escrita exige `products:write`.

**Regras multi-tenant:** `BelongsToTenant`; categorias isoladas por tenant.

**Idempotência:** upsert por chave natural; arquivar produto já arquivado é no-op.

**Transações:** upsert + categoria + evento em transação única.

**Testes unitários:** normalizador de texto (acentos, caixa, pontuação, espaços); tipos válidos.

**Testes feature:** upsert cria e atualiza; produto de outro tenant → 404.

**Testes integração:** produto tipo `service` e tipo `good` coexistem; `name_normalized` gerado corretamente.

**Segurança:** produto não carrega PII; `attributes` validados por namespace.

**Critérios de aceite:**
- [ ] Cinco tipos suportados sem qualquer referência a setor.
- [ ] Normalização determinística e testada.
- [ ] Upsert idempotente.

**Definition of Done:** `docs/CANONICAL_ENTITIES.md` atualizado.

**Documentação:** `docs/CANONICAL_ENTITIES.md`.

---

#### F2.7 — Entidade canônica Transaction ⬜

**Objetivo:** implementar `Transaction` e `TransactionItem` como a abstração universal de troca econômica.

**Justificativa:** `ARCHITECTURE.md §18.5` e DECISION LOG D-07. Esta é a entidade que absorve cotação, proposta, venda, atendimento e contrato — **é a peça central da depuração do catálogo canônico** feita na v1.1. Se ela ficar mal modelada, `proposal.*` e `appointment.*` voltam a pressionar o Core.

**Dependências:** F2.6.

**Escopo:**
- `Transaction` com `status` (`pending`, `confirmed`, `completed`, `cancelled`, `refunded`) e `kind` (`sale`, `service`, `subscription`, `contract`, `offer`).
- `cancellation_reason` livre, normalizado por tenant — absorve recusa de proposta e falta (`no_show`).
- `TransactionItem` referenciando `Product`.
- Valores: bruto, desconto, líquido, moeda.
- Handlers de `transaction.created`, `updated`, `completed`, `cancelled`, `refunded`.
- Máquina de estados com transições válidas explícitas.

**Fora do escopo:** conciliação financeira; comissionamento de provider (módulo Affiliate); emissão fiscal (`§1.8` — é operação).

**Entidades:** `Transaction`, `TransactionItem`.

**Migrations:** `create_transactions_table` (`tenant_id`, `application_id`, `external_id`, `customer_id` nullable, `kind`, `status`, `occurred_at`, `gross_amount`, `discount_amount`, `net_amount`, `currency`, `cancellation_reason` nullable, `attributes` JSON; único `(tenant_id, application_id, external_id)`; índices `(tenant_id, customer_id, occurred_at)`, `(tenant_id, status, occurred_at)`), `create_transaction_items_table`.

**Models:** `Transaction`, `TransactionItem`.

**Enums:** `TransactionKind`, `TransactionStatus`, `CancellationReason` (extensível por tenant).

**Services:** `TransactionUpsertService`, `TransactionStateMachine`.

**Actions:** `UpsertTransactionAction`, `CompleteTransactionAction`, `CancelTransactionAction`, `RefundTransactionAction`.

**Controllers:** `TransactionController`. **Endpoints:** `POST /api/v1/transactions`, `GET /api/v1/transactions/{external_id}`.

**Events:** `TransactionUpserted`, `TransactionCompleted`, `TransactionCancelled`, `TransactionRefunded`.

**Jobs:** `HandleTransactionEventJob`. **Queues:** `ingestion`.

**Policies:** `TransactionPolicy`.

**Autorização:** escrita exige escopo de ingestão; leitura exige `intelligence:read`.

**Regras multi-tenant:** `BelongsToTenant`; `customer_id` sempre do mesmo tenant — validado, não presumido.

**Idempotência:** upsert por chave natural; `completed` recebido duas vezes é no-op; transição inválida é rejeitada com erro estável, não aplicada silenciosamente.

**Transações:** transação + itens + atualização de agregados do cliente em uma transação de banco.

**Testes unitários:** máquina de estados — todas as transições válidas e todas as inválidas; cálculo de `net_amount`.

**Testes feature:** ciclo completo `pending → completed`; `pending → cancelled` com motivo; transição inválida → 422; transação de outro tenant → 404.

**Testes integração:** **cenários de tradução vertical** — uma "proposta aceita" (`kind: offer` → `completed`) e um "atendimento com falta" (`kind: service` → `cancelled` + `no_show`) produzem o estado canônico correto sem que nenhuma coluna cite seguro ou salão.

**Segurança:** valores monetários em tipo exato (nunca float); moeda obrigatória.

**Critérios de aceite:**
- [ ] Nenhuma coluna ou enum com vocabulário de setor.
- [ ] Máquina de estados cobre 100% das transições em teste.
- [ ] Os dois cenários de tradução vertical passam.
- [ ] Valores monetários sem erro de arredondamento.

**Definition of Done:** tabela de tradução de `ARCHITECTURE.md §18.5` validada por teste executável.

**Documentação:** `docs/CANONICAL_ENTITIES.md`; `docs/adr/0004-transaction-as-universal-exchange.md`.

---

#### F2.8 — Session, Interaction e sinais de intenção ⬜

**Objetivo:** implementar `Session`, `Interaction` e os eventos de comportamento e intenção sobre produto.

**Justificativa:** `ARCHITECTURE.md §18.4-A`. `product.intent_signaled` é a única abstração nova da v1.1 e existe para que Product Intelligence meça o funil **sem depender de vertical** (`§9`, proibição 2). `Interaction` foi promovida ao Core com justificativa registrada (D-08).

**Dependências:** F2.7.

**Escopo:**
- `Session` com início, fim e agrupamento de eventos comportamentais.
- `Interaction` com `channel` (`call`, `message`, `email`, `in_person`, `support`, `other`) e `direction`.
- `ProductInteraction` registrando `product.viewed`, `catalog.searched`, `product.intent_signaled`, `product.intent_withdrawn`.
- `intent_type` (`saved`, `cart_added`, `checkout_started`, `quote_requested`, `contact_requested`) e `intent_strength` (1–5).
- Handlers dos eventos correspondentes.

**Fora do escopo:** carrinho como entidade (é vertical — `x.marketplace.cart.updated`); agregações de funil (F5.2).

**Entidades:** `Session`, `Interaction`, `ProductInteraction`, `SearchQuery`.

**Migrations:** `create_sessions_table`, `create_interactions_table`, `create_product_interactions_table` (`tenant_id`, `application_id`, `customer_id` nullable, `product_id`, `session_id` nullable, `kind` view/intent/withdrawal, `intent_type` nullable, `intent_strength` nullable, `occurred_at`; índices `(tenant_id, product_id, occurred_at)`, `(tenant_id, customer_id, occurred_at)`), `create_search_queries_table`.

**Models:** `Session`, `Interaction`, `ProductInteraction`, `SearchQuery`.

**Enums:** `InteractionChannel`, `InteractionDirection` (`inbound`, `outbound`), `IntentType`, `ProductInteractionKind`.

**Services:** `SessionResolver`, `IntentSignalService`.

**Actions:** `RecordProductInteractionAction`, `RecordInteractionAction`, `StartSessionAction`, `EndSessionAction`.

**Controllers:** — *(ingestão apenas por evento)*

**Endpoints:** — · **Events:** `ProductInteractionRecorded`, `InteractionRecorded`.

**Jobs:** `HandleBehavioralEventJob`. **Queues:** `ingestion`.

**Policies:** —

**Autorização:** escopo `events:write`.

**Regras multi-tenant:** `BelongsToTenant` em todas; sessão nunca cruza tenant ou application.

**Idempotência:** por `event_id` (camada 2); interação repetida com mesmo `event_id` não duplica.

**Transações:** interação + atualização de `last_seen_at` do cliente em transação única.

**Testes unitários:** mapeamento `intent_type → intent_strength` padrão; resolução de sessão por janela de inatividade.

**Testes feature:** — *(via ingestão)*

**Testes integração:** **teste de tradução obrigatório** — evento `x.marketplace.cart.updated` do módulo Marketplace produz `product.intent_signaled` com `intent_type: cart_added`; remoção produz `product.intent_withdrawn`; funil `viewed → intent → completed` reconstruível por query.

**Segurança:** `SearchQuery` pode conter dado sensível digitado pelo usuário — armazenar com a mesma proteção de PII e permitir purga na anonimização (F10.4).

**Critérios de aceite:**
- [ ] Nenhuma tabela do Core chamada `carts` ou similar.
- [ ] Funil reconstruível sem consultar módulo vertical.
- [ ] `intent_strength` comparável entre verticais diferentes.

**Definition of Done:** semântica de `intent_type` documentada com exemplo de cada vertical prevista.

**Documentação:** `docs/CANONICAL_ENTITIES.md`; `docs/events/README.md`.

---

#### F2.9 — Identity Resolution mínima ⬜

**Objetivo:** unificar o mesmo cliente presente em applications diferentes, de forma reversível e auditada.

**Justificativa:** `ARCHITECTURE.md §12.1`. É o que permite a promessa central da visão: uma organização conecta PDV e CRM ao **mesmo** contexto de inteligência. Também é o risco crítico nº 2 — merge errado é caríssimo de desfazer.

**Dependências:** F2.8.

**Escopo (versão mínima de Foundation — `§1.5`):**
- `CustomerProfile` unificado, com `customer_id` de origem vinculados.
- Regra de unificação por **chave única configurável por tenant** (e-mail **ou** documento), nunca heurística difusa.
- Merge **explícito, reversível e auditado**; `unmerge` disponível.
- Handler de `customer.merged`.
- Customer Intelligence opera sobre o **perfil unificado** (F3).

**Fora do escopo:** merge multi-chave probabilístico, fuzzy matching, resolução automática sem confirmação — todos `CAPABILITY`.

**Entidades:** `CustomerProfile`, `CustomerProfileLink`, `MergeRecord`.

**Migrations:** `create_customer_profiles_table`, `create_customer_profile_links_table` (`profile_id`, `customer_id`, `linked_at`, `link_rule`), `create_merge_records_table` (origem, regra aplicada, ator, reversível).

**Models:** `CustomerProfile`, `CustomerProfileLink`, `MergeRecord`.

**Enums:** `IdentityRule` (`email`, `document`, `manual`), `MergeStatus`.

**Services:** `IdentityResolutionService`, `MergeAuditor`.

**Actions:** `ResolveIdentityAction`, `MergeCustomersAction`, `UnmergeCustomersAction`.

**Controllers:** `CustomerProfileController`. **Endpoints:** `GET /api/v1/customer-profiles/{id}`, `POST /api/v1/customer-profiles/{id}/unmerge`.

**Events:** `CustomersMerged`, `CustomersUnmerged`.

**Jobs:** `ResolveIdentityJob`. **Queues:** `ingestion`.

**Policies:** `CustomerProfilePolicy` — unmerge exige `admin`.

**Autorização:** merge automático segue a regra do tenant; unmerge é ação humana privilegiada e auditada.

**Regras multi-tenant:** unificação **nunca** cruza tenant. Cruza applications **do mesmo tenant** — essa é exatamente a proposta.

**Idempotência:** merge do mesmo par duas vezes é no-op; `ResolveIdentityJob` único por cliente.

**Transações:** merge (perfil + links + audit + `MergeRecord`) em transação única; falha reverte tudo.

**Testes unitários:** regra de e-mail; regra de documento; colisão de hash tratada.

**Testes feature:** perfil unificado retorna clientes de origem; unmerge sem papel → 403; perfil de outro tenant → 404.

**Testes integração:** cliente em PDV e CRM com mesmo e-mail → 1 perfil, 2 links; unmerge restaura o estado anterior integralmente; merge registra ator, regra e timestamp; unificação **não** ocorre entre tenants diferentes com o mesmo e-mail.

**Segurança:** unificação por hash, nunca por PII em claro; todo merge/unmerge auditado (`§27.1`); operação em massa exige confirmação.

**Critérios de aceite:**
- [ ] Merge reversível sem perda de dado.
- [ ] Nenhuma unificação cross-tenant, mesmo com e-mail idêntico — teste explícito.
- [ ] Regra de identidade configurável por tenant.
- [ ] Auditoria completa de cada merge.

**Definition of Done:** runbook "cliente unificado errado — como reverter" escrito.

**Documentação:** `docs/IDENTITY_RESOLUTION.md`; `docs/runbooks/unmerge-customer.md`.

---

#### F2.10 — Reprocessamento, dead letter de eventos e retenção ⬜

**Objetivo:** permitir reprocessar eventos após correção de regra e aplicar a política de retenção do dado bruto.

**Justificativa:** `ARCHITECTURE.md §17.2` (o store bruto existe justamente para isso) e `§31` (retenção). Sem reprocessamento, cada correção de regra exige pedir reenvio ao cliente — inviável.

**Dependências:** F2.9.

**Escopo:**
- Comando de reprocessamento com filtro por tenant, application, nome de evento e janela.
- Reprocessamento **respeitando idempotência** — não duplica efeito.
- `dead_letter_events` para eventos que falharam definitivamente, com payload e erro.
- Endpoint de consulta de eventos rejeitados para o integrador se autodiagnosticar.
- Job agendado de retenção: eventos brutos além da janela do tenant (padrão 180 dias) são agregados e descartados.
- Métrica de atraso de ingestão (idade do evento não processado mais antigo).

**Fora do escopo:** replay em massa multi-tenant simultâneo; interface visual (F10.6).

**Entidades:** `DeadLetterEvent`.

**Migrations:** `create_dead_letter_events_table`; `add_retention_columns_to_tenants` (janela por tenant).

**Models:** `DeadLetterEvent`.

**Enums:** `ReprocessScope`.

**Services:** `EventReprocessor`, `RetentionPolicyService`.

**Actions:** `ReprocessEventsAction`, `ApplyRetentionPolicyAction`.

**Controllers:** `EventDiagnosticsController`. **Endpoints:** `GET /api/v1/events?status=rejected` (paginado, filtro por período e nome).

**Events:** `EventsReprocessed`, `RetentionApplied`.

**Jobs:** `ReprocessEventsJob`, `ApplyRetentionPolicyJob`. **Queues:** `ingestion`, `default`.

**Policies:** `EventDiagnosticsPolicy` — papel `integrator` ou `admin`.

**Autorização:** reprocessamento é comando de console auditado; consulta de rejeitados é por API.

**Regras multi-tenant:** reprocessamento **sempre** escopado por tenant; nunca global.

**Idempotência:** reprocessar é seguro por construção — depende de F2.2 e F2.4 estarem corretos. Teste explícito prova.

**Transações:** retenção em chunks, uma transação por chunk, retomável.

**Testes unitários:** filtros de seleção; cálculo de janela de retenção.

**Testes feature:** listagem de rejeitados paginada; evento de outro tenant invisível.

**Testes integração:** reprocessar 1.000 eventos não altera contagem de entidades canônicas; evento em dead letter é reprocessável após correção; retenção remove brutos antigos e **preserva** os agregados derivados.

**Segurança:** dead letter pode conter PII — mesma proteção do payload original e sujeito à mesma retenção; reprocessamento auditado.

**Critérios de aceite:**
- [ ] Reprocessamento de lote grande comprovadamente idempotente.
- [ ] Retenção respeita a configuração do tenant.
- [ ] Agregados sobrevivem à purga do bruto.
- [ ] Integrador consegue diagnosticar rejeições sem abrir chamado.

**Definition of Done:** Runbooks de reprocessamento e retenção escritos.

**Documentação:** `docs/runbooks/reprocess-events.md`; `docs/RETENTION.md`.

---

#### F2.11 — Vertical Pilot Adapter — Marketplace / Feira Esquerda Livre ⬜

**Objetivo:** construir o **menor adapter possível** que conecte a Feira Esquerda Livre ao JMF, traduzindo o vocabulário do marketplace para a linguagem canônica.

**Justificativa:** duas razões independentes, ambas suficientes.
**(1) Sem dado real, a Foundation não é validada.** F8.5 exige um ciclo fechado com dados de uma vertical real — a v1.0 deste roadmap criava um impasse ao adiar toda vertical para depois de F8.5.
**(2) O Anti-Corruption Layer precisa ser exercitado cedo.** `ARCHITECTURE.md §5.1` define o vertical como tradutor. Se a tradução não funcionar, é infinitamente mais barato descobrir agora, com 7 eventos, do que depois de um módulo inteiro construído sobre a premissa errada. **Esta subfase é o teste de fogo da correção feita na arquitetura v1.1.**

**Dependências:** F2.10 (ingestão, entidades canônicas e identidade completas), F2.3 (registry de schemas), F1.2 (suíte de testes de arquitetura).

**Escopo — exclusivamente tradução:**
- Módulo `modules/Verticals/Marketplace/` com a anatomia padrão de `ARCHITECTURE.md §5.4`.
- `Contracts/` publicando o que o adapter expõe e o que consome.
- `Translators/` — o ACL propriamente dito.
- Mapeamento dos 7 eventos da Feira (`PRODUCT_VISION §8.4`) para o catálogo canônico:

| Evento da Feira | Evento canônico | Payload |
|---|---|---|
| `product_view` | `product.viewed` | `product_external_id`, `session_id` |
| `search` | `catalog.searched` | termo normalizado (`query`), contagem de resultados (`results_count`) |
| `favorite` | `product.intent_signaled` | `intent_type: saved`, `intent_strength: 2` |
| `add_to_cart` | `product.intent_signaled` | `intent_type: cart_added`, `intent_strength: 4` |
| `remove_from_cart` | `product.intent_withdrawn` | `product_external_id` |
| `checkout_started` | `product.intent_signaled` | `intent_type: checkout_started`, `intent_strength: 5` |
| `purchase` | `transaction.completed` | `kind: sale`, itens, valores, moeda |

- Mapeamento de entidades: cliente da Feira → `customer.created`/`updated`; produto → `product.created`/`updated`.
- Mapeamento de IDs externos: `external_id` da Feira → chave natural `(tenant_id, application_id, external_id)`.
- Validação do payload de origem **antes** da tradução, com erro específico do adapter.
- Cliente HTTP de ingestão no JMF (ou chamada direta ao caso de uso, já que é monólito).
- Eventos sem equivalente canônico → namespace `x.marketplace.*`, gravados no módulo e **sem alterar estado canônico** (`§18.6`).

**Fora do escopo — permanece integralmente na Feira Esquerda Livre:**

> marketplace dentro do JMF · sellers operacionais · checkout · pagamento · carrinho · estoque · frete · catálogo operacional · comentários · feed · funcionalidades sociais · administração da Feira.

Também fora: **o módulo Marketplace Intelligence completo** — Seller Intelligence, tendências de marketplace, gargalos de conversão e regras próprias do setor pertencem a um roadmap posterior (D-23, D-14). E: qualquer evento que só sirva para *operar* o marketplace e nunca para *interpretar* (`ARCHITECTURE.md §1.8`) — esse dado **não deve ser ingerido**.

**Entidades:** `MarketplaceEventMapping` (configuração de mapeamento por tenant, se necessário). Nenhuma entidade operacional de marketplace.

**Migrations:** apenas tabelas próprias do módulo, prefixadas `mkt_` (`ARCHITECTURE.md §36.2`, passo 4). **Nenhuma migration toca tabela do Core.**

**Models:** `MarketplaceEventMapping`.

**Enums:** `FeiraEventName` (os 7 eventos de origem) — **vive no módulo, jamais no Core**.

**Services:** `FeiraEventTranslator`, `FeiraPayloadValidator`, `ExternalIdMapper`, `JmfIngestionClient`.

**Actions:** `TranslateFeiraEventAction`, `IngestFeiraEventBatchAction`.

**Controllers:** `FeiraWebhookController` (recebe do lado da Feira).

**Endpoints:** `POST /api/v1/verticals/marketplace/events` — endpoint **do módulo**, registrado pelo seu próprio ServiceProvider.

**Events:** `FeiraEventTranslated`, `FeiraEventRejected` — internos do módulo.

**Jobs:** `TranslateFeiraEventJob`. **Queues:** `ingestion`.

**Policies:** `MarketplaceAdapterPolicy`.

**Autorização:** exige `events:write` de uma API key vinculada à Application da Feira (`type: marketplace`).

**Regras multi-tenant:** o adapter **nunca** resolve tenant por conta própria — deriva da credencial, como qualquer ingestão (`§10.2`). Uma Application por instância da Feira.

**Idempotência:** o `event_id` é gerado deterministicamente a partir do identificador do evento na origem — reenvio pela Feira não duplica. A tradução em si é uma função pura: mesma entrada, mesma saída.

**Transações:** o adapter **não** abre transação sobre o Core — delega ao caso de uso de ingestão, que já é transacional (F2.1).

**Testes unitários:** cada um dos 7 mapeamentos, com payload de entrada real e evento canônico esperado; payload malformado rejeitado com erro do adapter; mapeamento de `external_id`; `intent_strength` correto por tipo.

**Testes feature:** lote da Feira → 202 com resultado por item; payload inválido → 422 apontando o campo; credencial de outra Application → 403; reenvio do mesmo lote não duplica.

**Testes integração — os que dão sentido a esta subfase:**
- Um lote real da Feira produz exatamente os eventos canônicos esperados no `EventRecord`.
- As entidades canônicas (`Customer`, `Product`, `Transaction`, `ProductInteraction`) refletem corretamente a sessão de navegação → carrinho → compra.
- **O funil `viewed → intent_signaled → transaction.completed` é reconstruível consultando apenas o Core** — prova de que `product.intent_signaled` (decisão D-09) cumpre seu papel.

**Testes de arquitetura — critérios de aceite do ACL** *(registrados na suíte criada em F1.2)*:
1. **Nenhum termo exclusivo da Feira aparece em `modules/Core`** — `cart`, `checkout`, `seller`, `feira`, `favorite`, `wishlist` (teste de léxico estendido).
2. **Nenhuma entidade operacional da Feira existe no Core** — nenhuma tabela do Core representa carrinho, vendedor, frete ou pedido do marketplace.
3. **Todo evento da vertical é traduzido** para evento canônico ou, quando genuinamente não houver equivalente, para `x.marketplace.*`. Nenhum evento da Feira chega ao Core no dialeto de origem.
4. **`modules/Core` não importa nenhuma classe de `modules/Verticals/Marketplace`** — build falha se importar.
5. **O adapter importa apenas `Contracts` públicos** dos módulos permitidos — nunca `Domain`, `Application` ou `Infrastructure` alheios.
6. **O adapter é removível:** com `modules/Verticals/Marketplace/` desregistrado, Core, Intelligence e Measurement continuam compilando e com a suíte verde. *(Este é o teste mais importante — é a definição operacional de "fronteira correta", conforme `ARCHITECTURE.md §36.1`.)*

**Segurança:** credencial da Feira com escopo mínimo (`events:write`); payload validado antes da tradução; PII do cliente da Feira segue a cifra de F2.5; nenhum log do payload bruto.

**Critérios de aceite:**
- [ ] Os 7 eventos traduzidos corretamente e testados individualmente.
- [ ] Os 6 testes de arquitetura do ACL passando, com fixtures de violação provando que pegam o erro.
- [ ] Adapter removível sem quebrar nada.
- [ ] Nenhuma migration do adapter tocando tabela do Core.
- [ ] Dados reais da Feira fluindo até as entidades canônicas.
- [ ] Zero funcionalidade operacional de marketplace dentro do JMF.

**Definition of Done:** **Fim do bloco de ingestão.** Documento de mapeamento publicado; adapter em operação com dados reais; a Feira Esquerda Livre permanece **aplicação independente**, sem nenhuma responsabilidade operacional transferida ao JMF.

**Documentação:** `docs/verticals/MARKETPLACE_ADAPTER.md` (tabela de mapeamento completa); `docs/adr/0007-vertical-pilot-adapter.md`.

---
---

# FASE 3 — Customer Intelligence ⬜

**Objetivo da fase:** entregar o **primeiro domínio de inteligência funcional**, com resultados explicáveis, sobre o perfil unificado de cliente.

**Por que este domínio primeiro** *(decisão preservada da v1.0)*: é o que exige menos dados externos — só o que já é ingerido em F2 e traduzido pelo adapter em F2.11 —, tem regras determinísticas bem estabelecidas (RFM é aritmética, não estatística avançada), não depende de nenhum provider externo, e produz saídas que alimentam diretamente a detecção de oportunidade em F6. É o caminho mais curto para fechar o ciclo da Foundation.

**Sinergia com a vertical piloto:** a Feira Esquerda Livre fornece exatamente os sinais de que Customer Intelligence precisa — navegação, buscas, favoritos, carrinho, checkout e compra. Nenhum evento precisa ser inventado nem simulado.

**Critério de saída da fase:** dado um cliente com histórico, a API devolve um conjunto de scores com `reasons` não vazio, `confidence` coerente com o volume de dados, e `ruleset_version` identificada.

---

#### F3.1 — Contrato comum de resultado de inteligência ⬜

**Objetivo:** implementar a estrutura compartilhada de score, reasons, confidence e versionamento de ruleset, usada por **todos** os domínios.

**Justificativa:** `ARCHITECTURE.md §4.1`. "Score sem `reasons` é bug, não feature" só é garantível se o contrato for estrutural e comum. Implementar isso uma vez, aqui, evita quatro implementações divergentes em F3, F4, F5 e F6.

**Dependências:** F2.11.

**Escopo:**
- `IntelligenceResult` com `subject_type`, `subject_id`, `score_type`, `value`, `confidence`, `reasons[]`, `ruleset_version`, `inputs_digest`, `computed_at`, `valid_until`.
- `Reason` com `code`, `label`, `direction` (+/-), `weight`, `evidence`.
- **Invariante de domínio: resultado sem `reasons` não pode ser construído.** Falha na criação do objeto, não na serialização.
- `Ruleset` declarativo versionado (arquivo de configuração + avaliador).
- `ScoringRegistry` — módulos registram `score_type` sem alterar o Core (`§3.4`).
- Cálculo de `confidence` derivado de volume e recência.
- `inputs_digest` para reprodutibilidade.

**Fora do escopo:** scores concretos (F3.3 em diante); calibração (F9.2).

**Entidades:** `IntelligenceResult`, `RulesetVersion`.

**Migrations:** `create_intelligence_results_table` (`tenant_id`, `subject_type`, `subject_id`, `score_type`, `value`, `confidence`, `reasons` JSON, `ruleset_version`, `inputs_digest`, `computed_at`, `valid_until`; único `(tenant_id, subject_type, subject_id, score_type)`; índice `(tenant_id, score_type, computed_at)`), `create_ruleset_versions_table`.

**Models:** `IntelligenceResult`, `RulesetVersion`.

**Enums:** `ScoreSubjectType` (`customer`, `customer_profile`, `product`, `market_signal`, `opportunity`), `ReasonDirection`.

**Services:** `ScoringRegistry`, `RulesetEvaluator`, `ConfidenceCalculator`, `InputsDigestGenerator`.

**Actions:** `PersistIntelligenceResultAction`.

**Controllers:** — · **Endpoints:** — *(leitura em F3.6)*

**Events:** `ScoreUpdated` — **primeiro evento classe B** (`§18.4-B`), registrado no registry de F2.3.

**Jobs:** — · **Queues:** —

**Policies:** —

**Autorização:** —

**Regras multi-tenant:** `BelongsToTenant`; `ruleset_version` pode variar por tenant.

**Idempotência:** recalcular com as mesmas entradas produz o mesmo `inputs_digest` e **não** gera novo `ScoreUpdated` — evita cascata de recomputação inútil.

**Transações:** persistência do resultado + emissão do evento com `afterCommit()`.

**Testes unitários:** **construir resultado sem `reasons` lança exceção**; `confidence` cresce com volume e cai com idade do dado; `inputs_digest` estável para entradas iguais e diferente para entradas diferentes; avaliador de ruleset com pesos.

**Testes feature:** —

**Testes integração:** trocar de `ruleset_version` preserva resultados anteriores para comparação; registrar `score_type` novo a partir de um módulo não exige alteração no Core.

**Segurança:** `evidence` dentro de `reasons` **não** pode conter PII — apenas referências e agregados. Teste explícito.

**Critérios de aceite:**
- [ ] Teste obrigatório de `§34.2` ("todo score tem `reasons` não vazio") implementado no nível do domínio.
- [ ] `ScoringRegistry` aceita registro externo sem tocar no Core.
- [ ] Resultados de rulesets diferentes coexistem.
- [ ] Nenhuma PII em `reasons`.

**Definition of Done:** contrato documentado como referência obrigatória para F4, F5 e F6.

**Documentação:** `docs/INTELLIGENCE_CONTRACT.md`; `docs/adr/0005-explainable-scores.md`.

---

#### F3.2 — Feature builders de cliente ⬜

**Objetivo:** calcular e materializar os agregados de comportamento por cliente que alimentam todos os scores.

**Justificativa:** `ARCHITECTURE.md §4`. Recalcular a partir do evento bruto a cada score é insustentável. Agregados materializados são a forma mínima de Feature Store aceita na Foundation (`§1.5`).

**Dependências:** F3.1.

**Escopo:**
- `CustomerFeature` por perfil unificado: recência, frequência, valor monetário, ticket médio, intervalo médio entre transações, diversidade de categorias, contagem de interações por canal, tempo desde a última interação, contagem de sinais de intenção por força.
- Cálculo incremental por evento **e** recálculo completo agendado (reconciliação).
- Janelas: 30, 90, 365 dias e total.
- Marcação de frescor (`computed_at`).

**Fora do escopo:** features de produto (F5.2); features de mercado (F4.3).

**Entidades:** `CustomerFeature`.

**Migrations:** `create_customer_features_table` (`tenant_id`, `customer_profile_id`, `window`, métricas, `computed_at`; único `(tenant_id, customer_profile_id, window)`).

**Models:** `CustomerFeature`.

**Enums:** `FeatureWindow` (`d30`, `d90`, `d365`, `all`).

**Services:** `CustomerFeatureBuilder`, `FeatureReconciler`.

**Actions:** `BuildCustomerFeaturesAction`.

**Controllers / Endpoints:** —

**Events:** `CustomerFeaturesUpdated`.

**Jobs:** `BuildCustomerFeaturesJob`, `ReconcileCustomerFeaturesJob` (agendado). **Queues:** `default` (mapeada para `intelligence` quando as 6 filas existirem).

**Policies:** —

**Autorização:** —

**Regras multi-tenant:** features sempre por tenant; nunca agregam entre tenants, nem para benchmark.

**Idempotência:** recálculo produz o mesmo resultado dado o mesmo conjunto de eventos — propriedade testada explicitamente.

**Transações:** upsert de features em transação por cliente.

**Testes unitários:** cada métrica com dataset fixo e resultado conhecido; janelas corretas nas bordas; cliente sem transações não quebra o cálculo.

**Testes feature:** —

**Testes integração:** cálculo incremental converge para o mesmo resultado do recálculo completo — **teste de reconciliação**, o mais importante desta subfase; features refletem o perfil unificado, não o customer isolado.

**Segurança:** features são agregados — **não contêm PII** e por isso sobrevivem à anonimização (`§31.2`). Teste verifica.

**Critérios de aceite:**
- [ ] Incremental e completo convergem.
- [ ] Nenhuma PII nas features.
- [ ] Recálculo de 10.000 clientes em tempo aceitável e retomável.
- [ ] Features baseadas em perfil unificado.

**Definition of Done:** catálogo de features documentado com fórmula de cada uma.

**Documentação:** `docs/FEATURES.md`.

---

#### F3.3 — RFM e segmentação ⬜

**Objetivo:** implementar RFM e a atribuição de segmentos determinísticos.

**Justificativa:** é a base de segmentação mais consolidada do mercado, puramente aritmética, e produz saída imediatamente acionável — ideal para o primeiro score real da plataforma. Nenhuma estatística avançada envolvida (`§1.4`, princípio 7).

**Dependências:** F3.2.

**Escopo:**
- Cálculo de R, F e M em quintis **dentro do tenant** (nunca comparando tenants).
- `customer.rfm` como `IntelligenceResult` com reasons por dimensão.
- Segmentos determinísticos: `champions`, `loyal`, `potential_loyalist`, `new`, `promising`, `need_attention`, `at_risk`, `hibernating`, `lost`.
- Segmento como `IntelligenceResult` do tipo `customer.segment`.
- Configuração de faixas por tenant (padrão sensato, sobrescrevível).
- Evento `segment.assigned` (classe B).

**Fora do escopo:** segmentação por atributo customizado; clustering (é ML — fora da Foundation).

**Entidades:** — *(usa `IntelligenceResult`)*

**Migrations:** `create_segment_definitions_table` (faixas por tenant).

**Models:** `SegmentDefinition`.

**Enums:** `CustomerSegment`, `RfmDimension`.

**Services:** `RfmCalculator`, `QuintileResolver`, `SegmentAssigner`.

**Actions:** `ComputeCustomerRfmAction`, `AssignCustomerSegmentAction`.

**Controllers / Endpoints:** — *(leitura em F3.6)*

**Events:** `SegmentAssigned`.

**Jobs:** `ComputeRfmJob`. **Queues:** `default`.

**Policies:** —

**Autorização:** —

**Regras multi-tenant:** quintis calculados **dentro do tenant** — comparar clientes entre tenants seria vazamento estatístico.

**Idempotência:** mesmo conjunto de features → mesmo RFM e mesmo segmento.

**Transações:** RFM + segmento + eventos em transação única.

**Testes unitários:** quintis com distribuição conhecida; empates tratados de forma determinística; tenant com menos de 5 clientes não quebra; mapeamento RFM → segmento coberto integralmente.

**Testes feature:** —

**Testes integração:** 1.000 clientes sintéticos produzem distribuição esperada por segmento; alteração de faixa pelo tenant muda o resultado e registra nova `ruleset_version`.

**Segurança:** —

**Critérios de aceite:**
- [ ] Todo resultado de RFM traz reasons das três dimensões.
- [ ] Nove segmentos atribuíveis e testados.
- [ ] Quintis isolados por tenant.
- [ ] Base pequena não gera divisão por zero nem score falsamente confiante (`confidence` baixa).

**Definition of Done:** definição de cada segmento documentada em linguagem de negócio.

**Documentação:** `docs/intelligence/CUSTOMER_RFM.md`.

---

#### F3.4 — Engagement e ciclo de vida ⬜

**Objetivo:** calcular engagement score e automatizar a transição de `lifecycle_stage`.

**Justificativa:** engagement é o insumo de churn (F3.5) e de reativação (F6). Automatizar o `lifecycle_stage` fecha o ciclo do campo criado em F2.5 e demonstra que o Core absorve "lead → cliente ativo → perdido" sem vocabulário de setor.

**Dependências:** F3.3.

**Escopo:**
- `customer.engagement` combinando recência de transação, de interação e de sinal de intenção.
- Regras determinísticas de transição de `lifecycle_stage`, configuráveis por tenant.
- Detecção de dormência por inatividade relativa ao **intervalo médio do próprio cliente** — não por número fixo de dias.
- Emissão de `customer.stage_changed` quando a transição ocorre.

**Fora do escopo:** predição de retorno (F3.5); campanhas de reativação (é operação — `§1.8`).

**Entidades:** — · **Migrations:** `create_lifecycle_rules_table`.

**Models:** `LifecycleRule`. · **Enums:** — *(reusa `LifecycleStage`)*

**Services:** `EngagementCalculator`, `LifecycleStageEvaluator`.

**Actions:** `ComputeEngagementAction`, `EvaluateLifecycleStageAction`.

**Controllers / Endpoints:** —

**Events:** `CustomerStageChanged` (canônico, classe A — já existente em F2.5).

**Jobs:** `ComputeEngagementJob`, `EvaluateLifecycleStagesJob` (agendado). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** regras de ciclo de vida configuráveis por tenant.

**Idempotência:** avaliar duas vezes não gera duas transições; transição só emite evento se o estágio realmente mudou.

**Transações:** mudança de estágio + evento + audit em transação única.

**Testes unitários:** cálculo de engagement; dormência relativa ao intervalo próprio (cliente mensal × cliente anual têm limiares diferentes); transições válidas.

**Testes feature:** —

**Testes integração:** cliente sem atividade migra `active → dormant → lost` nas janelas corretas; nova transação devolve a `active`; nenhuma transição emitida quando o estágio não muda.

**Segurança:** —

**Critérios de aceite:**
- [ ] Dormência relativa ao comportamento do próprio cliente, não a um número fixo.
- [ ] Transições idempotentes.
- [ ] Engagement com reasons explicando cada componente.

**Definition of Done:** máquina de estados de `lifecycle_stage` documentada.

**Documentação:** `docs/intelligence/CUSTOMER_LIFECYCLE.md`.

---

#### F3.5 — Risco de churn, propensão e previsão de retorno ⬜

**Objetivo:** implementar os scores preditivos de cliente com **regras determinísticas explicáveis**.

**Justificativa:** `ARCHITECTURE.md §4.6` e `§1.4` princípio 7 — regras determinísticas primeiro. Estes são os scores que geram as oportunidades mais valiosas em F6, e são exatamente os que precisarão ser confrontados com a realidade em F9 para justificar ML no futuro.

**Dependências:** F3.4.

**Escopo:**
- `customer.churn_risk` — desvio do intervalo esperado de compra + queda de engagement + sinais negativos (cancelamentos).
- `customer.purchase_propensity` — recência + frequência + sinais de intenção recentes.
- `customer.return_forecast` — janela provável de retorno baseada no intervalo histórico próprio.
- `customer.ltv` — **histórico + projeção simples por coorte** (nunca modelo probabilístico nesta fase).
- `customer.reactivation` — elegibilidade para reativação.
- Todos com `reasons` ponderados e `confidence` derivada de volume.

**Fora do escopo:** regressão, sobrevivência, qualquer ML; `next_best_product` (depende de F5).

**Entidades:** — *(usa `IntelligenceResult`)*

**Migrations:** —

**Models:** — · **Enums:** `ScoreType` (estendido).

**Services:** `ChurnRiskScorer`, `PurchasePropensityScorer`, `ReturnForecaster`, `LtvCalculator`, `ReactivationEvaluator`.

**Actions:** `ComputeCustomerScoresAction`.

**Controllers / Endpoints:** — *(leitura em F3.6)*

**Events:** `ScoreUpdated`.

**Jobs:** `ComputeCustomerScoresJob`. **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** pesos de ruleset configuráveis por tenant; `ruleset_version` registrada em cada resultado.

**Idempotência:** mesmas features → mesmos scores; sem novo evento quando nada mudou.

**Transações:** todos os scores do cliente persistidos em uma transação — evita estado parcialmente atualizado visível pela API.

**Testes unitários:** cada scorer com casos limite (cliente novo, cliente único, cliente muito ativo, cliente inativo há anos); `confidence` baixa quando há poucos dados; **soma dos pesos de reasons coerente com o valor final** — teste de consistência da explicação.

**Testes feature:** —

**Testes integração:** cliente com padrão claro de abandono recebe churn alto **com reasons corretos**; cliente novo recebe confidence baixa em vez de score falsamente preciso; alterar ruleset altera o score e preserva o resultado anterior.

**Segurança:** reasons não expõem PII; score não é usado para decisão automatizada de alto impacto sem humano (`§14` da visão — garantido em F7).

**Critérios de aceite:**
- [ ] Os 5 scores implementados, explicáveis e testados.
- [ ] Explicação consistente com o valor — a soma dos pesos justifica o número.
- [ ] Cold start tratado por `confidence`, conforme decisão D-02.
- [ ] Nenhum uso de biblioteca de ML.

**Definition of Done:** cada score documentado com fórmula, entradas, faixas e interpretação de negócio.

**Documentação:** `docs/intelligence/CUSTOMER_SCORES.md`.

---

#### F3.6 — API de leitura de Customer Intelligence ⬜

**Objetivo:** expor os resultados por API, **sem calcular sob demanda**.

**Justificativa:** `ARCHITECTURE.md §19` — endpoint de leitura nunca calcula; lê o resultado pronto. Se não existir, responde `available: false` com motivo, jamais fica pendurado calculando.

**Dependências:** F3.5.

**Escopo:**
- `GET /api/v1/customers/{external_id}/intelligence` — todos os scores do cliente.
- `GET /api/v1/customer-profiles/{id}/intelligence` — por perfil unificado.
- `GET /api/v1/segments` e `GET /api/v1/segments/{segment}/customers` (paginado por cursor).
- Resposta com `value`, `confidence`, `reasons[]`, `ruleset_version`, `computed_at`, `valid_until`.
- `available: false` + `reason` quando não há resultado (cold start — D-02).
- Cache L3 com chave prefixada por tenant e `ruleset_version` (`§29.1`).

**Fora do escopo:** cálculo síncrono; webhooks de mudança de score; exportação em massa (F10.6).

**Entidades / Migrations / Models / Enums:** —

**Services:** `IntelligenceReadService`, `IntelligenceCache`.

**Actions:** `GetCustomerIntelligenceAction`.

**Controllers:** `CustomerIntelligenceController`, `SegmentController`.

**Endpoints:** os quatro acima.

**Events:** — · **Jobs:** — · **Queues:** —

**Policies:** `IntelligenceReadPolicy`.

**Autorização:** exige escopo `intelligence:read`; papéis `analyst`, `curator`, `admin`, `owner`.

**Regras multi-tenant:** cliente de outro tenant → **404**; cache prefixado por tenant impede colisão.

**Idempotência:** leitura é idempotente por natureza.

**Transações:** —

**Testes unitários:** montagem da resposta; chave de cache inclui tenant e ruleset.

**Testes feature:** cliente com scores → 200 completo; cliente sem scores → 200 com `available: false` e motivo; cliente de outro tenant → 404; sem escopo → 403; paginação por cursor estável.

**Testes integração:** **nenhum cálculo disparado pela leitura** — teste que verifica ausência de job enfileirado; `ScoreUpdated` invalida o cache; p95 ≤ 200 ms com cache quente.

**Segurança:** resposta não inclui PII do cliente além do identificador já conhecido pelo chamador; sem enumeração de clientes por endpoint de segmento sem escopo adequado.

**Critérios de aceite:**
- [ ] Leitura não calcula — comprovado por teste.
- [ ] Cold start responde de forma útil e honesta.
- [ ] p95 ≤ 200 ms.
- [ ] Toda resposta de score inclui `reasons`.

**Definition of Done:** OpenAPI atualizado; teste de contrato verde; **primeiro consumo real de inteligência possível**.

**Documentação:** `docs/openapi/v1.yaml`; `docs/intelligence/CUSTOMER_API.md`.

---

#### F3.7 — Recomputação, debounce e frescor ⬜

**Objetivo:** garantir que a inteligência se mantenha atualizada sem que a ingestão cause tempestade de recálculo.

**Justificativa:** `ARCHITECTURE.md §22.3` — "50 eventos em 10 segundos não disparam 50 recomputações". Este é o risco nº 4 do documento de arquitetura e a diferença entre uma plataforma que escala e uma que se auto-DDoSa.

**Dependências:** F3.6.

**Escopo:**
- Debounce por janela de 60 s com chave `tenant:profile:score`.
- `ShouldBeUnique` + `uniqueFor` nos jobs de recomputação.
- Coalescência: N eventos do mesmo cliente na janela → 1 execução.
- Recomputação agendada de segurança (reconciliação noturna).
- Métrica de **cobertura**: % de clientes com score fresco.
- `valid_until` respeitado — score expirado é sinalizado na leitura.

**Fora do escopo:** priorização dinâmica por valor de cliente; streaming.

**Entidades / Migrations / Models:** —

**Enums:** — · **Services:** `RecomputationDebouncer`, `FreshnessMonitor`.

**Actions:** `ScheduleRecomputationAction`.

**Controllers / Endpoints:** —

**Events:** — · **Jobs:** `RecomputeCustomerScoresJob`, `ReconcileIntelligenceJob` (agendado). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** chave de debounce inclui tenant; um tenant em carga alta não atrasa outro (isolamento por fila é `CAPABILITY`, mas a chave já está correta).

**Idempotência:** por construção — recomputar é sempre seguro.

**Transações:** —

**Testes unitários:** chave de debounce; janela de coalescência.

**Testes feature:** —

**Testes integração:** **50 eventos do mesmo cliente em 10 s disparam 1 recomputação** — teste central desta subfase; clientes diferentes recomputam independentemente; reconciliação noturna corrige score perdido por falha de job; métrica de cobertura correta.

**Segurança:** —

**Critérios de aceite:**
- [ ] Teste de coalescência passa.
- [ ] Cobertura de frescor mensurável.
- [ ] Reconciliação recupera scores perdidos.
- [ ] Ingestão em massa não degrada a latência de leitura.

**Definition of Done:** **Fim do primeiro Intelligence Domain.** Comportamento de recomputação documentado como padrão para F4, F5 e F6.

**Documentação:** `docs/intelligence/RECOMPUTATION.md`.

---
---

# FASE 4 — Market Intelligence ⬜

**Objetivo da fase:** capturar sinais externos ao negócio e transformá-los em tendências, sazonalidade e intenção de compra comparáveis com os sinais internos.

> **Posição no caminho crítico:** esta fase está **fora do bloco Foundation**. A ordem de execução recomendada é `F3 → F6 → F7 → F8` (fecha o ciclo) e só então `F4` e `F5`. A numeração segue a macroestrutura obrigatória; a execução segue `ARCHITECTURE.md §1.6`. Ver [Caminho crítico](#caminho-crítico).

**Por que existe:** a combinação de sinais internos com externos é declarada na visão (`§9`) como um dos principais diferenciais da plataforma. Sem ela, o JMF só sabe o que já aconteceu dentro da empresa.

**Critério de saída da fase:** um sinal externo capturado ao longo de semanas produz um `market.trend` com série histórica, e é possível comparar esse sinal com o comportamento interno equivalente.

---

#### F4.1 — ExternalSignal e ingestão de sinais ⬜

**Objetivo:** implementar a entidade canônica de sinal externo e sua ingestão.

**Justificativa:** `ARCHITECTURE.md §3.2` e `§18.4-A` (`signal.captured`). É a única entidade do Core que representa o mundo fora da empresa — e precisa ser genérica o bastante para que nenhum provider específico apareça no núcleo.

**Dependências:** F3.7.

**Escopo:**
- `ExternalSignal` com `source`, `signal_key`, `signal_type`, `value`, `captured_at`, `metadata`.
- Handler de `signal.captured`.
- Endpoint de ingestão em lote de sinais.
- `source` como **valor de dado**, nunca como classe no Core (Magalu, Google Trends etc. pertencem a conectores de módulo).
- Normalização de `signal_key` (keyword, hashtag, termo de busca, categoria).

**Fora do escopo:** conectores de coleta automática (pertencem aos módulos — `CAPABILITY`); scraping; qualquer provider nomeado.

**Entidades:** `ExternalSignal`, `SignalSource`.

**Migrations:** `create_external_signals_table` (`tenant_id`, `source`, `signal_type`, `signal_key`, `signal_key_normalized`, `value`, `unit`, `captured_at`, `metadata` JSON; único `(tenant_id, source, signal_key, captured_at)`; índice `(tenant_id, signal_key_normalized, captured_at)`), `create_signal_sources_table`.

**Models:** `ExternalSignal`, `SignalSource`.

**Enums:** `SignalType` (`search_volume`, `mention`, `hashtag`, `price`, `availability`, `ranking`, `other`).

**Services:** `SignalIngestionService`, `SignalKeyNormalizer`.

**Actions:** `IngestSignalBatchAction`.

**Controllers:** `SignalController`. **Endpoints:** `POST /api/v1/signals`.

**Events:** `SignalCaptured`.

**Jobs:** `HandleSignalEventJob`. **Queues:** `ingestion`.

**Policies:** `SignalPolicy`.

**Autorização:** exige escopo `events:write` (ou escopo dedicado `signals:write`, se D-11 assim decidir).

**Regras multi-tenant:** sinais por tenant; **nunca** compartilhados entre tenants, mesmo sendo dados públicos — a curadoria da watchlist é propriedade intelectual do tenant.

**Idempotência:** único por `(tenant_id, source, signal_key, captured_at)`; reenvio não duplica.

**Transações:** lote em chunks, uma transação por chunk.

**Testes unitários:** normalizador de chave (acento, caixa, hashtag, plural simples); tipos de sinal.

**Testes feature:** lote válido → 202; sinal duplicado → não duplica; sinal de outro tenant → 404.

**Testes integração:** série temporal recuperável por `signal_key_normalized`; nenhuma classe do Core nomeia provider — **teste de léxico** (`§3.3`).

**Segurança:** `metadata` validado; sem execução de conteúdo externo; sem SSRF (não há fetch nesta subfase).

**Critérios de aceite:**
- [ ] Nenhum provider nomeado no Core.
- [ ] Série temporal consultável.
- [ ] Ingestão idempotente.

**Definition of Done:** contrato de sinal documentado para os futuros conectores de módulo.

**Documentação:** `docs/intelligence/MARKET_SIGNALS.md`.

---

#### F4.2 — Watchlists ⬜

**Objetivo:** permitir que o tenant declare o que quer monitorar.

**Justificativa:** sem watchlist, a plataforma coleta tudo e interpreta nada. A watchlist é o que torna Market Intelligence **dirigida por interesse do negócio**, e não por volume de dado.

**Dependências:** F4.1.

**Escopo:**
- `Watchlist` com itens (keyword, hashtag, categoria, produto próprio).
- Vínculo opcional com `Product` canônico — base da comparação interno × externo.
- Ativação/desativação; limites por plano (quota).
- Alertas configuráveis por limiar (o disparo em si é F4.6).

**Fora do escopo:** sugestão automática de termos; notificação por e-mail/webhook.

**Entidades:** `Watchlist`, `WatchlistItem`.

**Migrations:** `create_watchlists_table`, `create_watchlist_items_table` (`watchlist_id`, `item_type`, `item_key`, `item_key_normalized`, `product_id` nullable, `threshold` JSON).

**Models:** `Watchlist`, `WatchlistItem`.

**Enums:** `WatchlistItemType` (`keyword`, `hashtag`, `category`, `product`), `WatchlistStatus`.

**Services:** `WatchlistService`.

**Actions:** `CreateWatchlistAction`, `AddWatchlistItemAction`, `RemoveWatchlistItemAction`, `ToggleWatchlistAction`.

**Controllers:** `WatchlistController`.

**Endpoints:** `GET|POST /api/v1/watchlists` · `GET|PATCH|DELETE /api/v1/watchlists/{id}` · `POST|DELETE /api/v1/watchlists/{id}/items`.

**Events:** `WatchlistItemAdded`.

**Jobs:** — · **Queues:** —

**Policies:** `WatchlistPolicy` — escrita para `analyst`+.

**Autorização:** leitura com `intelligence:read`; escrita exige papel humano ou escopo dedicado.

**Regras multi-tenant:** watchlist de outro tenant → 404; quota de itens por tenant.

**Idempotência:** adicionar item já existente é no-op com 200; `Idempotency-Key` obrigatória nas escritas.

**Transações:** watchlist + itens iniciais em transação única.

**Testes unitários:** normalização de item; limite de quota.

**Testes feature:** CRUD completo; item duplicado não duplica; quota excedida → 429; watchlist de outro tenant → 404.

**Testes integração:** item vinculado a produto canônico permite comparação interno × externo (validado em F4.6).

**Segurança:** conteúdo de watchlist é estratégico — nunca exposto entre tenants nem em log.

**Critérios de aceite:**
- [ ] CRUD funcional com autorização correta.
- [ ] Quota aplicada.
- [ ] Vínculo com produto canônico funcionando.

**Definition of Done:** OpenAPI atualizado.

**Documentação:** `docs/intelligence/WATCHLISTS.md`.

---

#### F4.3 — Snapshots temporais e agregação de sinais ⬜

**Objetivo:** materializar séries temporais imutáveis por sinal.

**Justificativa:** `ARCHITECTURE.md §4.4` — "toda métrica de mercado é gravada como snapshot temporal imutável; tendência exige série histórica". Sem snapshot, não há como calcular crescimento nem detectar sazonalidade.

**Dependências:** F4.2.

**Escopo:**
- `SignalSnapshot` diário por `signal_key_normalized`: volume, média, mínimo, máximo, contagem de fontes.
- Snapshots **imutáveis** — correção gera novo registro com versão, nunca UPDATE.
- Agregações de 7, 30 e 90 dias.
- Job agendado noturno.
- Preenchimento de lacunas (dia sem sinal ≠ dia com volume zero — distinção explícita).

**Fora do escopo:** trend score (F4.4); comparação com interno (F4.6).

**Entidades:** `SignalSnapshot`.

**Migrations:** `create_signal_snapshots_table` (`tenant_id`, `signal_key_normalized`, `snapshot_date`, `volume`, `avg_value`, `min_value`, `max_value`, `source_count`, `has_data`, `version`; único `(tenant_id, signal_key_normalized, snapshot_date, version)`).

**Models:** `SignalSnapshot`.

**Enums:** `SnapshotWindow`.

**Services:** `SnapshotBuilder`, `GapFiller`.

**Actions:** `BuildSignalSnapshotsAction`.

**Controllers / Endpoints:** — *(leitura em F4.6)*

**Events:** `SnapshotsBuilt`.

**Jobs:** `BuildSignalSnapshotsJob` (agendado diário). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** snapshots por tenant; job itera tenants com isolamento de contexto.

**Idempotência:** reexecutar o job para a mesma data não duplica — gera nova versão apenas se os dados de origem mudaram.

**Transações:** uma transação por tenant por data.

**Testes unitários:** agregação com dataset conhecido; distinção entre "sem dado" e "volume zero"; janelas nas bordas.

**Testes feature:** —

**Testes integração:** 90 dias de sinais produzem 90 snapshots; reexecução não duplica; snapshot é imutável (UPDATE direto rejeitado pela camada de aplicação).

**Segurança:** —

**Critérios de aceite:**
- [ ] Snapshots imutáveis.
- [ ] Lacuna distinguível de zero.
- [ ] Reexecução idempotente.
- [ ] Job noturno retomável.

**Definition of Done:** política de snapshot documentada.

**Documentação:** `docs/intelligence/MARKET_SNAPSHOTS.md`.

---

#### F4.4 — Trend score ⬜

**Objetivo:** calcular tendência a partir da série histórica, de forma explicável.

**Justificativa:** `ARCHITECTURE.md §4.4`. É o score que responde "esta categoria cresceu significativamente nos últimos sete dias" — exemplo literal da visão (`§8.4`).

**Dependências:** F4.3.

**Escopo:**
- `market.trend` com componentes: crescimento (Δ 7/30/90 d), recorrência, estabilidade, aceleração.
- Reasons por componente, com peso.
- `confidence` baixa quando a série é curta — cold start honesto (D-02).
- Classificação: `emerging`, `growing`, `stable`, `declining`, `volatile`.
- Ruleset versionado e configurável por tenant.

**Fora do escopo:** previsão de série temporal; ARIMA/Prophet/ML.

**Entidades:** — *(usa `IntelligenceResult`)*

**Migrations:** — · **Models:** —

**Enums:** `TrendClassification`.

**Services:** `TrendScorer`, `GrowthCalculator`, `StabilityCalculator`.

**Actions:** `ComputeTrendScoreAction`.

**Controllers / Endpoints:** — *(F4.6)*

**Events:** `ScoreUpdated`.

**Jobs:** `ComputeTrendScoresJob` (agendado). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** tendência calculada dentro do tenant, sobre a watchlist do tenant.

**Idempotência:** mesma série → mesmo score.

**Transações:** persistência em lote por tenant.

**Testes unitários:** crescimento linear, exponencial, queda, série plana, série volátil — cada um com classificação esperada; série de 3 dias → confidence baixa; divisão por zero tratada.

**Testes feature:** —

**Testes integração:** série sintética de 90 dias com crescimento conhecido produz `growing` com reasons corretos; alterar ruleset gera nova versão e preserva o histórico.

**Segurança:** —

**Critérios de aceite:**
- [ ] Cinco classificações testadas.
- [ ] Reasons explicam o número.
- [ ] Série curta → confidence baixa, nunca score falsamente preciso.
- [ ] Sem biblioteca de ML.

**Definition of Done:** fórmula documentada com exemplos de cada classificação.

**Documentação:** `docs/intelligence/TREND_SCORE.md`.

---

#### F4.5 — Purchase intent e sazonalidade ⬜

**Objetivo:** derivar intenção de compra e padrão sazonal a partir dos sinais.

**Justificativa:** `ARCHITECTURE.md §4.4`. Purchase intent é o insumo direto de `ProductOpportunity` e `TrendOpportunity` em F6.

**Dependências:** F4.4.

**Escopo:**
- `market.purchase_intent` combinando tipo de sinal (busca por "comprar X" pesa mais que menção), volume e tendência.
- `market.seasonality` — detecção de padrão recorrente anual/mensal/semanal com série suficiente.
- Requisito mínimo de série para sazonalidade; abaixo dele, `available: false`.
- Reasons e confidence obrigatórios.

**Fora do escopo:** decomposição estatística de série temporal; ML.

**Entidades:** — · **Migrations:** `create_seasonality_patterns_table`.

**Models:** `SeasonalityPattern`. · **Enums:** `SeasonalityPeriod` (`weekly`, `monthly`, `yearly`).

**Services:** `PurchaseIntentScorer`, `SeasonalityDetector`.

**Actions:** `ComputePurchaseIntentAction`, `DetectSeasonalityAction`.

**Controllers / Endpoints:** — *(F4.6)*

**Events:** `ScoreUpdated`.

**Jobs:** `ComputePurchaseIntentJob`, `DetectSeasonalityJob` (agendado semanal). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** por tenant.

**Idempotência:** determinística sobre a série.

**Transações:** por tenant.

**Testes unitários:** pesos por tipo de sinal; detecção de padrão semanal conhecido; série insuficiente → sem padrão, sem erro.

**Testes feature:** —

**Testes integração:** série com sazonalidade injetada é detectada; série aleatória **não** produz falso positivo — teste de robustez.

**Segurança:** —

**Critérios de aceite:**
- [ ] Purchase intent explicável.
- [ ] Sazonalidade não gera falso positivo em série aleatória.
- [ ] Série insuficiente tratada honestamente.

**Definition of Done:** requisitos mínimos de série documentados.

**Documentação:** `docs/intelligence/PURCHASE_INTENT.md`.

---

#### F4.6 — API de Market Intelligence e comparação interno × externo ⬜

**Objetivo:** expor tendências e implementar a comparação entre sinal externo e comportamento interno.

**Justificativa:** `ARCHITECTURE.md §4.4` — `market.internal_vs_external_gap`. É o diferencial declarado na visão (`§9`): descobrir que o mercado busca algo que a empresa não vende, ou que a empresa vende algo cuja demanda externa está caindo.

**Dependências:** F4.5.

**Escopo:**
- `GET /api/v1/market/trends` (filtro por watchlist, classificação, período).
- `GET /api/v1/market/signals/{key}` — série + snapshots.
- `GET /api/v1/market/gaps` — divergências interno × externo.
- `market.internal_vs_external_gap` como `IntelligenceResult`, comparando tendência externa do item da watchlist com o funil interno do produto vinculado (`product.viewed`/`intent_signaled`/`transaction.completed` — F2.8).
- Alerta de watchlist ao cruzar limiar (`market.watchlist_alert`).
- Cache L3.

**Fora do escopo:** notificação ativa (webhook é `CAPABILITY`); recomendação (F5.5).

**Entidades:** — · **Migrations:** —

**Models:** — · **Enums:** `GapDirection` (`external_ahead`, `internal_ahead`, `aligned`).

**Services:** `MarketReadService`, `InternalExternalComparator`.

**Actions:** `ComputeMarketGapAction`, `GetMarketTrendsAction`.

**Controllers:** `MarketIntelligenceController`.

**Endpoints:** os três acima.

**Events:** `WatchlistAlertRaised`.

**Jobs:** `ComputeMarketGapsJob` (agendado). **Queues:** `default`.

**Policies:** `MarketIntelligencePolicy`.

**Autorização:** escopo `intelligence:read`.

**Regras multi-tenant:** comparação usa **apenas** dados do próprio tenant nos dois lados; sinal de outro tenant → 404.

**Idempotência:** leitura idempotente; gap recomputado de forma determinística.

**Transações:** —

**Testes unitários:** cálculo de gap; direção correta; item de watchlist sem produto vinculado é ignorado sem erro.

**Testes feature:** listagem de tendências filtrada; sinal de outro tenant → 404; sem escopo → 403.

**Testes integração:** cenário com tendência externa alta e conversão interna baixa produz gap `external_ahead` com reasons corretos; **nenhum cálculo disparado pela leitura**.

**Segurança:** watchlist e gaps são estratégicos — isolamento verificado.

**Critérios de aceite:**
- [ ] Gap calculado e explicado.
- [ ] Leitura não calcula.
- [ ] p95 ≤ 200 ms.
- [ ] Alerta de limiar disparado corretamente.

**Definition of Done:** **Fim de Market Intelligence.** OpenAPI atualizado.

**Documentação:** `docs/intelligence/MARKET_API.md`.

---
---

# FASE 5 — Product Intelligence ⬜

**Objetivo da fase:** entender o que acontece com os produtos, quais têm potencial e quais se relacionam entre si.

> **Posição no caminho crítico:** também **fora do bloco Foundation**. Executa após o ciclo fechar. Ver [Caminho crítico](#caminho-crítico).

**Por que existe:** completa o trio que alimenta Opportunity Intelligence e habilita `next_best_product`, cross-sell e recomendação — as saídas com valor comercial mais direto da visão.

**Critério de saída da fase:** a API responde quais produtos se relacionam, quais estão emergindo e onde há gargalo de conversão, tudo com explicação.

---

#### F5.1 — Feature builders de produto ⬜

**Objetivo:** materializar os agregados de comportamento por produto.

**Justificativa:** mesmo raciocínio de F3.2 — recalcular a partir de evento bruto a cada consulta é insustentável.

**Dependências:** F4.6 *(ou F3.7, se F5 executar antes de F4)*.

**Escopo:**
- `ProductFeature` por janela (30/90/365/total): views, sinais de intenção por tipo e força, retiradas de intenção, transações concluídas, receita, ticket médio, clientes distintos, taxa de cancelamento.
- Cálculo incremental + reconciliação agendada.

**Fora do escopo:** afinidade (F5.3); matching (F5.4).

**Entidades:** `ProductFeature`.

**Migrations:** `create_product_features_table` (`tenant_id`, `product_id`, `window`, métricas, `computed_at`; único `(tenant_id, product_id, window)`).

**Models:** `ProductFeature`. · **Enums:** — *(reusa `FeatureWindow`)*

**Services:** `ProductFeatureBuilder`.

**Actions:** `BuildProductFeaturesAction`.

**Controllers / Endpoints:** — · **Events:** `ProductFeaturesUpdated`.

**Jobs:** `BuildProductFeaturesJob`, `ReconcileProductFeaturesJob`. **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** por tenant.

**Idempotência:** incremental converge para o completo.

**Transações:** upsert por produto.

**Testes unitários:** cada métrica com dataset fixo.

**Testes feature:** —

**Testes integração:** teste de reconciliação (incremental × completo); produto sem interação não quebra.

**Segurança:** features de produto não contêm PII.

**Critérios de aceite:**
- [ ] Reconciliação converge.
- [ ] Recálculo de 50.000 produtos retomável.

**Definition of Done:** catálogo de features de produto documentado.

**Documentação:** `docs/FEATURES.md`.

---

#### F5.2 — Performance e funil de conversão ⬜

**Objetivo:** implementar `product.performance` e a análise de funil `viewed → intent → completed`.

**Justificativa:** `ARCHITECTURE.md §4.3` e o exemplo literal da visão (`§8.4`): "este produto recebe muitas visualizações e favoritos, mas possui baixa conversão". **É a validação prática de `product.intent_signaled`** — a abstração criada na v1.1.

**Dependências:** F5.1.

**Escopo:**
- `product.performance` — composto de volume, conversão e receita.
- `product.popularity` — atenção relativa dentro do tenant.
- `product.emerging` — crescimento acelerado a partir de base pequena.
- Funil com taxas entre cada etapa e identificação do gargalo.
- Reasons apontando a etapa problemática.

**Fora do escopo:** recomendação (F5.5); precificação.

**Entidades:** — · **Migrations:** `create_product_funnels_table` (materialização do funil por janela).

**Models:** `ProductFunnel`. · **Enums:** `FunnelStage`, `BottleneckStage`.

**Services:** `ProductPerformanceScorer`, `FunnelAnalyzer`, `EmergingDetector`.

**Actions:** `ComputeProductPerformanceAction`, `AnalyzeProductFunnelAction`.

**Controllers / Endpoints:** — *(F5.6)*

**Events:** `ScoreUpdated`.

**Jobs:** `ComputeProductPerformanceJob`. **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** popularidade relativa **dentro do tenant**.

**Idempotência:** determinística sobre features.

**Transações:** scores do produto em transação única.

**Testes unitários:** taxas de funil; identificação de gargalo; produto com muitas views e nenhuma conversão → gargalo em `intent → completed`; base pequena → confidence baixa.

**Testes feature:** —

**Testes integração:** **cenário da visão reproduzido** — produto com muitas views e favoritos e baixa conversão é detectado com reasons corretos, usando apenas eventos canônicos e sem consultar módulo vertical.

**Segurança:** —

**Critérios de aceite:**
- [ ] Cenário da visão reproduzido em teste.
- [ ] Gargalo identificado corretamente.
- [ ] Funil construído **sem** dependência de vertical — comprova a decisão D-09.

**Definition of Done:** definição de funil documentada.

**Documentação:** `docs/intelligence/PRODUCT_PERFORMANCE.md`.

---

#### F5.3 — Afinidade e produtos relacionados ⬜

**Objetivo:** calcular coocorrência e afinidade entre produtos e entre cliente e produto.

**Justificativa:** `ARCHITECTURE.md §4.3`. É a base de cross-sell, upsell e `next_best_product` — as saídas de maior valor comercial imediato.

**Dependências:** F5.2.

**Escopo:**
- Coocorrência em cesta (mesma transação) e em janela (mesmo cliente em 30 dias).
- `product.affinity` e `product.related` com lift/confiança, **não** contagem bruta.
- `customer.product_affinity` — fecha a lacuna deixada em F3.5.
- Filtro de significância mínima (evita "relacionado" por coincidência de 2 ocorrências).
- Cruzamento Customer × Product acontece **aqui e em F6**, não por importação lateral entre domínios (`§8.2`).

**Fora do escopo:** filtragem colaborativa; embeddings; ML.

**Entidades:** `ProductAffinity`.

**Migrations:** `create_product_affinities_table` (`tenant_id`, `product_a_id`, `product_b_id`, `co_occurrence`, `lift`, `confidence_score`, `window`, `computed_at`; único `(tenant_id, product_a_id, product_b_id, window)`).

**Models:** `ProductAffinity`. · **Enums:** `AffinityBasis` (`basket`, `window`).

**Services:** `AffinityCalculator`, `LiftCalculator`, `CustomerProductAffinityScorer`.

**Actions:** `ComputeProductAffinityAction`, `ComputeCustomerProductAffinityAction`.

**Controllers / Endpoints:** — *(F5.6)*

**Events:** `ScoreUpdated`.

**Jobs:** `ComputeProductAffinitiesJob` (agendado). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** afinidade **nunca** cruza tenants — nem para melhorar recomendação de um tenant pequeno.

**Idempotência:** determinística; pares armazenados em ordem canônica (`product_a_id < product_b_id`) para evitar duplicidade invertida.

**Transações:** gravação em chunks.

**Testes unitários:** cálculo de lift; significância mínima; ordenação canônica do par; produto sem coocorrência não gera linha.

**Testes feature:** —

**Testes integração:** cesta sintética com padrão conhecido produz afinidades esperadas; produtos populares não dominam por volume (lift corrige); **nenhuma afinidade cruzando tenant** — teste explícito.

**Segurança:** afinidade agregada, sem PII.

**Critérios de aceite:**
- [ ] Lift usado em vez de contagem bruta.
- [ ] Sem afinidade cross-tenant.
- [ ] Significância mínima aplicada.
- [ ] `customer.product_affinity` disponível.

**Definition of Done:** método documentado com exemplo numérico.

**Documentação:** `docs/intelligence/PRODUCT_AFFINITY.md`.

---

#### F5.4 — Product matching ⬜

**Objetivo:** identificar quando dois registros de produto representam o mesmo item.

**Justificativa:** `ARCHITECTURE.md §4.3`. Necessário para comparar catálogo próprio com catálogo externo (base do módulo Affiliate) e para consolidar duplicatas dentro do tenant.

**Dependências:** F5.3.

**Escopo:**
- Normalização de texto → chaves de bloqueio (marca + modelo + atributos).
- Similaridade por trigram/Jaccard + regras determinísticas.
- `product.match` com score e reasons.
- **Revisão humana obrigatória acima do limiar de ambiguidade** — integra-se a F7.
- `ProductMatch` com estado: `suggested`, `confirmed`, `rejected`.

**Fora do escopo:** embeddings, modelos de linguagem, ML (`ARCHITECTURE.md §4.3` explicitamente).

**Entidades:** `ProductMatch`.

**Migrations:** `create_product_matches_table` (`tenant_id`, `source_product_id`, `target_product_id`, `score`, `reasons` JSON, `status`, `reviewed_by`, `reviewed_at`; único `(tenant_id, source_product_id, target_product_id)`).

**Models:** `ProductMatch`. · **Enums:** `MatchStatus`, `BlockingKeyType`.

**Services:** `ProductMatcher`, `BlockingKeyGenerator`, `SimilarityCalculator`.

**Actions:** `ComputeProductMatchesAction`, `ConfirmMatchAction`, `RejectMatchAction`.

**Controllers:** `ProductMatchController`.

**Endpoints:** `GET /api/v1/product-matches` · `POST /api/v1/product-matches/{id}/confirm` · `POST /api/v1/product-matches/{id}/reject`.

**Events:** `ProductMatchSuggested`, `ProductMatchConfirmed`.

**Jobs:** `ComputeProductMatchesJob`. **Queues:** `default`.

**Policies:** `ProductMatchPolicy` — confirmação exige `curator`+.

**Autorização:** confirmação/rejeição são decisões humanas auditadas (`§27.1`).

**Regras multi-tenant:** matching **apenas** dentro do tenant.

**Idempotência:** recalcular não sobrescreve match já revisado por humano — **decisão humana prevalece sobre recálculo**.

**Transações:** confirmação + audit em transação única.

**Testes unitários:** normalização; geração de chave de bloqueio; similaridade com pares conhecidos; limiar de ambiguidade.

**Testes feature:** listagem de sugestões; confirmação sem papel → 403; match de outro tenant → 404.

**Testes integração:** catálogo com duplicatas conhecidas gera as sugestões corretas; recálculo preserva decisões humanas; bloqueio reduz o espaço de comparação (verificação de desempenho).

**Segurança:** —

**Critérios de aceite:**
- [ ] Decisão humana nunca sobrescrita por recálculo.
- [ ] Ambiguidade encaminhada para revisão, não decidida sozinha.
- [ ] Sem ML.
- [ ] Desempenho aceitável em catálogo de 100.000 produtos.

**Definition of Done:** método de matching documentado com limiares.

**Documentação:** `docs/intelligence/PRODUCT_MATCHING.md`.

---

#### F5.5 — Recomendação básica ⬜

**Objetivo:** produzir recomendações determinísticas de produto para cliente.

**Justificativa:** `ARCHITECTURE.md §4.3` e a visão (`next_best_product`, cross-sell, upsell). Fecha a lacuna deixada em F3.5 e alimenta `RecommendationOpportunity` em F6.

**Dependências:** F5.4.

**Escopo:**
- `customer.next_best_product` — afinidade cliente-produto + afinidade produto-produto + tendência de mercado (se F4 existir) + disponibilidade.
- `product.cross_sell` e `product.upsell` a partir de afinidade e faixa de preço.
- Regras de exclusão: já comprado recentemente, arquivado, sem estoque de referência.
- Reasons obrigatórios explicando **por que** aquele produto.
- Diversidade mínima na lista (evita recomendar 5 variações do mesmo item).

**Fora do escopo:** filtragem colaborativa, matrix factorization, ML; testes A/B (F9).

**Entidades:** `Recommendation`.

**Migrations:** `create_recommendations_table` (`tenant_id`, `customer_profile_id`, `product_id`, `score`, `reasons` JSON, `recommendation_type`, `rank`, `ruleset_version`, `computed_at`, `valid_until`).

**Models:** `Recommendation`. · **Enums:** `RecommendationType` (`next_best`, `cross_sell`, `upsell`, `reactivation`).

**Services:** `RecommendationEngine`, `ExclusionRuleSet`, `DiversityEnforcer`.

**Actions:** `ComputeRecommendationsAction`.

**Controllers:** `RecommendationController`.

**Endpoints:** `GET /api/v1/customers/{external_id}/recommendations` · `GET /api/v1/products/{external_id}/related`.

**Events:** `RecommendationsComputed`.

**Jobs:** `ComputeRecommendationsJob`. **Queues:** `default`.

**Policies:** `RecommendationPolicy`.

**Autorização:** escopo `intelligence:read`.

**Regras multi-tenant:** recomendações do catálogo do próprio tenant, exclusivamente.

**Idempotência:** determinística sobre features e afinidades.

**Transações:** substituição do conjunto de recomendações do cliente em transação única (evita lista parcial visível).

**Testes unitários:** regras de exclusão; diversidade; ordenação por score; cliente sem histórico → lista vazia com motivo, não erro.

**Testes feature:** recomendações retornadas com reasons; cliente de outro tenant → 404; cold start responde `available: false`.

**Testes integração:** recomendações mudam quando o histórico muda; produto arquivado nunca é recomendado; item comprado ontem não aparece como `next_best`.

**Segurança:** recomendação não revela dado de outro cliente (ex.: "clientes como você compraram" com detalhe identificável).

**Critérios de aceite:**
- [ ] Toda recomendação tem reasons.
- [ ] Exclusões aplicadas.
- [ ] Diversidade garantida.
- [ ] Sem ML.

**Definition of Done:** algoritmo documentado com pesos e exclusões.

**Documentação:** `docs/intelligence/RECOMMENDATIONS.md`.

---

#### F5.6 — API de Product Intelligence ⬜

**Objetivo:** expor os resultados de produto.

**Justificativa:** `ARCHITECTURE.md §19` e `§32`. Mesmo padrão de F3.6 — leitura nunca calcula.

**Dependências:** F5.5.

**Escopo:**
- `GET /api/v1/products/{external_id}/intelligence`.
- `GET /api/v1/products/emerging`, `GET /api/v1/products/bottlenecks`.
- `GET /api/v1/products/{external_id}/affinities`.
- Filtros por categoria, janela e classificação; paginação por cursor.
- Cache L3 com invalidação por `ScoreUpdated`.

**Fora do escopo:** exportação em massa (F10.6).

**Entidades / Migrations / Models / Enums:** —

**Services:** `ProductIntelligenceReadService`.

**Actions:** `GetProductIntelligenceAction`.

**Controllers:** `ProductIntelligenceController`. **Endpoints:** os quatro acima.

**Events / Jobs / Queues:** —

**Policies:** `ProductIntelligencePolicy`.

**Autorização:** escopo `intelligence:read`.

**Regras multi-tenant:** produto de outro tenant → 404; cache prefixado.

**Idempotência:** leitura idempotente.

**Transações:** —

**Testes unitários:** montagem de resposta; chave de cache.

**Testes feature:** produto com scores → 200; sem scores → `available: false`; outro tenant → 404; sem escopo → 403.

**Testes integração:** leitura não dispara cálculo; p95 ≤ 200 ms.

**Segurança:** —

**Critérios de aceite:**
- [ ] Leitura não calcula.
- [ ] p95 ≤ 200 ms.
- [ ] Todo score com reasons.

**Definition of Done:** **Fim de Product Intelligence.** OpenAPI atualizado.

**Documentação:** `docs/intelligence/PRODUCT_API.md`.

---
---

# FASE 6 — Opportunity Intelligence ⬜

**Objetivo da fase:** converter inteligência em **oportunidade comercial acionável, priorizada e explicada**.

> **Posição no caminho crítico:** esta fase está **dentro do bloco Foundation** e executa logo após F3, mesmo que F4 e F5 ainda não existam.

### Tipos de oportunidade implementados na Foundation *(revisto na v1.1)*

A v1.0 previa três tipos (`Customer`, `Retention`, `Renewal`). Com a vertical piloto definida como **Marketplace**, `RenewalOpportunity` foi removida: renovação não é uma necessidade natural de um marketplace — é de seguros, planos e assinaturas. Implementá-la agora seria construir para um consumidor que não existe.

| Tipo | Foundation? | Justificativa |
|---|:--:|---|
| **`CustomerOpportunity`** (com subtipo `reactivation`) | ✅ | Derivado direto de `customer.churn_risk`, `customer.purchase_propensity` e `customer.reactivation` (F3.5). É a oportunidade natural de um marketplace: cliente que navegava e parou, ou que demonstrou intenção e não converteu. |
| **`RetentionOpportunity`** | ✅ | Mantida porque é **consequência direta** dos Customer Scores já calculados — o custo marginal é baixo e ela exercita um segundo tipo, provando que o registry de F6.2 funciona com mais de um. |
| `RenewalOpportunity` | ❌ | Sem consumidor no marketplace. Habilitada quando Insurance, CRM ou assinaturas existirem. |
| `ProductOpportunity`, `CrossSell`, `UpSell`, `Recommendation`, `Trend`, `Sales` | ❌ | Dependem de F4/F5, que estão fora da Foundation. |

**Regra aplicada:** o enum `OpportunityType` da Foundation contém **apenas os tipos implementados**. A arquitetura conhece os nove tipos conceitualmente (`ARCHITECTURE.md §4.5`); o código não cria implementações vazias para "suportar futuramente". Tipo novo entra pelo registry de F6.2, sem alterar o Core.

**Por que existe:** é o domínio de convergência e a razão de ser da plataforma. Sem ele, o JMF produz dashboards — exatamente o que a visão (`§2`) diz que ele **não** é.

**Critério de saída da fase:** o sistema detecta sozinho uma oportunidade a partir dos scores existentes, atribui prioridade, explica o motivo e estima valor.

---

#### F6.1 — Entidade Opportunity e máquina de estados ⬜

**Objetivo:** implementar a oportunidade com as 7 perguntas da visão e seu ciclo de vida completo.

**Justificativa:** `ARCHITECTURE.md §4.5`. A anatomia obrigatória (WHAT/WHY/WHO/WHEN/VALUE/ACTION/RESULT) é o contrato que garante que uma oportunidade seja acionável — e não apenas um alerta.

**Dependências:** F3.7.

**Escopo:**
- `Opportunity` com todos os campos de `§4.5`.
- Máquina de estados: `detected → scored → pending_review | published → approved | rejected | adjusted → published → acted → measured → closed_won | closed_lost | expired`.
- `related[]` para sujeitos secundários.
- `estimated_value`, `currency`, `value_basis`.
- `recommended_action`, `action_channel`, `action_payload`.
- Transições inválidas rejeitadas com erro estável.

**Fora do escopo:** detecção (F6.3); revisão humana (F7); mensuração (F8).

**Entidades:** `Opportunity`, `OpportunityRelation`.

**Migrations:** `create_opportunities_table` (`tenant_id`, `type`, `status`, `subject_type`, `subject_id`, `title`, `summary`, `reasons` JSON, `evidence` JSON, `urgency`, `detected_at`, `valid_until`, `estimated_value`, `currency`, `value_basis`, `recommended_action`, `action_channel`, `action_payload` JSON, `priority_score`, `ruleset_version`, `outcome`, `measured_result_id`; índices `(tenant_id, status, priority_score)`, `(tenant_id, subject_type, subject_id)`, `(tenant_id, valid_until)`), `create_opportunity_relations_table`.

**Models:** `Opportunity`, `OpportunityRelation`.

**Enums:** `OpportunityType` — **somente `customer` e `retention` na Foundation**, com `OpportunitySubtype` (`reactivation`, `intent_not_converted`) para `customer`. Os demais entram pelo registry quando forem implementados, nunca antes. Mais: `OpportunityStatus`, `Urgency` (`low`, `medium`, `high`, `critical`), `ValueBasis`, `OpportunityOutcome`.

**Services:** `OpportunityStateMachine`.

**Actions:** `CreateOpportunityAction`, `TransitionOpportunityAction`.

**Controllers / Endpoints:** — *(F6.5)*

**Events:** `OpportunityDetected`, `OpportunityPublished`, `OpportunityExpired` — **classe B**, registrados no registry de F2.3.

**Jobs:** — · **Queues:** —

**Policies:** `OpportunityPolicy`.

**Autorização:** transições automáticas pelo sistema; transições humanas em F7.

**Regras multi-tenant:** `BelongsToTenant`; `subject_id` validado como pertencente ao tenant.

**Idempotência:** oportunidade única por `(tenant_id, type, subject_id, janela)` — o mesmo motivo não gera duas oportunidades abertas simultâneas.

**Transações:** criação + relações + evento em transação única.

**Testes unitários:** **todas** as transições válidas e inválidas da máquina de estados; campos obrigatórios por tipo; oportunidade sem `reasons` não pode ser criada.

**Testes feature:** —

**Testes integração:** ciclo completo até `closed_won`; ciclo até `expired`; transição inválida rejeitada; duas detecções do mesmo motivo não criam duas oportunidades abertas.

**Segurança:** `evidence` sem PII; `action_payload` validado.

**Critérios de aceite:**
- [ ] As 7 perguntas respondidas por campos concretos.
- [ ] Máquina de estados com cobertura total em teste.
- [ ] Deduplicação por motivo funcionando.
- [ ] Sem `reasons` → criação impossível.

**Definition of Done:** diagrama de estados documentado e sincronizado com `ARCHITECTURE.md §4.5`.

**Documentação:** `docs/intelligence/OPPORTUNITY_MODEL.md`.

---

#### F6.2 — Registry de tipos e rulesets de oportunidade ⬜

**Objetivo:** permitir que tipos de oportunidade sejam registrados por módulos sem alterar o Core.

**Justificativa:** `ARCHITECTURE.md §4.5` — "o catálogo é registrável; um módulo pode declarar um tipo novo sem alterar o Core". É o que impede que o Insurance Module force `RenewalOpportunity` com semântica de apólice dentro do núcleo.

**Dependências:** F6.1.

**Escopo:**
- `OpportunityTypeRegistry` com registro por `ServiceProvider` de módulo.
- Cada tipo declara: detector, ruleset, campos obrigatórios, se exige revisão humana, TTL padrão.
- Rulesets declarativos versionados (arquivo + avaliador), configuráveis por tenant.
- Ativação de tipo por tenant.

**Fora do escopo:** UI de configuração de ruleset (F10.6).

**Entidades:** `OpportunityTypeConfig`.

**Migrations:** `create_opportunity_type_configs_table` (`tenant_id`, `type`, `enabled`, `requires_review`, `ttl_days`, `ruleset_version`, `overrides` JSON).

**Models:** `OpportunityTypeConfig`. · **Enums:** — *(reusa `OpportunityType`)*

**Services:** `OpportunityTypeRegistry`, `OpportunityRulesetEvaluator`.

**Actions:** `RegisterOpportunityTypeAction`, `ConfigureOpportunityTypeAction`.

**Controllers:** `OpportunityTypeController`. **Endpoints:** `GET /api/v1/opportunity-types` · `PATCH /api/v1/opportunity-types/{type}`.

**Events:** `OpportunityTypeConfigured`.

**Jobs / Queues:** — · **Policies:** `OpportunityTypePolicy` — configuração exige `admin`.

**Autorização:** alteração de ruleset é ação privilegiada e auditada (`§27.1`).

**Regras multi-tenant:** configuração por tenant; tipo desativado não gera oportunidade para aquele tenant.

**Idempotência:** registrar tipo já registrado é no-op; configurar com os mesmos valores não gera nova versão.

**Transações:** configuração + audit em transação única.

**Testes unitários:** registro e resolução de tipo; herança de configuração padrão → override do tenant.

**Testes feature:** listagem de tipos; configuração sem papel → 403.

**Testes integração / arquitetura:** **um módulo fictício registra um tipo novo sem alterar `modules/Core`** — teste que prova a extensibilidade de `§3.4`; tipo desativado não produz oportunidade.

**Segurança:** —

**Critérios de aceite:**
- [ ] Módulo registra tipo sem tocar no Core.
- [ ] Ruleset versionado e configurável por tenant.
- [ ] Alteração auditada.

**Definition of Done:** guia "como adicionar um tipo de oportunidade" escrito.

**Documentação:** `docs/intelligence/OPPORTUNITY_TYPES.md`.

---

#### F6.3 — Detectores de oportunidade ⬜

**Objetivo:** implementar os detectores que transformam scores em oportunidades.

**Justificativa:** `ARCHITECTURE.md §4.5`. É onde a inteligência vira ação proposta — o passo que separa "dashboard" de "plataforma de oportunidade".

**Dependências:** F6.2.

**Escopo (revisto na v1.1 — dois detectores, não três):**
- Interface `OpportunityDetector` com contrato uniforme.
- **`CustomerOpportunity`** com dois subtipos, ambos alimentados por sinais reais da Feira:
  - `reactivation` — cliente dormente com valor histórico relevante (`customer.reactivation` + `customer.engagement`).
  - `intent_not_converted` — `product.intent_signaled` forte sem `transaction.completed` na janela. **É o caso mais característico de um marketplace** e usa diretamente a abstração validada em F2.11.
- **`RetentionOpportunity`** — churn alto + valor histórico relevante.
- Disparo: agendado + gatilho por `ScoreUpdated` relevante, com debounce (F3.7).
- Deduplicação por motivo e janela.

**Não implementados na Foundation:** `RenewalOpportunity` (sem consumidor no marketplace) e os seis tipos que dependem de F4/F5. **Nenhuma classe vazia é criada para eles** — a extensão acontece pelo registry de F6.2.

**Fora do escopo:** scoring de prioridade (F6.4); execução da ação (é da aplicação consumidora — `§1.8`).

**Entidades:** — · **Migrations:** `create_detection_runs_table` (rastreabilidade de execução).

**Models:** `DetectionRun`. · **Enums:** `DetectorStatus`.

**Services:** `DetectorRegistry`, os detectores concretos.

**Actions:** `RunOpportunityDetectionAction`.

**Controllers / Endpoints:** — *(F6.5)*

**Events:** `OpportunityDetected`.

**Jobs:** `DetectOpportunitiesJob` (agendado + por gatilho). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** detecção itera tenants com contexto isolado; nenhum detector compara entre tenants.

**Idempotência:** detecção repetida não duplica oportunidade aberta do mesmo motivo; `DetectionRun` registra o que foi avaliado.

**Transações:** uma transação por oportunidade criada; falha em uma não impede as demais.

**Testes unitários:** cada detector com cenário positivo e negativo; limiar de disparo; cliente sem dados não gera oportunidade.

**Testes feature:** —

**Testes integração:** cliente com churn alto e histórico relevante gera `RetentionOpportunity` com reasons herdados do score; **executar a detecção duas vezes não duplica**; tipo desativado não dispara; detector de F5 registrado mas sem dados não quebra a execução.

**Segurança:** `evidence` referencia scores, nunca PII bruta.

**Critérios de aceite:**
- [ ] Três detectores da Foundation funcionando.
- [ ] Deduplicação comprovada.
- [ ] Reasons rastreáveis até o score de origem.
- [ ] Detecção não degrada a ingestão (fila separada ou debounce).

**Definition of Done:** cada detector documentado com condição de disparo e exemplo.

**Documentação:** `docs/intelligence/OPPORTUNITY_DETECTORS.md`.

---

#### F6.4 — Scoring, prioridade e explicabilidade ⬜

**Objetivo:** pontuar, priorizar e estimar valor da oportunidade.

**Justificativa:** `ARCHITECTURE.md §4.5` e a visão (`§12`) — o exemplo literal "Opportunity Score: 87" com lista de motivos positivos e negativos. Sem priorização, 500 oportunidades são tão inúteis quanto nenhuma.

**Dependências:** F6.3.

**Escopo:**
- `opportunity.score` — força do sinal, valor potencial, urgência, confiança dos insumos.
- `priority_score` combinando score, valor e urgência — o campo de ordenação da fila de trabalho.
- `estimated_value` com `value_basis` explícito (ticket médio do cliente, valor do contrato, margem estimada).
- Reasons **positivos e negativos** (o exemplo da visão inclui "− Comissão abaixo da média").
- `valid_until` conforme TTL do tipo.
- Herança e agregação dos reasons dos scores de origem.

**Fora do escopo:** calibração por resultado (F9.2).

**Entidades:** — · **Migrations:** —

**Models:** — · **Enums:** —

**Services:** `OpportunityScorer`, `PriorityCalculator`, `ValueEstimator`, `ReasonAggregator`.

**Actions:** `ScoreOpportunityAction`.

**Controllers / Endpoints:** — *(F6.5)*

**Events:** `ScoreUpdated`.

**Jobs:** `ScoreOpportunitiesJob`. **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** pesos por tenant; moeda por tenant.

**Idempotência:** mesmos insumos → mesmo score; sem novo evento se nada mudou.

**Transações:** score + prioridade + valor em transação única.

**Testes unitários:** cada componente do score; agregação de reasons positivos e negativos; estimativa de valor por `value_basis`; **consistência entre a soma dos pesos e o valor final**.

**Testes feature:** —

**Testes integração:** **reprodução literal do exemplo da visão** — oportunidade com score 87 e a lista de motivos correspondente; ordenação por `priority_score` coloca a oportunidade de maior valor e urgência no topo; oportunidade expira ao passar de `valid_until`.

**Segurança:** valor estimado não expõe dado de outro cliente.

**Critérios de aceite:**
- [ ] Exemplo da visão reproduzido.
- [ ] Reasons positivos **e** negativos presentes.
- [ ] Priorização ordena de forma útil.
- [ ] `value_basis` sempre explícito — nunca um número sem origem.

**Definition of Done:** fórmula de prioridade documentada.

**Documentação:** `docs/intelligence/OPPORTUNITY_SCORING.md`.

---

#### F6.5 — API de oportunidades ⬜

**Objetivo:** expor a fila de oportunidades para consumo pelas aplicações e pelo humano.

**Justificativa:** `ARCHITECTURE.md §32`. É o endpoint de maior valor da plataforma — o que a aplicação consumidora efetivamente usa no dia a dia.

**Dependências:** F6.4.

**Escopo:**
- `GET /api/v1/opportunities` com filtros (tipo, status, urgência, sujeito, faixa de valor, período) e ordenação por `priority_score`; paginação por cursor.
- `GET /api/v1/opportunities/{id}` com reasons e evidence completos.
- `POST /api/v1/opportunities/{id}/acted` — a aplicação reporta que agiu (`opportunity.acted`).
- Cache L3 respeitando o filtro.

**Fora do escopo:** aprovar/rejeitar (F7); webhooks (`CAPABILITY`).

**Entidades / Migrations / Models / Enums:** —

**Services:** `OpportunityReadService`.

**Actions:** `GetOpportunitiesAction`, `MarkOpportunityActedAction`.

**Controllers:** `OpportunityController`. **Endpoints:** os três acima.

**Events:** `OpportunityActed`.

**Jobs:** — · **Queues:** —

**Policies:** `OpportunityPolicy`.

**Autorização:** leitura exige `opportunities:read`; reportar ação exige `opportunities:write`.

**Regras multi-tenant:** oportunidade de outro tenant → 404; cache prefixado por tenant e filtro.

**Idempotência:** `acted` é idempotente — reportar duas vezes não duplica o registro de ação.

**Transações:** transição para `acted` + registro em transação única.

**Testes unitários:** montagem de filtros; ordenação.

**Testes feature:** listagem com filtros combinados; ordenação por prioridade; oportunidade de outro tenant → 404; sem escopo → 403; `acted` duas vezes → 200 idempotente; `acted` em oportunidade não publicada → 422.

**Testes integração:** leitura não dispara cálculo; p95 ≤ 200 ms com 100.000 oportunidades; paginação estável durante detecção concorrente.

**Segurança:** `evidence` sem PII; filtro por valor não permite inferir dados de outro tenant.

**Critérios de aceite:**
- [ ] Filtros e ordenação funcionais.
- [ ] `acted` idempotente.
- [ ] p95 ≤ 200 ms.
- [ ] Toda oportunidade retorna reasons.

**Definition of Done:** OpenAPI atualizado; teste de contrato verde.

**Documentação:** `docs/intelligence/OPPORTUNITY_API.md`.

---

#### F6.6 — Expiração, housekeeping e limites ⬜

**Objetivo:** impedir que a fila de oportunidades vire um depósito inútil.

**Justificativa:** oportunidade sem prazo perde valor e polui a fila. É um problema operacional previsível que custa pouco para resolver agora e muito depois.

**Dependências:** F6.5.

**Escopo:**
- Job agendado de expiração por `valid_until`.
- Limite de oportunidades abertas por tenant e por sujeito (evita 40 oportunidades sobre o mesmo cliente).
- Substituição: nova detecção do mesmo motivo **atualiza** a oportunidade aberta em vez de criar outra.
- Arquivamento de oportunidades encerradas há mais de N dias.
- Métricas: abertas, publicadas, revisadas, expiradas, taxa de expiração sem ação.

**Fora do escopo:** priorização dinâmica por carga do time; SLA de atendimento.

**Entidades:** — · **Migrations:** `add_archived_at_to_opportunities`.

**Models:** — · **Enums:** —

**Services:** `OpportunityHousekeeper`, `OpportunityLimitEnforcer`.

**Actions:** `ExpireOpportunitiesAction`, `ArchiveOpportunitiesAction`.

**Controllers / Endpoints:** —

**Events:** `OpportunityExpired`.

**Jobs:** `ExpireOpportunitiesJob`, `ArchiveOpportunitiesJob` (agendados). **Queues:** `default`.

**Policies:** —

**Regras multi-tenant:** limites configuráveis por tenant.

**Idempotência:** expirar oportunidade já expirada é no-op.

**Transações:** expiração em chunks.

**Testes unitários:** cálculo de expiração; enforcement de limite.

**Testes feature:** —

**Testes integração:** oportunidade além de `valid_until` é expirada no ciclo seguinte; limite por sujeito respeitado; nova detecção atualiza em vez de duplicar; **taxa de expiração sem ação** disponível como métrica.

**Segurança:** —

**Critérios de aceite:**
- [ ] Expiração automática funcionando.
- [ ] Limites aplicados.
- [ ] Atualização em vez de duplicação.
- [ ] Métricas de saúde da fila disponíveis.

**Definition of Done:** **Fim de Opportunity Intelligence.** Política de expiração documentada.

**Documentação:** `docs/intelligence/OPPORTUNITY_LIFECYCLE.md`.

---
---

# FASE 7 — Human Curation ⬜

**Objetivo da fase:** colocar o humano no circuito de decisão, e transformar cada decisão humana em dado.

**Por que existe:** `ARCHITECTURE.md §4.5` e a visão (`§14`). Duas razões distintas e igualmente importantes: **segurança** (nenhuma ação comercial relevante é automatizada sem supervisão na Foundation) e **aprendizado** (as decisões humanas são o dataset que, mais tarde, torna ML viável e auditável).

**Critério de saída da fase:** um curador vê a fila priorizada, aprova, rejeita ou ajusta uma oportunidade, e essa decisão fica registrada com motivo, ator e timestamp.

---

#### F7.1 — Fila de revisão ⬜

**Objetivo:** expor a fila de oportunidades que exigem decisão humana.

**Justificativa:** sem uma fila ordenada por prioridade, o curador trabalha por ordem de chegada — o oposto do que a priorização de F6.4 existe para resolver.

**Dependências:** F6.6.

**Escopo:**
- `GET /api/v1/review-queue` — oportunidades em `pending_review`, ordenadas por `priority_score`.
- Filtros por tipo, urgência, faixa de valor e sujeito.
- **Claim de item**: curador reserva a oportunidade por janela (evita dois curadores trabalhando no mesmo item).
- Liberação automática do claim por expiração.
- Contagem por tipo e urgência para dimensionamento de trabalho.

**Fora do escopo:** atribuição automática por carga; UI (F10.6); SLA.

**Entidades:** `ReviewClaim`.

**Migrations:** `create_review_claims_table` (`tenant_id`, `opportunity_id`, `user_id`, `claimed_at`, `expires_at`, `released_at`; único parcial por oportunidade ativa).

**Models:** `ReviewClaim`. · **Enums:** `ClaimStatus`.

**Services:** `ReviewQueueService`, `ClaimManager`.

**Actions:** `ClaimOpportunityAction`, `ReleaseClaimAction`.

**Controllers:** `ReviewQueueController`.

**Endpoints:** `GET /api/v1/review-queue` · `POST /api/v1/review-queue/{id}/claim` · `POST /api/v1/review-queue/{id}/release`.

**Events:** `OpportunityClaimed`, `ClaimReleased`.

**Jobs:** `ExpireStaleClaimsJob` (agendado). **Queues:** `default`.

**Policies:** `ReviewQueuePolicy` — exige papel `curator`, `analyst`, `admin` ou `owner`.

**Autorização:** acesso à fila exige papel humano — **API key de máquina não revisa oportunidade**. Decisão deliberada: curadoria é ato humano por definição (`§14` da visão).

**Regras multi-tenant:** fila do tenant ativo; claim de outro tenant → 404.

**Idempotência:** claim do mesmo usuário sobre o mesmo item renova a janela; claim de outro usuário sobre item já reservado → 409.

**Transações:** claim com lock para evitar corrida.

**Testes unitários:** expiração de claim; ordenação da fila.

**Testes feature:** fila ordenada por prioridade; claim concorrente → 409; claim expirado libera o item; API key sem usuário → 403.

**Testes integração:** **dois curadores simultâneos** — apenas um obtém o claim; item liberado volta à fila; contadores corretos.

**Segurança:** fila não expõe PII além do necessário para a decisão; acesso auditado.

**Critérios de aceite:**
- [ ] Claim concorrente resolvido corretamente.
- [ ] Fila ordenada por prioridade real.
- [ ] Máquina não acessa a fila.
- [ ] Claim expira sozinho.

**Definition of Done:** OpenAPI atualizado.

**Documentação:** `docs/curation/REVIEW_QUEUE.md`.

---

#### F7.2 — Aprovar, rejeitar e ajustar ⬜

**Objetivo:** implementar as três decisões humanas e seus efeitos.

**Justificativa:** `ARCHITECTURE.md §4.5`. É o ponto em que o humano exerce controle sobre a inteligência — e onde o sistema aprende que errou.

**Dependências:** F7.1.

**Escopo:**
- `approve` → `approved` → `published`.
- `reject` → `rejected`, com **motivo obrigatório** de lista controlada + texto livre.
- `adjust` → altera `estimated_value`, `recommended_action`, `urgency` ou `action_payload`; registra o **antes e depois**; transita para `approved`.
- Toda decisão exige claim ativo do próprio usuário.
- Toda decisão gera `AuditEntry` (`§27.1`) e `FeedbackRecord`.
- Emissão de `opportunity.reviewed` (classe B).

**Fora do escopo:** aprovação em lote (`CAPABILITY`); workflow de múltiplas alçadas.

**Entidades:** `OpportunityReview`.

**Migrations:** `create_opportunity_reviews_table` (`tenant_id`, `opportunity_id`, `user_id`, `decision`, `reason_code`, `reason_text`, `changes_before` JSON, `changes_after` JSON, `decided_at`).

**Models:** `OpportunityReview`. · **Enums:** `ReviewDecision` (`approved`, `rejected`, `adjusted`), `RejectionReasonCode` (`not_relevant`, `wrong_customer`, `bad_timing`, `value_overestimated`, `already_handled`, `data_incorrect`, `other`).

**Services:** `ReviewService`, `AdjustmentValidator`.

**Actions:** `ApproveOpportunityAction`, `RejectOpportunityAction`, `AdjustOpportunityAction`.

**Controllers:** `OpportunityReviewController`.

**Endpoints:** `POST /api/v1/opportunities/{id}/approve` · `POST /api/v1/opportunities/{id}/reject` · `POST /api/v1/opportunities/{id}/adjust`.

**Events:** `OpportunityReviewed`, `OpportunityApproved`, `OpportunityRejected`, `OpportunityAdjusted`.

**Jobs:** — · **Queues:** —

**Policies:** `OpportunityReviewPolicy` — exige `curator`+ e claim ativo.

**Autorização:** ajuste de oportunidade acima de um valor configurável exige `admin` (alçada simples, `§16`).

**Regras multi-tenant:** decisão sempre no tenant ativo do usuário.

**Idempotência:** `Idempotency-Key` obrigatória; aprovar duas vezes é no-op com 200; decidir sobre oportunidade já decidida → 409.

**Transações:** decisão + transição de estado + audit + `FeedbackRecord` **na mesma transação** — nunca uma decisão registrada sem seu efeito.

**Testes unitários:** validação de ajuste (campos permitidos, faixas); obrigatoriedade de motivo na rejeição.

**Testes feature:** aprovar publica; rejeitar exige motivo (sem motivo → 422); ajustar registra antes/depois; sem claim → 403; decisão sobre oportunidade já decidida → 409; ajuste acima da alçada sem `admin` → 403.

**Testes integração:** **decisão + audit + feedback são atômicos** — falha em qualquer etapa reverte tudo; oportunidade aprovada aparece como publicada na API de F6.5.

**Segurança:** toda decisão auditada com ator, IP e `correlation_id`; motivo livre sanitizado.

**Critérios de aceite:**
- [ ] As três decisões funcionais.
- [ ] Motivo obrigatório na rejeição.
- [ ] Antes/depois registrado no ajuste.
- [ ] Atomicidade comprovada.

**Definition of Done:** lista de motivos de rejeição documentada — ela é insumo direto da calibração de F9.2.

**Documentação:** `docs/curation/REVIEW_DECISIONS.md`.

---

#### F7.3 — Papel curator e política de auto-publicação ⬜

**Objetivo:** definir com precisão o que exige humano e o que pode ser publicado automaticamente.

**Justificativa:** `ARCHITECTURE.md §4.5` prevê publicação automática para "tipos de baixo risco". Sem uma política explícita, ou tudo vira gargalo humano, ou tudo escapa da supervisão.

**Dependências:** F7.2.

**Escopo:**
- Configuração por tipo e por tenant: `requires_review` (já criado em F6.2), agora **aplicado**.
- Regra de auto-publicação com **teto de valor** e **piso de confiança** — acima do valor ou abaixo da confiança, revisão é obrigatória mesmo em tipo auto-publicável.
- Permissões granulares do papel `curator`.
- Registro explícito de que a oportunidade foi auto-publicada (`reviewed_by: system`).

**Fora do escopo:** aprendizado automático de limiares (F9.2).

**Entidades:** — · **Migrations:** `add_auto_publish_rules_to_opportunity_type_configs`.

**Models:** — · **Enums:** `PublicationMode` (`always_review`, `auto_with_limits`, `auto`).

**Services:** `AutoPublicationEvaluator`.

**Actions:** `EvaluatePublicationPolicyAction`.

**Controllers / Endpoints:** — *(configuração via F6.2)*

**Events:** `OpportunityAutoPublished`.

**Jobs:** — · **Queues:** —

**Policies:** `CuratorPolicy`.

**Autorização:** alterar política de auto-publicação exige `owner`/`admin` e é auditado.

**Regras multi-tenant:** política por tenant; padrão conservador (`always_review`) para tenant novo.

**Idempotência:** avaliação determinística.

**Transações:** publicação automática + audit em transação única.

**Testes unitários:** teto de valor; piso de confiança; combinação de regras.

**Testes feature:** —

**Testes integração:** tipo `auto_with_limits` publica sozinho abaixo do teto; **acima do teto vai para revisão mesmo sendo auto-publicável** — teste central desta subfase; auto-publicação registra `system` como ator.

**Segurança:** padrão conservador; nenhuma ação de alto valor sem humano na Foundation.

**Critérios de aceite:**
- [ ] Teto de valor e piso de confiança aplicados.
- [ ] Tenant novo nasce em `always_review`.
- [ ] Auto-publicação auditada com ator `system`.

**Definition of Done:** política documentada com a justificativa de cada limiar padrão.

**Documentação:** `docs/curation/AUTO_PUBLICATION.md`.

---

#### F7.4 — Histórico de curadoria e FeedbackRecord ⬜

**Objetivo:** transformar as decisões humanas em dado consultável e reutilizável.

**Justificativa:** `ARCHITECTURE.md §7.2` e a visão (`§14`) — "as decisões humanas também são dados úteis para aprendizado futuro". Este é o insumo que F9.2 usa para calibrar e que, muito depois, viabiliza ML **auditável**.

**Dependências:** F7.3.

**Escopo:**
- `FeedbackRecord` consolidando decisão, motivo, ajuste e contexto do score no momento da decisão.
- **Snapshot do score no momento da decisão** — sem isso é impossível saber, depois, o que o humano viu.
- `GET /api/v1/opportunities/{id}/history` — trilha completa.
- Agregações: taxa de aprovação por tipo, motivos de rejeição mais frequentes, ajuste médio de valor.
- Retenção alinhada à auditoria (5 anos).

**Fora do escopo:** calibração automática (F9.2); relatórios visuais (F10.6).

**Entidades:** `FeedbackRecord`.

**Migrations:** `create_feedback_records_table` (`tenant_id`, `opportunity_id`, `review_id`, `decision`, `reason_code`, `score_snapshot` JSON, `reasons_snapshot` JSON, `ruleset_version`, `value_before`, `value_after`, `recorded_at`).

**Models:** `FeedbackRecord`. · **Enums:** — *(reusa `ReviewDecision`)*

**Services:** `FeedbackRecorder`, `CurationStatsService`.

**Actions:** `RecordFeedbackAction`.

**Controllers:** `OpportunityHistoryController`, `CurationStatsController`.

**Endpoints:** `GET /api/v1/opportunities/{id}/history` · `GET /api/v1/curation/stats`.

**Events:** `FeedbackRecorded`.

**Jobs:** `AggregateCurationStatsJob` (agendado). **Queues:** `default`.

**Policies:** `FeedbackPolicy` — leitura para `analyst`+.

**Autorização:** estatísticas de curadoria são dado sensível de desempenho de equipe — acesso restrito.

**Regras multi-tenant:** por tenant; nunca comparação entre tenants.

**Idempotência:** um `FeedbackRecord` por decisão; regravar não duplica.

**Transações:** gravado junto com a decisão (F7.2).

**Testes unitários:** montagem do snapshot; agregações.

**Testes feature:** histórico completo retornado; estatísticas corretas; sem papel → 403.

**Testes integração:** **snapshot preserva o score original mesmo após recálculo** — teste central; agregações batem com os registros individuais.

**Segurança:** snapshot sem PII; estatística por curador não exposta a quem não tem permissão.

**Critérios de aceite:**
- [ ] Snapshot imutável do que o humano viu.
- [ ] Histórico completo e ordenado.
- [ ] Estatísticas corretas.
- [ ] Retenção de 5 anos configurada.

**Definition of Done:** **Fim de Human Curation.** Estrutura de feedback documentada como insumo de F9.

**Documentação:** `docs/curation/FEEDBACK.md`.

---
---

# FASE 8 — Measurement & Attribution ⬜

**Objetivo da fase:** capturar o resultado real e ligá-lo à previsão que o originou.

**Por que existe:** `ARCHITECTURE.md §7.1`. A visão define o sucesso como *"a previsão estava correta?"*. Sem esta fase, a plataforma nunca sai do campo da opinião — e o ciclo da Foundation não fecha.

**Critério de saída da fase:** o cenário de aceite definido em F0.4 executa de ponta a ponta e o sistema informa o erro entre valor previsto e valor realizado.

---

#### F8.1 — Impressions e clicks ⬜

**Objetivo:** registrar exibição e interação com oportunidades e recomendações.

**Justificativa:** `ARCHITECTURE.md §7.2`. São os primeiros elos da cadeia de atribuição. Também é onde `affiliate.clicked` foi corretamente absorvido por `click.recorded` com `channel: affiliate` (`§18.5`).

**Dependências:** F7.4.

**Escopo:**
- `Impression` e `Click` com `opportunity_id` ou `recommendation_id`, `channel`, `context`, `occurred_at`.
- Eventos canônicos classe C: `impression.recorded`, `click.recorded` — registrados no registry de F2.3.
- Endpoints de ingestão em lote.
- `channel` como **valor** (`affiliate`, `store`, `crm`, `email`, `app`, …) — nunca classe no Core.
- Ligação com `Session` quando disponível.

**Fora do escopo:** pixel de rastreamento; SDK de browser; deduplicação de bot (`CAPABILITY`).

**Entidades:** `Impression`, `Click`.

**Migrations:** `create_impressions_table`, `create_clicks_table` (`tenant_id`, `application_id`, `opportunity_id` nullable, `recommendation_id` nullable, `customer_profile_id` nullable, `product_id` nullable, `channel`, `session_id` nullable, `occurred_at`, `context` JSON, `event_id` único por tenant).

**Models:** `Impression`, `Click`. · **Enums:** `MeasurementChannel`.

**Services:** `MeasurementIngestionService`.

**Actions:** `RecordImpressionAction`, `RecordClickAction`.

**Controllers:** `MeasurementController`.

**Endpoints:** `POST /api/v1/measurement/impressions` · `POST /api/v1/measurement/clicks`.

**Events:** `ImpressionRecorded`, `ClickRecorded`.

**Jobs:** `HandleMeasurementEventJob`. **Queues:** `ingestion`.

**Policies:** `MeasurementPolicy`.

**Autorização:** exige escopo `measurement:write`.

**Regras multi-tenant:** `BelongsToTenant`; `opportunity_id` validado como do mesmo tenant.

**Idempotência:** por `event_id` (camada 2); volume alto exige que o índice único seja eficiente.

**Transações:** lote em chunks.

**Testes unitários:** validação de referência (oportunidade × recomendação, ao menos uma); canal válido.

**Testes feature:** lote válido → 202; duplicata não duplica; `opportunity_id` de outro tenant → 422; sem escopo → 403.

**Testes integração:** **clique de afiliado é `click.recorded` com `channel: affiliate`** — valida a decisão da v1.1; volume de 100.000 clicks ingerido em tempo aceitável.

**Segurança:** contexto sem PII; IP hashado na borda (`§31`).

**Critérios de aceite:**
- [ ] Nenhum evento `affiliate.*` no Core.
- [ ] Ingestão idempotente em volume.
- [ ] Referência cruzada validada por tenant.

**Definition of Done:** eventos classe C documentados em `docs/events/`.

**Documentação:** `docs/measurement/EVENTS.md`.

---

#### F8.2 — Conversions e revenue ⬜

**Objetivo:** registrar o resultado econômico real.

**Justificativa:** `ARCHITECTURE.md §7.2`. É o dado que fecha o ciclo — sem conversão registrada, previsão nunca é confrontada.

**Dependências:** F8.1.

**Escopo:**
- `Conversion` ligada a `Transaction` canônica quando existir, ou autônoma quando o resultado ocorre fora da plataforma.
- `RevenueRecord` com receita bruta, líquida e **comissão genérica** (`§3.3`, nota de exceção — comissão é métrica, não regra de provider).
- Eventos `conversion.recorded` e `revenue.recorded`.
- Moeda obrigatória; valores em tipo exato.
- Janela de conversão configurável por tenant (padrão 30 dias — D-04).

**Fora do escopo:** regra de comissionamento de provider específico (é do módulo Affiliate); conciliação financeira; emissão de pagamento.

**Entidades:** `Conversion`, `RevenueRecord`.

**Migrations:** `create_conversions_table` (`tenant_id`, `application_id`, `transaction_id` nullable, `opportunity_id` nullable, `customer_profile_id`, `channel`, `value`, `currency`, `occurred_at`, `event_id`), `create_revenue_records_table` (`gross`, `net`, `commission`, `currency`).

**Models:** `Conversion`, `RevenueRecord`. · **Enums:** `ConversionType` (`purchase`, `contract`, `renewal`, `service`, `other`).

**Services:** `ConversionService`, `RevenueCalculator`.

**Actions:** `RecordConversionAction`, `RecordRevenueAction`.

**Controllers:** `MeasurementController` (estendido).

**Endpoints:** `POST /api/v1/measurement/conversions` · `POST /api/v1/measurement/revenue`.

**Events:** `ConversionRecorded`, `RevenueRecorded`.

**Jobs:** `HandleConversionJob`. **Queues:** `measurement` (ou `default` na Foundation).

**Policies:** `MeasurementPolicy`.

**Autorização:** escopo `measurement:write`.

**Regras multi-tenant:** referências validadas por tenant.

**Idempotência:** por `event_id`; **conversão duplicada distorceria receita** — teste explícito e reforçado.

**Transações:** conversão + revenue + disparo de atribuição com `afterCommit()`.

**Testes unitários:** cálculo de líquido; validação de moeda; tipo exato sem erro de arredondamento.

**Testes feature:** conversão válida → 202; duplicata → não duplica; conversão vinculada a transação inexistente → 422.

**Testes integração:** conversão vinculada a `Transaction` bate com o valor da transação; conversão autônoma aceita; **reenviar 3× produz 1 conversão e 1 receita**.

**Segurança:** valores monetários auditados; alteração de conversão registrada.

**Critérios de aceite:**
- [ ] Idempotência de receita comprovada.
- [ ] Sem erro de arredondamento.
- [ ] Comissão como métrica genérica, sem regra de provider no Core.

**Definition of Done:** modelo de receita documentado.

**Documentação:** `docs/measurement/REVENUE.md`.

---

#### F8.3 — Attribution ⬜

**Objetivo:** atribuir a conversão à oportunidade/recomendação que a originou.

**Justificativa:** `ARCHITECTURE.md §7.3`. **Decisão de projeto que evita retrabalho:** o modelo é last-touch na Foundation, mas o `AttributionRecord` guarda a **cadeia inteira de touchpoints** — trocar o modelo depois não exige migration nem reprocessamento.

**Dependências:** F8.2.

**Escopo:**
- `AttributionRecord` com `touchpoints[]` completo, modelo aplicado e crédito por touchpoint.
- Modelo **last-touch** com janela configurável (padrão: 30 d conversão, 7 d click — D-04).
- Interface `AttributionModel` para modelos futuros — o ponto de extensão já existe, a implementação não.
- Reconstrução da cadeia a partir de impressions, clicks e oportunidades no período.
- Conversão sem touchpoint → atribuição `organic`, registrada como tal (honestidade estatística).

**Fora do escopo:** first-touch, linear, time-decay, data-driven — todos `CAPABILITY`.

**Entidades:** `AttributionRecord`, `Touchpoint`.

**Migrations:** `create_attribution_records_table` (`tenant_id`, `conversion_id`, `model`, `window_days`, `touchpoints` JSON, `credited_opportunity_id` nullable, `credit_distribution` JSON, `computed_at`).

**Models:** `AttributionRecord`. · **Enums:** `AttributionModelType` (`last_touch`, `organic`).

**Services:** `AttributionEngine`, `LastTouchModel`, `TouchpointChainBuilder`.

**Actions:** `AttributeConversionAction`.

**Controllers / Endpoints:** — *(leitura em F8.5)*

**Events:** `ConversionAttributed`.

**Jobs:** `AttributeConversionJob`. **Queues:** `measurement`.

**Policies:** —

**Autorização:** —

**Regras multi-tenant:** cadeia montada **apenas** com touchpoints do mesmo tenant e do mesmo cliente.

**Idempotência:** reatribuir a mesma conversão produz o mesmo resultado; execução única por conversão.

**Transações:** atribuição + atualização da oportunidade (`measured`) em transação única.

**Testes unitários:** last-touch com cadeia conhecida; janela expirada exclui touchpoint; conversão sem touchpoint → `organic`; empate de timestamp resolvido de forma determinística.

**Testes feature:** —

**Testes integração:** **cadeia completa preservada mesmo com last-touch** — teste que garante que trocar o modelo no futuro é possível sem reprocessar; oportunidade creditada transita para `measured`; touchpoint de outro cliente não entra na cadeia.

**Segurança:** cadeia sem PII; `customer_profile_id` como referência.

**Critérios de aceite:**
- [ ] Cadeia inteira armazenada.
- [ ] Last-touch correto.
- [ ] `organic` registrado honestamente.
- [ ] Interface pronta para modelos futuros, sem implementá-los.

**Definition of Done:** modelo de atribuição documentado com a justificativa de guardar a cadeia completa.

**Documentação:** `docs/measurement/ATTRIBUTION.md`; `docs/adr/0006-attribution-strategy.md`.

---

#### F8.4 — PredictionOutcome ⬜

**Objetivo:** confrontar formalmente previsão e realidade.

**Justificativa:** `ARCHITECTURE.md §7.4` e a métrica de sucesso da visão (`§24`). **É o registro que fecha o ciclo da Foundation.**

**Dependências:** F8.3.

**Escopo:**
- `PredictionOutcome` com `prediction_id` (oportunidade ou score), `predicted_value`, `actual_value`, `error`, `error_pct`, `window`, `outcome`.
- Fechamento automático quando a janela expira sem conversão → `closed_lost`.
- Fechamento por conversão atribuída → `closed_won`.
- Snapshot do `ruleset_version` e do score no momento da previsão.
- Agregações por `score_type` e `ruleset_version`.

**Fora do escopo:** calibração (F9.2); ML.

**Entidades:** `PredictionOutcome`.

**Migrations:** `create_prediction_outcomes_table` (`tenant_id`, `prediction_type`, `prediction_id`, `score_type`, `ruleset_version`, `predicted_value`, `predicted_at`, `actual_value`, `actual_at`, `error`, `error_pct`, `outcome`, `window_days`; índice `(tenant_id, score_type, ruleset_version)`).

**Models:** `PredictionOutcome`. · **Enums:** `PredictionOutcomeStatus` (`pending`, `closed_won`, `closed_lost`, `expired`).

**Services:** `PredictionOutcomeService`, `ErrorCalculator`.

**Actions:** `RecordPredictionOutcomeAction`, `CloseExpiredPredictionsAction`.

**Controllers / Endpoints:** — *(F8.5)*

**Events:** `OpportunityOutcomeRecorded` — classe B, o último evento do catálogo.

**Jobs:** `ClosePredictionsJob` (agendado). **Queues:** `measurement`.

**Policies:** —

**Regras multi-tenant:** por tenant.

**Idempotência:** um outcome por previsão; fechar duas vezes é no-op.

**Transações:** outcome + transição da oportunidade em transação única.

**Testes unitários:** cálculo de erro absoluto e percentual; divisão por zero em previsão de valor zero; janela expirada.

**Testes feature:** —

**Testes integração:** **oportunidade prevista em R$ 1.000 convertida em R$ 800 registra erro de 20%**; oportunidade sem conversão na janela fecha como `closed_lost`; agregação por ruleset correta.

**Segurança:** —

**Critérios de aceite:**
- [ ] Erro calculado corretamente.
- [ ] Fechamento automático por expiração.
- [ ] Snapshot de ruleset preservado.
- [ ] Agregação por `score_type` × `ruleset_version` disponível.

**Definition of Done:** estrutura de outcome documentada como insumo de F9.

**Documentação:** `docs/measurement/PREDICTION_OUTCOME.md`.

---

#### F8.5 — API de Measurement e cenário de aceite da Foundation ⬜

**Objetivo:** expor as métricas de resultado e **executar o teste que declara a Foundation concluída**.

**Justificativa:** `ARCHITECTURE.md §1.6` e F0.4. Esta subfase não entrega apenas endpoints — ela entrega a **prova** de que o ciclo fecha.

**Dependências:** F8.4.

**Escopo:**
- `GET /api/v1/measurement/summary` — impressions, clicks, conversões, receita, comissão por período.
- `GET /api/v1/opportunities/{id}/outcome`.
- `GET /api/v1/measurement/prediction-accuracy` — erro médio por `score_type` e `ruleset_version`.
- **`Smoke/FoundationCycleTest`**: implementação executável do cenário de F0.4.

**Fora do escopo:** dashboards (F10.6); exportação (F10.6).

**Entidades / Migrations / Models / Enums:** —

**Services:** `MeasurementReadService`.

**Actions:** `GetMeasurementSummaryAction`.

**Controllers:** `MeasurementReportController`. **Endpoints:** os três acima.

**Events / Jobs / Queues:** —

**Policies:** `MeasurementReadPolicy`.

**Autorização:** escopo `intelligence:read` ou papel `analyst`+.

**Regras multi-tenant:** relatórios do próprio tenant; nenhuma comparação entre tenants.

**Idempotência:** leitura idempotente.

**Transações:** —

**Testes unitários:** agregações do sumário.

**Testes feature:** sumário por período; outcome de oportunidade; acurácia por ruleset; outro tenant → 404.

**Testes integração — `Smoke/FoundationCycleTest`:**
1. Criar tenant, Application da Feira Esquerda Livre (`type: marketplace`) e API key com escopo `events:write`.
2. **Enviar eventos no dialeto da Feira** (`product_view`, `search`, `favorite`, `add_to_cart`, `checkout_started`, `purchase`) para o **Vertical Pilot Adapter** (F2.11).
3. Verificar que o adapter traduziu para os eventos canônicos corretos e que **nenhum termo do marketplace atravessou para o Core**.
4. Aguardar processamento e cálculo de features e scores.
5. Verificar score com `reasons` não vazio e `confidence` coerente com o volume.
6. Verificar detecção de `CustomerOpportunity` com prioridade, valor estimado e explicação.
7. Curador aprova a oportunidade.
8. Registrar impression, click e conversão.
9. Verificar atribuição last-touch com cadeia completa de touchpoints.
10. Verificar `PredictionOutcome` com erro calculado.
11. Verificar que **todo o fluxo é rastreável por um único `correlation_id`**, do evento da Feira até o outcome.

**Segurança:** relatórios sem PII.

**Critérios de aceite:**
- [ ] `Smoke/FoundationCycleTest` verde, partindo de eventos **no dialeto da Feira**.
- [ ] Nenhum vocabulário de marketplace no Core ao final do ciclo.
- [ ] Sumário e acurácia corretos.
- [ ] p95 ≤ 200 ms nas leituras.
- [ ] Rastreabilidade ponta a ponta comprovada.

**Definition of Done:** 🏁 **MARCO — FOUNDATION CONCLUÍDA.** O ciclo `dado real da Feira → adapter → canônico → inteligência → oportunidade → ação humana → resultado → feedback` fecha de forma verificável e automatizada — **com o Anti-Corruption Layer comprovadamente intacto**.

**Documentação:** `docs/measurement/API.md`; `docs/FOUNDATION_ACCEPTANCE.md` atualizado com o resultado real.

---
---

# FASE 9 — Analytics & Feedback ⬜

**Objetivo da fase:** usar o histórico de previsões e decisões para calibrar as regras.

**Por que existe:** `ARCHITECTURE.md §7.4` e a visão (`§13`, `§15`). É o que transforma a plataforma de "gerador de palpites" em sistema que melhora — e é o pré-requisito honesto para qualquer ML futuro.

**Critério de saída da fase:** é possível dizer, com dado, quais regras acertam e quais erram, e ajustar pesos com base nisso — **sem ML**.

---

#### F9.1 — Prediction vs Reality ⬜

**Objetivo:** consolidar a análise de acurácia por regra, tipo e período.

**Justificativa:** `ARCHITECTURE.md §7.4`. Sem essa consolidação, os `PredictionOutcome` individuais de F8.4 são dados soltos sem conclusão.

**Dependências:** F8.5.

**Escopo:**
- Agregação por `score_type`, `ruleset_version`, faixa de score e período.
- Métricas: erro médio, **viés** (superestima ou subestima sistematicamente), taxa de acerto por faixa, cobertura.
- Curva de calibração: score previsto × taxa real observada.
- Comparação entre versões de ruleset.

**Fora do escopo:** ajuste automático (F9.2); ML.

**Entidades:** `AccuracyReport`.

**Migrations:** `create_accuracy_reports_table` (`tenant_id`, `score_type`, `ruleset_version`, `period`, `score_band`, `sample_size`, `mean_error`, `bias`, `hit_rate`, `computed_at`).

**Models:** `AccuracyReport`. · **Enums:** `ScoreBand`.

**Services:** `AccuracyAnalyzer`, `CalibrationCurveBuilder`.

**Actions:** `BuildAccuracyReportAction`.

**Controllers:** `AccuracyController`. **Endpoints:** `GET /api/v1/analytics/accuracy` · `GET /api/v1/analytics/calibration`.

**Events:** `AccuracyReportBuilt`.

**Jobs:** `BuildAccuracyReportsJob` (agendado semanal). **Queues:** `default`.

**Policies:** `AnalyticsPolicy` — `analyst`+.

**Autorização:** escopo `intelligence:read`.

**Regras multi-tenant:** por tenant; **amostra mínima obrigatória** antes de publicar conclusão (evita conclusão sobre 3 casos).

**Idempotência:** relatório determinístico sobre o período.

**Transações:** por tenant e período.

**Testes unitários:** erro médio; viés; taxa de acerto por faixa; amostra insuficiente → relatório marcado como não conclusivo.

**Testes feature:** relatório retornado; sem papel → 403.

**Testes integração:** dataset sintético com viés conhecido é detectado com o sinal correto; duas versões de ruleset comparáveis lado a lado.

**Segurança:** relatórios agregados sem PII.

**Critérios de aceite:**
- [ ] Viés detectado corretamente.
- [ ] Amostra mínima respeitada.
- [ ] Comparação entre rulesets disponível.
- [ ] Curva de calibração construída.

**Definition of Done:** interpretação das métricas documentada em linguagem de negócio.

**Documentação:** `docs/analytics/ACCURACY.md`.

---

#### F9.2 — Calibração de rulesets ⬜

**Objetivo:** ajustar pesos com base em evidência, de forma controlada e reversível.

**Justificativa:** `ARCHITECTURE.md §4.6` — regras vivem em rulesets versionados; mudar peso é mudança de configuração com nova versão. Aqui essa mudança passa a ser **informada por dado**, não por intuição.

**Dependências:** F9.1.

**Escopo:**
- Sugestão de ajuste de peso a partir do viés medido (**sugestão, nunca aplicação automática**).
- Simulação: aplicar ruleset candidato ao histórico e comparar o resultado com o vigente — *backtesting*.
- Promoção de ruleset candidato a vigente, com aprovação humana e auditoria.
- Rollback de ruleset.
- Incorporação do feedback humano de F7.4: motivos de rejeição frequentes viram sinal de que uma regra está errada.

**Fora do escopo:** otimização automática, gradient descent, qualquer ML (`ARCHITECTURE.md §1.4`, princípio 7 — ML só depois de dataset confiável, e a decisão de quando é do arquiteto).

**Entidades:** `RulesetCandidate`, `SimulationRun`.

**Migrations:** `create_ruleset_candidates_table`, `create_simulation_runs_table`.

**Models:** `RulesetCandidate`, `SimulationRun`. · **Enums:** `CandidateStatus` (`draft`, `simulated`, `promoted`, `discarded`).

**Services:** `CalibrationSuggester`, `RulesetSimulator`, `RulesetPromoter`.

**Actions:** `SuggestCalibrationAction`, `SimulateRulesetAction`, `PromoteRulesetAction`, `RollbackRulesetAction`.

**Controllers:** `CalibrationController`.

**Endpoints:** `GET /api/v1/calibration/suggestions` · `POST /api/v1/calibration/simulate` · `POST /api/v1/calibration/promote` · `POST /api/v1/calibration/rollback`.

**Events:** `RulesetPromoted`, `RulesetRolledBack`.

**Jobs:** `RunSimulationJob`. **Queues:** `default`.

**Policies:** `CalibrationPolicy` — promoção exige `admin`/`owner`.

**Autorização:** promoção e rollback são ações privilegiadas e auditadas (`§27.1`).

**Regras multi-tenant:** ruleset por tenant; promoção não afeta outros tenants.

**Idempotência:** simulação com os mesmos parâmetros reaproveita o resultado; promoção do mesmo candidato duas vezes é no-op.

**Transações:** promoção + audit + nova `RulesetVersion` em transação única.

**Testes unitários:** sugestão a partir de viés conhecido; validação de candidato (pesos somam corretamente, faixas válidas).

**Testes feature:** sugestão retornada; promoção sem papel → 403; rollback restaura a versão anterior.

**Testes integração:** **simulação sobre histórico produz resultado comparável ao vigente**; promoção não altera resultados já persistidos (histórico preservado); rollback restaura o comportamento anterior integralmente.

**Segurança:** nenhuma promoção automática; toda mudança auditada com ator e justificativa.

**Critérios de aceite:**
- [ ] Sugestão baseada em evidência, não em intuição.
- [ ] Backtesting funcional.
- [ ] Promoção exige humano.
- [ ] Rollback comprovado.
- [ ] Nenhuma biblioteca de ML.

**Definition of Done:** processo de calibração documentado como runbook.

**Documentação:** `docs/analytics/CALIBRATION.md`; `docs/runbooks/promote-ruleset.md`.

---

#### F9.3 — Relatórios de performance da plataforma ⬜

**Objetivo:** consolidar as métricas que respondem à métrica de sucesso da visão.

**Justificativa:** visão `§24` — a cadeia "detectou? foi utilizada? gerou ação? produziu resultado? pôde ser atribuído? a previsão estava correta?" precisa ser respondível com números.

**Dependências:** F9.2.

**Escopo:**
- Funil de oportunidade: detectadas → publicadas → revisadas → aprovadas → acionadas → convertidas.
- Taxa de conversão por tipo, faixa de score e canal.
- Receita atribuída por período e por tipo.
- Tempo médio entre detecção e ação.
- Taxa de expiração sem ação — indicador de excesso de ruído.

**Fora do escopo:** visualização (F10.6); exportação agendada.

**Entidades:** `PlatformMetricSnapshot`.

**Migrations:** `create_platform_metric_snapshots_table`.

**Models:** `PlatformMetricSnapshot`. · **Enums:** `MetricPeriod`.

**Services:** `PlatformMetricsService`.

**Actions:** `BuildPlatformMetricsAction`.

**Controllers:** `PlatformMetricsController`. **Endpoints:** `GET /api/v1/analytics/funnel` · `GET /api/v1/analytics/performance`.

**Events:** — · **Jobs:** `BuildPlatformMetricsJob` (agendado diário). **Queues:** `default`.

**Policies:** `AnalyticsPolicy`.

**Autorização:** `analyst`+.

**Regras multi-tenant:** por tenant.

**Idempotência:** snapshot por período; reexecução substitui, não duplica.

**Transações:** por tenant e período.

**Testes unitários:** cada métrica com dataset fixo.

**Testes feature:** relatórios retornados; outro tenant → 404.

**Testes integração:** funil consistente com os registros individuais; soma das etapas coerente.

**Segurança:** agregados sem PII.

**Critérios de aceite:**
- [ ] Funil completo da visão `§24` respondido com números.
- [ ] Taxa de expiração sem ação disponível.
- [ ] Consistência com os dados de origem.

**Definition of Done:** métricas documentadas com fórmula.

**Documentação:** `docs/analytics/PLATFORM_METRICS.md`.

---

#### F9.4 — Fechamento do loop de feedback ⬜

**Objetivo:** conectar formalmente resultado e decisão humana de volta às regras.

**Justificativa:** `ARCHITECTURE.md §7.4` — é o que transforma o pipeline linear em ciclo. Também é a subfase que produz o **dataset confiável** que `ARCHITECTURE.md §38` (decisão 6) exige antes de qualquer consideração sobre ML.

**Dependências:** F9.3.

**Escopo:**
- Consolidação de `PredictionOutcome` + `FeedbackRecord` em um dataset unificado de aprendizado.
- Detecção de regras sistematicamente erradas (alta rejeição humana **ou** alto erro de previsão).
- Alerta quando uma regra degrada além de limiar.
- Exportação do dataset em formato reutilizável (base para modelagem futura).
- **Relatório formal de prontidão para ML**: volume, qualidade, balanceamento e cobertura temporal do dataset.

**Fora do escopo:** treinar qualquer modelo; feature engineering para ML; inferência.

**Entidades:** `LearningDataset`, `RuleHealthAlert`.

**Migrations:** `create_learning_datasets_table`, `create_rule_health_alerts_table`.

**Models:** `LearningDataset`, `RuleHealthAlert`. · **Enums:** `RuleHealthStatus` (`healthy`, `degrading`, `unreliable`).

**Services:** `LearningDatasetBuilder`, `RuleHealthMonitor`, `MlReadinessAssessor`.

**Actions:** `BuildLearningDatasetAction`, `AssessRuleHealthAction`.

**Controllers:** `LearningController`. **Endpoints:** `GET /api/v1/analytics/rule-health` · `POST /api/v1/analytics/dataset/export`.

**Events:** `RuleHealthDegraded`.

**Jobs:** `BuildLearningDatasetJob`, `AssessRuleHealthJob` (agendados). **Queues:** `default`.

**Policies:** `LearningPolicy` — exportação exige `admin`.

**Autorização:** exportação de dataset é ação privilegiada e auditada — o dataset contém histórico comportamental agregado.

**Regras multi-tenant:** dataset por tenant; **nunca** consolidado entre tenants, nem para "melhorar o modelo global".

**Idempotência:** construção determinística por período.

**Transações:** por tenant.

**Testes unitários:** detecção de regra degradada; avaliação de prontidão com dataset pequeno → "não pronto".

**Testes feature:** health de regras retornado; exportação sem papel → 403.

**Testes integração:** regra com alta rejeição humana é sinalizada; dataset exportado é reimportável e consistente; **avaliação de prontidão para ML retorna "não pronto" quando o volume é insuficiente** — impede a decisão prematura que `ARCHITECTURE.md §38` proíbe.

**Segurança:** dataset sem PII, apenas agregados e identificadores internos; exportação auditada; sem consolidação cross-tenant.

**Critérios de aceite:**
- [ ] Loop fechado: resultado e decisão humana influenciam a avaliação das regras.
- [ ] Regras degradadas sinalizadas automaticamente.
- [ ] Relatório de prontidão para ML disponível — **e nenhum ML implementado**.
- [ ] Dataset isolado por tenant.

**Definition of Done:** **Fim do ciclo de aprendizado determinístico.** Critérios objetivos para considerar ML documentados — a decisão em si permanece com o arquiteto.

**Documentação:** `docs/analytics/FEEDBACK_LOOP.md`; `docs/analytics/ML_READINESS.md`.

---
---

# FASE 10 — Production Hardening ⬜

**Objetivo da fase:** tornar a plataforma implantável, segura, conforme à LGPD e operável por quem não a escreveu.

**Por que existe:** `ARCHITECTURE.md §37.4` e `§31`. O que roda no Windows do desenvolvedor não é o que roda na VPS — e o que funciona sem dados pessoais reais não é o que funciona com eles.

**Critério de saída da fase:** deploy em VPS Linux com rollback por tag, LGPD operacional, e um runbook que permite a outra pessoa operar o sistema.

---

#### F10.1 — Docker Compose de produção e deploy ⬜

**Objetivo:** entregar o ambiente de produção e o processo de implantação.

**Justificativa:** `ARCHITECTURE.md §37.4` e `§37.6` — "o mesmo artefato testado é o artefato implantado; rollback é trocar tag, não refazer deploy".

**Dependências:** F9.4.

**Escopo:**
- `docker-compose.prod.yml`: código **copiado na imagem** (imutável), sem bind mount.
- Opcache ligado com `validate_timestamps=0`; `APP_DEBUG=false`; sem Xdebug.
- **Somente 80/443 expostos**; MySQL e Redis apenas na network interna.
- `restart: always`; limites de CPU e memória por serviço.
- Workers escalados por `--scale` conforme profundidade de fila.
- Migrations como passo **explícito, one-shot e reversível** do deploy: container efêmero da mesma imagem, com o usuário de banco que possui DDL, **antes** de as novas réplicas entrarem em serviço — nunca no entrypoint de `app`/`queue`/`scheduler`, que podem ter réplicas (`§37.3`, `§37.5` regra 11).
- **Ordem de deploy declarada:** publicar imagem nova → migration one-shot → subir réplicas novas → verificar `/health/ready` → retirar réplicas antigas.
- Secrets por variável de ambiente do host / secret manager — nunca no repositório.
- TLS com certificado gerenciado.
- Imagem versionada `jmf/app:1.x.y`; **rollback por tag**.
- Logs JSON em stdout coletados pelo host, com **limite de tamanho e rotação declarados no driver de log** de cada serviço (`§37.5`, regra 12).
- **Backup executado contra o serviço `mysql`** (`mysqldump` consistente), nunca por cópia a quente dos arquivos do volume `jmf_mysql` — detalhamento em F10.7.

**Fora do escopo:** Kubernetes, service mesh, autoscaling, multi-host.

**Entidades … Policies:** — *(infraestrutura)*

**Autorização:** acesso ao host restrito; deploy auditado.

**Regras multi-tenant:** — · **Idempotência:** deploy repetido da mesma tag é no-op.

**Transações:** migrations com rollback testado antes do deploy.

**Testes unitários:** —

**Testes feature:** —

**Testes integração:** subida completa do compose de produção em ambiente de teste; health checks verdes; **rollback para a tag anterior restaura o comportamento**; migration `down()` testada; verificação de que só 80/443 respondem externamente.

**Segurança:** scan de vulnerabilidade da imagem no CI; container não-root; nenhum segredo na imagem — verificado por scan; superfície de rede mínima.

**Critérios de aceite:**
- [ ] Deploy em VPS Linux reproduzível a partir do zero.
- [ ] Rollback por tag demonstrado.
- [ ] Apenas 80/443 expostos — verificado por varredura.
- [ ] Nenhum segredo na imagem.
- [ ] Mesma imagem de dev, produção e CI.
- [ ] Migration aplicada **uma única vez** por deploy, mesmo com `--scale queue=3` — comprovado por teste de deploy com réplicas.
- [ ] Log de container com rotação ativa — disco estável após carga sustentada.

**Definition of Done:** runbook de deploy e de rollback escritos e **executados ao menos uma vez** por alguém que não os escreveu.

**Documentação:** `docs/runbooks/deploy.md`; `docs/runbooks/rollback.md`.

---

#### F10.2 — Performance, índices e carga ⬜

**Objetivo:** garantir que a plataforma sustente volume realista.

**Justificativa:** risco nº 5 de `ARCHITECTURE.md` — MySQL como banco analítico dói em escala. É preciso saber **onde** dói antes que doa em produção.

**Dependências:** F10.1.

**Escopo:**
- Revisão de todos os índices contra as queries reais (`EXPLAIN` em cada consulta crítica).
- Teste de carga: ingestão sustentada, leitura de inteligência concorrente, detecção em massa.
- Identificação e correção de N+1.
- Particionamento de tabelas de alto volume (`event_records`, `impressions`, `clicks`, `audit_entries`).
- Otimização de agregações noturnas.
- Definição de limites operacionais por tenant com base em medição, não em palpite.

**Fora do escopo:** sharding; réplica de leitura; migração para outro banco.

**Entidades:** — · **Migrations:** índices e particionamento.

**Services:** `QueryPerformanceMonitor`.

**Actions / Controllers / Endpoints / Events:** —

**Jobs:** `CollectSlowQueriesJob`. **Queues:** `maintenance`.

**Policies:** —

**Regras multi-tenant:** índices **sempre** com `tenant_id` como primeira coluna do índice composto.

**Idempotência / Transações:** —

**Testes unitários:** —

**Testes feature:** —

**Testes integração / carga:** 1M de eventos ingeridos com p95 dentro da meta; 100 leituras concorrentes de inteligência com p95 ≤ 200 ms; detecção sobre 100.000 clientes em janela aceitável; nenhuma query crítica sem índice.

**Segurança:** log de slow query sem PII.

**Critérios de aceite:**
- [ ] Metas de latência de F0.4 atingidas sob carga.
- [ ] Nenhum N+1 nas rotas críticas.
- [ ] Todo índice composto começa por `tenant_id`.
- [ ] Limites por tenant definidos por medição.

**Definition of Done:** relatório de carga documentado com os gargalos conhecidos e o ponto de reavaliação de banco.

**Documentação:** `docs/PERFORMANCE.md`.

---

#### F10.3 — Endurecimento de segurança ⬜

**Objetivo:** revisar e testar a superfície de segurança inteira.

**Justificativa:** `ARCHITECTURE.md §30`. Segurança foi construída ao longo de todas as fases; aqui ela é **verificada adversarialmente**, não presumida.

**Dependências:** F10.2.

**Escopo:**
- Revisão dos controles de `§30.2`, item a item.
- Teste de penetração interno focado em: isolamento multi-tenant, escalada de privilégio, IDOR, SSRF em conectores, injeção.
- Security headers e HSTS.
- Revisão de dependências e correção de vulnerabilidades.
- Rotação de chaves de cifra com plano de re-cifragem.
- Revisão de rate limit sob abuso real.
- Verificação de que nenhuma resposta de erro vaza estrutura interna.

**Fora do escopo:** auditoria externa certificada; bug bounty.

**Entidades … Policies:** — *(revisão transversal)*

**Autorização:** revisão de todas as policies contra a matriz de `docs/AUTHORIZATION.md`.

**Regras multi-tenant:** **bateria adversarial de isolamento** — tentativa deliberada de acessar dado de outro tenant por todos os caminhos conhecidos (ID direto, filtro, ordenação, paginação, mensagem de erro, timing).

**Idempotência / Transações:** —

**Testes unitários:** —

**Testes feature:** —

**Testes integração / segurança:** suíte adversarial de isolamento; tentativa de IDOR em todos os endpoints com ID; SSRF bloqueado por allowlist; payload malicioso rejeitado; nenhuma PII em nenhum log sob nenhum fluxo.

**Segurança:** este é o escopo integral da subfase.

**Critérios de aceite:**
- [ ] Nenhum vazamento entre tenants em nenhum caminho testado.
- [ ] Nenhuma vulnerabilidade crítica ou alta pendente.
- [ ] Headers de segurança aplicados.
- [ ] Plano de rotação de chave testado.

**Definition of Done:** relatório de segurança com achados, correções e riscos aceitos conscientemente.

**Documentação:** `docs/SECURITY_REVIEW.md`; `docs/runbooks/incident-response.md`.

---

#### F10.4 — LGPD operacional ⬜

**Objetivo:** tornar executáveis os direitos do titular e as políticas de dados.

**Justificativa:** `ARCHITECTURE.md §31`. Os mecanismos foram desenhados desde a fundação; aqui eles ganham operação, prazo e prova. **O tenant é controlador; o JMF é operador** — a distinção precisa estar refletida em produto, não só em contrato.

**Dependências:** F10.3.

**Escopo:**
- Registro de **consentimento** por titular e finalidade, com versão do texto e origem.
- Propagação da revogação → bloqueio de processamento.
- **Exportação de dados do titular** (JSON + CSV) com relatório de origem.
- **Anonimização irreversível**: PII → `anon:<hash>`, purga de PII em `event_records`, **preservação dos agregados estatísticos**.
- SLA de 15 dias; protocolo rastreável; webhook `customer.anonymized` ao concluir.
- Retenção por categoria (já iniciada em F2.10), agora completa: audit 5 anos, logs 90 dias, agregados 5 anos.
- Catálogo de dados com finalidade declarada por categoria.
- Runbook de incidente com comunicação ao controlador em até 24 h.

**Fora do escopo:** DPO como serviço; contrato jurídico.

**Entidades:** `Consent`, `DataSubjectRequest`, `RetentionPolicy`.

**Migrations:** `create_consents_table`, `create_data_subject_requests_table`, `create_retention_policies_table`.

**Models:** `Consent`, `DataSubjectRequest`, `RetentionPolicy`.

**Enums:** `ConsentPurpose`, `ConsentStatus`, `DsrType` (`access`, `correction`, `deletion`, `portability`), `DsrStatus`.

**Services:** `ConsentService`, `AnonymizationService`, `DataExportService`, `RetentionEnforcer`.

**Actions:** `RecordConsentAction`, `RevokeConsentAction`, `RequestDataExportAction`, `AnonymizeCustomerAction`, `ApplyRetentionAction`.

**Controllers:** `PrivacyController`.

**Endpoints:** `POST /api/v1/customers/{id}/consent` · `DELETE /api/v1/customers/{id}/consent` · `POST /api/v1/customers/{id}/export` · `DELETE /api/v1/customers/{id}/personal-data` · `GET /api/v1/privacy/requests/{protocol}`.

**Events:** `ConsentRecorded`, `ConsentRevoked`, `CustomerAnonymized`, `RetentionApplied`.

**Jobs:** `AnonymizeCustomerJob`, `ExportSubjectDataJob`, `ApplyRetentionPolicyJob` (agendado). **Queues:** `maintenance`.

**Policies:** `PrivacyPolicy` — exige `admin`/`owner`.

**Autorização:** toda operação sobre dado pessoal é privilegiada e **auditada** (`§27.1`).

**Regras multi-tenant:** o tenant é controlador dos **seus** titulares; nunca acessa titular de outro tenant, mesmo com o mesmo e-mail.

**Idempotência:** anonimizar cliente já anonimizado é no-op; exportação repetida gera novo protocolo sem duplicar dado.

**Transações:** anonimização em chunks retomáveis; falha parcial não deixa estado inconsistente — o protocolo registra o progresso.

**Testes unitários:** hash de anonimização irreversível; validação de finalidade; cálculo de retenção.

**Testes feature:** exportação retorna dados do titular; anonimização retorna 202 com protocolo; consulta de protocolo funcional; operação sem papel → 403.

**Testes integração — os mais importantes da subfase:**
- Após anonimização, **nenhuma PII do titular existe em nenhuma tabela** — varredura completa.
- **Agregados estatísticos sobrevivem** e continuam corretos (decisão explícita de `§31.2`).
- Auditoria da anonimização é preservada.
- Revogação de consentimento bloqueia processamento subsequente.
- Retenção remove brutos antigos preservando agregados.

**Segurança:** exportação entregue de forma segura, com expiração; anonimização irreversível de fato; nenhum caminho de recuperação de PII anonimizada.

**Critérios de aceite:**
- [ ] Varredura pós-anonimização sem nenhuma PII.
- [ ] Agregados preservados e corretos.
- [ ] SLA de 15 dias mensurável.
- [ ] Consentimento e revogação operacionais.
- [ ] Retenção automática por categoria funcionando.

**Definition of Done:** catálogo de dados pessoais completo; runbook de atendimento a titular escrito; papéis controlador/operador documentados.

**Documentação:** `docs/LGPD.md`; `docs/DATA_CATALOG.md`; `docs/runbooks/data-subject-request.md`.

---

#### F10.5 — Observabilidade completa ⬜

**Objetivo:** completar métricas, alertas e capacidade de diagnóstico.

**Justificativa:** `ARCHITECTURE.md §28.2`. F1.9 entregou o mínimo; aqui entra o conjunto completo, com alerta **antes** que o usuário perceba.

**Dependências:** F10.4.

**Escopo:**
- Todas as métricas de `§28.2`: ingestão, filas, inteligência, oportunidades, measurement, plataforma.
- Alertas com limiar: profundidade de fila, idade do job mais antigo, taxa de erro, atraso de ingestão, cobertura de score, dead letters.
- Painel operacional consumindo `/health/deep`.
- Correlação ponta a ponta validada em produção.
- Métricas de uso por tenant (**D-06**): **ACP — Active Customer Profiles** como métrica principal (perfis canônicos únicos com atividade elegível no período, tenant-scoped, contados uma vez por período) e **volume de eventos processados** como métrica secundária de *fair use*. É **aqui** que o critério de "atividade elegível" é detalhado. Base para cobrança e quota **futuras** — esta subfase mede, **não** cobra.

**Fora do escopo:** APM comercial; tracing distribuído completo (`CAPABILITY`).

**Entidades:** `MetricSnapshot`. · **Migrations:** `create_metric_snapshots_table`.

**Models:** `MetricSnapshot`. · **Enums:** `MetricType`, `AlertSeverity`.

**Services:** `MetricsCollector`, `AlertEvaluator`.

**Actions:** `CollectMetricsAction`, `EvaluateAlertsAction`.

**Controllers:** `MetricsController`. **Endpoints:** `GET /api/v1/ops/metrics` (operação interna), `GET /health/deep` (estendido).

**Events:** `AlertRaised`.

**Jobs:** `CollectMetricsJob`, `EvaluateAlertsJob` (agendados). **Queues:** `maintenance`.

**Policies:** `OpsPolicy` — operação interna apenas.

**Autorização:** métricas de plataforma não são expostas a tenants; métricas de uso do próprio tenant, sim.

**Regras multi-tenant:** métrica por tenant nunca revela dado de outro; agregados globais restritos à operação.

**Idempotência:** coleta por janela; reexecução substitui.

**Transações:** —

**Testes unitários:** avaliação de limiar; severidade.

**Testes feature:** métricas retornadas; tenant não acessa métrica global → 403.

**Testes integração:** fila artificialmente represada dispara alerta; ingestão atrasada dispara alerta; alerta cessa ao normalizar.

**Segurança:** métricas sem PII; endpoint de operação protegido.

**Critérios de aceite:**
- [ ] Todas as métricas de `§28.2` disponíveis.
- [ ] Alertas disparam antes da degradação perceptível.
- [ ] Rastreabilidade validada em produção.
- [ ] Uso por tenant mensurável.

**Definition of Done:** runbook de plantão com o significado e a ação de cada alerta.

**Documentação:** `docs/OBSERVABILITY.md`; `docs/runbooks/on-call.md`.

---

#### F10.6 — Documentação, OpenAPI final e SDK ⬜

**Objetivo:** entregar a superfície pública da plataforma em condição de ser consumida por terceiros.

**Justificativa:** `ARCHITECTURE.md §32.1` — o SDK deriva do contrato, nunca o contrário, e **nunca tem capacidade que a API não tenha**.

**Dependências:** F10.5.

**Escopo:**
- OpenAPI final validado, com todos os endpoints e exemplos.
- **Teste de contrato** garantindo que implementação e especificação não divergem.
- Guia de integração: primeiro evento, primeiro score, primeira oportunidade.
- SDK PHP gerado a partir do contrato (a linguagem adicional é decisão de produto).
- Guia de migração e política de versionamento (`§33`).
- Documentação de erros com causa provável e correção.
- Portal de documentação estático servido pela própria plataforma.

**Fora do escopo:** SDKs em múltiplas linguagens; sandbox público; painel web completo — **este último permanece decisão em aberto (D-05)**.

**Entidades … Jobs / Queues:** —

**Controllers:** `DocsController`. **Endpoints:** `GET /docs`, `GET /api/v1/openapi.json`.

**Policies:** —

**Autorização:** documentação pública; exemplos **sem** credenciais reais.

**Regras multi-tenant:** — · **Idempotência:** — · **Transações:** —

**Testes unitários:** —

**Testes feature:** `/docs` acessível; OpenAPI servido corretamente.

**Testes integração:** **teste de contrato — toda rota implementada está no OpenAPI e vice-versa**; exemplos do guia executam com sucesso contra a API real.

**Segurança:** nenhum exemplo com credencial real; documentação não expõe estrutura interna.

**Critérios de aceite:**
- [ ] Contrato e implementação sem divergência.
- [ ] Guia de integração executável de ponta a ponta.
- [ ] SDK sem capacidade além da API.
- [ ] Política de versionamento publicada.

**Definition of Done:** um integrador externo consegue enviar o primeiro evento e ler a primeira oportunidade usando **apenas** a documentação.

**Documentação:** `docs/openapi/v1.yaml`; `docs/INTEGRATION_GUIDE.md`; `docs/API_VERSIONING.md`.

---

#### F10.7 — Backup, DR e runbooks operacionais ⬜

**Objetivo:** garantir que a plataforma sobreviva a falha de infraestrutura e possa ser operada por quem não a construiu.

**Justificativa:** decisão aberta nº 10 de `ARCHITECTURE.md` (RPO/RTO não definidos) e `§30.2` (backup cifrado e **testado**). Backup não testado não é backup.

**Dependências:** F10.6.

**Escopo:**
- Definição de **RPO e RTO** (fecha a decisão aberta).
- Backup automatizado de MySQL, cifrado, com retenção definida.
- Backup de Redis quando houver estado não reconstruível.
- **Teste de restauração completa** em ambiente limpo — periódico, não uma única vez.
- Plano de recuperação de desastre com passos executáveis.
- Runbooks consolidados: deploy, rollback, dead letter, reprocessamento, incidente de segurança, atendimento a titular, plantão, restauração.
- Checklist de operação diária e semanal.

**Fora do escopo:** alta disponibilidade multi-região; failover automático.

**Entidades:** `BackupRecord`. · **Migrations:** `create_backup_records_table`.

**Models:** `BackupRecord`. · **Enums:** `BackupStatus`, `BackupType`.

**Services:** `BackupService`, `RestoreVerifier`.

**Actions:** `RunBackupAction`, `VerifyRestoreAction`.

**Controllers / Endpoints:** — *(operação por console e agendamento)*

**Events:** `BackupCompleted`, `BackupFailed`, `RestoreVerified`.

**Jobs:** `RunBackupJob`, `VerifyRestoreJob` (agendados). **Queues:** `maintenance`.

**Policies:** —

**Autorização:** operações de backup restritas à operação interna e auditadas.

**Regras multi-tenant:** backup abrange todos os tenants; restauração seletiva por tenant é `CAPABILITY` — registrada como dívida técnica se não implementada.

**Idempotência:** backup por janela; reexecução não corrompe o anterior.

**Transações:** —

**Testes unitários:** —

**Testes feature:** —

**Testes integração:** **restauração completa em ambiente limpo com verificação de integridade** — o teste central; falha de backup dispara alerta; RPO medido é compatível com o definido.

**Segurança:** backup cifrado em repouso e em trânsito; acesso restrito e auditado; teste de restauração **não** usa dado real de produção sem anonimização.

**Critérios de aceite:**
- [ ] RPO e RTO definidos e medidos.
- [ ] Restauração completa executada com sucesso.
- [ ] Backup cifrado e verificado.
- [ ] Todos os runbooks escritos e validados por alguém que não os escreveu.

**Definition of Done:** 🏁 **MARCO — PLATAFORMA PRONTA PARA PRODUÇÃO.** Operável por terceiro usando exclusivamente a documentação.

**Documentação:** `docs/runbooks/` (consolidado); `docs/DISASTER_RECOVERY.md`.

---
---
---

# Caminho crítico

O caminho crítico é a sequência mais longa de subfases **estritamente sequenciais** até o marco de Foundation concluída. Ele tem **45 subfases** (44 na v1.0, +1 pelo Vertical Pilot Adapter).

```mermaid
flowchart LR
    subgraph CP["CAMINHO CRÍTICO ATÉ A FOUNDATION — 45 subfases"]
        direction LR
        A["F0.1→F0.5<br/>Definition<br/>5"] --> B["F1.1→F1.11<br/>Foundation<br/>11"]
        B --> C["F2.1→F2.10<br/>Ingestão<br/>10"]
        C --> ADP["F2.11<br/>Pilot Adapter<br/>1"]
        ADP --> D["F3.1→F3.7<br/>Customer<br/>7"]
        D --> E["F6.1→F6.6<br/>Opportunity<br/>6"]
        E --> F["F7.1→F7.4<br/>Curation<br/>4"]
        F --> G["F8.1→F8.5<br/>Measurement<br/>5"]
        G --> MVP{{"🏁 F8.5<br/>CICLO FECHADO"}}
    end
    MVP -.-> H["F4 + F5<br/>paralelizáveis<br/>12"]
    H --> I["F9.1→F9.4<br/>Feedback<br/>4"]
    I --> J["F10.1→F10.7<br/>Hardening<br/>7"]
    style ADP fill:#4a3410,color:#fff
    style MVP fill:#0b3d2e,color:#fff
```

### Os quatro gargalos reais

| # | Subfase | Por que é gargalo | Consequência de atrasar |
|---|---|---|---|
| 1 | **F1.2** — Estrutura modular e testes de arquitetura | Nada pode ser construído corretamente antes das barreiras existirem | Cada dia sem os testes é um dia em que o Core pode ser contaminado sem ninguém perceber. **Reverter contaminação custa 10× mais que preveni-la.** |
| 2 | **F2.7** — Transaction como abstração universal | Insurance, Beauty e CRM dependem inteiramente desta modelagem | Modelagem errada aqui força `proposal.*` e `appointment.*` de volta ao Core, desfazendo a correção da arquitetura v1.1 |
| 3 | **F2.11** — Vertical Pilot Adapter | É a única fonte de dado real, e o único teste executável do Anti-Corruption Layer | Sem ele, F8.5 valida a Foundation com dado sintético — o que não prova nada sobre a fronteira. E um ACL quebrado descoberto tarde invalida o desenho de todos os seis verticais |
| 4 | **F3.1** — Contrato de resultado de inteligência | F3, F4, F5 e F6 o consomem | Contrato divergente produz quatro implementações incompatíveis de score e mata a explicabilidade |

### Paralelizações possíveis

| Bloco | Subfases | Condição |
|---|---|---|
| F4 e F5 | 12 subfases | Ambas dependem apenas de F3.7; podem correr em paralelo entre si após o marco de Foundation |
| F1.8 e F1.9 | Audit e Observabilidade | Independentes entre si; ambas dependem de F1.7 |
| F2.5, F2.6 | Customer e Product canônicos | Independentes entre si após F2.4 |
| F10.2 e F10.3 | Performance e Segurança | Independentes após F10.1 |
| Documentação | Toda a fase 0 | Pode ser refinada em paralelo à F1, exceto F0.2 e F0.3, que **bloqueiam** F1.2 e F2.1 |

### O que NÃO pode ser paralelizado

- **F1.1 antes de tudo.** Nenhuma linha de código fora do container.
- **F1.2 antes de qualquer módulo.** Sem as barreiras, o resto nasce torto.
- **F2.1–F2.10 antes de F2.11.** O adapter traduz *para* a linguagem canônica — ela precisa existir e estar completa antes.
- **F2.11 antes de F3.** Customer Intelligence precisa de dado real; sem o adapter, F3 seria construída e ajustada sobre dado sintético e retrabalhada depois.
- **F8 depois de F6 e F7.** Não há o que medir antes de existir oportunidade e ação.

---

# Dependências

### Grafo entre fases

```mermaid
flowchart TB
    F0[F0 Product Definition] --> F1[F1 Foundation]
    F1 --> F2["F2 Event Intelligence<br/>inclui F2.11 Pilot Adapter"]
    F2 --> F3[F3 Customer Intelligence]
    F3 --> F4[F4 Market Intelligence]
    F3 --> F5[F5 Product Intelligence]
    F3 --> F6[F6 Opportunity Intelligence]
    F4 -.->|habilita tipos adicionais| F6
    F5 -.->|habilita tipos adicionais| F6
    F6 --> F7[F7 Human Curation]
    F7 --> F8[F8 Measurement]
    F8 --> F9[F9 Analytics & Feedback]
    F4 --> F9
    F5 --> F9
    F9 --> F10[F10 Production Hardening]
```

### Dependências internas relevantes (não óbvias)

| Subfase | Depende de | Por quê |
|---|---|---|
| F1.2 | **F0.2** | O teste de léxico consome a lista de termos proibidos do glossário |
| F2.1 | **F0.3** | O validador de envelope consome os JSON Schemas |
| F2.3 | **F0.3** | O registry carrega os schemas de disco |
| **F2.11** | **F2.3 + F1.2** | O adapter valida contra o registry de schemas e registra suas regras na suíte de testes de arquitetura |
| **F3.x** | **F2.11** | Todo o domínio de Customer Intelligence é calibrado sobre dado real da Feira, não sintético |
| F3.2 | **F2.9** | Features operam sobre o **perfil unificado**, não sobre o customer isolado |
| F3.5 | **F5.3** *(parcial)* | `next_best_product` só é completo com afinidade de produto — por isso fica fora do escopo de F3.5 e entra em F5.5 |
| F5.4 | **F7** | Matching ambíguo é encaminhado à curadoria humana |
| **F6.3** | **F2.11** | O subtipo `intent_not_converted` depende de `product.intent_signaled` produzido pelo adapter |
| F6.3 | **F4/F5** *(parcial)* | 7 dos 9 tipos de oportunidade dependem de Market e Product Intelligence, ou de verticais que não existem na Foundation |
| F7.2 | **F1.8** | Toda decisão humana precisa de audit log |
| F8.3 | **F8.1 + F8.2** | A cadeia de touchpoints exige impressions, clicks e conversões |
| F8.5 | **F0.4 + F2.11** | O cenário de aceite foi definido em F0.4 e **parte de eventos no dialeto da Feira**, o que exige o adapter |
| F9.2 | **F7.4** | A calibração usa os motivos de rejeição humana como sinal |
| F10.3 | **F1.6** | MFA foi adiado para cá (TD-14); a dívida vence antes de qualquer exposição administrativa pública |
| F10.4 | **F2.5 + F2.10** | Anonimização depende da cifra de PII e da política de retenção |
| F10.5 | **F1.9 + F1.11** | `/health/deep` (TD-17) e gestão avançada de dead letter (TD-19) foram adiados para cá |

### Dependências externas ao roadmap

| Dependência | Necessária para | Risco se faltar |
|---|---|---|
| ~~Escolha da vertical piloto~~ | — | ✅ **Resolvida em D-01**: Marketplace / Feira Esquerda Livre |
| **Acesso ao time e ao código da Feira Esquerda Livre** | **F2.11** | Sem alguém do lado da Feira para emitir os eventos, o adapter não tem origem. **É a dependência externa mais crítica do roadmap.** |
| **Contrato de eventos de saída da Feira** (formato real dos 7 eventos) | **F2.11** | O mapeamento de F2.11 assume estrutura; divergência real gera retrabalho de tradução |
| **Dados reais da Feira em volume mínimo** | F3.5, F8.5 | Sem histórico suficiente, os scores nascem com `confidence` baixa e o ciclo fecha, mas não convence |
| **VPS Linux provisionada** | F10.1 | Bloqueia a fase 10 inteira |
| **Certificado TLS / domínio** | F10.1 | Bloqueia deploy de produção |
| **Base legal e política de privacidade** | F10.4 | Consentimento não é implementável sem o texto jurídico versionado |

---

# Riscos

| # | Risco | Prob. | Impacto | Subfase(s) | Mitigação prevista |
|---|---|:--:|:--:|---|---|
| R1 | **Contaminação do Core por vocabulário vertical** sob pressão de prazo | Alta | Crítico | F1.2, F2.3, F2.7, **F2.11** | Testes de arquitetura, léxico e catálogo fechado como gate de build; **os 6 testes de ACL de F2.11 exercitam a fronteira com uma vertical real**. É o risco que motivou a reescrita. |
| R2 | **Vazamento entre tenants** por query sem escopo | Média | Crítico | F1.3, F1.7, F10.3 | 8 camadas de defesa; teste parametrizado sobre todas as rotas; bateria adversarial em F10.3 |
| R3 | **Merge de identidade errado**, praticamente irreversível na operação | Média | Crítico | F2.9 | Regra única e explícita, merge reversível e auditado, unmerge disponível; nada de fuzzy na Foundation |
| R4 | **Cold start** — plataforma "parece quebrada" nos primeiros 90 dias | Alta | Alto | F3.5, F3.6, F6.3 | `confidence` derivada de volume; `available: false` honesto; decisão de produto D-02 |
| R5 | **Tempestade de recomputação** na ingestão em massa | Alta | Alto | F3.7 | Debounce, coalescência e `uniqueFor`; teste explícito de 50 eventos → 1 recomputação |
| R6 | **MySQL como banco analítico** dói em volume real | Média | Alto | F5.1, F10.2 | Agregados materializados, particionamento, retenção; ponto de reavaliação declarado em F10.2 |
| R7 | **Modelagem de `Transaction` insuficiente** para proposta/apólice/agendamento | Média | Crítico | F2.7 | Ratificação em F0.1 (D-07); testes de tradução vertical obrigatórios em F2.7 |
| R8 | **Escopo grande** — 71 subfases lidas como entrega única | Alta | Alto | Todas | Bloco Foundation de 44 subfases explicitamente separado; `CAPABILITY` × `REQUIREMENT` em cada subfase |
| R9 | **Segunda vertical revela que o canônico não é universal** | Média | Alto | F2.7, F6.2 | Registry extensível; tabela de tradução testável; `ARCHITECTURE.md §1.7` exige corrigir o Core antes de acoplar a segunda |
| R10 | **Fila de oportunidades vira ruído** e o curador desiste de usar | Média | Alto | F6.4, F6.6 | Priorização, limites por sujeito, expiração, métrica de expiração sem ação |
| R11 | **LGPD com dado de terceiros** — erro é jurídico, não técnico | Média | Crítico | F10.4 | Papéis controlador/operador em produto; anonimização com varredura verificada; SLA de 15 dias |
| R12 | **Credencial de tenant vazada** por integração descuidada do cliente | Média | Alto | F1.5 | Escopo mínimo por chave, rotação dupla, allowlist de IP, revogação imediata, telemetria de uso |
| R13 | **Testes de arquitetura desativados** para "destravar" uma entrega | Baixa | Crítico | F1.2 | Fixtures de violação provam que os testes funcionam; desativação fica visível no diff do CI |
| R14 | **Deriva entre OpenAPI e implementação** | Média | Médio | F0.5, F10.6 | Teste de contrato bidirecional desde F1.10 |
| R15 | **Desempenho de I/O do Docker no Windows** degrada a produtividade | Alta | Baixo | F1.1 | `vendor/` em volume nomeado; medido e documentado |
| R16 | **Dataset insuficiente leva a ML prematuro** | Baixa | Alto | F9.4 | Relatório formal de prontidão que retorna "não pronto" abaixo do volume mínimo |
| R17 | **Backup nunca testado** | Média | Crítico | F10.7 | Teste de restauração periódico e automatizado; RPO medido, não presumido |
| **R18** | **Adapter piloto vira "meio módulo"** — cresce além da tradução e começa a absorver lógica operacional do marketplace | **Alta** | **Alto** | F2.11 | Lista explícita de 12 itens fora do escopo; critério de aceite "o adapter é removível sem quebrar nada"; revisão de escopo ao fim da subfase |
| **R19** | **A Feira não consegue emitir os eventos no prazo** — dependência de time externo ao roadmap | Média | **Crítico** | F2.11 | Contrato de eventos acordado em F0.1; fallback: gerador de eventos sintéticos **com o mesmo contrato**, permitindo construir F3–F8 e trocar a origem depois sem alterar o adapter |
| **R20** | **MFA adiado e esquecido** — plataforma vai a público com `owner`/`admin` sem segundo fator | Média | **Crítico** | F1.6 → F10.3 | TD-14 com gatilho explícito e verificável: *primeiro tenant externo real ou exposição administrativa pública*. Dívida vencida vira risco (processo de gestão da dívida) |
| **R21** | **Marketplace enviesa o canônico** — o modelo canônico é moldado para caber na Feira e quebra na segunda vertical | Média | Alto | F2.7, F2.11 | `ARCHITECTURE.md §1.7` exige corrigir o Core antes de acoplar a 2ª vertical; F2.7 já tem testes de tradução para os cenários de Insurance e Beauty, escritos **antes** do adapter existir |

### Riscos que este roadmap deliberadamente aceita

| Aceito | Justificativa |
|---|---|
| Last-touch é um modelo de atribuição simplista | A cadeia completa de touchpoints é armazenada; trocar o modelo depois não exige migration (F8.3) |
| Identity resolution por chave única perde casos reais | Merge errado é mais caro que merge não feito; fuzzy exige revisão humana que ainda não existe na Foundation |
| Duas filas em vez de seis | Contrato do job é invariável; separar é configuração (F1.11) |
| Sem webhooks na Foundation | Leitura por API atende; webhook exige entrega assinada, fila própria e replay — custo alto sem consumidor real |
| Rulesets ajustados manualmente | Calibração automática sem histórico é adivinhação; F9.2 entrega sugestão + backtesting, decisão permanece humana |

---

# DECISION LOG

Registro das decisões que este roadmap consumiu ou precisou tomar. **Decisões `ABERTAS` não bloqueiam o início da execução, mas bloqueiam as subfases indicadas.**

| ID | Decisão | Status | Resolução | Bloqueia | Origem |
|---|---|---|---|---|---|
| **D-01** | Qual é a vertical piloto | ✅ **RESOLVIDA** *(v1.1)* · *ratificada em F0.1* | **Marketplace Intelligence** · produto piloto: **Feira Esquerda Livre**. Ver justificativa completa abaixo desta tabela. | — | `ARCHITECTURE.md §1.7` |
| **D-02** | Estratégia de cold start | ✅ **RATIFICADA E DETALHADA** *(F0.1)* | `confidence` derivada de volume e recência; API responde `available: false` + `reason` quando não há resultado. Nunca score falsamente preciso. Heurística genérica **não** será usada. **Volume mínimo por `score_type` fechado em F0.1** — ver bloco F0.1-C abaixo desta tabela. | F3.3, F3.5, F3.6 | Risco 3 da arquitetura |
| **D-03** | Retenção padrão de eventos brutos | ✅ Resolvida · *ratificada em F0.1* | **180 dias**, configurável por tenant. Agregados sobrevivem à purga. | F2.10, F10.4 | `ARCHITECTURE.md §31` |
| **D-04** | Janelas de atribuição | ✅ Resolvida · *ratificada em F0.1* | **30 dias** para conversão, **7 dias** para click, configuráveis por tenant. Modelo last-touch, cadeia completa armazenada. | F8.3 | `ARCHITECTURE.md §7.3` |
| **D-05** | Existe painel web próprio na Foundation? | ⚠️ **ABERTA** | Este roadmap assume **API-only** até F10.6. Se houver painel, ele é cliente da mesma API — sem endpoint privilegiado (`§32.1`). | F10.6 | Decisão aberta 4 da arquitetura |
| **D-06** | Modelo de cobrança | ✅ **RESOLVIDA — DECISÃO HUMANA** *(escalada e respondida em F0.1, 18/08/2026)* | Métrica comercial **principal**: **ACP — Active Customer Profiles**, isto é, perfis canônicos de clientes únicos com **atividade elegível processada no período de cobrança**, **tenant-scoped**, contados **uma única vez** por período. **Volume de eventos processados** é métrica **secundária** (*fair use*, proteção operacional, observabilidade de consumo) e **não** é unidade de cobrança. **Não** se define aqui preço, plano, franquia nem faturamento. Na Foundation: apenas medição técnica e **rate limit de segurança**; nenhum billing, nenhuma tabela de cobrança, nenhum enum `Plan`, nenhum `PricingService`. Detalhamento no bloco **F0.1-F** abaixo desta tabela. | Métrica de uso por tenant (F10.5); quotas comerciais quando houver plano real (TD-18) | Decisão aberta 3 da arquitetura |
| **D-07** | `Transaction` como abstração de proposta, apólice e agendamento | ✅ Resolvida · *ratificada em F0.1* | Confirmada. `kind` + `status` + `cancellation_reason` absorvem os casos. Alternativa (entidade `Offer`) rejeitada por reprovar no critério 4 de `§36.3`. **Ratificação formal em F0.1.** | F2.7 | Revisão v1.1, ponto 1 |
| **D-08** | `Interaction` como entidade canônica do Core | ✅ Resolvida · *ratificada em F0.1* | Confirmada. Passa nos 5 critérios de `§36.3`: presente em 5 de 6 verticais com semântica idêntica, sem jargão, não representável por `Transaction` nem `Product`. **Ratificação formal em F0.1.** | F2.8 | Revisão v1.1, ponto 2 |
| **D-09** | `product.intent_signaled` graduado | ✅ Resolvida · *ratificada em F0.1* | Confirmada. É o que permite a Product Intelligence medir o funil sem depender de vertical (`§9`, proibição 2). Validada por teste em F5.2. | F2.8, F5.2 | Revisão v1.1 |
| **D-10** | Vocabulário setorial como **valor de enum** | ✅ Resolvida · *ratificada em F0.1* | Permitido (`kind: offer`, `intent_type: quote_requested`, `stage: qualified`). Proibido como **estrutura** (classe, tabela, coluna, evento). Verificado por teste de léxico em F1.2. | F1.2 | Revisão v1.1, ponto 3 |
| **D-11** | Escopo de API para ingestão de sinais | ✅ Resolvida | Reusa `events:write` na Foundation. Escopo dedicado `signals:write` é `CAPABILITY`. | F4.1 | Este roadmap |
| **D-12** | Quem opera a curadoria humana | ✅ **RESOLVIDA** · *ratificada em F0.1* | **O próprio tenant**, por meio do papel `curator` (F1.6). F7 opera com usuários pertencentes ao tenant, com decisões registradas e auditadas normalmente e **sem acesso cross-tenant**. A JMF **não** opera curadoria como serviço na Foundation — *JMF Managed Curation* fica registrada como `CAPABILITY` futura. Ver detalhamento abaixo. | F7.1 | Revisão v1.0, ponto 9 |
| **D-13** | Nome do evento canônico de busca (sujeito é a query, não o produto) | ✅ **RESOLVIDA** · *ratificada em F0.1* | Evento canônico: **`catalog.searched`**. A busca ocorre sobre o **catálogo** e não necessariamente sobre um produto específico. Substitui `product.searched` em todo o roadmap. Ver detalhamento abaixo. | F0.3 | Revisão v1.1, ponto 4 |
| **D-14** | Lugar do "Seller Intelligence" | ⏳ **ADIADA / NÃO BLOQUEANTE** · *ratificada em F0.1* | Permanece como **capacidade futura do módulo Marketplace Intelligence completo**. Não se cria quinto Intelligence Domain agora; `modules/Intelligence/` **não muda** nesta etapa. Reabrir apenas no roadmap específico do Marketplace Intelligence, após F8.5. Ver detalhamento abaixo. | **Não bloqueia Foundation. Reavaliar no roadmap do Marketplace Intelligence completo.** | Revisão v1.0, ponto 5 |
| **D-15** | Quantas filas na Foundation | ✅ Resolvida | **Duas** (`ingestion`, `default`). O contrato do job é invariável; expandir para as 6 de `§21` é configuração. | F1.11 | `ARCHITECTURE.md §1.5` |
| **D-16** | Outbox transacional na Foundation | ✅ Resolvida | **Não.** `dispatch()->afterCommit()` cobre, pois não há efeito externo até existir webhook. Tabela `outbox` entra com o primeiro efeito externo. | F1.11 | `ARCHITECTURE.md §20` |
| **D-17** | Escopo de Identity Resolution na Foundation | ✅ Resolvida | Chave única configurável por tenant (e-mail **ou** documento), merge explícito e reversível. Multi-chave probabilístico é `CAPABILITY`. | F2.9 | `ARCHITECTURE.md §1.5` |
| **D-18** | Ordem de execução das fases | ✅ Resolvida | `F0 → F1 → F2 → F3 → F6 → F7 → F8` fecha a Foundation. F4 e F5 executam depois, em paralelo. A numeração segue a macroestrutura obrigatória; a execução segue `§1.6`. | Todas | Este roadmap |
| **D-19** | RPO e RTO | ⚠️ **ABERTA** | Fecha em F10.7. Não bloqueia nada antes disso. | F10.7 | Decisão aberta 10 da arquitetura |
| **D-20** | Sandbox: tenant separado ou flag na Application | ✅ Resolvida | **Flag `environment` na Application** (F1.4). Sandbox nunca compartilha dado com produção. | F1.4 | Decisão aberta 8 da arquitetura |
| **D-21** | Idioma de código × documentação | ✅ Resolvida | **Código e identificadores em inglês; documentação em português.** | Todas | Decisão aberta 12 da arquitetura |
| **D-22** | Machine Learning | ✅ Resolvida | **Fora de todas as 11 fases.** F9.4 entrega apenas o relatório de prontidão. A decisão de iniciar ML é do arquiteto, com base em dataset comprovado. | — | `ARCHITECTURE.md §38`, decisão 6 |
| **D-23** | Verticais implementadas neste roadmap | ✅ **CORRIGIDA** *(v1.1)* | A Foundation implementa **somente um Adapter mínimo** da vertical piloto Marketplace / Feira Esquerda Livre (F2.11), para validar o Anti-Corruption Layer e o ciclo ponta a ponta. **O módulo Marketplace Intelligence completo permanece fora deste roadmap** e terá expansão própria posteriormente. Ver detalhamento abaixo. | — | `ARCHITECTURE.md §1.7` |
| **D-24** | Tipos de oportunidade implementados na Foundation | ✅ Resolvida *(v1.1)* | **`CustomerOpportunity`** (subtipos `reactivation` e `intent_not_converted`) e **`RetentionOpportunity`**. `RenewalOpportunity` **removida** — renovação não é necessidade natural de um marketplace. O enum contém apenas os tipos implementados; nada de classe vazia "para o futuro". | F6.1, F6.3 | Este roadmap |
| **D-25** | Origem dos eventos do adapter se a Feira atrasar | ✅ Resolvida *(v1.1)* | Gerador de eventos sintéticos **respeitando o mesmo contrato de entrada** do adapter. Permite construir F3–F8 e trocar a origem depois sem alterar uma linha do tradutor. F8.5 só é declarada concluída com **dado real**. | F2.11 | Risco R19 |
| **D-26** | Tamanho e forma de armazenamento de `tenants.identity_salt` | ✅ Resolvida *(F1.3.1)* | Sal de **32 bytes** crus, guardado **cifrado** com a cifra autenticada do Laravel; coluna **`VARBINARY(512)`**. O `VARBINARY(255)` que `SYSTEM_DESIGN §7.1` trazia era incompatível com o `cifrado` da própria linha — o envelope cifrado de 32 bytes ocupa 256 caracteres. **`§7.1` foi atualizado** e não há divergência remanescente. Ver detalhamento abaixo. | F2.9, F10.3 | Auditoria pós-F1.3 |
| **D-27** | Anatomia do módulo Core: layout plano × submódulo | ✅ Resolvida — **decisão humana** *(F1.4-0)* | As camadas do Core vivem **dentro de um submódulo**, como `SYSTEM_DESIGN §4` e o `GLOSSARY` já determinavam: `modules/Core/Tenancy/{Domain,Application,Infrastructure}/`. Os 13 artefatos de tenancy da F1.3 foram migrados do layout plano antes de a F1.4 acrescentar código novo. Ver detalhamento abaixo. | F1.4, F1.6, F2.1, F2.5 | Planejamento da F1.4 |
| **D-28** | Allowlist lexical para valores de enum setoriais no Core | ✅ Resolvida — **decisão humana** *(F1.4-B)* | `affiliate` é ratificado como **valor** de `applications.type`. A barreira lexical passa a distinguir termo usado como ESTRUTURA de termo usado como VALOR autorizado, com allowlist versionada em `docs/glossary/allowed-core-enum-values.txt`. Ver detalhamento abaixo. | F1.4-B, F2.5, F2.7 | Bloqueio apurado na F1.4-B |

### F0.1 — Fechamento das decisões de produto *(executada; ver status da subfase)*

Esta seção registra o que a subfase F0.1 fechou, ratificou ou escalou. Cada item aponta para a decisão `D-*` correspondente na tabela acima.

#### F0.1-A — Ratificações formais

| Ponto da revisão v1.1 | Decisão | Resultado da ratificação |
|---|---|---|
| 1 · `Transaction` como abstração de proposta, apólice e agendamento | **D-07** | **Ratificada sem alteração.** `kind` + `status` + `cancellation_reason` absorvem os casos; a entidade `Offer` permanece rejeitada. Verificada por teste de tradução em F2.7. |
| 2 · Promoção de `Interaction` ao Core | **D-08** | **Ratificada sem alteração.** Passa nos 5 critérios de `§36.3`; presente em 5 das 6 verticais com semântica idêntica. |
| 3 · Vocabulário setorial como **valor de enum** | **D-10** | **Ratificada sem alteração.** Permitido como dado (`kind: offer`, `intent_type: quote_requested`); proibido como estrutura. Verificado pelo teste de léxico de F1.2. |
| 4 · Nome do evento canônico de busca | **D-13** | **Ratificada:** `catalog.searched`. **Consequência aplicada nesta subfase:** `ARCHITECTURE.md` corrigido (§4.2, §5.2 e §18.4-A) — o evento sai do grupo `product.*`, que passa a ter 6 eventos, e nasce o grupo `Catalog` com 1. Total da classe A permanece **22**. |
| 5 · Lugar do "Seller Intelligence" | **D-14** | **Ratificado o adiamento.** Capacidade futura do módulo Marketplace Intelligence completo; não bloqueia F1.2; nenhum quinto Intelligence Domain é criado. `ARCHITECTURE.md §5.2` marcado. |
| 6 · Quem opera a curadoria humana | **D-12** | **Ratificada:** o próprio tenant, via papel `curator`. Sem acesso cross-tenant. `JMF Managed Curation` permanece capacidade futura fora da Foundation. |

Também ratificada nesta subfase: **D-09** (`product.intent_signaled` graduado), abstração da v1.1 que sustenta o funil `catalog.searched → product.viewed → product.intent_signaled → transaction.completed`.

#### F0.1-B — Vertical piloto (D-01)

> **Marketplace / Feira Esquerda Livre** — é a única aplicação com dados reais, sob controle direto e já em operação, capaz de alimentar o ciclo completo sem depender de negociação com terceiro nem de provider externo.

#### F0.1-C — Cold start: o que a plataforma responde sem dado suficiente (D-02)

Comportamento já definido: a leitura **nunca** calcula sob demanda e **nunca** devolve score falsamente preciso; quando não há resultado utilizável, a API responde `200` com `available: false`, `reason` e `detail` (`SYSTEM_DESIGN §17.4`). F0.1 fecha o que faltava — **o volume mínimo por `score_type`**, sem o qual F3.3 e F3.5 não sabem quando publicar:

| `score_type` | Volume mínimo para publicar | Abaixo do mínimo | `confidence` |
|---|---|---|---|
| `customer.rfm` | 3 transações concluídas no perfil **e** 5 perfis com transação no tenant (quintis) | `available: false` · `insufficient_data` | — |
| `customer.segment` | Depende de `customer.rfm` | `available: false` · `insufficient_data` | — |
| `customer.engagement` | 1 evento comportamental em 90 d | Publica | `≤ 0.40` com menos de 10 eventos |
| `customer.churn_risk` | 2 transações **e** intervalo médio calculável | `available: false` · `insufficient_data` | `≤ 0.50` com menos de 4 transações |
| `customer.purchase_propensity` | 3 eventos comportamentais em 90 d | `available: false` · `insufficient_data` | `≤ 0.50` com menos de 10 eventos |
| `customer.return_forecast` | 3 transações (2 intervalos observados) | `available: false` · `insufficient_data` | `≤ 0.50` com 3 transações |
| `customer.ltv` | 1 transação concluída | Publica como histórico puro | `≤ 0.30` sem projeção de coorte |
| `customer.reactivation` | Depende de `customer.engagement` + 1 transação | `available: false` · `insufficient_data` | herda a menor |
| `opportunity.priority` | Todos os scores de origem publicados | Oportunidade **não é detectada** | herda a menor dos insumos |

**Regras que acompanham a tabela:**

1. **`confidence` é derivada de volume e recência**, nunca arbitrada. Score publicado com `confidence` baixa é preferível a score omitido — exceto quando o volume está abaixo do mínimo, caso em que o silêncio honesto é a resposta correta.
2. **Nenhuma heurística genérica de partida.** A plataforma não inventa perfil médio de mercado para preencher lacuna (`D-02`).
3. **Oportunidade nunca nasce de score não publicado.** É o que impede que os primeiros 30–90 dias produzam recomendação sem lastro.
4. Os números desta tabela são **ruleset versionado** (`ruleset_version`), configurável por tenant a partir de F3.3 — mudá-los é configuração e nova versão, não alteração de código.

#### F0.1-D — Retenção e janelas de atribuição (D-03, D-04)

| Parâmetro | Valor confirmado | Configurável por tenant | Onde é aplicado |
|---|---|:--:|---|
| Retenção de evento bruto | **180 dias** | ✅ | `tenants.event_retention_days`; job de F2.10 |
| Janela de conversão | **30 dias** | ✅ | `attribution.conversion_window_days` (F8.3) |
| Janela de click | **7 dias** | ✅ | `attribution.click_window_days` (F8.3) |
| Retenção de agregados | 5 anos | ➖ | F10.4 |
| Retenção de auditoria | 5 anos (mínimo, segurança) | ❌ não reduzível | F1.8, F10.4 |
| Retenção de log | 90 dias | ➖ | F10.1 |

**Confirmados sem alteração.** Agregados sobrevivem à purga do bruto — é o que permite reduzir retenção sem perder inteligência.

#### F0.1-E — Base legal assumida (exigência de segurança da subfase)

`ARCHITECTURE.md §31.1` define a repartição de papéis; F0.1 registra a **premissa jurídica** sobre a qual a Foundation é construída:

| Item | Premissa registrada |
|---|---|
| Papéis | **Tenant = controlador · JMF = operador.** A plataforma nunca decide finalidade de tratamento por conta própria. |
| Base legal do tratamento | **De responsabilidade do tenant**, declarada por ele no contrato de adesão — tipicamente execução de contrato ou legítimo interesse para análise de comportamento de cliente próprio. |
| Consequência para o produto | O JMF **não** solicita consentimento ao titular. Ele registra o consentimento que o tenant informar (F10.4) e propaga a revogação como bloqueio de processamento. |
| Minimização | Dado que só serve para operar e nunca para interpretar **não é ingerido** (`§1.8`) — é a aplicação prática do princípio da necessidade. |
| Limite desta premissa | **Contrato jurídico e política de privacidade estão fora do escopo de F0.1** e são dependência externa de F10.4. Se o texto jurídico contrariar esta premissa, D-03, D-04 e F10.4 são reabertos. |

#### F0.1-F — Modelo de cobrança (D-06) — ✅ DECISÃO HUMANA TOMADA

**Decisão registrada em 18/08/2026.** A dimensão de cobrança é escolha de negócio e foi respondida pelo responsável do produto. A subfase havia entregue a análise de impacto; abaixo fica primeiro **a decisão**, e depois a análise que a sustentou, preservada como registro histórico.

**Decisão:** a **métrica comercial principal** da JMF Intelligence Platform é **ACP — Active Customer Profiles** (alternativa **B** da tabela adiante). O **volume de eventos processados** (alternativa **A**) passa a **métrica secundária**, de *fair use* e proteção operacional.

##### Definição normativa de ACP

> **ACP** é a quantidade de **perfis canônicos de clientes únicos** que tiveram **atividade válida (elegível) processada** pela JMF Intelligence Platform **dentro do período de cobrança**. A métrica é **tenant-scoped**.

| Regra | Enunciado |
|---|---|
| **Unicidade** | O mesmo `Customer` canônico **não é contado mais de uma vez** dentro do mesmo período. O mesmo customer com **10**, **100** ou **1.000** eventos continua representando **1 ACP** no mesmo período. |
| **Unidade** | A unidade é o **perfil canônico** — não o evento, não a sessão, não o identificador de origem, não a aplicação emissora. |
| **Escopo** | **Tenant-scoped.** Não existe agregação cross-tenant; o mesmo perfil presente em dois tenants é contado em cada um deles. |
| **Elegibilidade** | A definição exata de **"atividade elegível"** poderá ser detalhada em **F10.5**, quando a métrica de uso for implementada. Nesta etapa registra-se **somente a regra conceitual**. |

##### Métrica secundária — volume de eventos processados

Finalidade: *fair use*; proteção contra uso operacional desproporcional; observabilidade de consumo; futura definição de limites por plano; suporte futuro a quotas comerciais.

**Volume de eventos NÃO é a unidade principal de cobrança.** A plataforma **não deve desestimular o envio de dados** apenas porque um tenant produz muitos sinais — dado a menos degrada exatamente a inteligência que o cliente compra.

##### Justificativa da escolha

ACP foi escolhida porque:

- aproxima a cobrança do **valor econômico entregue**;
- funciona melhor **entre verticais com perfis de volume muito diferentes**;
- **evita punir tenants que enviam muitos eventos**;
- é compatível com **Marketplace, CRM, Retail, Insurance, Beauty e Affiliate**;
- permite **comparar consumo entre aplicações heterogêneas**;
- mantém o **volume de eventos como proteção operacional**, sem transformá-lo em preço;
- **não obriga a Foundation a implementar billing**.

##### O que esta decisão deliberadamente NÃO define

Preço · planos comerciais · franquias · faturamento · invoice · billing engine · gateway · integração financeira · pricing · trial · desconto · upgrade/downgrade · cobrança por cartão · PIX · nota fiscal · quota comercial efetiva · bloqueio por consumo comercial.

A ausência de todos esses itens é **deliberada**, não omissão.

##### Comportamento na Foundation

**Implementar conceitualmente apenas:** a medição técnica necessária; o **rate limit de segurança**; a **capacidade futura** de medir ACP; a **capacidade futura** de medir volume de eventos por tenant.

**Não implementar agora:** cobrança, invoice, billing engine, gateway, integração financeira, pricing, plano, trial, desconto, upgrade/downgrade, cartão, PIX, NF, quota comercial efetiva, bloqueio por consumo comercial.

> **Distinção que permanece explícita enquanto a monetização não existir:**
>
> **rate limit técnico ≠ quota comercial.**
>
> *Rate limit* é **proteção** e está na Foundation. *Quota comercial* é a materialização de um plano que ainda não existe (**TD-18**). Fechar D-06 **não** antecipou a segunda.

##### Impacto arquitetural

**D-06 não altera:** o Core; os eventos canônicos; os schemas atuais; o Docker; as APIs da Foundation; a Opportunity Intelligence; o Measurement da Foundation; o Vertical Pilot Adapter.

**D-06 afeta principalmente:** **F10.5** → métricas de uso por tenant; e, posteriormente, uma **futura capacidade de Billing**, fora da Foundation.

**Não criar agora:** módulo `Billing`; tabela de billing; enum `Plan`; `PricingService`.

##### Análise de alternativas que sustentou a decisão *(registro histórico)*

| Alternativa | O que a plataforma precisaria medir | Impacto na Foundation | Risco comercial |
|---|---|---|---|
| **A · Por volume de evento ingerido** | Contador de `event_records` por tenant/mês — **já existe** como métrica de ingestão (`§33.3`) | **Nenhum.** Nada muda no caminho crítico | Pune o cliente por enviar dado; incentiva enviar menos e degrada a própria inteligência |
| **B · Por perfil de cliente ativo** (`customer_profiles` com atividade no mês) | Contagem distinta mensal sobre `customer_profiles` — barata, deriva de F2.9 | Baixo: uma agregação mensal em F10.5 | Alinha preço a valor entregue; exige definir "ativo" com precisão |
| **C · Por oportunidade publicada / acionada** | Contador sobre `opportunities` por status — deriva de F6 e F8 | Baixo, mas só mensurável **depois** de F6/F8 | Alinhamento máximo com o resultado do cliente; receita imprevisível e sujeita a manipulação de limiar |
| **D · Assinatura fixa por tenant + limites** | Apenas o rate limit já existente | Nenhum | Simples de vender, mas descola preço de uso e força negociação caso a caso |

A recomendação técnica registrada era **B, com A como métrica secundária de proteção** — e é o que a decisão humana confirmou, com a métrica nomeada **ACP** e a contagem definida por **perfil canônico único no período**. O insumo para medi-la já existirá em **F2.9**, então a decisão pôde ser tomada agora e implementada em **F10.5** sem retrabalho.

**Enquanto a monetização não existir:** a Foundation opera com **rate limit de segurança apenas**; nenhuma quota comercial é implementada (**TD-18**); nenhum código de cobrança é escrito; `quota_exceeded` permanece documentado e não emitido (`SYSTEM_DESIGN §19.2`). **Nada na Foundation fica bloqueado, e nada na Foundation muda por causa desta decisão.**

**O que a resposta muda:** apenas a métrica que **F10.5** precisa consolidar por tenant — uma **agregação por período de perfis canônicos com atividade elegível** (ACP), acompanhada do **contador de eventos processados** por tenant como métrica secundária de *fair use*.

### D-01 — Vertical piloto: Marketplace / Feira Esquerda Livre

**Justificativa:**

| Critério | Por que a Feira atende |
|---|---|
| Aplicação já existente | Não é preciso construir o produtor de dados |
| Dados sob controle direto | Nenhuma negociação com terceiro para liberar acesso |
| Catálogo próprio | Alimenta `Product` canônico sem depender de provider externo |
| Clientes/usuários próprios | Alimenta `Customer` e a resolução de identidade |
| Comportamento de navegação | `product.viewed`, `session.*` |
| Buscas | `catalog.searched` |
| Favoritos, carrinho, checkout | `product.intent_signaled` graduado — **exercita a abstração D-09** |
| Compras | `transaction.completed` |
| Sinais ricos para Customer Intelligence | RFM, engagement, churn e propensão têm insumo real desde o primeiro dia |
| Independência de API externa | O ciclo é provável sem nenhum conector de terceiro |

**Registro explícito de fronteira:** a **Feira Esquerda Livre permanece uma aplicação independente**, com banco, roadmap e ciclo de vida próprios. O JMF **não absorve** nenhuma funcionalidade operacional do marketplace — checkout, carrinho, pagamento, estoque, frete, sellers, feed e administração continuam sendo dela. O adapter apenas **traduz** dados e eventos da Feira para a linguagem canônica da plataforma (`ARCHITECTURE.md §1.8`).

### D-23 — O que exatamente entra da vertical na Foundation

| | Entra na Foundation | Fica fora |
|---|---|---|
| **O quê** | Vertical Pilot Adapter (F2.11) | Módulo Marketplace Intelligence completo |
| **Conteúdo** | Contratos, tradutores, validação, mapeamento de IDs, ingestão, testes de tradução, documentação do mapping | Seller Intelligence, tendências de marketplace, gargalos de conversão, regras próprias do setor, endpoints no dialeto do marketplace |
| **Por quê** | Sem dado real não há validação da Foundation, e o ACL nunca é testado | Não é necessário para fechar o ciclo; construí-lo agora é escopo sem consumidor |
| **Quando** | Antes de F3 | Roadmap próprio, após F8.5 |

**A distinção é essencial:** "implementar um adapter" **não** é "implementar uma vertical". O adapter é a prova de que a fronteira funciona; o módulo é o produto que se apoia nela.

### D-12 — Curadoria humana operada pelo tenant

Na Foundation, a curadoria humana é operada pelo **próprio tenant**, por meio do papel `curator` (F1.6, F7.3).

**Consequências:**

- F7 utiliza **usuários pertencentes ao tenant**;
- decisões de curadoria são registradas e auditadas normalmente (F1.8, F7.4);
- **não há acesso cross-tenant** para curadoria;
- o JMF **não** opera curadoria como serviço na Foundation.

**Capacidade futura registrada — `JMF Managed Curation`:** eventual serviço em que a JMF opera curadoria em nome de tenants. Deverá possuir **desenho próprio de autorização** e **acesso cross-tenant auditado**, e está **FORA da Foundation**.

### D-13 — Evento canônico de busca: `catalog.searched`

**Motivo:** a busca ocorre sobre o **catálogo** e não necessariamente sobre um produto específico.

```text
catalog.searched
query          = "camiseta vermelha"
results_count  = 27
```

Isso mantém semanticamente limpa a sequência do funil:

```text
catalog.searched
  ↓
product.viewed
  ↓
product.intent_signaled
  ↓
transaction.completed
```

Nenhum outro nome de evento muda. Todas as referências canônicas a `product.searched` foram substituídas por `catalog.searched` (F0.3, F2.8, F2.11, D-01, exemplos, testes previstos e documentação associada).

### D-14 — Seller Intelligence: adiado e não bloqueante

Seller Intelligence permanece, por enquanto, **capacidade futura do módulo Marketplace Intelligence completo**. A decisão só deve ser reaberta quando começar o roadmap específico do Marketplace Intelligence, **após F8.5**.

Portanto, nesta etapa:

- **não** criar um quinto Intelligence Domain;
- **não** alterar a estrutura de `modules/Intelligence/`;
- **não** bloquear F1.2;
- **não** incluir Seller Intelligence no Vertical Pilot Adapter (F2.11);
- **não** alterar o Core por causa desta decisão.

### D-26 — `tenants.identity_salt`: 32 bytes, cifrado, em `VARBINARY(512)`

**Contexto.** `SYSTEM_DESIGN §35.3` define a busca por PII como
`HMAC-SHA256(valor_normalizado, JMF_IDENTITY_PEPPER ‖ tenants.identity_salt)` → `BINARY(32)`. O sal
por tenant existe para **impedir correlacionar o mesmo titular entre dois tenants a partir do
banco** — requisito de privacidade, não apenas de segurança. `§7.1` **declarava**, à época desta
decisão, a coluna como `VARBINARY(255) NOT NULL` com o comentário `-- cifrado`.

A F1.3 implementou `random_bytes(255)` **cru**, sem cifra. A auditoria pós-F1.3 apurou três defeitos
somados: o valor não é UTF-8 válido e fazia `json_encode()` sobre o model falhar; o campo estava em
`$fillable`, aceitando sal vindo de fora; e estava ausente de `$hidden`, portanto elegível a sair em
resposta.

**O que forçou a decisão.** Corrigir a cifra revelou uma incompatibilidade aritmética entre duas
partes do `§7.1`. Medido no próprio container:

| Sal cru | Envelope cifrado | Cabe em `VARBINARY(255)`? |
|---|---|---|
| 16 bytes | 228 caracteres | sim |
| **32 bytes** | **256 caracteres** | **não — por 1 byte** |
| 64 bytes | 312 caracteres | não |

`VARBINARY(255)` e `-- cifrado` não podem valer ao mesmo tempo para um sal de 32 bytes.

**Decisão.**

1. **Sal de 32 bytes.** É paridade com `JMF_IDENTITY_PEPPER` (`§39.5`: "32 bytes base64") e com a
   saída `BINARY(32)` do HMAC. Não se escolheu 16 bytes só para caber em 255: deixar um número
   dimensionado antes de qualquer medição governar um parâmetro criptográfico é o tipo de decisão
   acidental que este log existe para evitar.
2. **Guardado cifrado**, como `§7.1` já mandava. Um dump do banco, sozinho, não entrega o sal.
3. **Coluna `VARBINARY(512)`.** Acomoda o envelope atual com folga para a troca de cifra prevista em
   `§35.3`. `VARBINARY` é de tamanho variável: a folga não custa armazenamento.

**Por que reduzir de 255 para 32 bytes não enfraquece nada.** O HMAC reduz qualquer chave maior que
seu bloco de 64 bytes a um digest de 32 antes de usá-la. Com `PEPPER ‖ SALT` de 32 + 255 = 287
bytes, a força efetiva já estava limitada a 256 bits. Os 223 bytes extras não acrescentavam
segurança — apenas impediam que o valor coubesse cifrado na coluna.

**Fonte aprovada atualizada.** `SYSTEM_DESIGN §7.1` passou a declarar `VARBINARY(512)`, com nota
explicando por que a especificação anterior era internamente incompatível. A alteração do documento
aprovado foi **decisão humana explícita**, tomada depois desta decisão estar implementada e
validada — este log não altera fonte aprovada por conta própria. Não há divergência remanescente
entre `§7.1`, esta decisão, a ADR-0002 e a migration.

**Migration.** A migration de `create_tenants_table` foi **editada no lugar**, sem migration
corretiva. Justificativa: a tabela nasceu três dias antes, dentro do mesmo bloco Foundation não
publicado, e não existe dado real a preservar. Uma migration corretiva deixaria todo ambiente novo
criando a coluna errada para em seguida alterá-la — history theater, não histórico.

**Consequências para as próximas subfases.**

- **F2.9** lê o sal por `Tenant::identitySalt()`, que devolve os bytes crus já decifrados.
- **F10.3** é dona da rotação de sal. Trocar o sal invalida silenciosamente todas as identity keys
  já gravadas, então o model **rejeita** alteração após a criação; rotação exigirá recálculo em lote.

**Pendência conhecida, não resolvida aqui:** `§35.3` especifica `AES-256-GCM`, e `config/app.php`
usa `AES-256-CBC` (o padrão do Laravel). A divergência é anterior a esta decisão e não é específica
do sal — atinge toda cifra de PII. Registrada para decisão própria antes de F2.9.

### D-27 — As camadas do Core vivem dentro de um submódulo

**Contexto.** `SYSTEM_DESIGN §4` desenha o módulo Core como `Contracts/` na raiz mais um submódulo
por área — `Tenancy/`, `Identity/`, `Ingestion/`, `CanonicalData/`, `Platform/` —, cada um com suas
camadas. O `GLOSSARY §2.1` repete, para as duas entidades de tenancy: *"Onde vive:
`Jmf\Core\Tenancy`"*.

A F1.3 implementou no layout **plano**: `modules/Core/{Domain,Application,Infrastructure}`. O
diretório `modules/Core/Tenancy/` ficou versionado e vazio — alguém começou a estrutura certa e não
a usou.

**Por que decidir antes da F1.4, e não depois.** A F1.4 precisa colocar `Application` em algum
lugar. Continuar no plano aprofunda a divergência e transforma `Core/Domain` num depósito comum de
Tenancy, Identity, Ingestion e CanonicalData até F2.5. O custo do movimento cresce a cada subfase:
13 arquivos hoje, o dobro depois de F2.5, e num diff em que ninguém separa mudança de estrutura de
mudança de comportamento.

**Decisão — humana, tomada em 21/08/2026.** Migrar agora, antes de a F1.4 escrever a primeira
classe. A migração é a subfase **F1.4-0**, commitada sozinha.

| | Antes | Depois |
|---|---|---|
| Model | `Jmf\Core\Infrastructure\Models\Tenant` | `Jmf\Core\Tenancy\Infrastructure\Models\Tenant` |
| Contexto | `Jmf\Core\Application\TenantContext` | `Jmf\Core\Tenancy\Application\TenantContext` |
| Exceção | `Jmf\Core\Domain\TenantContextMissingException` | `Jmf\Core\Tenancy\Domain\TenantContextMissingException` |

**O que NÃO se moveu, e por quê.**

- `CoreServiceProvider.php` — raiz de composição do módulo; `§4` o posiciona na raiz do Core.
- `Core/Database/migrations/` — `§4` posiciona `Database/` **no nível do Core**, não por submódulo.
  Mover quebraria o caminho já registrado no provider e o histórico da migration.
- `tests/` — vivem na raiz do repositório e já estão organizados por conceito em
  `tests/Feature/Tenancy/`. Movê-los para `modules/Core/Tests/` é questão estrutural distinta da
  D-27 e mexeria nas testsuites; apenas os `use` foram atualizados.

**Nenhuma alteração funcional.** Não se tocou em regra de negócio, `identity_salt`, ciclo de vida do
tenant, limpeza de fila, global scope, mass assignment, transações, semântica de migration ou regras
de status. Só declaração de namespace, `use`, caminho e configuração de ferramenta.

**Barreira contra regressão.** `tests/Architecture/CoreSubmoduleLayoutTest.php` reprova se
`modules/Core/{Domain,Application,Infrastructure}` voltar a existir, se alguma classe do Core ficar
fora de `<Submódulo>/<Camada>/`, se algum namespace deixar de espelhar o diretório, ou se um
artefato de tenancy sair do lugar que o GLOSSARY declara. Provado por mutação: recriar
`Jmf\Core\Domain\Tenant` reprova dois dos quatro casos.

**Coletores do Deptrac.** Passaram de `modules/Core/Domain/` para `modules/Core/[A-Za-z]+/Domain/`.
O `[A-Za-z]+` casa qualquer submódulo, então acrescentar `Identity/` em F1.6 não exigirá tocar na
configuração. Sem esse ajuste, toda classe de tenancy cairia fora de camada e `Uncovered` deixaria
de ser 0 — o que `DeptracEnforcementTest` reprova.

**O que continua pendente, e deliberadamente fora desta subfase:**

- `CreateTenantAction` usa `Str::uuid()` (v4); `§6.1.1` exige **v7** e cita `tenants.uuid`
  nominalmente. É mudança de **comportamento** — altera identificador público —, não estrutural.
  Registrado como **TD-22**. **A F1.4 nasce usando `Str::uuid7()`.**
- `CreateTenantAction` faz a checagem de idempotência fora da transação (P1-5 da auditoria).
  Registrado como **TD-23**. **A F1.4 não pode copiar esse padrão.**

### D-28 — Allowlist lexical para valores de enum setoriais no Core

**Problema.** A F1.4-B parou antes da primeira classe. `SYSTEM_DESIGN §7.1` e o ROADMAP especificam,
os dois, que `ApplicationType` inclui o valor **`affiliate`** — e `SYSTEM_DESIGN §4.4` lista
`affiliate` entre os termos proibidos em `modules/Core`, declarando que as exceções são *"verificadas
como allowlist explícita, **nunca por omissão**"*. `affiliate` não constava da tabela de exceções.

Divergência **entre duas seções da mesma fonte normativa**, provada antes de qualquer decisão:

```text
⨯ core module does not contain forbidden terms
  .../Tenancy/Infrastructure/Enums/ApplicationType.php contains forbidden term: affiliate
```

**Relação com D-10.** O princípio já estava decidido: *"vocabulário setorial como **valor** de enum:
permitido; como **estrutura**: proibido"*. `affiliate` como valor de `applications.type` é exatamente
o caso que D-10 autoriza — a entrada apenas nunca foi acrescentada à allowlist quando `§7.1` foi
escrito. **D-10 não é reescrita por esta decisão**; D-28 é o mecanismo que faltava para aplicá-la.

**Segundo achado, maior que o primeiro.** Ao investigar, apurou-se que o `CoreLexicalTest` **não
implementava mecanismo de exceção algum**, apesar de `§4.4` afirmar que a tabela era "explícita no
próprio teste". As três exceções com sufixo passavam por **acidente**: `\bcart\b` não casa dentro
de `cart_added` porque `_` é caractere de palavra. `offer` e `contract`, valores isolados de
`transactions.kind`, teriam reprovado em **F2.7** — a barreira quebraria mesmo sem `affiliate`.

E a varredura tinha um buraco simétrico: `\b` também não enxerga limite **dentro** de um
identificador. `AffiliateResolver`, `$affiliateId` e `SellerService` atravessavam a barreira intactos
— vocabulário de setor entrando como estrutura, que é precisamente o que a proibição #3 existe para
impedir. Apanhado pela prova negativa desta decisão.

**Decisão — humana, tomada em 21/08/2026.** Opção A: ratificar a exceção e corrigir a barreira.

1. `affiliate` entra na tabela de `§4.4` como **valor** de `applications.type`.
2. A allowlist passa a ter **fonte única versionada**: `docs/glossary/allowed-core-enum-values.txt`.
   A tabela de `§4.4` continua existindo para leitura humana, e há teste que reprova se as duas
   divergirem — a duplicação é verificada, não silenciosa.
3. A exceção é **por valor exato** e cobre a declaração do case do enum — nome e valor juntos — mais
   o literal do valor. Autorizar `cart_added` não autoriza `cart`.
4. A varredura separa identificadores CamelCase antes de aplicar o limite de palavra. O `_` é
   preservado de propósito: quebrar nele transformaria toda exceção com sufixo em violação.

**Limite da exceção.** Vale para o valor, nunca para a estrutura. Continua proibido em
`modules/Core`: nome de classe, namespace, diretório, identificador e comentário.

| Uso | Antes da D-28 | Depois |
|---|---|---|
| `case Affiliate = 'affiliate';` | reprovava | **permitido** |
| `'affiliate'` como literal | reprovava | **permitido** |
| `class AffiliateResolver` | **passava** — falha da barreira | reprova |
| `$affiliateId` | **passava** — falha da barreira | reprova |
| `modules/Core/Affiliate/` | reprovava | reprova |
| `'cart'` cru | reprovava | reprova |
| `'cart_added'` | passava por acidente do `\b` | **permitido por allowlist** |

**Provas negativas**, aplicadas e revertidas: sete cenários, cobrindo valor com e sem allowlist,
nome de classe, identificador camelCase, diretório, literal não autorizado e valor autorizado.

**Acrescentar linha à allowlist é decisão normativa** — exige entrada neste log e atualização de
`§4.4`. Nunca por omissão, nunca por conveniência de implementação.

**Nota sobre `offer` e `contract`:** estão na tabela de `§4.4` e **não** na lista lexical de
proibidos — `ARCHITECTURE §3.3` os restringe por semântica, não por léxico. São entradas hoje
inertes e legítimas, e por isso o teste exige que *alguma* entrada da allowlist seja efetiva, não
todas.

### Como registrar uma decisão nova

Se durante a implementação surgir uma decisão arquitetural não prevista: **parar a subfase**, adicionar uma linha nesta tabela com status `ABERTA`, escrever um ADR em `docs/adr/`, decidir, e só então retomar. Decisão arquitetural tomada dentro de uma tarefa de implementação, sem registro, é exatamente o mecanismo que produziu o sistema em reescrita.

---

# TECHNICAL DEBT

Dívidas **conscientes e datadas**. Toda linha aqui é uma decisão de adiar, não um esquecimento.

### Dívidas assumidas na Foundation

| ID | Dívida | Contraída em | Por quê | Quando pagar | Custo de adiar |
|---|---|---|---|---|---|
| **TD-01** | Duas filas em vez de seis | F1.11 | As seis só se justificam com carga real e classes de falha distintas | Quando um provider externo ou um domínio começar a afetar a latência dos outros | Baixo — contrato do job já está correto, a mudança é de configuração |
| **TD-02** | Sem Transactional Outbox | F1.11 | Não há efeito externo antes de webhooks | Junto com o primeiro webhook | Baixo enquanto não houver efeito externo; **alto** se um webhook for adicionado sem outbox |
| **TD-03** | Identity resolution por chave única | F2.9 | Fuzzy sem revisão humana produz merge errado, que é quase irreversível | Depois de F7, quando houver fila de curadoria para revisar merges ambíguos | Médio — clientes duplicados degradam a qualidade do score silenciosamente |
| **TD-04** | Sem circuit breaker | F1.11 | Não há conector externo na Foundation | Junto com o primeiro conector de F4 | Baixo agora; alto quando existir dependência externa |
| **TD-05** | Feature Store como tabelas de agregado simples | F3.2, F5.1 | Suficiente até volume real; versionamento de feature é complexidade prematura | Quando houver necessidade de reprocessar features históricas com definição nova | Médio — mudar a definição de uma feature hoje exige recálculo total |
| **TD-06** | Feature flags por ambiente, não por tenant | F1.x | Não há necessidade de rollout gradual com um tenant piloto | Quando houver mais de 5 tenants ativos | Baixo |
| **TD-07** | Sem webhooks de saída | Foundation | Leitura por API atende; webhook exige assinatura, fila própria e replay | Quando um consumidor precisar de reação em tempo real | Médio — polling desperdiça recurso do cliente |
| **TD-08** | Sem batch import | Foundation | Carga inicial pode ser feita por lotes da API de eventos | Quando um cliente tiver histórico grande demais para a API | Médio — onboarding de cliente grande fica lento |
| **TD-09** | Atribuição apenas last-touch | F8.3 | Multi-touch sem volume de dados é sofisticação sem informação | Depois de F9.1, com dados suficientes para comparar modelos | **Baixo por decisão de projeto** — a cadeia completa está armazenada |
| **TD-10** | Sem tracing distribuído | F1.9 | `correlation_id` resolve em monólito | Se e quando um módulo for extraído para serviço | Baixo enquanto for monólito |
| **TD-11** | `next_best_product` incompleto até F5.5 | F3.5 | Depende de afinidade de produto | F5.5 | Baixo — documentado como limitação conhecida |
| **TD-12** | Restauração seletiva por tenant não implementada | F10.7 | Restauração completa atende o cenário de desastre | Quando um tenant pedir restauração pontual | Médio — restaurar tudo para recuperar um tenant é operacionalmente ruim |
| **TD-13** | Sem deduplicação de bot em impressions/clicks | F8.1 | Sem tráfego público na Foundation | Quando houver superfície de browser exposta | Alto se houver tráfego público — infla measurement e corrompe atribuição |
| **TD-20** | `Application` do Core depende diretamente do model Eloquent em `Infrastructure` (sem repositório em `Contracts`) | **F1.3.1** | `ARCHITECTURE.md §5.4` restringe importação ENTRE módulos, não dentro de um; abstrair com um único consumidor seria indireção sem ganho | Segundo consumidor de `Tenant` fora do Core, ou o primeiro teste que precise substituir a persistência | Baixo — a dependência é explícita no `ruleset` do Deptrac e falha se alguém a estender |
| **TD-21** | `qossmic/deptrac` marcado como abandonado; o pacote mantido passou a ser `deptrac/deptrac` | **F1.3.1** | A migração é troca de nome de pacote, não de configuração, e não corrige nenhuma falha em aberto. Fazê-la junto com a correção do CI misturaria duas mudanças de natureza diferente na mesma janela de risco | Próxima subfase que tocar o ferramental de qualidade, **ou** a primeira incompatibilidade com PHP/Composer | Baixo — a versão instalada funciona, avalia 81 dependências e é fixada pelo `composer.lock` |
| **TD-22** | `CreateTenantAction` gera `uuid` v4 (`Str::uuid()`); `SYSTEM_DESIGN §6.1.1` exige **v7** e cita `tenants.uuid` nominalmente | **F1.4-0** | Corrigir altera o identificador **público** de registro já existente — é mudança de comportamento, e a F1.4-0 é estritamente estrutural | Antes de existir superfície HTTP que exponha `tenants.uuid` (F1.5/F1.6), ou junto de uma migração de dados planejada | Baixo hoje — não há consumidor externo do uuid; a F1.4 já nasce com v7, então a divergência não se propaga |
| **TD-23** | `CreateTenantAction` faz a checagem de idempotência **fora** da transação: duas chamadas concorrentes com o mesmo slug passam ambas e uma morre no índice único | **F1.4-0** *(apurado na auditoria pós-F1.3 como P1-5)* | Retrofit é mudança de comportamento sob concorrência e merece teste próprio; a F1.4-0 não altera lógica | Quando houver criação de tenant por caminho concorrente, **ou** junto da próxima alteração funcional em `CreateTenantAction` | Médio — o índice único protege os dados, mas a idempotência, que é requisito declarado, não é segura sob concorrência |
| **TD-24** | A tabela `tenants` guarda `uuid` e `status` em `utf8mb4`; `§6.1` e `§7.1` especificam `ascii` (e `ascii_bin` para o identificador público) | **F1.4-A** *(apurado ao implementar `applications` conforme a especificação)* | Corrigir é `ALTER TABLE` de conversão de charset sobre tabela existente — mudança de esquema com dado, não estrutura de código, e fora do escopo de uma subetapa que só cria tabela nova | Junto da próxima migration que já toque em `tenants`, **ou** antes de a tabela ter volume relevante | Baixo — `applications` já nasce correta, então a divergência não se propaga; o custo é índice maior e comparação acento-insensível onde ela é indiferente |

### Dívidas contraídas na revisão v1.1 — redução da Foundation

Todas resultam da aplicação de **complexidade progressiva** (`ARCHITECTURE.md §1.5`): a capacidade permanece na arquitetura, sai do caminho crítico e ganha gatilho explícito.

| ID | Dívida | Contraída em | Novo destino | Motivo | **Gatilho de pagamento** | Custo de adiar |
|---|---|---|---|---|---|---|
| **TD-14** | **MFA obrigatório para `owner`/`admin`** | F1.6 | **F10.3** | Foundation opera com usuários internos conhecidos e sem exposição administrativa pública. Autenticação humana básica basta para F7 operar. | **O primeiro dos dois que ocorrer:** (a) primeiro tenant externo real; (b) qualquer exposição pública da superfície administrativa. | **Alto se o gatilho passar despercebido** — conta privilegiada sem segundo fator é o vetor de comprometimento mais comum. Ver risco **R20**. |
| **TD-15** | Fluxo completo de convite e aceite de membership (token de uso único, expiração, e-mail, reenvio) | F1.6 | F10.6 | Criar membership por console atende com poucos usuários, todos internos | Quando um usuário externo ao time precisar de acesso, **ou** quando o número de usuários passar de ~10 por tenant | Baixo — é ergonomia de onboarding, não segurança |
| **TD-16** | `ModuleActivation` por tenant | F1.7 | F10.5 ou 2º módulo | Na Foundation há um único conjunto de módulos, ativo para todos os tenants. Ligar/desligar módulo é infraestrutura sem consumidor. | Quando existir o **segundo módulo ativável** por tenant — na prática, quando o módulo Marketplace Intelligence completo for construído | Baixo — a granularidade de que a Foundation precisa (tipo de oportunidade por tenant) já existe em F6.2 |
| **TD-17** | `/health/deep` | F1.9 | F10.5 | `live` e `ready` bastam para o Docker orquestrar e para o ciclo fechar | Início da operação com plantão, **ou** primeiro incidente que exija diagnóstico que `ready` não dá | Baixo — diagnóstico manual via logs estruturados cobre o volume da Foundation |
| **TD-18** | Quotas comerciais por tenant (`TenantQuota`, limites de plano, evento `QuotaExceeded`) | F1.10 | Quando existirem **planos e monetização reais** | Quota comercial materializa um plano que ainda não existe; modelar antes produz modelo descartável. **D-06 fechou (18/08/2026) a unidade comercial — ACP como métrica principal, volume de eventos como métrica secundária de *fair use* — mas não definiu preço, plano nem franquia**, então o *enforcement* comercial continua adiado e a dívida permanece válida | **Definição real de planos e monetização.** *(O gatilho anterior era o fechamento de D-06; D-06 está resolvida e, sozinha, não dispara o pagamento)* | Baixo — rate limit de segurança, que é o que protege a plataforma, permanece na Foundation |
| **TD-19** | Gestão avançada de dead letter: replay com filtros combinados, métricas de fila avançadas, console de operação | F1.11 | F10.5 | Com um tenant piloto e volume baixo, replay por ID e profundidade de fila resolvem | Quando o volume de jobs falhos tornar a operação manual insuficiente — indicador: mais de ~20 dead letters/semana | Médio — operação manual em volume alto consome tempo e gera erro; a **visibilidade** da falha, que é o essencial, já existe |

**Nenhuma dessas dívidas remove capacidade da arquitetura.** `ARCHITECTURE.md` continua descrevendo todas elas; o que mudou foi a classificação de `IMMEDIATE IMPLEMENTATION REQUIREMENT` para `ARCHITECTURAL CAPABILITY` — exatamente o mecanismo previsto em `§1.5`.

### Dívidas que este roadmap se recusa a contrair

Registro explícito do que **não** será adiado, por mais tentador que seja sob prazo:

| Não adiável | Por quê |
|---|---|
| Isolamento multi-tenant completo | Retroajustar isolamento é onde vazamentos nascem. `tenant_id` e global scope existem desde a primeira tabela. |
| Idempotência de ingestão | Sem ela, cada instabilidade de rede vira receita duplicada em relatório. Retry sem idempotência é duplicação com passos extras. |
| Explicabilidade (`reasons`) | Score sem explicação não é corrigível nem confiável. É invariante de domínio, não campo opcional. |
| Testes de arquitetura e léxico | São a única barreira real contra a reincidência do problema que motivou a reescrita. |
| Audit log de decisões humanas | É simultaneamente compliance e o dataset de aprendizado futuro. Não pode ser reconstruído depois. |
| Docker desde F1.1 | Containerizar depois é retrabalho garantido, e a suíte precisa rodar igual em todo lugar desde o início. |
| Cifra de PII em repouso | Migrar dado em claro para cifrado com base populada é caro e arriscado. |
| Nenhuma PII em log | Log vazado é incidente. Redator central desde F1.9. |
| Rate limit de segurança | O que impede um cliente com bug de derrubar a plataforma para os demais. Distinto de quota comercial (TD-18). |
| Dead letter **visível** | Falha silenciosa nunca é aceitável. O que TD-19 adia é a ergonomia de operar em massa, não a capacidade de enxergar o problema. |
| Anti-Corruption Layer testado (F2.11) | É a barreira que impede a reincidência do problema original — e só é verificável com uma vertical real. |

### Processo de gestão da dívida

1. Toda dívida nova entra nesta tabela **no momento em que é contraída**, com ID, motivo e gatilho de pagamento.
2. Dívida sem gatilho definido não é dívida — é omissão, e não é aceita.
3. Revisão da tabela ao fim de cada fase.
4. Dívida que atinge seu gatilho e não é paga vira **risco**, e sobe para a tabela de riscos.

---

# Resumo quantitativo

Recalculado na v1.1. Valores da v1.0 entre parênteses quando mudaram.

| Métrica | Valor |
|---|---|
| Fases | **11** (F0 a F10) — inalterado |
| Subfases | **72** *(era 71)* — +1 pelo Vertical Pilot Adapter |
| Subfases no caminho crítico até a Foundation | **45** *(era 44)* |
| Subfases fora do caminho crítico da Foundation | **27** (F4: 6, F5: 6, F9: 4, F10: 7, mais paralelizações) — inalterado |
| Marcos | **2** — 🏁 F8.5 (Foundation concluída) e 🏁 F10.7 (pronta para produção) |
| Decisões registradas | **25** — **22 resolvidas** (10 ratificadas em F0.1 e **D-06 fechada por decisão humana em F0.1**), **2 abertas**, **1 adiada/não bloqueante (D-14)** |
| Decisões abertas restantes | **2** — D-05 (painel web, fecha em F10.6) e D-19 (RPO/RTO, fecha em F10.7). Nenhuma bloqueia a Foundation; **D-14 está adiada e não é contada como aberta** |
| Dívidas técnicas assumidas | **19** *(eram 13)* — +6 pela redução da Foundation, todas com gatilho explícito |
| Riscos mapeados | **21** *(eram 17)*, mais 5 riscos conscientemente aceitos |
| Capacidades reclassificadas para fora do caminho crítico | **6** (MFA, convites, ModuleActivation, `/health/deep`, quotas comerciais, dead letter avançado) |
| **Adapters verticais na Foundation** | **1** — Vertical Pilot Adapter (Marketplace / Feira Esquerda Livre) |
| **Módulos verticais completos implementados** | **0** — escopo de roadmap próprio, após F8.5 |
| Tipos de oportunidade na Foundation | **2** *(eram 3)* — `CustomerOpportunity` e `RetentionOpportunity` |
| Subfases com Machine Learning | **0** — inalterado |

### Distribuição de subfases por fase

```mermaid
flowchart LR
    F0["F0 ▪▪▪▪▪ 5"] ~~~ F1["F1 ▪▪▪▪▪▪▪▪▪▪▪ 11"] ~~~ F2["F2 ▪▪▪▪▪▪▪▪▪▪▪ 11"] ~~~ F3["F3 ▪▪▪▪▪▪▪ 7"]
    F4["F4 ▪▪▪▪▪▪ 6"] ~~~ F5["F5 ▪▪▪▪▪▪ 6"] ~~~ F6["F6 ▪▪▪▪▪▪ 6"] ~~~ F7["F7 ▪▪▪▪ 4"]
    F8["F8 ▪▪▪▪▪ 5"] ~~~ F9["F9 ▪▪▪▪ 4"] ~~~ F10["F10 ▪▪▪▪▪▪▪ 7"]
```

### Foundation — caminho crítico completo (45 subfases)

```text
F0.1  Fechamento das decisões de produto pendentes
F0.2  Glossário e linguagem ubíqua
F0.3  Catálogo canônico de eventos v1
F0.4  Métricas de sucesso e critério de conclusão da Foundation
F0.5  Esqueleto do contrato OpenAPI v1
F1.1  Ambiente Docker e esqueleto Laravel 12
F1.2  Estrutura modular e testes de arquitetura
F1.3  Tenant e TenantContext
F1.4  Applications
F1.5  API Keys e autenticação máquina-a-máquina
F1.6  Users, memberships e papéis            (reduzida)
F1.7  Autorização em três checagens          (reduzida)
F1.8  Audit Log
F1.9  Observabilidade mínima                 (reduzida)
F1.10 Envelope de API v1, rate limit e idempotência HTTP   (reduzida)
F1.11 Runtime de filas, jobs e dead letter   (reduzida)
F2.1  Endpoint de ingestão e validação de envelope
F2.2  Idempotência de eventos
F2.3  Registry de schemas e catálogo canônico fechado
F2.4  Processamento assíncrono de eventos
F2.5  Entidade canônica Customer
F2.6  Entidade canônica Product
F2.7  Entidade canônica Transaction
F2.8  Session, Interaction e sinais de intenção
F2.9  Identity Resolution mínima
F2.10 Reprocessamento, dead letter de eventos e retenção
F2.11 Vertical Pilot Adapter — Feira Esquerda Livre        ★ NOVA
F3.1  Contrato comum de resultado de inteligência
F3.2  Feature builders de cliente
F3.3  RFM e segmentação
F3.4  Engagement e ciclo de vida
F3.5  Risco de churn, propensão e previsão de retorno
F3.6  API de leitura de Customer Intelligence
F3.7  Recomputação, debounce e frescor
F6.1  Entidade Opportunity e máquina de estados            (2 tipos)
F6.2  Registry de tipos e rulesets de oportunidade
F6.3  Detectores de oportunidade                           (2 detectores)
F6.4  Scoring, prioridade e explicabilidade
F6.5  API de oportunidades
F6.6  Expiração, housekeeping e limites
F7.1  Fila de revisão
F7.2  Aprovar, rejeitar e ajustar
F7.3  Papel curator e política de auto-publicação
F7.4  Histórico de curadoria e FeedbackRecord
F8.1  Impressions e clicks
F8.2  Conversions e revenue
F8.3  Attribution
F8.4  PredictionOutcome
F8.5  API de Measurement e cenário de aceite  🏁 FOUNDATION CONCLUÍDA
```

---

**Fim do ROADMAP.md — versão 1.1.2.**

Próximo documento: `SYSTEM_DESIGN.md` — schema definitivo de tabelas, contratos de payload, rotas finais e assinaturas de serviço. A implementação não começa antes dele.

> **D-01 está resolvida: a vertical piloto é Marketplace / Feira Esquerda Livre.** Nada bloqueia o início de F0.1.
>
> A dependência externa a acionar cedo é o **contrato de eventos de saída da Feira** (necessário em F2.11). As **duas** decisões ainda abertas (D-05, D-19) não bloqueiam o começo — cada uma trava apenas a subfase indicada no DECISION LOG. **D-06 foi fechada em 18/08/2026** (métrica comercial: **ACP**) e **D-14 está adiada**; nenhuma das duas bloqueia a Foundation.
