# Catálogo canônico de eventos — v1

**Subfase:** F0.3 — Catálogo canônico de eventos v1
**Data:** 18/08/2026
**Formato:** JSON Schema **Draft 2020-12**
**Fontes de verdade:** `ARCHITECTURE.md §18` · `SYSTEM_DESIGN.md §25`, `§26`, `§27` · `docs/GLOSSARY.md` · `ROADMAP.md` F0.3

> Este catálogo **materializa** contratos já decididos. Não redesenha evento, não inventa payload, não cria evento novo e não altera decisão existente. Onde `SYSTEM_DESIGN.md` traz o schema escrito, ele foi transcrito; onde traz a lista normativa de campos obrigatórios, ela foi materializada com os tipos das colunas canônicas correspondentes — e a tabela de `§12` diz exatamente qual é o caso de cada arquivo.

---

## 1. Objetivo

Ser **o contrato mais importante da plataforma**: o que uma aplicação externa precisa emitir para que a JMF Intelligence Platform entenda o fato, sem que a plataforma aprenda vocabulário de setor.

Escrito **antes** do código, vira teste. Escrito depois, viraria documentação desatualizada. Toda a Fase 2 depende deste diretório: o `EventSchemaRegistry` (`SYSTEM_DESIGN.md §27.1`) carrega estes arquivos na inicialização — **o contrato é arquivo versionado no repositório, não linha de banco**, porque precisa ser revisável em pull request e idêntico entre ambientes.

## 2. Estrutura de diretórios

```text
docs/events/
├── README.md                        ← este arquivo
├── v1/                              ← 23 JSON Schemas (1 envelope + 22 eventos)
│   ├── envelope.schema.json
│   ├── customer.created.schema.json
│   ├── …
│   └── signal.captured.schema.json
└── examples/                        ← 23 arquivos de exemplo (1 envelope + 22 eventos)
    ├── envelope.examples.json
    ├── customer.created.examples.json
    ├── …
    └── signal.captured.examples.json
```

**Convenção de arquivo:** `docs/events/v1/<name>.schema.json` — exatamente o caminho declarado em `SYSTEM_DESIGN.md §26.3`.
**Convenção de `$id`:** `https://jmf.local/events/v1/<name>.json` — exatamente a forma usada em `SYSTEM_DESIGN.md §26.3`.

## 3. Classes de evento

| Classe | Significado | Namespace | Quem emite | Materializada em F0.3? |
|---|---|---|---|:--:|
| **A — Canônico (Core)** | Fato universal sobre entidade canônica | sem prefixo | Aplicações externas, via tradutor vertical | ✅ **sim — 22 schemas** |
| **B — Intelligence** | Fato produzido *pela plataforma* ao interpretar | sem prefixo | Somente a plataforma (exceto `opportunity.acted`) | ❌ não — F6 |
| **C — Measurement** | Fato sobre resultado real de uma ação | sem prefixo | Aplicações + plataforma | ❌ não — F8 |
| **D — Vertical** | Fato com semântica de setor | `x.<vertical>.` | Somente o vertical dono | ❌ não — módulo dono |

### O que F0.3 **não** materializa

Nenhum schema foi criado para `score.updated`, `segment.assigned`, `opportunity.*`, `impression.recorded`, `click.recorded`, `conversion.recorded`, `revenue.recorded`, `x.marketplace.*`, `x.crm.*`, `x.insurance.*` ou qualquer outro nome fora dos 22 da classe A. Eles são citados aqui apenas para deixar a fronteira explícita.

**Teste de catálogo fechado (F2.3):** o registry do Core conterá **exatamente** estes 22 nomes. Qualquer nome fora da lista, ou com prefixo `x.`, registrado no Core **falha o build**.

## 4. Envelope

`docs/events/v1/envelope.schema.json` — transcreve `SYSTEM_DESIGN.md §25.1`.

| Campo | Tipo | Obrigatório | Regra |
|---|---|:--:|---|
| `event_id` | string UUID | ✅ | Gerado pelo produtor. Único por tenant. |
| `name` | string | ✅ | `<entidade>.<ação_no_passado>`, minúsculas. |
| `schema_version` | integer ≥ 1 | ✅ | Versão do schema **daquele nome de evento**. |
| `occurred_at` | ISO-8601 UTC | ✅ | Instante do fato **na origem**. |
| `source.application_id` | string | ✅ | Slug ou UUID da application. |
| `source.sdk` | string | ➖ | `php/1.0.0`, `adapter-feira/1.0.0`. |
| `subject.type` | enum | ✅ | `customer` · `product` · `transaction` · `session` · `signal` · `catalog`. |
| `subject.external_id` | string | ✅¹ | ¹ **Opcional quando `subject.type = catalog`.** |
| `context.session_id` | string | ➖ | Agrupa comportamento. |
| `context.channel` | enum | ➖ | `web` · `app` · `store` · `phone` · `other`. |
| `context.locale` | BCP-47 | ➖ | — |
| `context.ip_hash` | `sha256:<hex>` | ➖ | **Já chega hashado.** |
| `context.user_agent_hash` | `sha256:<hex>` | ➖ | **Já chega hashado.** |
| `payload` | object | ✅ | Validado pelo schema de `name` + `schema_version`. |
| `labels` | object | ➖ | ≤ 20 chaves, valores escalares. |
| `idempotency_key` | string ≤ 191 | ➖ | Chave alternativa de deduplicação. |
| `correlation_id` | string 26–36 | ➖ | Herda o do request quando ausente. |
| `causation_id` | string 26–36 | ➖ | `event_id` do evento que causou este. |

### Nomes de fio — normativos, não negociáveis

O nome no fio é **sempre** o da coluna esquerda. Os demais são sinônimos de prosa e **não existem no JSON**:

| Nome no fio (normativo) | Sinônimos aceitos em documentação |
|---|---|
| `schema_version` | *event version*, versão do evento — **nunca** `event_version` no JSON |
| `labels` | *metadata*, metadados — **nunca** `metadata` no JSON |
| `correlation_id` | *request id* de origem |
| `causation_id` | evento causador |

### `tenant_id` não existe no envelope

É derivado da credencial autenticada (`ARCHITECTURE.md §10.2`). Enviá-lo é **`422 tenant_id_not_allowed`**. O schema o rejeita via `additionalProperties: false`; a plataforma mapeia esse caso específico para o código dedicado.

### Vínculo `name` ↔ `subject.type`

O envelope materializa a coluna `subject.type` de `SYSTEM_DESIGN.md §26.2` como seis condicionais `if/then` agrupadas por sujeito. Um evento `customer.*` com `subject.type: product` é rejeitado pelo próprio contrato. Nomes fora da classe A passam sem restrição adicional — a fronteira de catálogo é do registry, não do envelope.

### Segurança do envelope

- `context.ip_hash` e `context.user_agent_hash` aceitam **exclusivamente** `sha256:<64 hex minúsculos>`. **IP em claro e User-Agent bruto são rejeitados pelo contrato**, não por convenção.
- `context` tem `additionalProperties: false` — não há campo livre onde PII possa entrar de contrabando.
- **A mensagem de erro aponta o campo e nunca ecoa o valor recebido** (`SYSTEM_DESIGN.md §27.2`, `§35.5`): o valor pode ser PII. Nenhum exemplo deste catálogo mostra payload bruto dentro de mensagem de erro.

## 5. Catálogo — 22 eventos da classe A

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
| **Catalog** (1) | **`catalog.searched`** | **catalog** | `query`, `results_count` |
| **Transaction** (5) | `transaction.created` | transaction | `external_id`, `kind`, `status`, `currency`, `occurred_at` |
| | `transaction.updated` | transaction | `external_id` + campo alterado |
| | `transaction.completed` | transaction | `external_id`, `kind`, `currency`, `occurred_at`, `net_amount` |
| | `transaction.cancelled` | transaction | `external_id`, `cancellation_reason` |
| | `transaction.refunded` | transaction | `external_id`, `refunded_amount` |
| **Session** (2) | `session.started` | session | `session_external_id`, `started_at` |
| | `session.ended` | session | `session_external_id`, `ended_at` |
| **Signal** (1) | `signal.captured` | signal | `source`, `signal_key`, `signal_type`, `value`, `captured_at` |

**Total: 22 schemas de evento + 1 de envelope = 23.**

> **D-13 aplicada.** O evento de busca é **`catalog.searched`**, não `product.searched`: a busca ocorre sobre o **catálogo** e não necessariamente sobre um produto específico. O grupo `product.*` tem **6** eventos e o grupo `catalog.*` tem **1** — o total permanece 22. O funil fica semanticamente limpo: `catalog.searched → product.viewed → product.intent_signaled → transaction.completed`.
>
> Consequência no contrato: `catalog.searched` é o **único** evento cujo `subject.external_id` é opcional, e seu payload **não tem** `product_external_id` — enviá-lo é erro.

## 6. Enums canônicos

Transcritos sem renomear, sem acrescentar e sem remover valor.

| Enum | Valores | Onde aparece |
|---|---|---|
| `CustomerType` | `person` · `company` | `customer.created/updated.type` |
| `LifecycleStage` | `unknown` · `prospect` · `qualified` · `active` · `recurring` · `dormant` · `lost` | `customer.*.lifecycle_stage`, `from_stage`, `to_stage` |
| `IdentityKeyType` | `email` · `phone` · `document` | `customer.identified.identity_keys[].key_type` |
| `IdentityRule` | `email` · `document` · `manual` | `customer.merged.rule` |
| `InteractionChannel` | `call` · `message` · `email` · `in_person` · `support` · `other` | `customer.interaction_recorded.channel` |
| `InteractionDirection` | `inbound` · `outbound` | `customer.interaction_recorded.direction` |
| `ProductType` | `good` · `service` · `plan` · `contract` · `procedure` | `product.created/updated.type` |
| `ProductStatus` | `active` · `archived` | `product.created/updated.status` |
| `IntentType` | `saved` · `cart_added` · `checkout_started` · `quote_requested` · `contact_requested` | `product.intent_signaled/withdrawn.intent_type` |
| `intent_strength` | inteiro **1–5** | `product.intent_signaled.intent_strength` |
| `TransactionKind` | `sale` · `service` · `subscription` · `contract` · `offer` | `transaction.*.kind` |
| `TransactionStatus` | `pending` · `confirmed` · `completed` · `cancelled` · `refunded` | `transaction.created/updated.status` |
| `cancellation_reason` | **texto livre**, normalizado por tenant (≤ 64), ex.: `no_show` | `transaction.cancelled` |
| `subject.type` | `customer` · `product` · `transaction` · `session` · `signal` · `catalog` | envelope |
| `context.channel` | `web` · `app` · `store` · `phone` · `other` | envelope |

### Campos deliberadamente **sem** enum fechado na v1

| Campo | Contrato v1 | Por quê |
|---|---|---|
| `signal.captured.signal_type` | **string livre, não vazia** (≤ 32) — **sem enum** | Fechar o vocabulário exigiria conhecer os providers, e o Core não os conhece. O tipo do sinal é **dado**, não estrutura |
| `signal.captured.value` | **escalar: `string` · `number` · `boolean`** — `object`, `array` e `null` são rejeitados | Um sinal externo pode ser volume, taxa, estado booleano ou classificação textual. Aceitar escalar cobre os quatro casos; aceitar `object`/`array` traria estrutura específica de provider para o Core |
| `transaction.cancelled.cancellation_reason` | **texto livre** (≤ 64), normalizado por tenant | É o que absorve recusa de proposta e `no_show` sem que o Core aprenda vocabulário de setor |

Abrir o tipo **não** é abrir a estrutura: `additionalProperties: false` continua valendo em todos os schemas, e nenhum campo novo é aceito.

### Vocabulário de setor como **valor** — D-10

`cart_added`, `checkout_started` e `quote_requested` são **valores** de `IntentType` e por isso são permitidos: **vocabulário como dado é aceitável; vocabulário como estrutura, não**. `cart`, `checkout` e `quote` continuam **proibidos** como conceito, classe, tabela, coluna ou nome de evento, e continuam em `docs/glossary/forbidden-core-terms.txt`. Mesma regra para `offer` e `contract` como valores de `TransactionKind`.

Todos os nomes estruturais e valores de enum deste catálogo foram conferidos contra `docs/glossary/forbidden-core-terms.txt`: **zero violações**.

## 7. `schema_version` e política de evolução

Todos os 23 schemas desta entrega são **`schema_version = 1`**. **Nenhuma v2 foi criada.**

| Mudança | Efeito |
|---|---|
| Novo campo **opcional**, compatível | **Mesma** `schema_version` |
| Remover campo · renomear · mudar tipo · tornar obrigatório um campo antes opcional | **Nova** `schema_version` |
| Convivência de versões | As duas aceitas **simultaneamente por ≥ 6 meses** |
| Publicação | `GET /api/v1/schemas` sempre reflete o disco; teste garante a equivalência |

### Como adicionar uma versão futura sem quebrar a anterior

1. Criar `docs/events/v2/<name>.schema.json` — **sem tocar** no arquivo de `v1/`.
2. Ajustar `$id` para `https://jmf.local/events/v2/<name>.json`.
3. O `EventSchemaRegistry` passa a reportar `supportedVersions(name) = [1, 2]`.
4. Marcar a v1 como *deprecated* com `sunset_at` ≥ 6 meses à frente, exposto em `GET /api/v1/schemas`.
5. Só remover a v1 **depois** do `sunset_at`, e nunca antes de o consumo cair a zero.

Um evento que chega com `schema_version` não suportada para aquele nome recebe **`422 unsupported_schema_version`** — nunca é aceito "no melhor esforço".

## 8. PII e `x-jmf-pii`

`x-jmf-pii: true` marca, **no próprio contrato**, os campos que a plataforma trata como dado pessoal. A classificação é **dado do contrato**, nunca uma lista paralela no código — que divergiria no primeiro evento novo.

O que a marca significa: o valor é **selado** antes da persistência (cifra autenticada, `SYSTEM_DESIGN.md §7.4.1`), não aparece em log, não sai por API de leitura e é indexado apenas por hash. `x-jmf-pii` é ignorado por validadores JSON Schema padrão (extensão desconhecida) e lido pelo `EventSchemaRegistry`, que o expõe em `GET /api/v1/schemas` como `pii_fields[]`.

**A implementação da cifra não pertence a F0.3.** Aqui existe apenas a declaração.

| Evento | Ponteiros marcados |
|---|---|
| `customer.created` | `/name` · `/email` · `/phone` · `/document` |
| `customer.updated` | `/name` · `/email` · `/phone` · `/document` |
| `customer.identified` | `/identity_keys/*/value` |
| `catalog.searched` | `/query` |

## 9. Identificadores

### `event_id`

Identifica **o evento**. É **imutável**, gerado pelo produtor (UUID v7 recomendado; **v5 namespaced obrigatório em adapter**, `SYSTEM_DESIGN.md §11.1.1`) e único por tenant. **Reenvio do mesmo fato conserva o mesmo `event_id`** — é isto que o torna a base principal de deduplicação.

### `idempotency_key`

**Opcional.** Mecanismo alternativo/complementar de deduplicação, para quando o produtor não controla o `event_id`. **Não substitui a identidade conceitual de `event_id`.** A implementação da idempotência pertence a **F2.2** e não a esta subfase.

### `correlation_id`

Rastreabilidade **ponta a ponta**: um único `correlation_id` reconstrói a cadeia do evento até o outcome.

```text
X-Request-Id (borda)  ──▶  correlation_id do EventRecord
                      ──▶  correlation_id do job de processamento
                      ──▶  correlation_id da Opportunity detectada
                      ──▶  correlation_id da AuditEntry da decisão humana
                      ──▶  correlation_id do PredictionOutcome
```

### `causation_id`

A **aresta**: carrega o `event_id` do evento que causou este. `correlation_id` **agrupa**; `causation_id` **encadeia**.

## 10. Exemplos

Um arquivo por evento em `docs/events/examples/`, mais `envelope.examples.json` para os casos de envelope.

```jsonc
{
  "event": "catalog.searched",
  "schema": "../v1/catalog.searched.schema.json",
  "schema_version": 1,
  "valid":   [ { "description": "…", "payload": { … } } ],
  "invalid": [ { "description": "…", "expected_error": "invalid_payload",
                 "expected_field": "payload.results_count", "payload": { … } } ]
}
```

Nos arquivos de evento, o objeto é o conteúdo de **`payload`**. Em `envelope.examples.json`, é o **envelope inteiro**. Todo exemplo inválido declara `expected_error` e, quando aplicável, `expected_field`.

**Totais:** 34 exemplos válidos (31 de payload + 3 de envelope) e 67 exemplos inválidos (55 de payload + 12 de envelope). Todo evento tem **no mínimo 1 válido e 2 inválidos**.

## 11. Códigos de erro de validação

Somente códigos já definidos nas fontes de verdade. **Nenhum código novo foi criado.**

| Código | Quando | Decidido por |
|---|---|---|
| `unknown_event` | `name` fora do catálogo, ou com prefixo `x.` no Core | **Registry**, antes de qualquer validação de payload |
| `unsupported_schema_version` | `schema_version` inexistente para aquele `name` | **Registry** |
| `invalid_payload` | Payload reprovado pelo JSON Schema do evento — campo obrigatório ausente, tipo incorreto, enum inválido, faixa numérica violada, **campo desconhecido** | **JSON Schema** do evento |
| `validation_failed` | Campo desconhecido **no envelope** (`details[].code = unknown_field`) | JSON Schema do envelope |
| `tenant_id_not_allowed` | `tenant_id` enviado no corpo | Envelope |
| `application_mismatch` | `source.application_id` divergente da credencial | Ingestão |

Fluxo normativo (`SYSTEM_DESIGN.md §27.2`):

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

### Casos de validação cobertos pelos exemplos

| # | Caso | Onde |
|---|---|---|
| 1 | Evento desconhecido → `unknown_event` | `envelope.examples.json` (`product.searched` e `x.marketplace.cart.updated`) |
| 2 | `schema_version` não suportada → `unsupported_schema_version` | `envelope.examples.json` |
| 3 | Campo obrigatório ausente → `invalid_payload` | todos os 22 arquivos de evento |
| 4 | Tipo incorreto → `invalid_payload` | `product.archived`, `transaction.updated`, `customer.interaction_recorded`; `signal.captured` cobre `value` como `object`, `array` e `null` |
| 5 | *Additional property* não permitida → `invalid_payload` | `catalog.searched`, `customer.deleted`, `product.viewed`, `session.ended`, `transaction.completed` |
| 6 | Enum inválido → `invalid_payload` | `customer.created`, `customer.merged`, `product.created`, `transaction.created`, e outros |
| 7 | `intent_strength` fora de 1–5 → `invalid_payload` | `product.intent_signaled` (acima **e** abaixo da faixa) |
| 8 | `results_count` negativo → `invalid_payload` | `catalog.searched` |
| 9 | `query` vazia → `invalid_payload` | `catalog.searched` |
| 10 | `subject` incompatível com o evento → `invalid_payload` | `envelope.examples.json` (tipo errado, `external_id` ausente fora de `catalog`, tipo fora do enum) |
| + | IP em claro e User-Agent bruto → `invalid_payload` | `envelope.examples.json` |
| + | `tenant_id` no corpo → `tenant_id_not_allowed` | `envelope.examples.json` |

## 12. Procedência de cada schema

Auditoria honesta do que é transcrição literal e o que é materialização.

| Procedência | Schemas | O que significa |
|---|---|---|
| **Transcrito de `SYSTEM_DESIGN.md §26.3`** (4) | `customer.created`, `product.intent_signaled`, `transaction.completed`, `catalog.searched` | O documento traz o schema escrito; foi copiado campo a campo, incluindo `x-jmf-pii`, padrões decimais e faixas. Só foram acrescentados `$schema`, `$id`, `title` e `description`, exigidos por F0.3 |
| **Transcrito de `SYSTEM_DESIGN.md §25.1`** (1) | `envelope` | Tabela normativa de campos, obrigatoriedade e regras, mais o vínculo `name` ↔ `subject.type` de `§26.2` |
| **Materializado** (18) | os demais eventos | `required` é **exatamente** a coluna "Payload obrigatório" de `§26.2`; os tipos e as opcionais vêm das colunas da tabela canônica correspondente em `SYSTEM_DESIGN.md §7.5` e dos padrões já fixados pelos quatro schemas transcritos (`external_id` ≤ 191, dinheiro como string decimal, moeda `^[A-Z]{3}$`, datas `date-time`) |

**Nenhum campo foi acrescentado por parecer útil.** Casos em que a fonte era estrita e o schema ficou estrito junto: `customer.deleted`, `product.archived` e `product.viewed` têm exatamente um campo; `session.*` têm exatamente dois.

**`signal.captured` — subespecificação formalmente fechada em 18/08/2026.** `SYSTEM_DESIGN.md §26.2` declara os cinco campos obrigatórios do evento mas **não** declara os tipos, e não existe enum de `signal_type` em fonte alguma. Por decisão humana, a v1 fixa: `signal_type` como **string livre não vazia**, e `value` como **escalar — `string` · `number` · `boolean`**, com `object`, `array` e `null` rejeitados. `unit` permanece opcional. Nenhum outro campo foi acrescentado.

Ponto que exigiu leitura e ficou registrado: `SYSTEM_DESIGN.md §11.1` lista `session_id` na coluna "Payload canônico" de `product.viewed` e `catalog.searched`, mas o schema de `catalog.searched` em `§26.3` tem `additionalProperties: false` **sem** essa propriedade. Prevaleceu o schema escrito — o agrupamento comportamental viaja em **`context.session_id` do envelope**, não no payload.

## 13. Validação executada

Não há validador JSON Schema instalado neste ambiente, e instalar um exigiria dependências que a subfase proíbe. A verificação foi feita com ferramentas locais:

| Verificação | Resultado |
|---|---|
| Parse JSON dos 23 arquivos | ✅ 23/23 válidos |
| `$schema` = Draft 2020-12 em todos | ✅ 23/23 |
| `$id`, `title`, `type: object`, `additionalProperties: false`, `required`, `properties` presentes | ✅ 23/23 |
| Todo item de `required` existe em `properties` | ✅ 23/23 |
| Catálogo fechado: 22 classe A, nenhum a mais, nenhum a menos | ✅ |
| `product.searched` inexistente (D-13) | ✅ |
| Nomes estruturais e valores de enum × `forbidden-core-terms.txt` | ✅ 136 nomes, **0 violações** |
| Enums × fontes de verdade | ✅ 15 conferidos, **0 divergências** |
| `x-jmf-pii` nos campos classificados | ✅ 4 eventos, ponteiros exatos |
| Exemplos válidos aceitos pelo schema | ✅ 34/34 |
| Exemplos inválidos rejeitados pelo schema | ✅ 65/65 detectáveis por schema; 2 (`unknown_event`, `unsupported_schema_version`) são decididos pelo registry, não pelo JSON Schema |

**Limitação declarada:** a validação de exemplos usou um verificador de subconjunto de JSON Schema 2020-12, restrito aos keywords efetivamente empregados (`type`, `enum`, `const`, `required`, `properties`, `additionalProperties`, `minLength`, `maxLength`, `minimum`, `maximum`, `exclusiveMinimum`, `minItems`, `maxItems`, `minProperties`, `maxProperties`, `pattern`, `format`, `items`, `allOf`, `if`/`then`/`else`). Ele **não** substitui um validador certificado. A validação com validador completo entra naturalmente em **F1.2/F2.1**, quando o ambiente PHP existir.

## 14. Fronteira desta subfase

F0.3 é **contrato documental machine-readable, não implementação**. Não existe aqui: `EventSchemaRegistry` em PHP, endpoint de ingestão, idempotência, cifra de PII, fila, migration, container, teste PHP ou qualquer código de produção. Tudo isso pertence a F1 e F2, e consumirá **estes** arquivos.
