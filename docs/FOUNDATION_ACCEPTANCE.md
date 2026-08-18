# Foundation Acceptance Contract

**Subfase:** F0.4 — Métricas de sucesso e critério de conclusão da Foundation
**Data:** 18/08/2026
**Status:** Contrato de aceite — normativo
**Fontes de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md` · `ARCHITECTURE.md` · `SYSTEM_DESIGN.md` · `ROADMAP.md` · `docs/GLOSSARY.md` · `docs/adr/0000-product-decisions-foundation.md` · `docs/events/`
**Consumidor:** **F8.5** — este documento **se torna** o teste `Smoke/FoundationCycleTest`

> Este documento **não cria** arquitetura, evento, entidade, enum, endpoint, tabela ou threshold. Ele **compõe** o que já está decidido em um cenário determinístico e em critérios PASS/FAIL verificáveis. Onde uma métrica necessária não tem número nas fontes, o documento diz **`threshold não definido nas fontes`** em vez de inventar um.

---

## Índice

1. [Objetivo](#1-objetivo) · 2. [Definição de Foundation concluída](#2-definição-de-foundation-concluída) · 3. [Escopo](#3-escopo) · 4. [Fora do escopo](#4-fora-do-escopo) · 5. [Vertical piloto](#5-vertical-piloto) · 6. [Cenário canônico de aceite](#6-cenário-canônico-de-aceite) · 7. [Fixtures determinísticas](#7-fixtures-determinísticas) · 8. [Sequência de eventos](#8-sequência-de-eventos) · 9. [Resultado de inteligência esperado](#9-resultado-de-inteligência-esperado) · 10. [Opportunity esperada](#10-opportunity-esperada) · 11. [Curadoria humana](#11-curadoria-humana) · 12. [Ação e resultado real](#12-ação-e-resultado-real) · 13. [Measurement e Prediction Outcome](#13-measurement-e-prediction-outcome) · 14. [Métricas e SLOs](#14-métricas-e-slos) · 15. [Segurança e isolamento](#15-segurança-e-isolamento) · 16. [Observabilidade e rastreabilidade](#16-observabilidade-e-rastreabilidade) · 17. [Evidências de aceite](#17-evidências-de-aceite) · 18. [Matriz de rastreabilidade](#18-matriz-de-rastreabilidade) · 19. [Critérios PASS/FAIL](#19-critérios-passfail) · 20. [Relação com F8.5](#20-relação-com-f85) · 21. [Lacunas e decisões pendentes](#21-lacunas-e-decisões-pendentes)

---

## 1. Objetivo

`ARCHITECTURE.md §1.6` define o critério de conclusão da Foundation **qualitativamente**: *"o ciclo fecha uma vez"*. Sem instrumentação combinada, "fechou" vira opinião.

Este documento transforma esse critério em **contrato de aceite mensurável**: um cenário determinístico, com dados concretos, resultado esperado, evidência consultável e condição PASS/FAIL por etapa.

**O que este documento responde:** *quando podemos afirmar que a Foundation da JMF Intelligence Platform está funcionalmente pronta?*

**O que ele recusa como resposta:** "quando o sistema estiver funcionando"; "quando todos os módulos estiverem implementados"; "quando a API responder"; "quando os eventos forem ingeridos".

---

## 2. Definição de Foundation concluída

> **A Foundation da JMF Intelligence Platform é considerada concluída quando, em uma execução única, automatizada e reprodutível, partindo de eventos no dialeto da aplicação piloto, todas as condições abaixo forem simultaneamente verdadeiras.**

| # | Condição | Verificação |
|:--:|---|---|
| **C1** | **Ingestão válida** — os eventos do lote são aceitos, persistidos como `EventRecord` imutável e processados; reenvio do mesmo `event_id` não duplica nada | `§17`, C1 |
| **C2** | **Tradução correta da vertical piloto** — o Vertical Pilot Adapter converteu cada evento do dialeto da Feira no evento canônico previsto, com o payload previsto | `§17`, C2 |
| **C3** | **Anti-Corruption Layer intacto** — nenhum termo de `docs/glossary/forbidden-core-terms.txt` atravessou para o Core como estrutura, ao final do ciclo | `§15`, C3 |
| **C4** | **Isolamento de tenant** — nenhum dado, score, oportunidade ou relatório atravessa a fronteira do tenant; a leitura por outro tenant responde `404` | `§15`, C4 |
| **C5** | **Estado canônico correto** — `Customer`, `CustomerProfile`, `Product`, `Transaction`, `Session`, `ProductInteraction` e `SearchQuery` refletem os fatos enviados | `§17`, C5 |
| **C6** | **Features calculadas** — a Feature Store do perfil está populada e o cálculo incremental converge com o recálculo completo | `§17`, C6 |
| **C7** | **Inteligência gerada e publicável** — existe `IntelligenceResult` vigente com `reasons` **não vazio**, `confidence` coerente com volume e recência, `ruleset_version` e `inputs_digest` | `§9`, C7 |
| **C8** | **Cold start respeitado** — nenhum score abaixo do volume mínimo de `ROADMAP.md` bloco **F0.1-C** foi publicado | `§9`, C8 |
| **C9** | **Opportunity detectada** — de um tipo **existente na Foundation**, com prioridade, valor estimado, explicação e `valid_until` | `§10`, C9 |
| **C10** | **Decisão humana ocorreu** — um `curator` **do próprio tenant** reservou e decidiu, e a decisão está auditada com o snapshot do que ele viu | `§11`, C10 |
| **C11** | **Ação registrada** — a aplicação consumidora reportou que agiu | `§12`, C11 |
| **C12** | **Resultado real capturado** — impression, click, conversão e receita registrados | `§13`, C12 |
| **C13** | **Atribuição correta** — `AttributionRecord` com modelo `last_touch` e **cadeia completa** de touchpoints preservada | `§13`, C13 |
| **C14** | **Comparação previsão × realidade** — `PredictionOutcome` com `predicted_value`, `actual_value` e `error` **calculado** | `§13`, C14 |
| **C15** | **Rastreabilidade ponta a ponta** — um **único `correlation_id`** reconstrói toda a cadeia, do evento da Feira ao outcome | `§16`, C15 |
| **C16** | **Nenhuma PII em log** — a varredura da saída de log da execução completa não encontra dado pessoal | `§15`, C16 |
| **C17** | **SLOs de latência atendidos** — os quatro alvos do orçamento de latência de `SYSTEM_DESIGN.md §28.2` | `§14`, C17 |
| **C18** | **Métricas mínimas expostas** — as seis categorias de `SYSTEM_DESIGN.md §33.3` estão instrumentadas e consultáveis | `§14`, C18 |

**A conjunção é obrigatória.** Uma condição falha reprova a Foundation — não há aceite parcial. Este é o significado operacional de *"o ciclo fecha uma vez"*.

---

## 3. Escopo

O contrato cobre o ciclo completo declarado em `ROADMAP.md` F8.5:

```text
dado real da Feira → adapter → canônico → inteligência → oportunidade
   → ação humana → resultado → feedback
```

Expandido na nomenclatura canônica deste repositório:

```mermaid
flowchart TB
    A["Fato na Feira Esquerda Livre<br/>(aplicação independente)"] --> B["Evento no dialeto da Feira<br/>POST /api/v1/verticals/marketplace/events"]
    B --> C["Vertical Pilot Adapter — ACL<br/>modules/Verticals/Marketplace (F2.11)"]
    C --> D["Evento canônico classe A<br/>docs/events/v1/"]
    D --> E["Ingestão — EventRecord<br/>(F2.1, F2.2, F2.4)"]
    E --> F["Estado canônico<br/>Customer · Product · Transaction · Session · ProductInteraction"]
    F --> G["CustomerProfile — identidade resolvida (F2.9)"]
    G --> H["Features — customer_features (F3.2)"]
    H --> I["IntelligenceResult — score + reasons + confidence (F3.1–F3.5)"]
    I --> J["Opportunity (F6.1–F6.4)"]
    J --> K["Curadoria — curator do tenant (F7.1–F7.4)"]
    K --> L["Ação reportada pela aplicação (F6.5)"]
    L --> M["Measurement — impression · click · conversion · revenue (F8.1, F8.2)"]
    M --> N["Attribution — last_touch, cadeia completa (F8.3)"]
    N --> O["PredictionOutcome — previsão × realidade (F8.4)"]
```

---

## 4. Fora do escopo

Nada aqui está sendo adiado por conveniência: cada item já está **fora da Foundation** por decisão registrada.

| Fora do escopo | Onde está registrado |
|---|---|
| Dashboards de negócio; métricas de produto (adoção, retenção de tenant) | `ROADMAP.md` F0.4, "Fora do escopo" |
| Machine Learning de qualquer natureza | `ROADMAP.md` — **0** subfases com ML na Foundation |
| Módulos verticais completos (Retail, Insurance, CRM, Beauty, Affiliate) | **D-23** · roadmap próprio, após F8.5 |
| Seller Intelligence | **D-14** — capacidade futura, não bloqueante |
| Product Intelligence (F5) e Market Intelligence (F4) | Fora do caminho crítico da Foundation |
| Tipos de oportunidade além de `customer` e `retention` | **D-24** |
| Publicação automática de oportunidade (`auto`, `auto_with_limits`) | **SD-20** — `422 capability_not_available` |
| Quota comercial, billing, pricing, plano, faturamento | **TD-18** · **D-06** (ver `§14.6`) |
| MFA obrigatório; convite/aceite de membership; `ModuleActivation`; `/health/deep`; dead letter avançado | **TD-14** a **TD-19** |
| Painel web próprio | **D-05** — aberta, fecha em F10.6 |
| RPO/RTO | **D-19** — aberta, fecha em F10.7 |
| Teste de carga e verificação dos SLOs **sob carga** | F10.2 — este contrato verifica os SLOs no cenário de aceite, não sob carga |

---

## 5. Vertical piloto

**Marketplace — Feira Esquerda Livre** (**D-01**, ratificada em F0.1). É a única aplicação com dados reais, sob controle direto e já em operação.

### 5.1 A fronteira, dita sem ambiguidade

A Feira Esquerda Livre é uma **aplicação independente** (`ARCHITECTURE.md §1.8`). Seu banco, checkout, carrinho, pagamentos, estoque, sellers, frete, feed, administração e regras operacionais **não pertencem ao JMF Core** e **não são ingeridos**.

O **Vertical Pilot Adapter** (F2.11) faz três coisas e nada além: traduz fato → linguagem canônica; grava o evento `x.marketplace.*` no próprio módulo quando aplicável; e **nunca** altera estado canônico diretamente.

> **Regra operacional deste contrato:** o cenário **começa** no dialeto da Feira e, **imediatamente após a tradução**, usa exclusivamente vocabulário canônico. `Seller`, `Cart`, `Checkout`, `Order`, `Store` e `Marketplace` **não aparecem** como estrutura em nenhuma etapa a partir de `§8.2`.

### 5.2 Teste de fronteira que acompanha o aceite

`SYSTEM_DESIGN.md §38.3` define a verificação operacional da fronteira, e ela vale como pré-condição deste contrato: **removido `modules/Verticals/Marketplace`, tudo compila e a suíte fica verde** (F2.11). Um adapter que não pode ser removido não é adapter — é acoplamento.

---

## 6. Cenário canônico de aceite

### 6.1 Narrativa

Um cliente recorrente da Feira Esquerda Livre — com histórico de três compras espaçadas de forma regular — volta a navegar, busca no catálogo, favorita um item e **coloca um produto no carrinho, mas não compra**. A plataforma reconhece o sinal de intenção não convertida, produz uma oportunidade explicada e priorizada, um curador do tenant a aprova, a aplicação age, o cliente compra, e a plataforma compara **o que previu** com **o que aconteceu**.

### 6.2 Por que este cenário e não outro

| Requisito do aceite | Como o cenário o satisfaz |
|---|---|
| Exercitar os **seis** tipos de evento do dialeto da Feira exigidos por F8.5 | `product_view`, `search`, `favorite`, `add_to_cart`, `checkout_started`, `purchase` — todos presentes (`§8.1`) |
| Exercitar a abstração **`product.intent_signaled`** (D-09), validada em F2.11 | O gatilho da oportunidade é exatamente ela |
| Usar um tipo de oportunidade **existente na Foundation** (D-24) | `type: customer`, `subtype: intent_not_converted` |
| Ultrapassar os volumes mínimos de cold start (**F0.1-C**) | 3 transações concluídas no perfil + 5 perfis com transação no tenant |
| Produzir `error` calculável em `PredictionOutcome` | Conversão com valor real diferente do estimado |
| Ser **determinístico** | Todos os identificadores, timestamps e valores fixados em `§7` |

> `SYSTEM_DESIGN.md §8.3.2` registra que o `IntentNotConvertedDetector` é *"o caso mais característico de um marketplace"* e *"consome diretamente `product.intent_signaled` — a abstração validada em F2.11 (D-09)"*. O cenário foi construído sobre essa afirmação, não contra ela.

### 6.3 Determinismo — exatamente uma oportunidade

O cenário é calibrado para que **apenas o `IntentNotConvertedDetector` dispare**. Os outros dois detectores da Foundation (`SYSTEM_DESIGN.md §8.3.2`) permanecem silenciosos, e isso é **critério de aceite**, não acaso:

| Detector | Condição de disparo | No cenário | Por quê |
|---|---|:--:|---|
| `IntentNotConvertedDetector` | `intent_strength ≥ 4` nos últimos 7 dias **sem** `transaction.completed` do mesmo perfil na janela | ✅ **dispara** | `cart_added` (força 4) em D−4, sem transação concluída na janela |
| `ReactivationDetector` | `lifecycle_stage ∈ {dormant}` **e** `customer.reactivation ≥ 60` **e** `monetary_total(all) ≥ 1× ticket médio do tenant` | ❌ não dispara | O perfil está `active`, não `dormant` |
| `RetentionDetector` | `customer.churn_risk ≥ 70` **e** `monetary_total(d365) ≥ limiar do tenant` | ❌ não dispara | Intervalo de compra dentro do padrão do próprio cliente; `churn_risk` abaixo de 70 |

---

## 7. Fixtures determinísticas

> **Todos os valores abaixo são fixtures de teste**, claramente marcados pelo prefixo `ACC-` (*acceptance*). Nenhum representa dado real de cliente. Nenhum campo, enum, tabela ou endpoint foi inventado: todos existem em `SYSTEM_DESIGN.md` ou em `docs/events/v1/`.
>
> **Data de referência do cenário:** `D = 2026-08-18T00:00:00.000Z`. Todos os instantes são UTC e absolutos.

### 7.1 Tenant

| Campo | Valor |
|---|---|
| `slug` | `acc-feira` |
| Papel LGPD | Controlador (`ARCHITECTURE.md §31.1`) |
| `event_retention_days` | `180` (padrão, **D-03**) |
| `publication_mode` de todo `opportunity_type_config` | `always_review` — único valor ativável na Foundation (**SD-20**) |

**Tenant de contraprova (C4):** `slug` = `acc-outro`, sem nenhum dado do cenário. Existe apenas para provar isolamento.

### 7.2 Application

| Campo | Valor |
|---|---|
| `slug` | `app-feira-acc` |
| `type` | `marketplace` |
| Chave natural | `tenant_id` + `slug` |

Duas credenciais de máquina (`ApiKey`, sempre ligadas a uma Application):

| Uso | Escopo |
|---|---|
| Ingestão | `events:write` |
| Leitura | `intelligence:read` |

### 7.3 Usuários e papéis

| Usuário | Papel (`Role`) | Função no cenário |
|---|---|---|
| `owner-acc@fixture.invalid` | `owner` | Administra o tenant |
| `curator-acc@fixture.invalid` | `curator` | **Decide a oportunidade** (D-12) |

> `.invalid` é TLD reservado — nenhum endereço da fixture é entregável.

### 7.4 Customer do cenário

| Campo | Valor |
|---|---|
| `external_id` (na Feira) | `C-ACC-001` |
| `type` | `person` |
| `lifecycle_stage` esperado ao fim | `active` |
| `country` / `region` | `BR` / `SP` |
| PII | `name`, `email` e `phone` de fixture, **selados** na persistência (`SYSTEM_DESIGN.md §7.4.1`) |

### 7.5 Perfis de fundo — exigência de cold start

`ROADMAP.md` bloco **F0.1-C** exige, para publicar `customer.rfm`, **3 transações concluídas no perfil e 5 perfis com transação no tenant** (os quintis são calculados **dentro** do tenant).

| Fixture | Quantidade | Função |
|---|:--:|---|
| `C-ACC-001` | 1 | Sujeito do cenário |
| `C-ACC-BG-01` … `C-ACC-BG-04` | 4 | **Perfis de fundo**, cada um com ≥ 1 transação concluída, exclusivamente para satisfazer o mínimo de 5 perfis dos quintis |

**Total: 5 perfis com transação no tenant.** Sem eles, `customer.rfm` responderia `available: false · insufficient_data` e a oportunidade **não** poderia nascer (regra 3 de F0.1-C: *oportunidade nunca nasce de score não publicado*).

### 7.6 Produtos

| `external_id` | `type` | `name` | `reference_price` | `currency` |
|---|---|---|---|---|
| `SKU-ACC-01` | `good` | Camiseta ACC azul | `150.0000` | `BRL` |
| `SKU-ACC-02` | `good` | Camiseta ACC vermelha | `250.0000` | `BRL` |
| `SKU-ACC-03` | `good` | Jaqueta ACC | `249.9000` | `BRL` |

### 7.7 Sessões

| `external_session_id` | Janela |
|---|---|
| `s-acc-h1` | Histórica — 2026-05-20 |
| `s-acc-h2` | Histórica — 2026-06-19 |
| `s-acc-h3` | Histórica — 2026-07-19 |
| `s-acc-r1` | **Recente** — 2026-08-14 (a que gera o sinal) |
| `s-acc-c1` | Conversão — 2026-08-19 |

### 7.8 Valores monetários derivados

| Grandeza | Valor | Origem |
|---|---|---|
| Transações concluídas do perfil | `150.0000` + `250.0000` + `200.0000` | `§8.1` |
| **Ticket médio do perfil** | **`200.0000`** | Média das três |
| Intervalo médio entre compras | **30 dias** | 20/05 → 19/06 → 19/07 |

> Valores monetários viajam como **string decimal** (`SYSTEM_DESIGN.md §14`), com o padrão `^\d+(\.\d{1,4})?$` dos schemas de F0.3.

---

## 8. Sequência de eventos

### 8.1 Entrada — dialeto da Feira

Enviados para `POST /api/v1/verticals/marketplace/events`, com credencial de `type=marketplace` e escopo `events:write`. Os nomes pertencem ao enum **do módulo** `FeiraEventName` (`SYSTEM_DESIGN.md §11`), **jamais** do Core.

| # | Instante (UTC) | Evento da Feira | Sessão | Dados |
|:--:|---|---|---|---|
| 1 | 2026-05-20T10:00:00.000Z | `product_view` | `s-acc-h1` | `SKU-ACC-01` |
| 2 | 2026-05-20T10:05:00.000Z | `purchase` | `s-acc-h1` | `SKU-ACC-01` · `150.0000` BRL |
| 3 | 2026-06-19T10:00:00.000Z | `search` | `s-acc-h2` | `"camiseta"` · 12 resultados |
| 4 | 2026-06-19T10:04:00.000Z | `purchase` | `s-acc-h2` | `SKU-ACC-02` · `250.0000` BRL |
| 5 | 2026-07-19T10:00:00.000Z | `product_view` | `s-acc-h3` | `SKU-ACC-01` |
| 6 | 2026-07-19T10:03:00.000Z | `checkout_started` | `s-acc-h3` | `SKU-ACC-01` |
| 7 | 2026-07-19T10:06:00.000Z | `purchase` | `s-acc-h3` | `SKU-ACC-01` × 1 + `SKU-ACC-02` × 0,2 · `200.0000` BRL |
| 8 | **2026-08-14T19:00:00.000Z** | `search` | `s-acc-r1` | `"jaqueta"` · 8 resultados |
| 9 | **2026-08-14T19:01:00.000Z** | `product_view` | `s-acc-r1` | `SKU-ACC-03` |
| 10 | **2026-08-14T19:02:00.000Z** | `favorite` | `s-acc-r1` | `SKU-ACC-03` |
| 11 | **2026-08-14T19:05:00.000Z** | `add_to_cart` | `s-acc-r1` | `SKU-ACC-03` × 1 |
| — | — | *(nenhuma compra na janela recente)* | — | **é esta ausência que gera a oportunidade** |

Os seis tipos exigidos por `ROADMAP.md` F8.5, passo 2, estão exercitados. Os eventos 1–7 formam o **histórico** que sustenta os scores; os eventos 8–11 formam a **janela recente de 7 dias** avaliada pelo detector em `D = 2026-08-18`.

### 8.2 Saída — eventos canônicos esperados

Tradução conforme a **tabela normativa** de `SYSTEM_DESIGN.md §11.1`. A partir daqui, só vocabulário canônico.

| # | Evento canônico | `subject.type` | Payload canônico | Evento `x.` no módulo |
|:--:|---|---|---|---|
| 1 | `product.viewed` | product | `product_external_id: SKU-ACC-01` | — |
| 2 | `transaction.completed` | transaction | `kind: sale` · `net_amount: "150.0000"` · `currency: BRL` · itens | — |
| 3 | **`catalog.searched`** | **catalog** | `query` *(PII, selada)* · `results_count: 12` | — |
| 4 | `transaction.completed` | transaction | `kind: sale` · `net_amount: "250.0000"` | — |
| 5 | `product.viewed` | product | `product_external_id: SKU-ACC-01` | — |
| 6 | `product.intent_signaled` | product | `intent_type: checkout_started` · `intent_strength: 5` | — |
| 7 | `transaction.completed` | transaction | `kind: sale` · `net_amount: "200.0000"` · 2 itens | — |
| 8 | **`catalog.searched`** | **catalog** | `query` *(PII, selada)* · `results_count: 8` | — |
| 9 | `product.viewed` | product | `product_external_id: SKU-ACC-03` | — |
| 10 | `product.intent_signaled` | product | `intent_type: saved` · `intent_strength: 2` | — |
| 11 | **`product.intent_signaled`** | product | **`intent_type: cart_added` · `intent_strength: 4`** | `x.marketplace.cart.updated` |

Precedem a sequência, conforme `§11.1` ("entidade cliente" e "entidade produto"): `customer.created` para `C-ACC-001` e `product.created` para os três SKUs.

**Três observações contratuais:**

1. **D-13 exercitada duas vezes.** Os eventos 3 e 8 são `catalog.searched` com `subject.type = catalog` e **sem** `subject.external_id` — o único caso do catálogo em que `external_id` é opcional. O payload **não** tem `product_external_id`; enviá-lo é `invalid_payload`.
2. **D-10 exercitada.** `cart_added` e `checkout_started` viajam como **valores** de `intent_type`. `cart` e `checkout` continuam proibidos como estrutura e permanecem em `docs/glossary/forbidden-core-terms.txt`.
3. **`context.session_id`.** O agrupamento comportamental viaja no **envelope**, não no payload — os schemas de `product.viewed` e `catalog.searched` têm `additionalProperties: false` sem `session_id`.

### 8.3 Estado canônico esperado após o processamento

| Entidade | Esperado |
|---|---|
| `Customer` | 1 — `C-ACC-001`, `type: person`, PII selada |
| `CustomerProfile` | 1 — perfil canônico resolvido para `C-ACC-001` |
| `Product` | 3 — `SKU-ACC-01`, `SKU-ACC-02`, `SKU-ACC-03` |
| `Transaction` | 3, todas `status: completed`, `kind: sale` |
| `TransactionItem` | 4 no total (1 + 1 + 2) |
| `Session` | 4 (`s-acc-h1`, `s-acc-h2`, `s-acc-h3`, `s-acc-r1`) |
| `ProductInteraction` | 5 — `kind: view` (3) e `kind: intent` (3, sendo um deles o `checkout_started`) |
| `SearchQuery` | 2, com `query_encrypted` preenchido e `query_normalized_hash` calculado |
| `EventRecord` | 1 por evento canônico, `status: processed` |

---

## 9. Resultado de inteligência esperado

### 9.1 Features (F3.2)

`customer_features` do perfil populado nas quatro janelas (`d30`, `d90`, `d365`, `all`), com, no mínimo: `recency_days`, `frequency_count`, `monetary_total`, `monetary_avg_ticket`, `avg_interval_days`, `intent_signal_count`, `intent_strength_sum`, `intent_not_converted_count`, `view_count`, `search_count`, `event_count`.

**Invariante verificada (teste central de F3.2):** cálculo incremental **≡** recálculo completo.

### 9.2 Scores esperados

Todos com `reasons` **não vazio**, `ruleset_version`, `inputs_digest`, `computed_at` e `valid_until`, no sujeito `customer_profile` (`SYSTEM_DESIGN.md §8.1`).

| `score_type` | Mínimo de F0.1-C | Cenário | Publicado? |
|---|---|---|:--:|
| `customer.rfm` | 3 transações no perfil **e** 5 perfis com transação no tenant | 3 e 5 | ✅ |
| `customer.segment` | Depende de `customer.rfm` | satisfeito | ✅ |
| `customer.engagement` | 1 evento comportamental em 90 d | 4 na janela recente | ✅ |
| `customer.churn_risk` | 2 transações **e** intervalo médio calculável | 3 transações, 2 intervalos | ✅ *(valor **< 70**, ver `§6.3`)* |
| `customer.purchase_propensity` | 3 eventos comportamentais em 90 d | 4 | ✅ |
| `customer.return_forecast` | 3 transações (2 intervalos observados) | satisfeito | ✅ |
| `customer.ltv` | 1 transação concluída | 3 | ✅ |
| `customer.reactivation` | `customer.engagement` + 1 transação | satisfeito | ✅ |
| `opportunity.priority` | Todos os scores de origem publicados | satisfeito | ✅ |

### 9.3 Regras de cold start que o cenário deve respeitar

1. `confidence` é **derivada de volume e recência**, nunca arbitrada.
2. **Nenhuma heurística genérica de partida** — a plataforma não inventa perfil médio de mercado.
3. **Oportunidade nunca nasce de score não publicado.**
4. Leitura **nunca** calcula sob demanda; sem resultado utilizável a API responde `200` com `available: false`, `reason` e `detail`.

> **Contraprova exigida (C8).** Um perfil de fundo com **1 única** transação deve responder `available: false · insufficient_data` para `customer.rfm`. Um cenário que só demonstra o caminho feliz não prova que a plataforma sabe ficar em silêncio.

---

## 10. Opportunity esperada

### 10.1 Identificação

| Campo | Valor esperado |
|---|---|
| `type` | **`customer`** |
| `subtype` | **`intent_not_converted`** |
| `subject_type` / `subject_id` | `customer_profile` / perfil de `C-ACC-001` |
| `status` inicial | `detected` → `scored` → `pending_review` |
| Detector | `IntentNotConvertedDetector` (F6.3) |

> **D-24 respeitada.** `OpportunityType` na Foundation tem **exatamente dois** valores: `customer` e `retention`. `RenewalOpportunity` e os seis tipos dependentes de F4/F5 **não existem** — nem como valor de enum, nem como classe vazia.

### 10.2 Anatomia — as sete perguntas

| Pergunta | Campo | Conteúdo esperado |
|---|---|---|
| **WHAT** | `type`, `title`, `summary` | Intenção de compra registrada e não convertida |
| **WHY** | `reasons[]`, `ruleset_version`, `evidence[]` | `reasons` **não vazio**; `evidence` com `intent_type: cart_added` e `intent_strength: 4`, **sem PII** |
| **WHO** | `subject_type`, `subject_id`, `opportunity_relations` | Perfil + relação `related_type: product` para `SKU-ACC-03` |
| **WHEN** | `urgency`, `detected_at`, `valid_until` | `detected_at = D`; `valid_until = D + ttl_days` (padrão **14**) |
| **VALUE** | `estimated_value`, `currency`, `value_basis` | **`200.0000`** · `BRL` · `value_basis: customer_avg_ticket` |
| **ACTION** | `recommended_action`, `action_channel`, `action_payload` | Ação recomendada preenchida |
| **RESULT** | `outcome`, `measured_result_id` | Nulos na detecção; preenchidos em `§13` |

`priority_score` preenchido a partir do `score_type: opportunity.priority` (sujeito `opportunity`).

### 10.3 Invariantes verificadas

| Invariante | Origem |
|---|---|
| `reasons` nunca vazio — o VO `ReasonCollection` recusa a construção | `SYSTEM_DESIGN.md §8.1.1` |
| A **soma ponderada de `reasons` justifica o `value`** | Teste de F3.5 / F6.4 |
| `evidence` contém apenas números, datas, ids internos e agregados — **nunca PII** | Teste explícito de F3.1 |
| No máximo **uma** oportunidade aberta por `(tenant_id, dedupe_hash)` | `uq_opp_dedupe_open`, F6.3 |
| Transição fora da máquina de estados → `422 invalid_state_transition` | `SYSTEM_DESIGN.md §8.3` |

---

## 11. Curadoria humana

**D-12, preservada integralmente:** a curadoria da Foundation é operada **pelo próprio tenant**, via papel `curator`. **Não existe curadoria cross-tenant** — nem papel, nem coluna, nem caminho de código. **JMF Managed Curation não existe** na Foundation.

### 11.1 Fluxo esperado

| # | Passo | Endpoint | Ator | Resultado |
|:--:|---|---|---|---|
| 1 | Oportunidade entra na fila | `GET /api/v1/review-queue` | `curator-acc` | Aparece em `pending_review`, ordenada por prioridade |
| 2 | Reserva | `POST /api/v1/review-queue/{id}/claim` | `curator-acc` | `ReviewClaim` `status: active`, `is_active = 1` |
| 3 | **Decisão** | `POST /api/v1/opportunities/{id}/approve` | `curator-acc` | `OpportunityReview` com `decision: approved` |
| 4 | Publicação | *(transição de estado)* | plataforma | `status: published`, `published_at` preenchido |

### 11.2 Regra da Foundation

`publication_mode` admite **somente `always_review`**. Toda oportunidade `scored` vai para `pending_review`. **Nenhuma transição `scored → published` ocorre sem humano** (**SD-20**). `auto` e `auto_with_limits` respondem `422 capability_not_available`.

### 11.3 Evidência de aprendizado

A decisão gera um `FeedbackRecord` em `Jmf\Measurement` com o **snapshot imutável do que o humano viu** — `score_snapshot`, `reasons_snapshot`, `ruleset_version`, `value_before`/`value_after`. **Teste central de F7.4:** o snapshot sobrevive a qualquer recálculo posterior.

### 11.4 Contraprovas obrigatórias

| Contraprova | Esperado |
|---|---|
| Curador do tenant `acc-outro` tenta reservar a oportunidade | Negado — sem acesso cross-tenant (C4) |
| Dois curadores reservam a mesma oportunidade simultaneamente | Um recebe `200`; o outro, **`409 claim_conflict`** |
| Usuário com papel abaixo de `curator` tenta aprovar | Negado pela autorização em três checagens (F1.7) |

---

## 12. Ação e resultado real

### 12.1 Ação

**A plataforma nunca executa a ação comercial** (`ARCHITECTURE.md §2.1`: Opportunity Intelligence *"não é responsável por executar a ação comercial"*). Quem age é a aplicação consumidora, e ela **reporta** que agiu:

| Passo | Endpoint | Efeito |
|---|---|---|
| Aplicação reporta ação | `POST /api/v1/opportunities/{id}/acted` | `status: acted`, `acted_at` preenchido |

`opportunity.acted` é o **único** evento de classe B que entra de fora — é justamente a aplicação reportando que agiu (`SYSTEM_DESIGN.md §26.4`).

### 12.2 Resultado real

O cliente recebe o contato da Feira e **compra o produto** que havia deixado no carrinho.

| Instante (UTC) | Fato | Representação canônica |
|---|---|---|
| 2026-08-19T19:20:00.000Z | Compra concluída na Feira | `transaction.completed` · `kind: sale` · `net_amount: "249.9000"` · `BRL` · item `SKU-ACC-03` |

> Note a distinção que o glossário exige: a **`Transaction`** é o fato canônico do negócio; a **`Conversion`** de `§13` é o fato de **medição**. São registros diferentes, com propósitos diferentes.

---

## 13. Measurement e Prediction Outcome

**Measurement mede o resultado da inteligência.** Ele **não executa venda, não emite cobrança, não paga comissão e não opera o negócio** (`ARCHITECTURE.md §2.1`).

### 13.1 Cadeia de medição

| # | Instante (UTC) | Registro | Endpoint | Dados |
|:--:|---|---|---|---|
| 1 | 2026-08-18T12:00:00.000Z | `Impression` | `POST /api/v1/measurement/impressions` | `opportunity_id` · `channel: app` |
| 2 | 2026-08-19T19:10:00.000Z | `Click` | `POST /api/v1/measurement/clicks` | `opportunity_id` · `channel: app` |
| 3 | 2026-08-19T19:22:10.000Z | `Conversion` | `POST /api/v1/measurement/conversions` | `type: purchase` · `value: "249.9000"` · `BRL` · `opportunity_id` |
| 4 | 2026-08-19T19:22:10.000Z | `RevenueRecord` | `POST /api/v1/measurement/revenue` | `gross` · `net` · `commission: "0.0000"` |

**Invariante (F8.1):** ao menos um entre `opportunity_id` e `recommendation_id` é obrigatório → senão `422 missing_measurement_reference`. Referência de outro tenant → `422 cross_tenant_reference`.

**Invariante (F8.2):** reenviar o mesmo `event_id` **não** duplica receita.

### 13.2 Atribuição (F8.3)

| Campo | Valor esperado |
|---|---|
| `model` | **`last_touch`** |
| `conversion_window_days` | **30** (D-04) |
| `click_window_days` | **7** (D-04) |
| `touchpoints` | **Cadeia completa** — a `Impression` **e** o `Click`, ambos com `channel`, `occurred_at` e `age_hours` |
| `credited_opportunity_id` | A oportunidade do cenário |

> **A cadeia inteira é gravada mesmo com last-touch.** É esta decisão que permite trocar o modelo de atribuição depois **sem migration e sem reprocessar** — e é verificada por teste.

**Contraprova obrigatória:** uma conversão sem nenhum touchpoint na janela deve produzir `model: organic` e `credited_opportunity_id: NULL`. *"Inflar atribuição é o modo mais fácil de uma plataforma de inteligência mentir para si mesma."*

### 13.3 Comparação previsão × realidade (F8.4)

**É esta tabela que fecha o ciclo da Foundation.**

| Campo | Valor esperado | Cálculo |
|---|---|---|
| `prediction_type` | `opportunity` | — |
| `score_type` | `opportunity.priority` | — |
| `predicted_value` | **`200.0000`** | `estimated_value` da oportunidade |
| `actual_value` | **`249.9000`** | Valor da conversão atribuída |
| `error` | **`49.9000`** | `actual − predicted` |
| `error_pct` | **`24.9500`** | `(actual − predicted) / predicted × 100` |
| `outcome` | **`closed_won`** | — |
| `ruleset_version` | preenchido | Permite comparar versões (F9.2) |

**Contraprova obrigatória:** com `predicted_value = 0`, `error_pct` deve ser **`NULL`** — divisão por zero é caso de teste explícito, não um `0` inventado.

O critério de F8.5 — *"o sistema consegue dizer se a previsão estava certa"* — é **uma linha aqui com `error` preenchido**.

### 13.4 Leitura de acurácia

`GET /api/v1/measurement/prediction-accuracy` devolve erro médio por `score_type` e `ruleset_version`. Faixa com amostra abaixo do mínimo (`min_sample_size: 20`, `SYSTEM_DESIGN.md §24.6`) vem com `"insufficient_sample": true` e **sem** `hit_rate` — *"número calculado sobre 3 casos não é métrica, é ruído"*.

> **Consequência para este cenário, declarada:** com **uma** oportunidade, a amostra é 1. O aceite verifica que `PredictionOutcome` existe com `error` calculado (C14) e que a API **reporta honestamente a insuficiência amostral** — **não** que exista `hit_rate` estatisticamente válido. Exigir `hit_rate` de um cenário de um caso seria o mesmo erro que a plataforma foi construída para não cometer.

---

## 14. Métricas e SLOs

> **Nenhum número desta seção foi inventado.** Cada threshold traz sua fonte. Onde a fonte não define número, está escrito **`threshold não definido nas fontes`**.

### 14.1 Orçamento de latência — obrigatório (C17)

| Operação | Meta | Fonte |
|---|---|---|
| Aceitação de lote de 100 eventos (p95) | ≤ **300 ms** | `SYSTEM_DESIGN.md §28.2` · `ROADMAP.md` F0.4, F1.10, F2.1 |
| Leitura de inteligência (p95, cache quente) | ≤ **200 ms** | `SYSTEM_DESIGN.md §28.2` · `ROADMAP.md` F0.4, F3.6, F8.5 |
| Evento aceito → efeito canônico visível (p95) | ≤ **30 s** | `SYSTEM_DESIGN.md §28.2` |
| Evento aceito → score recomputado (p95) | ≤ **5 min** (debounce de 60 s + fila) | `SYSTEM_DESIGN.md §28.2` |
| Duração da suíte `Smoke` | < **3 min** | `SYSTEM_DESIGN.md §38` |

> Estas metas são **verificadas sob carga em F10.2**. Neste contrato elas são verificadas **no cenário de aceite**, que não é teste de carga.

### 14.2 Métricas mínimas instrumentadas — obrigatório (C18)

As seis categorias de `SYSTEM_DESIGN.md §33.3` (equivalentes às de `ARCHITECTURE.md §28.2`):

| Categoria | Métricas |
|---|---|
| **Ingestão** | recebidos, aceitos, rejeitados, duplicados, `is_late`; latência p50/p95/p99 |
| **Filas** | profundidade por fila (`QueueDepthGauge`), dead letters |
| **Inteligência** | scores computados, duração, **cobertura** (% de perfis com score fresco) |
| **Oportunidades** | detectadas, publicadas, revisadas, aprovadas, expiradas, **expiradas sem ação** |
| **Measurement** | impressions, clicks, conversões, receita atribuída, erro de predição |
| **Plataforma** | 4xx/5xx por rota, hit rate de cache, uso por tenant |

Exposição na Foundation: contadores em Redis + `GET /health/ready` com resumo. Alertas, `/health/deep` e painel são **F10.5** (**TD-17**).

**O aceite exige que as seis categorias estejam instrumentadas e consultáveis.** Ele **não** exige que estejam dentro de faixa — porque as faixas não existem (`§14.4`).

### 14.3 Valores esperados das métricas neste cenário

| Métrica | Valor esperado | Como é derivado |
|---|---|---|
| Eventos aceitos | = nº de eventos canônicos emitidos pelo adapter | Determinístico por `§8.2` |
| Eventos rejeitados | **0** | Todo evento do cenário é válido |
| Eventos duplicados | **0** na 1ª execução; **todos** no reenvio da contraprova de idempotência | C1 |
| Dead letters | **0** | Nenhuma falha esperada |
| Oportunidades detectadas | **1** | `§6.3` |
| Oportunidades aprovadas | **1** | `§11` |
| Oportunidades expiradas | **0** | `valid_until` = `D` + 14 dias |
| Impressions / Clicks / Conversões | **1 / 1 / 1** | `§13.1` |
| Receita atribuída | **`249.9000` BRL** | `§13.1` |
| Erro de predição | **`49.9000`** | `§13.3` |
| Cobertura de score | 100 % dos perfis com transação | `§9.2` |

### 14.4 Métricas **sem** threshold nas fontes

Registradas como exigidas — mas **sem número inventado**:

| Métrica | Situação | Bloqueia o aceite? |
|---|---|:--:|
| Profundidade de fila | **threshold não definido nas fontes** — limiar de alerta é escopo de F10.5 | ❌ não |
| Idade do job mais antigo | **threshold não definido nas fontes** — F10.5 | ❌ não |
| Taxa de dead letters | **threshold não definido nas fontes**; o indicador *"mais de ~20 dead letters/semana"* de **TD-19** é gatilho de dívida, não SLO | ❌ não |
| Taxa de erro 4xx/5xx | **threshold não definido nas fontes** — F10.5 | ❌ não |
| Hit rate de cache | **threshold não definido nas fontes** | ❌ não |
| Cobertura de score (%) | **threshold não definido nas fontes** — citada como alerta em F10.5 | ❌ não |
| Tempo de decisão do curador (SLA de curadoria) | **threshold não definido nas fontes** | ❌ não |
| Janela de expiração de `ReviewClaim` | **threshold não definido nas fontes** — a coluna `expires_at` existe; o valor não | ❌ não |
| `hit_rate` mínimo de acurácia preditiva | **threshold não definido nas fontes** — existe `min_sample_size: 20`, não meta de acerto | ❌ não |

**Avaliação (item 7 do escopo de F0.4):** **opção A** — todas podem ser definidas **sem threshold** nesta subfase. Nenhuma delas é necessária para verificar o fechamento do ciclo: elas são **limiares de alerta operacional**, cujo destino declarado é **F10.5**, fora da Foundation. **Nenhuma decisão humana é necessária por causa delas.**

### 14.5 O que **não** será medido na Foundation

Item explícito do escopo de F0.4, para evitar instrumentação prematura:

| Não medido | Por quê |
|---|---|
| Adoção, retenção de tenant, NPS, funil comercial | `ROADMAP.md` F0.4, "Fora do escopo" — métricas de produto |
| Dashboards de negócio | F10.6 |
| Tracing distribuído | **TD-10** — `correlation_id` resolve em monólito |
| APM comercial | Fora do escopo de F10.5 |
| Desempenho individual de curador exposto à equipe | `curator` vê as **próprias** estatísticas — dado sensível (F7.4) |
| Métricas por vertical além do adapter piloto | Só existe um adapter na Foundation |
| **ACP e volume de eventos como métrica comercial** | Ver `§14.6` — F10.5 |

### 14.6 ACP — métrica comercial, **não** critério técnico de aceite

**D-06** definiu a métrica comercial da plataforma. Este contrato precisa deixar explícito que ela **não** participa do aceite técnico.

| | **ACP — Active Customer Profiles** | **Volume de eventos processados** |
|---|---|---|
| **Definição (D-06)** | Quantidade de **perfis canônicos de `Customer` únicos** que tiveram **atividade elegível processada** dentro do período de cobrança, **tenant-scoped** | Contagem de eventos processados por tenant |
| **Papel** | **Métrica comercial principal** | Métrica **secundária**: *fair use*, proteção contra uso operacional desproporcional, observabilidade de consumo |
| **Regra** | O mesmo `Customer` conta **uma vez** por período — 10, 100 ou 1.000 eventos continuam sendo **1 ACP** | **Não** é unidade de cobrança |
| **Onde é implementada** | **F10.5**, fora da Foundation | **F10.5** |
| **Participa do aceite da Foundation?** | ❌ **Não** | ❌ **Não** |

**Por que métricas comerciais não substituem o cenário end-to-end:**

1. **Elas medem consumo, não funcionamento.** Um tenant pode ter 10.000 ACP e a plataforma **nunca** ter fechado um ciclo: perfis existem porque eventos chegaram, não porque houve previsão verificada.
2. **A direção da prova é oposta.** ACP cresce com a entrada de dados; o aceite da Foundation depende da **saída** — oportunidade explicada, decidida por humano, executada e comparada com a realidade.
3. **Elas são cegas à qualidade.** ACP não sabe se `reasons` estava vazio, se a PII vazou, se o adapter contaminou o Core ou se a atribuição inflou o crédito.
4. **Elas não existem ainda.** A medição de ACP é escopo de **F10.5**, que está fora da Foundation — usá-la como critério de conclusão criaria dependência circular com uma subfase posterior.
5. **Billing não faz parte da Foundation.** Não há módulo Billing, tabela, enum `Plan` nem `PricingService`. **Rate limit técnico ≠ quota comercial**, e o *enforcement* comercial permanece adiado (**TD-18**).

> **Lacuna registrada, não bloqueante:** a definição operacional exata de **"atividade elegível"** **não** está especificada nas fontes — D-06 registra deliberadamente apenas a **regra conceitual** e remete o detalhamento a **F10.5**. Como ACP não participa do aceite técnico, essa lacuna **não bloqueia** F0.4. Ver `§21.1`.

---

## 15. Segurança e isolamento

| # | Requisito | Verificação no cenário | Fonte |
|:--:|---|---|---|
| S1 | `tenant_id` **nunca** vem do corpo — sempre derivado da credencial | Envio explícito → `422 tenant_id_not_allowed` | `ARCHITECTURE.md §10.2` |
| S2 | Isolamento completo entre tenants | `acc-outro` lendo perfil, score, oportunidade ou sumário de `acc-feira` → **`404`**, nunca `403` | `SYSTEM_DESIGN.md §19.1` |
| S3 | Nenhuma unificação de identidade atravessa tenant | Mesmo e-mail em `acc-outro` **não** une perfis — sal por tenant | F2.9 |
| S4 | Curadoria pertence ao tenant | Curador de `acc-outro` não vê nem reserva a oportunidade | **D-12** |
| S5 | Autorização em três checagens | Rota nova sem proteção **quebra a suíte** | F1.7 |
| S6 | PII cifrada em repouso | `name`, `email`, `phone`, `document`, `query` selados; busca só por hash | `SYSTEM_DESIGN.md §7.4.1`, `§35.3` |
| S7 | **Nenhuma PII em log** | Varredura da saída completa da execução — nenhuma ocorrência | `SYSTEM_DESIGN.md §33.2`, teste obrigatório |
| S8 | Mensagem de erro aponta o campo, nunca ecoa o valor | `422` com `field`, sem valor | `SYSTEM_DESIGN.md §27.2`, `§35.5` |
| S9 | `evidence` de score e oportunidade sem PII | Teste explícito de F3.1 | `SYSTEM_DESIGN.md §8.1.1` |
| S10 | Audit log append-only, não desativável por tenant | Decisão do curador auditada | `ARCHITECTURE.md §27` |
| S11 | Relatórios de measurement sem PII | F8.5, "Segurança" | `ROADMAP.md` F8.5 |
| S12 | IP e User-Agent chegam hashados | `sha256:<hex>`; IP em claro → `invalid_payload` | `docs/events/v1/envelope.schema.json` |

---

## 16. Observabilidade e rastreabilidade

### 16.1 `correlation_id` — a exigência central (C15)

> **Um único `correlation_id` reconstrói toda a cadeia, do evento da Feira até o outcome** — critério de aceite explícito do `Smoke/FoundationCycleTest` (`SYSTEM_DESIGN.md §25.3`).

```text
X-Request-Id (borda)  ──▶  correlation_id do EventRecord
                      ──▶  correlation_id do ProcessEventJob
                      ──▶  correlation_id do RecomputeCustomerScoresJob
                      ──▶  correlation_id da Opportunity detectada
                      ──▶  correlation_id da AuditEntry da decisão humana
                      ──▶  correlation_id do PredictionOutcome
```

### 16.2 `causation_id` — a aresta

`correlation_id` **agrupa**; `causation_id` **encadeia**. O job disparado por um evento carrega `causation_id = event_id`. A `Opportunity` carrega em `evidence.caused_by` o `score` que a originou.

**Verificação esperada:** partindo do `PredictionOutcome`, é possível caminhar de volta — outcome → oportunidade → score → features → evento canônico → evento da Feira — **sem adivinhação**.

### 16.3 Log estruturado

JSON, um evento por linha, para `stdout`. Campos fixos obrigatórios: `timestamp`, `level`, `correlation_id`, `tenant_id`, `component`. `message` é **código estável** (`event.accepted`, `job.failed`), não frase.

---

## 17. Evidências de aceite

Formato por etapa: **ENTRADA → PROCESSAMENTO ESPERADO → SAÍDA ESPERADA → EVIDÊNCIA → PASS/FAIL.** A evidência é sempre um estado consultável ou uma resposta de endpoint **já existente** — nenhum endpoint novo foi criado para o aceite.

### C1 — Ingestão válida

- **Entrada:** os 11 eventos do dialeto da Feira (`§8.1`), mais as entidades cliente/produto.
- **Processamento:** adapter traduz → envelope validado → `EventRecord` persistido → `ProcessEventJob`.
- **Saída:** 1 `EventRecord` por evento canônico, `status: processed`, `rejection_reason: NULL`.
- **Evidência:** `GET /api/v1/events` e `GET /api/v1/events/{event_id}`; contadores de ingestão.
- **PASS:** todos `processed`; `rejeitados = 0`; `dead letters = 0`. **Reenvio do lote inteiro → `duplicated` = total, `accepted = 0`, e nenhum estado canônico alterado.**
- **FAIL:** qualquer `rejected`/`failed`; qualquer duplicação de efeito no reenvio.

### C2 — Tradução do adapter

- **Entrada:** eventos 1–11 no dialeto.
- **Processamento:** `Translators/` do módulo Marketplace; `event_id` derivado por **UUID v5 namespaced** (**SD-18**).
- **Saída:** exatamente os eventos canônicos de `§8.2`, com os payloads previstos.
- **Evidência:** `mkt_event_mappings`; `GET /api/v1/events` filtrado por `name`.
- **PASS:** mapeamento 1:1 com a tabela de `§8.2`, incluindo `catalog.searched` (**D-13**) e `intent_type`/`intent_strength` corretos. Reprocessar a mesma entrada produz o **mesmo** `event_id`.
- **FAIL:** qualquer divergência de nome, `intent_type`, `intent_strength` ou `subject.type`.

### C3 — Anti-Corruption Layer intacto

- **Entrada:** estado do Core ao fim do ciclo.
- **Processamento:** teste de léxico sobre `modules/Core` (F1.2), alimentado por `docs/glossary/forbidden-core-terms.txt`.
- **Saída:** zero ocorrências dos 35 termos como estrutura.
- **Evidência:** resultado do teste de léxico + inspeção de nomes de tabela, coluna, classe, rota, constante e valor de enum estrutural.
- **PASS:** 0 violações; exceções aprovadas (`cart_added`, `checkout_started`, `quote_requested`, `offer`, `contract`, `commission`) presentes **apenas como valor**. **Removido `modules/Verticals/Marketplace`, tudo compila e a suíte fica verde.**
- **FAIL:** qualquer termo proibido como estrutura; adapter não removível.

### C4 — Isolamento de tenant

- **Entrada:** credencial e usuário de `acc-outro`.
- **Saída:** `404` em toda leitura de recurso de `acc-feira`.
- **Evidência:** respostas de `GET /api/v1/customer-profiles/{id}`, `/intelligence`, `/opportunities/{id}`, `/measurement/summary`.
- **PASS:** `404` em todas; nenhum vazamento em mensagem de erro; `422 cross_tenant_reference` ao referenciar recurso alheio no corpo.
- **FAIL:** qualquer `200`, ou `403` que confirme existência.

### C5 — Estado canônico

- **Saída:** exatamente o quadro de `§8.3`.
- **Evidência:** `GET /api/v1/customers/{external_id}`, `/products/{external_id}`, `/transactions/{external_id}`, `/customer-profiles/{id}`.
- **PASS:** contagens e valores idênticos a `§8.3`; invariante `net_amount = gross_amount − discount_amount`; `Σ items.net_amount = transactions.net_amount`.
- **FAIL:** contagem divergente; invariante monetária violada.

### C6 — Features

- **Evidência:** `customer_features` do perfil nas quatro janelas.
- **PASS:** populado; **cálculo incremental ≡ recálculo completo**; `intent_not_converted_count ≥ 1`.
- **FAIL:** divergência entre incremental e completo.

### C7 — Inteligência publicável

- **Evidência:** `GET /api/v1/customer-profiles/{id}/intelligence`.
- **PASS:** `available: true`; **toda** entrada de `scores` com `reasons` não vazio; `confidence` coerente com volume/recência; `ruleset_version`, `inputs_digest`, `computed_at` preenchidos; **soma ponderada de `reasons` justifica o `value`**; nenhuma PII em `evidence`.
- **FAIL:** `reasons` vazio em qualquer score; `confidence` arbitrada; PII em `evidence`; **qualquer cálculo disparado pela leitura**.

### C8 — Cold start respeitado

- **Entrada:** perfil de fundo com 1 transação.
- **Evidência:** `GET /api/v1/customer-profiles/{id}/intelligence` do perfil de fundo.
- **PASS:** `200` com `available: false`, `reason: insufficient_data` e `detail` para `customer.rfm`. **Nenhum** score do cenário publicado abaixo do mínimo de F0.1-C.
- **FAIL:** `404` em vez de `200`; score publicado abaixo do mínimo; heurística genérica de partida.

### C9 — Opportunity detectada

- **Evidência:** `GET /api/v1/opportunities` e `GET /api/v1/opportunities/{id}`.
- **PASS:** exatamente **1** oportunidade, `type: customer`, `subtype: intent_not_converted`, com as sete perguntas respondidas (`§10.2`), `estimated_value = 200.0000`, `value_basis: customer_avg_ticket`, `valid_until = D + 14 d`, `priority_score` preenchido.
- **FAIL:** 0 ou > 1 oportunidade; tipo fora de `{customer, retention}`; campo obrigatório da anatomia ausente.

### C10 — Decisão humana

- **Evidência:** `GET /api/v1/opportunities/{id}/history`; `opportunity_reviews`; `feedback_records`; `GET /api/v1/audit`.
- **PASS:** `decision: approved` por `curator-acc`; `status: published`; `FeedbackRecord` com `score_snapshot` e `reasons_snapshot` **imutáveis**; `AuditEntry` registrada; claim concorrente → `409 claim_conflict`.
- **FAIL:** transição `scored → published` sem decisão humana; snapshot alterado por recálculo; ausência de auditoria.

### C11 — Ação registrada

- **Evidência:** `POST /api/v1/opportunities/{id}/acted`; estado da oportunidade.
- **PASS:** `status: acted`, `acted_at` preenchido.
- **FAIL:** plataforma executando a ação comercial por conta própria.

### C12 — Resultado real

- **Evidência:** `GET /api/v1/measurement/summary`.
- **PASS:** 1 impression, 1 click, 1 conversão, receita `249.9000` BRL; reenvio do mesmo `event_id` **não** duplica receita.
- **FAIL:** contagem divergente; receita duplicada; `422 missing_measurement_reference` ausente quando devido.

### C13 — Atribuição

- **Evidência:** `GET /api/v1/opportunities/{id}/outcome`; `attribution_records`.
- **PASS:** `model: last_touch`; janelas 30/7; `touchpoints` com **impression e click**; crédito na oportunidade correta. Contraprova `organic` sem touchpoint funciona.
- **FAIL:** cadeia truncada; crédito inflado; conversão órfã creditada.

### C14 — Previsão × realidade

- **Evidência:** `GET /api/v1/opportunities/{id}/outcome`; `GET /api/v1/measurement/prediction-accuracy`.
- **PASS:** `PredictionOutcome` com `predicted_value = 200.0000`, `actual_value = 249.9000`, `error = 49.9000`, `error_pct = 24.9500`, `outcome: closed_won`, `ruleset_version` preenchido. Com `predicted_value = 0`, `error_pct` é **`NULL`**. A API reporta `insufficient_sample: true` para a amostra de 1.
- **FAIL:** `error` nulo com outcome fechado; `error_pct = 0` inventado; `hit_rate` publicado sobre amostra insuficiente.

### C15 — Rastreabilidade

- **Evidência:** consulta por `correlation_id` em `event_records`, jobs, `opportunities`, `audit_entries`, `prediction_outcomes`.
- **PASS:** **um único** `correlation_id` retorna a cadeia completa; `causation_id` encadeia evento → job → oportunidade.
- **FAIL:** qualquer elo sem `correlation_id`; cadeia interrompida.

### C16 — Nenhuma PII em log

- **Evidência:** varredura da saída de log de toda a execução.
- **PASS:** zero ocorrências de `name`, `email`, `phone`, `document`, `query` ou padrões de PII; payload bruto nunca logado.
- **FAIL:** qualquer ocorrência.

### C17 — SLOs de latência

- **Evidência:** métricas de latência da execução.
- **PASS:** os quatro alvos de `§14.1` atendidos.
- **FAIL:** qualquer p95 acima da meta.

### C18 — Métricas expostas

- **Evidência:** contadores em Redis; `GET /health/ready` com resumo.
- **PASS:** as **seis** categorias de `§14.2` instrumentadas e consultáveis, com os valores de `§14.3`.
- **FAIL:** categoria ausente ou não consultável.

---

## 18. Matriz de rastreabilidade

| Etapa | Requisito arquitetural | Componente responsável | Subfase | Evidência | Métrica/SLO | Critério |
|---|---|---|---|---|---|:--:|
| Tenant e isolamento | `ARCH §10` | `Jmf\Core\Tenancy` · `TenantContext` | **F1.3** | `404` cross-tenant | — | C4 |
| Application | `ARCH §12` | `Jmf\Core\Tenancy` | **F1.4** | `applications` | — | C4 |
| Credencial de máquina | `ARCH §14`, `§15` | `ApiKey` | **F1.5** | `api_keys` | — | S1 |
| Usuários e papel `curator` | `ARCH §13` · **D-12** | `Jmf\Core\Identity` | **F1.6** | `memberships` | — | C10 |
| Autorização | `ARCH §16` | Policies por recurso | **F1.7** | Rota sem proteção quebra a suíte | — | S5 |
| Audit log | `ARCH §27` | `AuditEntry` | **F1.8** | `GET /api/v1/audit` | — | S10, C10 |
| Log e `correlation_id` | `ARCH §28` | Redator de PII | **F1.9** | Log estruturado | Plataforma | C15, C16 |
| Envelope, rate limit, idempotência HTTP | `ARCH §17`, `§23` | `IdempotencyKey` | **F1.10** | `409` em corpo divergente | p95 ≤ 300 ms | C1, C17 |
| Filas, jobs, dead letter | `ARCH §21`, `§22` | Runtime de filas | **F1.11** | Dead letters = 0 | Filas | C1 |
| Ingestão e validação | `ARCH §17` | `EnvelopeValidator` | **F2.1** | `EventRecord` | p95 ≤ 300 ms | C1 |
| Idempotência de evento | `ARCH §23` | Índice único | **F2.2** | Reenvio → `duplicated` | Ingestão | C1 |
| Catálogo fechado e schemas | `ARCH §18` | `EventSchemaRegistry` | **F2.3** | 22 nomes exatos | — | C2 |
| Processamento assíncrono | `ARCH §20` | `ProcessEventJob` | **F2.4** | `status: processed` | ≤ 30 s | C1, C5 |
| `Customer` | `ARCH §3.2` | `Jmf\Core\Canonical` | **F2.5** | `GET /customers/{id}` | — | C5 |
| `Product` | `ARCH §3.2` | `Jmf\Core\Canonical` | **F2.6** | `GET /products/{id}` | — | C5 |
| `Transaction` | `ARCH §3.2` · **D-07** | `TransactionStateMachine` | **F2.7** | Invariante monetária | — | C5 |
| `Session`, `Interaction`, `ProductInteraction`, `SearchQuery` | **D-08**, **D-09** | `Jmf\Core\Canonical` | **F2.8** | 5 `ProductInteraction` | — | C5 |
| `CustomerProfile` | `ARCH §3.1` | Identity Resolution | **F2.9** | `GET /customer-profiles/{id}` | — | C5, S3 |
| Retenção e purga | `ARCH §31` · **D-03** | `ApplyRetentionPolicyJob` | **F2.10** | `event_retention_days` | — | — |
| **Vertical Pilot Adapter** | `ARCH §5`, `§18.5` · **D-01** | `Verticals/Marketplace` | **F2.11** | `mkt_event_mappings` | — | **C2, C3** |
| Contrato de resultado e `reasons` | `ARCH §4.1` | `IntelligenceResult`, `ReasonCollection` | **F3.1** | `reasons` não vazio | Inteligência | C7 |
| Feature Store | `ARCH §4.2` | `customer_features` | **F3.2** | Incremental ≡ completo | — | C6 |
| RFM e segmentos | `ARCH §4.2` | `RfmCalculator` | **F3.3** | `customer.rfm` publicado | — | C7 |
| Lifecycle e engagement | `ARCH §4.2` | `lifecycle_rules` | **F3.4** | `lifecycle_stage: active` | — | C7, C9 |
| Churn, propensão, LTV | `ARCH §4.2` | Scorers versionados | **F3.5** | Soma de pesos justifica `value` | — | C7 |
| Leitura de inteligência | `ARCH §32` · **D-02** | Read API | **F3.6** | `available: false` no cold start | p95 ≤ 200 ms | C7, C8, C17 |
| Recomputação e debounce | — | Debounce 60 s | **F3.7** | 50 eventos → 1 recomputação | ≤ 5 min | C17 |
| Tipos de oportunidade | **D-24** | `OpportunityTypeRegistry` | **F6.1, F6.2** | `{customer, retention}` | — | C9 |
| Detecção | `ARCH §4.5` | `IntentNotConvertedDetector` | **F6.3** | 1 oportunidade | Oportunidades | C9 |
| Prioridade e valor | `ARCH §4.5` | `opportunity.priority` | **F6.4** | `estimated_value` | — | C9 |
| Ação reportada | `ARCH §4.5` | `POST /opportunities/{id}/acted` | **F6.5** | `status: acted` | — | C11 |
| Expiração | — | `ExpireOpportunitiesJob` | **F6.6** | `valid_until` | Oportunidades | — |
| Fila de revisão | `ARCH §4.5` | `review_claims` | **F7.1** | `409 claim_conflict` | — | C10 |
| Aprovar / rejeitar / ajustar | **D-12** | `opportunity_reviews` | **F7.2** | `decision: approved` | Oportunidades | C10 |
| Papel `curator` e `always_review` | **SD-20** | `opportunity_type_configs` | **F7.3** | `422 capability_not_available` | — | C10 |
| Histórico e `FeedbackRecord` | `ARCH §7.2` | `feedback_records` | **F7.4** | Snapshot imutável | — | C10 |
| Impressions e clicks | `ARCH §7.2` | `Jmf\Measurement` | **F8.1** | `measurement/summary` | Measurement | C12 |
| Conversions e revenue | `ARCH §7.2` | `Jmf\Measurement` | **F8.2** | Receita `249.9000` | Measurement | C12 |
| Attribution | `ARCH §7.3` · **D-04** | `AttributionModel` | **F8.3** | Cadeia completa | — | C13 |
| `PredictionOutcome` | `ARCH §7.4` | `RecordPredictionOutcomeAction` | **F8.4** | `error = 49.9000` | Measurement | **C14** |
| API de Measurement e **execução do cenário** | `ARCH §1.6` | `Smoke/FoundationCycleTest` | **F8.5** | Suíte verde | p95 ≤ 200 ms · Smoke < 3 min | **C1–C18** |

### 18.1 Cobertura

**Nenhuma lacuna de roadmap encontrada.** Toda etapa necessária ao cenário tem subfase responsável dentro do caminho crítico da Foundation (45 subfases, F0.1 → F8.5). Nenhuma etapa exigiu subfase nova, e nenhuma depende de F4, F5, F9 ou F10 — que estão fora do caminho crítico.

Duas dependências declaradas em `ROADMAP.md` são reafirmadas aqui:

| Dependência | Registro |
|---|---|
| **F8.5 depende de F0.4 + F2.11** | O cenário foi definido em F0.4 e **parte de eventos no dialeto da Feira**, o que exige o adapter |
| **Dados reais da Feira em volume mínimo** | Risco registrado para F3.5/F8.5. Fallback já decidido em **D-25**: gerador de eventos sintéticos **respeitando o mesmo contrato de entrada** do adapter |

---

## 19. Critérios PASS/FAIL

### 19.1 Regra de decisão

> **PASS** = as **18** condições `C1`–`C18` verdadeiras **na mesma execução**, com as fixtures de `§7` e a sequência de `§8`.
> **FAIL** = qualquer condição falsa.

**Não existe aceite parcial.** Não existe "PASS com ressalva". Uma condição falha reprova a Foundation.

### 19.2 Reprovação imediata

Cinco situações reprovam **independentemente** do resto — são invariantes que a plataforma foi construída para garantir:

| # | Situação | Por quê |
|:--:|---|---|
| **R1** | Qualquer score publicado com `reasons` **vazio** | Score sem explicação não é corrigível nem confiável — invariante de domínio |
| **R2** | Qualquer termo proibido no Core como **estrutura**, ou adapter **não removível** | É a barreira contra a reincidência do problema que motivou a reescrita |
| **R3** | Qualquer vazamento **cross-tenant** | Retroajustar isolamento é onde vazamentos nascem |
| **R4** | Qualquer **PII em log** | Log vazado é incidente |
| **R5** | Oportunidade publicada **sem decisão humana** | `always_review` é a regra da Foundation (**SD-20**) |

### 19.3 O que **não** reprova

Para evitar que o aceite seja mais rígido do que as fontes autorizam:

| Situação | Por quê não reprova |
|---|---|
| `hit_rate` ausente ou marcado `insufficient_sample` | Amostra de 1 caso; honestidade estatística é o comportamento **correto** (`§13.4`) |
| Métricas de `§14.4` fora de qualquer faixa | **Threshold não definido nas fontes**; limiares são F10.5 |
| `confidence` baixa em algum score | Score com `confidence` baixa é **preferível** a score omitido, desde que acima do volume mínimo |
| `/health/deep` ausente | **TD-17** — F10.5 |
| Ausência de MFA, convites, `ModuleActivation`, quota comercial | **TD-14** a **TD-18** — fora da Foundation |
| SLO não verificado **sob carga** | Teste de carga é **F10.2** |

---

## 20. Relação com F8.5

| | **F0.4 — esta subfase** | **F8.5** |
|---|---|---|
| Papel | **DEFINE o contrato** | **EXECUTA e VALIDA o contrato** |
| Natureza | Documental | Teste executável |
| Artefato | `docs/FOUNDATION_ACCEPTANCE.md` | **`Smoke/FoundationCycleTest`** |
| Local | `docs/` | `tests/Smoke/FoundationCycleTest` |
| Resultado | Cenário, fixtures, métricas, evidências, PASS/FAIL | 🏁 **MARCO — FOUNDATION CONCLUÍDA** |

`ROADMAP.md` F0.4 registra: *"o cenário de aceite descrito aqui **se torna** o teste `Smoke/FoundationCycleTest` de F8.5"*. E F8.5 registra, no seu escopo: *"**`Smoke/FoundationCycleTest`**: implementação executável do cenário de F0.4"*.

### 20.1 Correspondência com os 11 passos de F8.5

| Passo de F8.5 | Seção deste contrato |
|:--:|---|
| 1. Tenant, Application `type: marketplace`, API key `events:write` | `§7.1`, `§7.2` |
| 2. Enviar eventos no dialeto da Feira | `§8.1` |
| 3. Verificar tradução e que **nenhum termo do marketplace atravessou** | `§8.2`, C2, C3 |
| 4. Aguardar processamento, features e scores | `§9.1`, C6 |
| 5. Score com `reasons` não vazio e `confidence` coerente | `§9.2`, C7 |
| 6. `CustomerOpportunity` com prioridade, valor e explicação | `§10`, C9 |
| 7. Curador aprova | `§11`, C10 |
| 8. Registrar impression, click e conversão | `§13.1`, C12 |
| 9. Atribuição last-touch com cadeia completa | `§13.2`, C13 |
| 10. `PredictionOutcome` com erro calculado | `§13.3`, C14 |
| 11. Fluxo rastreável por um único `correlation_id` | `§16`, C15 |

**Cobertura: 11 de 11.** Este contrato acrescenta o que F8.5 exige nos seus próprios critérios de aceite e nas suas seções de segurança — cold start (C8), isolamento (C4), PII em log (C16), SLOs (C17) e métricas (C18) —, sem inventar etapa nova.

### 20.2 Obrigação de F8.5 sobre este documento

`ROADMAP.md` F8.5, "Documentação": **`docs/FOUNDATION_ACCEPTANCE.md` atualizado com o resultado real.** Ao executar o ciclo, F8.5 registra aqui os valores efetivamente observados — latências, contagens e `error` — ao lado dos esperados.

### 20.3 O que F0.4 **não** faz

Nenhum teste foi criado. Nenhum pseudocódigo executável. Nenhum PHP. Nenhuma implementação. Este documento é **contrato**, e contrato não executa.

---

## 21. Lacunas e decisões pendentes

### 21.1 Lacuna registrada — definição operacional de "atividade elegível" (ACP)

| | |
|---|---|
| **Situação** | **D-06** define ACP conceitualmente e remete **explicitamente** o critério de "atividade elegível" a **F10.5**. A definição operacional exata **não** está nas fontes. |
| **Impacto em F0.4** | **Nenhum.** ACP é métrica **comercial** e **não participa** do aceite técnico da Foundation (`§14.6`). |
| **Bloqueia?** | ❌ **Não.** |
| **Ação** | Registrada. Nenhuma definição foi inventada. |

### 21.2 Thresholds ausentes

Nove métricas sem número nas fontes, listadas em `§14.4`. **Avaliação: opção A** — todas podem ser definidas **sem threshold** nesta subfase, porque são limiares de **alerta operacional** cujo destino declarado é **F10.5**, fora da Foundation. **Nenhuma decisão humana necessária. Nenhuma bloqueia o aceite.**

### 21.3 Decisões humanas/arquiteturais necessárias

**Nenhuma.** Todo o cenário foi composto a partir de decisões já registradas (D-01 a D-25, SD-01 a SD-22, TD-01 a TD-19). Nenhuma questão exigiu criar arquitetura, evento, entidade, tipo de oportunidade, métrica obrigatória, threshold, responsabilidade, comportamento do Core, contrato de Measurement, vertical piloto, regra de segurança ou de multi-tenancy.

### 21.4 Inconsistências documentais encontradas

**Nenhuma nova.** As divergências detectadas em subfases anteriores permanecem registradas onde já estavam (`docs/events/README.md §12`, `GLOSSARY §13`) e **não afetam** este contrato.

Duas observações de leitura, **sem conflito de conteúdo**:

| Observação | Tratamento |
|---|---|
| `ROADMAP.md` F8.5 fala em *"detecção de `CustomerOpportunity`"* (nome de classe), enquanto `SYSTEM_DESIGN.md §8.3` usa o **valor de enum** `type: customer`. São o mesmo conceito em níveis diferentes — `GLOSSARY §3` já registra ambos. Este contrato usa o valor de enum, que é o que o teste verifica. | Sem ação |
| `ARCHITECTURE.md §28.2` e `SYSTEM_DESIGN.md §33.3` listam as métricas mínimas com redação levemente diferente (a segunda acrescenta `is_late` e *"expiradas sem ação"*). São **complementares**, não contraditórias. | `§14.2` usa a versão mais específica (`§33.3`) |

---

**Fim do `FOUNDATION_ACCEPTANCE.md` — F0.4.**

Documento vivo em um único sentido: **F8.5 acrescenta aqui o resultado real da execução.** Qualquer outra alteração — cenário, fixtures, condições ou thresholds — exige a mesma disciplina das demais fontes: decisão registrada antes da mudança.
