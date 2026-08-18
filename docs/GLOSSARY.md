# JMF Intelligence Platform — Glossário e Linguagem Ubíqua

**Status:** Linguagem ubíqua oficial da plataforma
**Versão:** 1.0
**Data:** 18/08/2026
**Subfase:** F0.2 — Glossário e linguagem ubíqua
**Fontes de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md` · `ARCHITECTURE.md` v1.1.2 · `ROADMAP.md` v1.1.2 · `SYSTEM_DESIGN.md` v1.0.4 · `docs/adr/0000-product-decisions-foundation.md`
**Artefato irmão:** `docs/glossary/forbidden-core-terms.txt` — lista normativa consumida pelo teste de léxico de **F1.2**

> Este documento **não cria** conceito, entidade, enum, valor ou decisão. Ele **transcreve e organiza** o vocabulário já decidido nas fontes de verdade acima, para que um implementador consiga responder sozinho: *"esta classe, tabela ou campo pertence ao Core?"*. Onde uma tradução ainda não foi decidida, este glossário diz **`MAPEAMENTO NÃO DEFINIDO NESTA FASE`** em vez de inventar.

---

## Índice

1. [Objetivo e regras de uso](#1-objetivo-e-regras-de-uso)
2. [Core — entidades canônicas](#2-core--entidades-canônicas)
3. [Intelligence](#3-intelligence)
4. [Measurement](#4-measurement)
5. [Curadoria humana](#5-curadoria-humana)
6. [Eventos e integração](#6-eventos-e-integração)
7. [Estados e enums canônicos](#7-estados-e-enums-canônicos)
8. [Métricas comerciais — ACP](#8-métricas-comerciais--acp)
9. [Mapa de termos de vertical para termos canônicos](#9-mapa-de-termos-de-vertical-para-termos-canônicos)
10. [Termos proibidos no Core](#10-termos-proibidos-no-core)
11. [Regras de nomenclatura](#11-regras-de-nomenclatura)
12. [Referências e rastreabilidade](#12-referências-e-rastreabilidade)
13. [Pendências registradas — todas resolvidas](#13-pendências-registradas--todas-resolvidas)

---

## 1. Objetivo e regras de uso

### 1.1 Por que este documento existe

O problema que motivou a reescrita foi **vocabulário misturado**: conceitos de um setor virando estrutura de um sistema genérico. Um glossário explícito é a barreira mais barata contra a reincidência — e é o que permite decidir, sem perguntar a ninguém, que `Lead` não pode existir no Core (`ROADMAP.md` F0.2, justificativa).

### 1.2 A regra conceitual da plataforma

```text
VOCABULÁRIO DE SETOR
        ↓
traduzido pelo Vertical Adapter (Anti-Corruption Layer)
        ↓
VOCABULÁRIO CANÔNICO JMF
```

O termo estrangeiro **morre na fronteira** (`ARCHITECTURE.md §2.2`). O Core não negocia com o vertical: o vertical se adapta ao Core (padrão *Conformist*).

### 1.3 O que o Core não conhece

O Core **não conhece** PDV, CRM, corretora, marketplace, salão, afiliados, nem qualquer conceito exclusivo de uma vertical. Não conhece `Seller`, `Lead`, `Policy` (no sentido de apólice), `Appointment`, `Cart` ou `Checkout` como **conceito estrutural**.

**Não se move um termo setorial para o Core para facilitar implementação futura.** A promoção ao Core exige os **cinco critérios** de `ARCHITECTURE.md §36.3`, todos verdadeiros:

| # | Critério | Pergunta |
|---|---|---|
| 1 | Universalidade real | Consigo definir o conceito sem citar um mercado? |
| 2 | Presença multivertical | Faz sentido em **três ou mais** verticais, com semântica *idêntica*? |
| 3 | Ausência de semântica setorial | O nome sobrevive ao teste de vocabulário de `§3.3`? |
| 4 | Não representável pelo canônico existente | Já existe entidade/evento/campo que expresse isso? Se sim, **usa-se o existente**. |
| 5 | Reduz duplicação sem aumentar acoplamento | Elimina código repetido *real*, não hipotético? |

A heurística das "3 verticais" é condição **necessária, jamais suficiente**.

### 1.4 A distinção que resolve quase todos os casos — D-10

> **Vocabulário como *dado* é aceitável. Vocabulário como *estrutura* não é.**

`offer` como **valor** de `transaction.kind` é permitido. `Offer` como **classe, tabela, coluna ou evento** do Core é proibido. Esta é a decisão **D-10**, ratificada em F0.1, e é o que separa uma exceção legítima de uma violação.

### 1.5 Ordem de preferência ao encontrar uma necessidade compartilhada

1. Um **campo ou valor** em entidade canônica existente resolve? → usar o canônico (resposta correta na maioria dos casos).
2. É **comportamento de interpretação**, não de dado? → vai para um **Intelligence Domain**.
3. É sobre **resultado real de uma ação**? → vai para **Measurement**.
4. Só então: passa nos 5 critérios? → candidato ao Core.

### 1.6 Como ler cada verbete

Cada conceito relevante é definido em três linhas:

- **É** — o que o termo significa, sem circularidade e sem citar setor.
- **Não é** — o que ele explicitamente **não** significa (a linha que evita o erro).
- **Onde vive** — a que módulo/camada pertence arquiteturalmente.

Marcações de fase usadas: **[F]** = existe na Foundation · **[E]** = existe fora da Foundation (fase posterior) · **[C]** = capacidade modelada e **não** implementada.

---

## 2. Core — entidades canônicas

Fonte: `ARCHITECTURE.md §3.1`, `§3.2` · `SYSTEM_DESIGN.md §7`.

> **Regra de vocabulário do Core.** O Core só admite substantivos **universais**. Teste de primeira barreira: *"Isto faria sentido para três negócios completamente diferentes, com o mesmo significado?"* Se for preciso explicar o termo citando um setor, o conceito é do módulo.

### 2.1 Tenancy

#### Tenant

- **É:** a raiz de isolamento da plataforma — a organização contratante que é dona legal dos dados e sob a qual todo dado, configuração, regra e resultado existe. Na linguagem da LGPD, é o **controlador**; a JMF é **operadora** (`ARCHITECTURE.md §31.1`, F0.1-E).
- **Não é:** um usuário, uma aplicação, uma marca comercial nem uma unidade de negócio interna do cliente. Também não é uma conta de faturamento com plano ativo — cobrança não existe na Foundation (ver `§8`).
- **Onde vive:** `Jmf\Core\Tenancy` · tabela `tenants` · chave natural `slug`. **[F]**

**Consequência dura:** `tenant_id` nunca vem do corpo da requisição; é sempre derivado da credencial autenticada. Enviar `tenant_id` no payload é `422`, não um atalho (`ARCHITECTURE.md §10.2`).

#### Application

- **É:** um produto ou sistema conectado que pertence a **um** tenant e emite eventos em nome dele. É a origem declarada de todo dado ingerido e a unidade à qual uma credencial de máquina é vinculada.
- **Não é:** um módulo da plataforma, um cliente HTTP genérico, nem um ambiente (dev/prod). Duas instalações do mesmo software para o mesmo tenant são **duas** Applications se emitem `external_id` em espaços distintos.
- **Onde vive:** `Jmf\Core\Tenancy` · tabela `applications` · chave natural `tenant_id` + `slug`. **[F]**

#### Quotas e limites — nota de vocabulário

*Rate limit técnico* e *quota comercial* são **coisas diferentes** e o glossário não as trata como sinônimo. Ver `§8.5`.

### 2.2 Identity & Access

#### User

- **É:** uma pessoa física com identidade global na plataforma, identificada por e-mail. Participa de um ou mais tenants exclusivamente por **Membership**.
- **Não é:** um `Customer` (cliente do tenant), um ator de integração (isso é `ApiKey`) nem um papel. Um User sem membership não enxerga dado algum.
- **Onde vive:** `Jmf\Core\Identity` · tabela `users` · chave natural `email` global. **[F]**

#### Membership

- **É:** o vínculo entre um `User` e um `Tenant`, portador do **papel** que define o que aquela pessoa pode fazer dentro daquele tenant.
- **Não é:** um perfil de permissão global, nem um convite. É a *única* forma de um User ter acesso a um tenant.
- **Onde vive:** `Jmf\Core\Identity` · tabela `memberships` · chave natural `tenant_id` + `user_id`. **[F]**

#### Role (papel)

- **É:** o conjunto nomeado de capacidades de um `Membership` dentro de um tenant. Valores: `owner` · `admin` · `analyst` · `curator` · `integrator` · `viewer`.
- **Não é:** um cargo do organograma do cliente, nem um papel válido entre tenants. **Não existe papel cross-tenant** (**D-12**).
- **Onde vive:** `Jmf\Core\Identity` · enum `Role`. **[F]**

#### ApiKey

- **É:** credencial de **máquina**, sempre ligada a uma `Application`, usada para autenticação máquina-a-máquina na ingestão e leitura.
- **Não é:** credencial de pessoa (isso é `User` + sessão), nem token de portador reutilizável entre applications.
- **Onde vive:** `Jmf\Core\Identity` · tabela `api_keys` · chave natural `prefix`. **[F]**

### 2.3 Canonical Data

#### Customer

- **É:** a pessoa ou empresa atendida por um tenant, tal como registrada por **uma** Application. Carrega `lifecycle_stage` genérico, `type` (`person`/`company`) e atributos de extensão por namespace de módulo.
- **Não é:** um usuário da plataforma (`User`), não é um estágio de funil, e **não é** necessariamente uma pessoa única: o mesmo indivíduo registrado em duas Applications produz **dois** `Customer` e **um** `CustomerProfile`.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `customers` · chave natural `tenant_id` + `application_id` + `external_id`. **[F]**

**Nenhuma coluna de PII em claro.** Nome, e-mail, telefone e documento são cifrados; a busca por PII acontece exclusivamente por `CustomerIdentityKey`.

#### CustomerProfile

- **É:** a **identidade canônica resolvida** de um cliente dentro de um tenant — o perfil único que consolida um ou mais `Customer` de Applications diferentes que representam a mesma pessoa ou empresa. É a **unidade de agregação da inteligência**: features, scores e segmentos são calculados por profile, não por `Customer`.
- **Não é:** uma cópia do `Customer`, nem um agrupamento estatístico ou segmento. Também **não** atravessa tenant: o mesmo indivíduo em dois tenants é sempre dois perfis distintos, por construção (o hash de identidade tem sal por tenant).
- **Onde vive:** `Jmf\Core\Canonical` · tabelas `customer_profiles`, `customer_profile_links` · resolução em F2.9. **[F]**

> É **este** o "perfil canônico" contado pela métrica comercial **ACP** (`§8`).

#### CustomerIdentityKey

- **É:** a chave de resolução de identidade de um `Customer` — o hash HMAC de um identificador normalizado (`email`, `phone` ou `document`), com sal por tenant.
- **Não é:** o valor do identificador (que nunca é guardado em claro aqui), nem um índice de busca livre por PII.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `customer_identity_keys`. **[F]**

#### MergeRecord

- **É:** o registro auditável e **reversível** de uma unificação de perfis, guardando o estado dos vínculos antes da operação.
- **Não é:** uma exclusão. Unificar não apaga `Customer`; reescreve vínculos, e o snapshot permite desfazer com fidelidade.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `merge_records`. **[F]**

#### Product

- **É:** o item ofertável genérico de um tenant — bem, serviço, plano, contrato ou procedimento —, tal como registrado por uma Application. Tem `type`, `status`, nome normalizado, marca opcional, categoria opcional e preço de referência.
- **Não é:** estoque, preço operacional, dado fiscal, nem catálogo de terceiro. Nada disso é ingerido: dado que só serve para **operar** e nunca para **interpretar** fica fora (`ARCHITECTURE.md §1.8`).
- **Onde vive:** `Jmf\Core\Canonical` · tabela `products` · chave natural `tenant_id` + `application_id` + `external_id`. **[F]**

#### ProductCategory

- **É:** o nó de classificação hierárquica de produtos dentro de um tenant, com nome normalizado e `parent_id` opcional.
- **Não é:** uma taxonomia de mercado imposta pela plataforma, nem uma categoria de provider externo. É do tenant.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `product_categories`. **[F]**

#### Transaction

- **É:** a **troca econômica** entre o tenant e um cliente, em qualquer estágio (`status`) e de qualquer natureza (`kind`), com valores, moeda e momento de ocorrência. É a abstração universal ratificada em **D-07**.
- **Não é:** um documento, um contrato jurídico, um pagamento, nem um registro fiscal. Também não é exclusiva de "venda": um compromisso de serviço agendado e uma oferta pendente são Transactions com `kind` e `status` diferentes.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `transactions` · chave natural `tenant_id` + `application_id` + `external_id`. **[F]**

**Invariante monetária:** `net_amount = gross_amount − discount_amount`, validada no domínio.

#### TransactionItem

- **É:** a linha de uma `Transaction` — o produto (quando conhecido), a quantidade, os valores unitários e líquidos e a posição na transação.
- **Não é:** um produto, nem um registro independente: existe apenas dentro de uma Transaction e morre com ela.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `transaction_items`. **[F]**

**Invariante:** `Σ transaction_items.net_amount = transactions.net_amount` quando há itens (tolerância `0,0001`).

#### Session

- **É:** o agrupamento temporal de eventos comportamentais de uma mesma visita ou atendimento, com início, fim opcional, canal e contagem de eventos.
- **Não é:** uma sessão de autenticação de `User`, nem um vínculo obrigatório: eventos podem existir sem sessão.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `sessions` · chave natural `tenant_id` + `application_id` + `external_session_id`. **[F]**

#### Interaction

- **É:** o **contato registrado** entre a empresa e o cliente, com `channel` e `direction`, duração opcional e desfecho opcional. Promovida ao Core em **D-08** por estar presente em 5 das 6 verticais previstas com semântica idêntica.
- **Não é:** um evento comportamental sobre produto (isso é `ProductInteraction`), não é uma transação, e não é o conteúdo do contato — a plataforma registra que houve contato, não o que foi dito.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `interactions` · chave natural `tenant_id` + `application_id` + `external_id`. **[F]**

#### ProductInteraction

- **É:** o registro comportamental de um cliente **sobre um produto**: visualização, sinal de interesse graduado, ou retirada desse sinal. Guarda `kind`, `intent_type` e `intent_strength`, com rastreabilidade até o evento bruto que a originou.
- **Não é:** uma transação, nem uma intenção declarada de compra com valor econômico. É sinal, não compromisso.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `product_interactions`. **[F]**

#### SearchQuery

- **É:** o registro de uma busca feita sobre o catálogo do tenant, com o termo tratado como **PII** (cifrado) e um hash normalizado para agregação, mais a contagem de resultados.
- **Não é:** uma busca sobre um produto específico — o sujeito é o **catálogo** (**D-13**), e por isso a tabela não tem `product_id`.
- **Onde vive:** `Jmf\Core\Canonical` · tabela `search_queries` · evento canônico `catalog.searched`. **[F]**

#### ExternalSignal (também citado como **Signal**)

- **É:** um sinal originado **fora** da empresa — palavra-chave, hashtag, busca pública, catálogo, fonte pública ou provider autorizado — capturado com origem, chave de sinal e instante de captura.
- **Não é:** um evento de um cliente do tenant (isso é *internal signal*), nem um dado de um provider específico modelado como estrutura: a fonte é **valor**, nunca classe no Core.
- **Onde vive:** `Jmf\Core\Canonical` (entidade) / `Jmf\Intelligence\Market` (interpretação) · tabela `external_signals` · chave natural `tenant_id` + `source` + `signal_key` + `captured_at` · evento `signal.captured`. **[F]** como entidade; interpretação em F4 **[E]**.

#### Identity Resolution

- **É:** o processo determinístico que decide quais `Customer` representam a mesma pessoa/empresa e os vincula a um `CustomerProfile`, por regra declarada (`email`, `document` ou `manual`).
- **Não é:** deduplicação probabilística, nem casamento entre tenants. Regra: **nenhuma unificação atravessa tenant**, mesmo com e-mail idêntico.
- **Onde vive:** `Jmf\Core\Canonical` · F2.9. **[F]**

### 2.4 Ingestion e Platform Services

#### EventRecord

- **É:** o registro **imutável** de um evento ingerido — envelope, payload (com PII selada), status de processamento, tentativas, motivo de rejeição e identificadores de correlação. É a memória bruta da plataforma.
- **Não é:** o evento de domínio interno, nem uma entidade canônica: é o registro *do fato de ter recebido* algo.
- **Onde vive:** `Jmf\Core\Ingestion` · tabela `event_records` · chave natural `tenant_id` + `event_id`. **[F]**

#### AuditEntry

- **É:** o registro **append-only** de uma ação relevante — quem fez, o quê, sobre qual recurso, quando, com que resultado.
- **Não é:** log de aplicação, nem métrica. Log é diagnóstico e expira em 90 dias; auditoria é prova e vive 5 anos.
- **Onde vive:** `Jmf\Core\Platform` · tabela `audit_entries`. **[F]**

#### Outbox

- **É:** o mecanismo que garante que um evento de domínio só seja publicado se a transação que o gerou tiver sido efetivada.
- **Não é:** uma fila de trabalho (isso é a *queue*), nem um buffer de retentativa de HTTP.
- **Onde vive:** `Jmf\Core\Platform`. **[F]**

#### Dead Letter

- **É:** o destino visível de um evento ou job que falhou definitivamente, preservando causa e conteúdo para diagnóstico e reprocessamento.
- **Não é:** descarte. **Falha silenciosa nunca é aceitável** — o que foi adiado (**TD-19**) é a ergonomia de operar em massa, não a capacidade de enxergar o problema.
- **Onde vive:** `Jmf\Core\Platform` · tabelas `dead_letter_events`, `dead_letter_jobs`. **[F]**

#### Feature Flag

- **É:** chave de plataforma que habilita ou desabilita uma capacidade **por ambiente**.
- **Não é:** configuração comercial por tenant — flag por tenant é dívida declarada (**TD-06**).
- **Onde vive:** `Jmf\Core\Platform`. **[F]**

---

## 3. Intelligence

Fonte: `ARCHITECTURE.md §4` · `SYSTEM_DESIGN.md §8`.

#### Intelligence

- **É:** a **interpretação** de dados canônicos já ingeridos, produzindo resultados determinísticos, versionados e explicáveis. É o que a plataforma faz **além** de armazenar.
- **Não é:** operação do negócio, relatório, dashboard nem Machine Learning. **Zero subfases da Foundation usam ML** — ele só se torna viável depois que houver histórico auditável de acerto e erro.
- **Onde vive:** `Jmf\Intelligence\*`. **[F]**

#### Intelligence Domain

- **É:** um contexto de interpretação com o **mesmo esqueleto** de todos os outros: *inputs canônicos → feature builders → feature store → scorers/rules versionados → outputs (score + reasons + confidence) → read API + eventos de domínio*. São quatro: **Customer**, **Product**, **Market** e **Opportunity**.
- **Não é:** um módulo vertical, nem um lugar para guardar dado bruto. Um domínio **nunca** lê tabela interna de outro domínio — consome contrato publicado.
- **Onde vive:** `Jmf\Intelligence\{Customer,Product,Market,Opportunity}`. **[F]** (Customer e Opportunity na Foundation; Product e Market em F4/F5 **[E]**)

#### Score

- **É:** o resultado numérico normalizado de uma interpretação sobre um sujeito, sempre acompanhado de `confidence`, `reasons[]`, `ruleset_version`, `inputs_digest` e marcas de frescor (`computed_at`, `valid_until`).
- **Não é:** um número solto, uma probabilidade estatística garantida, nem um valor calculado sob demanda na leitura. **Leitura nunca calcula** (**D-02**): sem resultado utilizável, a API responde `200` com `available: false` + `reason`.
- **Onde vive:** tabela única `intelligence_results`, compartilhada por todos os domínios. **[F]**

> **Sem `reasons` não existe resultado publicável.** É invariante de domínio, não campo opcional.

#### Score Type

- **É:** o identificador estável do **tipo** de interpretação (ex.: `customer.churn_risk`, `customer.rfm`, `opportunity.priority`), que determina sujeito, escala e ruleset aplicável.
- **Não é:** uma coluna, uma classe por score, nem um valor fechado no Core: novos tipos entram pelo `ScoringRegistry` **sem alterar o Core**.
- **Onde vive:** coluna `intelligence_results.score_type` + `ScoringRegistry`. **[F]**

#### Confidence

- **É:** o grau de sustentação do resultado, no intervalo `0–1`, derivado de **volume e recência** dos dados que o alimentaram.
- **Não é:** probabilidade de acerto, nem margem de erro estatística. Também não é um substituto de silêncio: abaixo do **volume mínimo por `score_type`** (fechado em F0.1, bloco F0.1-C), o correto é **não publicar**, e não publicar com confiança baixa.
- **Onde vive:** coluna `intelligence_results.confidence`. **[F]**

#### Reason

- **É:** um fator explicativo estruturado de um resultado: `{code, label, direction (+/−), weight, evidence}`. O `label` é legível por humano de negócio; a `evidence` contém apenas números, datas, ids internos e agregados.
- **Não é:** texto livre de justificativa, nem lugar para PII — há teste explícito proibindo PII em `evidence`. Reasons **negativos são obrigatórios quando existem**.
- **Onde vive:** JSON em `intelligence_results.reasons` e `opportunities.reasons`. **[F]**

#### ReasonCollection

- **É:** o Value Object que agrega os `Reason` de um resultado e **recusa a construção quando a lista está vazia**. É a materialização em código da regra "sem explicação não há resultado".
- **Não é:** um array simples, nem uma lista opcional.
- **Onde vive:** `Domain/` dos módulos de Intelligence, `final readonly`. **[F]**

#### Ruleset

- **É:** o conjunto **declarativo e versionado** de regras, pesos e limiares que produz um score — arquivo de configuração do domínio + classe de avaliação.
- **Não é:** lógica espalhada em controller ou job. Trocar o peso de uma regra é mudança de configuração **mais** nova versão, nunca edição silenciosa.
- **Onde vive:** `Config/` do domínio + tabela `ruleset_versions`. **[F]**

#### Ruleset Version

- **É:** a identificação imutável da versão de ruleset que produziu um resultado, com status (`active` · `superseded` · `candidate`) e escopo (plataforma ou tenant).
- **Não é:** um número de release da aplicação. Resultado antigo **nunca** é reescrito quando a versão muda — a comparação entre versões é o insumo da calibração.
- **Onde vive:** tabela `ruleset_versions`; coluna `ruleset_version` em todo resultado. **[F]**

**Resolução:** ruleset do tenant, se `active`; senão o de plataforma.

#### Feature

- **É:** uma agregação **determinística** calculada a partir de dados canônicos (recência, frequência, valor monetário, ticket médio, intervalo médio, diversidade, engajamento por canal, contagens de sinal), servindo de insumo ao scoring.
- **Não é:** dado bruto, nem resultado de inteligência. Features **não contêm PII** — é por isso que sobrevivem à anonimização do titular.
- **Onde vive:** Feature Store de cada domínio · tabela `customer_features` (e equivalentes). **[F]**

**Reconciliação obrigatória:** cálculo incremental e recálculo completo precisam convergir para o mesmo valor.

#### Feature Snapshot

- **É:** o registro **temporal imutável** do valor de uma métrica em um instante, para que série histórica e tendência sejam possíveis. Correção não sobrescreve: gera nova versão.
- **Não é:** um cache do valor atual, nem uma tabela mutável de agregados.
- **Onde vive:** Market Intelligence (`signal_snapshots`) e Analytics (`platform_metric_snapshots`). **[E]**

#### Feature Window

- **É:** a janela temporal de cálculo de uma feature. Valores: `d30` · `d90` · `d365` · `all`.
- **Não é:** janela de atribuição (isso é `§4`), nem janela de retenção de dado.
- **Onde vive:** coluna `window` das tabelas de feature. **[F]**

#### Segment

- **É:** a classificação de um `CustomerProfile` em uma faixa comportamental nomeada, derivada de features por definição declarativa e configurável por tenant.
- **Não é:** um grupo criado manualmente para campanha, nem uma comparação entre tenants — **os quintis são calculados dentro do tenant**; comparar clientes entre tenants seria vazamento estatístico.
- **Onde vive:** `Jmf\Intelligence\Customer` · `segment_definitions` · score `customer.segment`. **[F]**

#### Opportunity

- **É:** um registro estruturado, produzido a partir de inteligência **já calculada**, representando uma condição acionável, explicável e mensurável, que pode ser submetida à decisão humana e cujo resultado real é rastreado até o fim. Responde obrigatoriamente a sete perguntas: **WHAT** (`type`, `title`, `summary`), **WHY** (`reasons[]`, `ruleset_version`, `evidence[]`), **WHO** (`subject_type`, `subject_id`, relações), **WHEN** (`urgency`, `valid_until`, `detected_at`), **VALUE** (`estimated_value`, `currency`, `value_basis`), **ACTION** (`recommended_action`, `action_channel`, `action_payload`) e **RESULT** (`outcome`, `measured_result_id`).
- **Não é:** uma recomendação sem explicação, um alerta, uma tarefa de CRM, nem uma ação executada — **a plataforma nunca executa a ação comercial**. Também **nunca nasce de score não publicado** (**D-02**).
- **Onde vive:** `Jmf\Intelligence\Opportunity` · tabela `opportunities`. **[F]**

#### Opportunity Type

- **É:** a categoria registrável de uma oportunidade. **Na Foundation existem exatamente dois:** `customer` e `retention` (**D-24** + revisão v1.1 do ROADMAP). Subtipos de `customer`: `reactivation` · `intent_not_converted`.
- **Não é:** um catálogo fechado no Core — um módulo pode registrar um tipo novo pelo `OpportunityTypeRegistry` sem alterar o Core. Tipos dependentes de F4/F5 **não existem** na Foundation, nem como valor de enum, nem como classe vazia.
- **Onde vive:** coluna `opportunities.type` + `opportunity_type_configs` + registry. **[F]**

#### Opportunity Score / Priority

- **É:** o resultado de inteligência cujo sujeito é a **própria oportunidade** (`score_type: opportunity.priority`), materializado em `opportunities.priority_score`, que ordena a fila de trabalho humano.
- **Não é:** o valor estimado da oportunidade (`estimated_value`), nem a urgência (`urgency`). São três coisas distintas: **prioridade** ordena, **valor** dimensiona, **urgência** classifica o prazo.
- **Onde vive:** `intelligence_results` (sujeito `opportunity`) + coluna `opportunities.priority_score`. **[F]**

#### Urgency

- **É:** a classificação qualitativa do prazo de uma oportunidade: `low` · `medium` · `high` · `critical`.
- **Não é:** prioridade calculada, nem SLA contratual.
- **Onde vive:** coluna `opportunities.urgency`. **[F]**

#### Prediction

- **É:** a afirmação verificável que a plataforma faz sobre o futuro ao publicar um score ou uma oportunidade — com valor previsto, instante e janela de verificação.
- **Não é:** uma estimativa informal. Toda predição nasce com o compromisso de ser confrontada com a realidade.
- **Onde vive:** conceito realizado em `prediction_outcomes` (Measurement). **[F]**

#### Prediction Outcome

- **É:** o confronto registrado entre **o que foi previsto** e **o que de fato aconteceu**: `predicted_value`, `actual_value`, `error`, `error_pct`, janela e status (`pending` · `closed_won` · `closed_lost` · `expired`).
- **Não é:** o resultado comercial em si (isso é `Conversion`), nem uma métrica de vaidade. `error_pct` é **`NULL`** quando o previsto é zero — divisão por zero não vira `0` inventado.
- **Onde vive:** `Jmf\Measurement` · tabela `prediction_outcomes`. **[F]**

> **É esta tabela que fecha o ciclo da Foundation.** O critério de F8.5 — *"o sistema consegue dizer se a previsão estava certa"* — é uma linha aqui com `error` preenchido.

---

## 4. Measurement

Fonte: `ARCHITECTURE.md §7` · `SYSTEM_DESIGN.md §9`.

#### Measurement

- **É:** a camada estrutural que **mede o resultado da inteligência** — exibição, clique, conversão, receita, atribuição, previsão × realidade e feedback humano —, fechando o laço que permite calibrar rulesets.
- **Não é, e isto é normativo:** **Measurement não executa venda, não emite cobrança, não paga comissão e não opera o negócio.** Ele **mede**. A responsabilidade de `Measurement & Attribution` exclui explicitamente "emitir cobrança ou pagar comissão" (`ARCHITECTURE.md §2.1`).
- **Onde vive:** `Jmf\Measurement`. **[F]**

#### Impression

- **É:** o registro de que uma oportunidade ou recomendação **foi exibida**, com canal, contexto sem PII e instante.
- **Não é:** um clique, nem evidência de interesse. Exibir não é engajar.
- **Onde vive:** tabela `impressions`. **[F]**

**Invariante:** ao menos um entre `opportunity_id` e `recommendation_id` é obrigatório.

#### Click

- **É:** o registro de interação com uma oportunidade ou recomendação exibida, com origem, destino hasheado e sessão.
- **Não é:** conversão. Também **não é** o conceito "clique de afiliado": isso é um `Click` com `channel: affiliate` — a palavra "afiliado" é **valor de dado**, nunca conceito de plataforma.
- **Onde vive:** tabela `clicks`. **[F]**

#### Conversion

- **É:** o registro do **resultado econômico real** relatado ou observado, com tipo, valor, moeda, canal e, quando o resultado ocorre na plataforma, o vínculo com a `Transaction` correspondente.
- **Não é:** a `Transaction` em si (uma é fato canônico do negócio, a outra é fato de medição), nem crédito de atribuição — atribuir é um passo separado e posterior.
- **Onde vive:** tabela `conversions`. **[F]**

#### Revenue

- **É:** a receita associada a uma conversão, decomposta em bruta, líquida e comissão, com moeda e instante.
- **Não é:** faturamento da JMF (ver `§8`), nem contas a receber do tenant.
- **Onde vive:** tabela `revenue_records`. **[F]**

#### Commission

- **É:** **métrica genérica** de receita de terceiro, registrada como valor em `revenue_records`.
- **Não é:** regra de comissionamento de um provider específico — isso pertence ao módulo Affiliate, fora deste roadmap. É exceção declarada ao vocabulário proibido (`§10.3`).
- **Onde vive:** coluna `revenue_records.commission`, em `Jmf\Measurement`. **[F]**

#### Touchpoint

- **É:** cada ponto de contato registrado na cadeia que antecede uma conversão — tipo (`impression`/`click`), identificador, oportunidade, canal, instante e idade em horas.
- **Não é:** o vencedor da atribuição. **A cadeia inteira é gravada mesmo com last-touch**, e é isso que permite trocar o modelo de atribuição depois sem migration e sem reprocessar.
- **Onde vive:** JSON `attribution_records.touchpoints`. **[F]**

#### Attribution

- **É:** a decisão registrada de **a que** creditar uma conversão, com modelo aplicado, janelas usadas, cadeia completa de touchpoints e distribuição de crédito.
- **Não é:** uma opinião nem um número inflável. Conversão sem nenhum touchpoint na janela é registrada como `model: organic`, sem crédito — inflar atribuição é o modo mais fácil de uma plataforma de inteligência mentir para si mesma.
- **Onde vive:** tabela `attribution_records` · modelo `last_touch` · `organic` na Foundation; `first_touch`, `linear`, `time_decay`, `data_driven` são **[C]**. **[F]**

#### Attribution Window

- **É:** o prazo dentro do qual um touchpoint ainda pode receber crédito por uma conversão. **Padrões (D-04): 30 dias** para conversão e **7 dias** para click, **configuráveis por tenant**.
- **Não é:** retenção de dado (**D-03**: 180 dias para evento bruto), nem `Feature Window`.
- **Onde vive:** colunas `conversion_window_days` e `click_window_days` de `attribution_records`. **[F]**

#### Feedback (FeedbackRecord)

- **É:** o registro imutável da decisão humana sobre uma oportunidade **com o snapshot exato do que o humano viu no instante da decisão** — score, confidence, prioridade, reasons e ruleset vigentes —, mais os valores antes e depois quando houve ajuste.
- **Não é:** a decisão em si (isso é `Review Decision`, na curadoria), nem um comentário. É insumo de **calibração**, e por isso vive em Measurement, não em Curadoria.
- **Onde vive:** `Jmf\Measurement` · tabela `feedback_records` · retenção de 5 anos. **[F]**

**Um registro por decisão, não por oportunidade:** uma oportunidade `adjusted` e depois `approved` tem **duas** linhas.

---

## 5. Curadoria humana

Fonte: `ARCHITECTURE.md §4.5` · `SYSTEM_DESIGN.md §8.3.3` · **D-12**, ratificada em F0.1.

> **D-12 — preservada integralmente.** A curadoria da Foundation é operada **pelo próprio tenant**, por meio do papel `curator`. A JMF **não** opera curadoria como serviço na Foundation. **Não existe curadoria cross-tenant** — nem papel, nem coluna, nem caminho de código.

#### Curator

- **É:** o papel (`Role: curator`) atribuído a um `User` **dentro de um tenant**, que o autoriza a reservar, aprovar, rejeitar e ajustar oportunidades daquele tenant.
- **Não é:** um operador da JMF, um revisor externo, nem um papel com alcance entre tenants. Um curador vê as **próprias** estatísticas, não as da equipe.
- **Onde vive:** enum `Role`, em `Jmf\Core\Identity`; capacidade exercida em `Jmf\Intelligence\Opportunity`. **[F]**

#### Review Queue (fila de revisão)

- **É:** o conjunto ordenado de oportunidades em `pending_review` aguardando decisão humana no tenant, ordenado por prioridade.
- **Não é:** uma fila de mensageria (isso é *queue* de jobs), nem uma caixa de entrada compartilhada entre tenants.
- **Onde vive:** `Jmf\Intelligence\Opportunity`, F7.1. **[F]**

#### Review Claim

- **É:** a **reserva temporária** de uma oportunidade por um curador, com prazo de expiração, que impede que duas pessoas decidam sobre o mesmo item ao mesmo tempo. Status: `active` · `released` · `expired`.
- **Não é:** uma decisão, nem uma atribuição permanente de responsável. Claim vencido é colhido e liberado; ele não bloqueia o trabalho de ninguém.
- **Onde vive:** tabela `review_claims` · unicidade estrutural de **um** claim ativo por oportunidade. **[F]**

> ⚠️ O termo `claim` está na lista de proibidos do **Core** (`§10`). Ele é legítimo aqui porque `review_claims` vive em `Jmf\Intelligence\Opportunity`, **fora** de `modules/Core` — que é o escopo da proibição.

#### Review Decision

- **É:** a decisão humana registrada sobre uma oportunidade, com autor, instante, motivo controlado quando aplicável e o antes/depois quando houve ajuste. Valores: `approved` · `rejected` · `adjusted`.
- **Não é:** um estado da oportunidade — decisão e estado são coisas diferentes, e o histórico é **multi-linha**: uma oportunidade pode ter várias decisões ao longo do tempo.
- **Onde vive:** tabela `opportunity_reviews`. **[F]**

**`RejectionReasonCode`** (obrigatório em `rejected`, lista controlada, não texto livre): `not_relevant` · `wrong_customer` · `bad_timing` · `value_overestimated` · `already_handled` · `data_incorrect` · `other`.

#### Approved

- **É:** a decisão humana de que a oportunidade é válida como está. Habilita a transição para `published`.
- **Não é:** publicação. Aprovar e publicar são passos distintos no ciclo de vida.

#### Rejected

- **É:** a decisão humana de que a oportunidade **não** deve ser usada, sempre acompanhada de `reason_code` controlado.
- **Não é:** exclusão. A oportunidade rejeitada permanece, com sua explicação, como dado de calibração.

#### Adjusted

- **É:** a decisão humana que **altera** a oportunidade (tipicamente valor ou ação recomendada) preservando `changes_before` e `changes_after`. Pode ser seguida de `approved`.
- **Não é:** uma correção silenciosa — o que mudou fica registrado.

#### Published

- **É:** o estado em que a oportunidade se torna visível e consumível pela aplicação do tenant.
- **Não é:** ação executada (isso é `acted`), nem resultado (isso é `measured`).

> **Regra da Foundation:** `publication_mode` admite **somente `always_review`**. Toda oportunidade `scored` vai para `pending_review`. `auto` e `auto_with_limits` estão modelados e **não são ativáveis** (`422 capability_not_available`) — nenhuma transição `scored → published` ocorre na Foundation sem humano.

---

## 6. Eventos e integração

Fonte: `ARCHITECTURE.md §18` · `SYSTEM_DESIGN.md §7.4`, `§14`.

#### Event (evento)

- **É:** um **fato consumado** sobre uma entidade, nomeado no passado, emitido por uma Application ou pela plataforma.
- **Não é:** um comando, uma intenção ou uma requisição. Evento descreve o que **já** aconteceu.
- **Onde vive:** contrato público da plataforma. **[F]**

#### EventEnvelope (envelope canônico)

- **É:** a estrutura fixa que transporta todo evento: `event_id`, `name`, `schema_version`, `occurred_at`, `source`, `subject`, `context`, `payload`, `labels` e `idempotency_key`.
- **Não é:** o lugar do `tenant_id` — **`tenant_id` não aparece no envelope**, é derivado da credencial autenticada. Também não é lugar de PII livre: `ip_hash` e `user_agent_hash` já chegam hasheados.
- **Onde vive:** contrato de ingestão, especificado formalmente em **F0.3**. **[F]**

#### Classes de evento

| Classe | Significado | Onde vive | Quem emite |
|---|---|---|---|
| **A — Canônico (Core)** | Fato universal sobre entidade canônica | Catálogo do Core | Aplicações externas, via tradutor do vertical |
| **B — Intelligence** | Fato produzido *pela plataforma* ao interpretar | Catálogo do domínio | Somente a plataforma |
| **C — Measurement** | Fato sobre resultado real de uma ação | Catálogo do Measurement | Aplicações externas + plataforma |
| **D — Vertical** | Fato com semântica de setor | Namespace `x.<vertical>.*` | Somente o vertical dono |

#### Catálogo canônico da classe A — 22 eventos

| Grupo | Eventos | Qtd. |
|---|---|:--:|
| **Customer** | `customer.created`, `customer.updated`, `customer.identified`, `customer.stage_changed`, `customer.interaction_recorded`, `customer.merged`, `customer.deleted` | 7 |
| **Product** | `product.created`, `product.updated`, `product.archived`, `product.viewed`, `product.intent_signaled`, `product.intent_withdrawn` | 6 |
| **Catalog** | `catalog.searched` | 1 |
| **Transaction** | `transaction.created`, `transaction.updated`, `transaction.completed`, `transaction.cancelled`, `transaction.refunded` | 5 |
| **Session** | `session.started`, `session.ended` | 2 |
| **Signal** | `signal.captured` | 1 |
| | **Total** | **22** |

**Classe B:** `score.updated`, `segment.assigned`, `opportunity.detected`, `opportunity.published`, `opportunity.reviewed`, `opportunity.acted`, `opportunity.expired`, `opportunity.outcome_recorded`.
**Classe C:** `impression.recorded`, `click.recorded`, `conversion.recorded`, `revenue.recorded`.
**Classe D:** `x.<vertical>.<entidade>.<ação>` — vive no módulo, alimenta o módulo e **nunca** altera estado canônico diretamente.

#### Identificadores — definições normativas

| Termo | É | Não é | Onde vive |
|---|---|---|---|
| **`event_id`** | Identificador único do evento, **gerado pelo produtor**, imutável. É a base da deduplicação de ingestão. | Não é id interno da plataforma, nem chave de negócio. Um reenvio do mesmo fato tem o **mesmo** `event_id`. | Envelope + `event_records` (único por `tenant_id` + `event_id`) **[F]** |
| **`external_id`** | Identificador da entidade **no sistema de origem**, usado como chave natural do canônico junto de `tenant_id` + `application_id`. | Não é global: o mesmo `external_id` em duas Applications são duas entidades distintas. Não é PII. | `customers`, `products`, `transactions`, `interactions` **[F]** |
| **`idempotency_key`** | Chave **opcional** declarada pelo emissor para que o reenvio de uma operação não produza efeito duplicado, com janela de 24 h e replay da resposta original. | Não é `event_id`. Mesma chave com corpo diferente é **`409 Conflict`**, não sobrescrita. | Envelope, `event_records`, `idempotency_keys` **[F]** |
| **`correlation_id`** | Identificador que amarra **todo o rastro** de uma mesma operação ponta a ponta — request, eventos, jobs, decisões. Herda o do request quando ausente. | Não é `event_id`, não identifica um evento; identifica uma **história**. | Envelope, `event_records`, jobs, auditoria **[F]** |
| **`causation_id`** | O `event_id` **do evento que causou** este evento. É o que reconstrói a cadeia de causa e efeito. | Não é `correlation_id` (que agrupa) — este **encadeia**. | `event_records.causation_id` **[F]** |
| **`tenant_id`** | Raiz de isolamento presente em **toda** tabela multi-tenant e derivado **sempre** da credencial. | **Nunca** vem do corpo da requisição. Enviar no payload é `422`. | Todas as tabelas do Core **[F]** |
| **`application_id`** | Origem declarada do dado dentro de um tenant. | Não é o tenant, nem um ambiente. | `event_records` e entidades canônicas **[F]** |

#### schema_version

- **É:** a versão do contrato de um evento, por nome de evento. Mudança **aditiva** mantém a versão; mudança **quebrante** cria nova versão, com as duas aceitas simultaneamente por no mínimo 6 meses.
- **Não é:** a versão da API (`/api/v1`), nem a versão do ruleset.
- **Onde vive:** envelope + `EventSchemaRegistry`. **[F]**

#### Vertical Adapter (Anti-Corruption Layer)

- **É:** o tradutor que converte o vocabulário de um produto externo em vocabulário canônico, gravando opcionalmente o evento `x.<vertical>.*` no próprio módulo.
- **Não é:** um lugar para regra de inteligência, nem um atalho para escrever direto em tabela do Core. É a barreira que impede a reincidência do problema original — e só é verificável com uma vertical real (F2.11).
- **Onde vive:** `modules/Verticals/<Nome>/Translators/`. **[F]** — exatamente **um** adapter na Foundation (Marketplace / Feira Esquerda Livre, **D-01**).

---

## 7. Estados e enums canônicos

> **Valores transcritos das fontes de verdade, sem criação, renomeação ou simplificação.** As seis listas de `§7.1` a `§7.6` foram conferidas termo a termo entre `ARCHITECTURE.md §18.4` e `SYSTEM_DESIGN.md §7.5` — **sem divergência**.

### 7.1 `customer.lifecycle_stage` — `LifecycleStage`

`unknown` · `prospect` · `qualified` · `active` · `recurring` · `dormant` · `lost`

**Absorve:** lead, prospect, cliente ativo, cliente perdido. É este enum que torna a palavra "lead" desnecessária no Core.
**Extensível por tenant.** Dormência é **relativa ao próprio cliente**, não um número fixo de dias.

### 7.2 `transaction.status` — `TransactionStatus`

`pending` · `confirmed` · `completed` · `cancelled` · `refunded`

**Absorve:** cotação, proposta, pedido, venda, contrato emitido.
**Máquina de estados normativa** — transição fora dela é `422 invalid_state_transition`; repetir o estado atual é **no-op idempotente com `200`**:

| De ↓ / Para → | pending | confirmed | completed | cancelled | refunded |
|---|:--:|:--:|:--:|:--:|:--:|
| **pending** | no-op | ✅ | ✅ | ✅ | ❌ |
| **confirmed** | ❌ | no-op | ✅ | ✅ | ❌ |
| **completed** | ❌ | ❌ | no-op | ❌ | ✅ |
| **cancelled** | ❌ | ❌ | ❌ | no-op | ❌ |
| **refunded** | ❌ | ❌ | ❌ | ❌ | no-op |

### 7.3 `transaction.kind` — `TransactionKind`

`sale` · `service` · `subscription` · `contract` · `offer`

**Absorve:** venda de balcão, atendimento, plano recorrente, contrato de longa duração, oferta pendente.
`offer` é **exceção declarada** ao vocabulário proibido: é permitido como **valor**, jamais como estrutura (`§10.3`).

### 7.4 `product.intent_signaled.intent_type` — `IntentType`

`saved` · `cart_added` · `checkout_started` · `quote_requested` · `contact_requested`

**Absorve:** favorito, carrinho, início de finalização, pedido de cotação, pedido de contato.

### 7.5 `product.intent_signaled.intent_strength`

Inteiro de **`1` a `5`** — gradação de interesse comparável entre verticais.

**Mapa padrão `intent_type → intent_strength`** (sobrescrevível por tenant):

| `intent_type` | força |
|---|:--:|
| `saved` | 2 |
| `contact_requested` | 3 |
| `quote_requested` | 3 |
| `cart_added` | 4 |
| `checkout_started` | 5 |

### 7.6 `customer.interaction_recorded.channel` — `InteractionChannel`

`call` · `message` · `email` · `in_person` · `support` · `other`

**Absorve:** atendimento, contato, interação comercial.

### 7.7 Demais enums já existentes — transcritos para consulta

> Nenhum enum novo foi criado. Esta tabela apenas reúne o que já está definido em `SYSTEM_DESIGN.md`, para que o vocabulário fique em um só lugar.

| Enum | Valores | Onde |
|---|---|---|
| `CustomerType` | `person` · `company` | `customers.type` |
| `IdentityKeyType` | `email` · `phone` · `document` | `customer_identity_keys.key_type` |
| `IdentityRule` | `email` · `document` · `manual` | resolução de identidade |
| `MergeStatus` | `applied` · `reverted` | `merge_records.status` |
| `ProductType` | `good` · `service` · `plan` · `contract` · `procedure` | `products.type` |
| `ProductStatus` | `active` · `archived` | `products.status` |
| `InteractionDirection` | `inbound` · `outbound` | `interactions.direction` |
| `ProductInteractionKind` | `view` · `intent` · `withdrawal` | `product_interactions.kind` |
| `transaction.cancellation_reason` | **livre**, normalizado por tenant (ex.: `no_show`) | `transactions.cancellation_reason` |
| `EventStatus` | `received` · `processing` · `processed` · `rejected` · `failed` | `event_records.status` |
| `EventRejectionReason` | `unknown_event` · `unsupported_schema_version` · `invalid_payload` · `unknown_subject` · `application_mismatch` · `tenant_suspended` · `handler_error` | `event_records.rejection_reason` |
| `Role` | `owner` · `admin` · `analyst` · `curator` · `integrator` · `viewer` | `memberships` |
| `ScoreSubjectType` | `customer` · `customer_profile` · `product` · `market_signal` · `opportunity` | `intelligence_results.subject_type` |
| `FeatureWindow` | `d30` · `d90` · `d365` · `all` | tabelas de feature |
| `CustomerSegment` | `champions` · `loyal` · `potential_loyalist` · `new` · `promising` · `need_attention` · `at_risk` · `hibernating` · `lost` | `segment_definitions.segment` |
| `OpportunityType` (Foundation) | `customer` · `retention` | `opportunities.type` |
| `OpportunitySubtype` de `customer` | `reactivation` · `intent_not_converted` | `opportunities.subtype` |
| `OpportunityStatus` | `detected` · `scored` · `pending_review` · `approved` · `rejected` · `adjusted` · `published` · `acted` · `measured` · `closed_won` · `closed_lost` · `expired` | `opportunities.status` |
| `Urgency` | `low` · `medium` · `high` · `critical` | `opportunities.urgency` |
| `ValueBasis` | `customer_avg_ticket` · `customer_ltv_fraction` · `transaction_value` · `category_avg_ticket` · `manual` | `opportunities.value_basis` |
| `OpportunityOutcome` | `won` · `lost` · `expired` · `no_action` | `opportunities.outcome` |
| `PublicationMode` | `always_review` **[F]** · `auto_with_limits` **[C]** · `auto` **[C]** | `opportunity_type_configs` |
| `ClaimStatus` | `active` · `released` · `expired` | `review_claims.status` |
| `ReviewDecision` | `approved` · `rejected` · `adjusted` | `opportunity_reviews.decision` |
| `RejectionReasonCode` | `not_relevant` · `wrong_customer` · `bad_timing` · `value_overestimated` · `already_handled` · `data_incorrect` · `other` | `opportunity_reviews.reason_code` |
| `MeasurementChannel` | `affiliate` · `store` · `crm` · `email` · `app` · `web` · `phone` · `other` | `impressions`, `clicks`, `conversions` |
| `ConversionType` | `purchase` · `contract` · `renewal` · `service` · `other` | `conversions.type` |
| `AttributionModelType` | `last_touch` · `organic` **[F]**; `first_touch` · `linear` · `time_decay` · `data_driven` **[C]** | `attribution_records.model` |
| `PredictionOutcomeStatus` | `pending` · `closed_won` · `closed_lost` · `expired` | `prediction_outcomes.outcome` |

---

## 8. Métricas comerciais — ACP

Fonte: **D-06**, resolvida por decisão humana em 18/08/2026 · `ROADMAP.md` bloco **F0.1-F** · ADR `0000`, §6.

### 8.1 ACP — Active Customer Profiles

> **ACP** é a quantidade de **perfis canônicos de `Customer` únicos** que tiveram **atividade elegível processada** pela JMF Intelligence Platform **dentro de um período de cobrança**, com escopo **por tenant**.

- **É:** a **métrica comercial principal** escolhida em **D-06**, medida sobre `CustomerProfile` (`§2.3`), tenant-scoped.
- **Não é:** contagem de eventos, de sessões, de identificadores de origem, de Applications, nem de usuários da plataforma. **Não é** um preço, um plano, uma franquia nem uma fatura.
- **Onde vive (futuro):** métrica de uso por tenant em **F10.5**. **Não existe na Foundation.**

**Regra de unicidade — normativa:**

| Regra | Enunciado |
|---|---|
| Contagem única | O mesmo `Customer` conta **apenas uma vez** no período, independentemente da quantidade de eventos. **10**, **100** ou **1.000** eventos do mesmo perfil continuam sendo **1 ACP**. |
| Unidade | O **perfil canônico**, não o evento, não a sessão, não o identificador de origem. |
| Escopo | **Tenant-scoped.** Sem agregação cross-tenant. |
| Elegibilidade | A **definição operacional de "atividade elegível" pertence a F10.5**. Aqui registra-se somente a regra conceitual. |

### 8.2 Volume de eventos processados — métrica secundária

- **É:** métrica **secundária**, de *fair use*: proteção contra uso operacional desproporcional, observabilidade de consumo, base futura para limites por plano e para quotas comerciais.
- **Não é:** a unidade principal de cobrança. **A plataforma não deve desestimular o envio de dados apenas porque um tenant produz muitos sinais** — dado a menos degrada a própria inteligência que o cliente compra.
- **Onde vive (futuro):** F10.5, ao lado de ACP.

### 8.3 Billing

- **É:** o conjunto de capacidades de faturamento e cobrança financeira.
- **Não é, e isto é normativo:** **Billing não faz parte da Foundation.** Não existe módulo Billing, tabela de billing, enum `Plan`, `PricingService`, preço, plano, franquia, trial, desconto, upgrade/downgrade, gateway, cartão, PIX, nota fiscal, quota comercial efetiva nem bloqueio por consumo comercial.
- **Onde vive:** capacidade futura, fora da Foundation.

### 8.4 Quota comercial

- **É:** a materialização de um **plano comercial** em limites contratados por tenant (`TenantQuota`, franquia de `events/mês`, nº de applications, nº de conectores, evento `QuotaExceeded`).
- **Não é:** proteção da plataforma. Está registrada como **TD-18** e **não existe hoje**; `quota_exceeded` está documentado e **não é emitido**. O gatilho de pagamento da dívida é a **definição real de planos e monetização** — não o fechamento de D-06, que já ocorreu.
- **Onde vive:** capacidade futura.

### 8.5 Rate limit técnico

- **É:** **proteção da plataforma** — o que impede que um cliente com bug ou em loop degrade os demais. Opera por API key, por tenant e por IP, com headers `X-RateLimit-*` e `Retry-After`, respondendo `429 rate_limited`.
- **Não é:** quota comercial. **Rate limit técnico ≠ quota comercial**, e enquanto a monetização não existir a distinção permanece explícita. É dívida **não adiável**: rate limit está na Foundation desde F1.10.
- **Onde vive:** `Jmf\Core` / camada HTTP. **[F]**

---

## 9. Mapa de termos de vertical para termos canônicos

Fonte: `ARCHITECTURE.md §5.2` e `§18.5` · `SYSTEM_DESIGN.md §11.1`.

> **Regra deste capítulo.** Só entra aqui tradução **já decidida** nas fontes de verdade. Onde a tradução não foi formalmente decidida, o mapa diz **`MAPEAMENTO NÃO DEFINIDO NESTA FASE`** — e isso **não** é convite para decidir agora.

### 9.1 Retail / PDV — LucraOne

| Termo do setor | Canônico | Observação |
|---|---|---|
| Sale (venda) | `Transaction` com `kind: sale` | Evento: `transaction.completed` |
| SaleItem | `TransactionItem` | — |
| Customer | `Customer` | — |
| Product | `Product` (`type: good`) | — |
| Store (loja) | `Application` / *location* | Conforme `§5.2` |
| Price | atributo de `Product` (`reference_price`) | Preço **operacional** não é ingerido |
| Payment | `MAPEAMENTO NÃO DEFINIDO NESTA FASE` | Meio de pagamento não tem projeção canônica decidida |
| Inventory (estoque) | **não ingerido** | Dado que só serve para operar (`§1.8`) |
| NFC-e / NF-e / SPED | `x.retail.nfce.issued` e afins | Fica no módulo; **nunca** no Core |

### 9.2 Insurance — corretoras e planos de saúde

| Termo do setor | Canônico | Observação |
|---|---|---|
| Lead | `Customer` com `lifecycle_stage: prospect` | Evento vertical `x.insurance.lead.created` |
| Lead qualificado | `customer.stage_changed` → `qualified` | — |
| Company (PJ) | `Customer` com `type: company` | — |
| Quote / Cotação | `Transaction` com `kind: offer`, `status: pending` | — |
| Proposta criada | `transaction.created` (`kind: offer`, `status: pending`) | `x.insurance.proposal.created` |
| Proposta aceita | `transaction.completed` | Verificado por teste em F2.7 |
| Proposta rejeitada | `transaction.cancelled` + `cancellation_reason` | — |
| Apólice (*policy*) | `Transaction` com `kind: contract` | Apólice, cobertura, vigência e sinistro ficam no módulo |
| Renovação | **novo** `Transaction` | `RenewalOpportunity` **não existe** na Foundation |
| Interaction / atendimento | `customer.interaction_recorded` | — |
| Comissão | Measurement (`revenue_records.commission`) | Métrica genérica |
| Sinistro / cobertura / corretor | `x.insurance.*` | Sem projeção canônica |

### 9.3 CRM

| Termo do setor | Canônico | Observação |
|---|---|---|
| Lead | `Customer` com `lifecycle_stage: prospect` | `x.crm.lead.created` |
| Contact | `Customer` | — |
| Interaction | `customer.interaction_recorded` | — |
| Salesperson | **ator do evento** | Não é entidade do Core |
| Deal | `MAPEAMENTO NÃO DEFINIDO NESTA FASE` | Não aparece nomeadamente nas fontes; o mais próximo decidido é `Transaction` com `kind: offer`, mas **a tradução não está formalizada** |
| Pipeline / stage / task | `x.crm.*` | Guardado no próprio módulo |
| Opportunity (do CRM) | **não** é a `Opportunity` da plataforma | Homônimo perigoso: a do CRM é registro operacional de venda; a da plataforma é resultado de inteligência (`§3`) |

### 9.4 Marketplace — Feira Esquerda Livre (vertical piloto, **D-01**)

| Evento da Feira | Canônico emitido | Payload canônico | Evento `x.` no módulo |
|---|---|---|---|
| `product_view` | `product.viewed` | `product_external_id`, `session_id` | — |
| `search` | **`catalog.searched`** (**D-13**) | `query`, `results_count`, `session_id` | — |
| `favorite` | `product.intent_signaled` | `intent_type: saved`, `intent_strength: 2` | — |
| `add_to_cart` | `product.intent_signaled` | `intent_type: cart_added`, `intent_strength: 4` | `x.marketplace.cart.updated` |
| `remove_from_cart` | `product.intent_withdrawn` | `product_external_id` | `x.marketplace.cart.updated` |
| `checkout_started` | `product.intent_signaled` | `intent_type: checkout_started`, `intent_strength: 5` | — |
| `purchase` | `transaction.completed` | `kind: sale`, itens, valores, moeda | — |
| entidade cliente | `customer.created` / `customer.updated` | `external_id` da Feira | — |
| entidade produto | `product.created` / `product.updated` | `external_id` da Feira | — |
| Seller / vendedor | `x.marketplace.seller.followed` e afins | **Sem projeção canônica.** Seller Intelligence é capacidade futura (**D-14**) |
| Pedido / Cart / Checkout como **entidades** | **não traduzidos** | Só o **sinal** tem projeção canônica; o carrinho como estrutura fica no módulo |

### 9.5 Beauty — Clube do Salão

| Termo do setor | Canônico | Observação |
|---|---|---|
| Appointment (agendamento) | `Transaction` com `kind: service`, `status: pending` | `x.beauty.appointment.scheduled` |
| Atendimento realizado | `transaction.completed` | — |
| Cancelamento | `transaction.cancelled` | — |
| Falta / *no-show* | `transaction.cancelled` + `cancellation_reason: no_show` | Verificado por teste em F2.7 |
| Service (serviço) | `Product` com `type: service` | — |
| Salon (salão) | `Application` / *location* | — |
| Purchase | `Transaction` | — |
| Interaction | `customer.interaction_recorded` | — |
| Professional (profissional) | `x.beauty.professional.changed` | Sem projeção canônica |

### 9.6 Affiliate / Curator

| Termo do setor | Canônico | Observação |
|---|---|---|
| Clique de afiliado | `click.recorded` com `channel: affiliate` | Substitui `affiliate.clicked` |
| Conversão de afiliado | `conversion.recorded` com `channel: affiliate` | Substitui `affiliate.converted` |
| Receita / comissão | `revenue_records` (`gross`, `net`, `commission`) | Comissão como métrica genérica |
| Sinal de mercado do provider | `signal.captured` | `source` é **valor**, nunca classe |
| Catálogo do provider | `product.*` | — |
| Link de afiliado | `x.affiliate.link.generated` | Sem projeção canônica |
| Provider (Magalu, Amazon, Mercado Livre, Shopee…) | `ProviderConnector` do **módulo Affiliate** | Zero alteração no Core, zero migration no Core |

### 9.7 Eventos que saíram do Core e onde foram parar

Transcrição da tabela normativa de `ARCHITECTURE.md §18.5`. Ela define como cada evento **removido** do catálogo canônico na revisão v1.1 continua sendo capturado, sem que o Core aprenda vocabulário de setor.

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
| `affiliate.clicked` | C | — *(era duplicata)* | `click.recorded` com `channel: affiliate` |
| `affiliate.converted` | C | — *(era duplicata)* | `conversion.recorded` com `channel: affiliate` |
| `product.favorited` | A *(reformulado)* | — | `product.intent_signaled` com `intent_type: saved` |
| `product.added_to_cart` | D | `x.marketplace.cart.updated` | `product.intent_signaled` com `intent_type: cart_added` |
| `product.removed_from_cart` | D | `x.marketplace.cart.updated` | `product.intent_withdrawn` |

> Nenhum desses nomes é evento canônico. Citá-los aqui é **rastreabilidade histórica**, não permissão de uso.

### 9.8 Leitura resumida do mapa

```mermaid
flowchart LR
    subgraph APP["Aplicação externa — vocabulário do setor"]
        A1["proposta aceita"]
        A2["falta em atendimento"]
        A3["add_to_cart"]
        A4["clique de afiliado"]
    end
    subgraph VER["Vertical Adapter — ACL"]
        T["grava x.&lt;vertical&gt;.* no módulo<br/>+ projeta no canônico"]
    end
    subgraph CORE["Core / Measurement — vocabulário universal"]
        C1["transaction.completed"]
        C2["transaction.cancelled<br/>cancellation_reason = no_show"]
        C3["product.intent_signaled<br/>intent_type = cart_added"]
        C4["click.recorded<br/>channel = affiliate"]
    end
    A1 & A2 & A3 & A4 --> T
    T --> C1 & C2 & C3 & C4
```

---

## 10. Termos proibidos no Core

Fonte: `ARCHITECTURE.md §3.3` · `SYSTEM_DESIGN.md §4`.

### 10.1 Escopo e forma da proibição

- **Escopo:** `modules/Core`.
- **O que é varrido:** nome de classe, nome de arquivo, nome de tabela, nome de coluna, nome de rota, constante e **valor de enum estrutural**.
- **Quem verifica:** teste automatizado de arquitetura e de léxico em **F1.2** — não revisão humana.
- **Fonte machine-readable:** `docs/glossary/forbidden-core-terms.txt`, produzido por esta subfase e **estendido em F2.11** com o vocabulário da vertical piloto.
- **Comparação:** *case-insensitive*, como regra conceitual de validação futura.

### 10.2 Lista normativa

#### A — Vocabulário de setor (produtos e operações)

| Termo proibido | Vertical / origem | Motivo | Substituto canônico |
|---|---|---|---|
| `nfce` | Retail / fiscal brasileiro | Documento fiscal é operação, não interpretação | **Sem substituto direto** — `x.retail.nfce.issued`; o fato econômico é `Transaction` |
| `nfe` | Retail / fiscal brasileiro | Idem | **Sem substituto direto** — idem |
| `sped` | Retail / fiscal brasileiro | Obrigação acessória, fora do domínio de inteligência | **Sem substituto direto** — não ingerido |
| `apolice` | Insurance | Jargão de seguro; reprovado nos critérios 1 e 3 | `Transaction` com `kind: contract` |
| `sinistro` | Insurance | Evento exclusivo de seguro | **Sem substituto direto** — `x.insurance.claim.opened` |
| `cobertura` | Insurance | Estrutura contratual exclusiva de seguro | **Sem substituto direto** — tabela do módulo |
| `plano_saude` | Insurance | Produto de um setor | `Product` com `type: plan` |
| `corretor` | Insurance | Papel de mercado | **Sem substituto direto** — ator do evento / `x.insurance.*` |
| `agendamento_salao` | Beauty | Jargão de um setor | `Transaction` com `kind: service` |
| `profissional_salao` | Beauty | Papel de mercado | **Sem substituto direto** — `x.beauty.professional.changed` |
| `magalu` | Affiliate / provider | Nome de fornecedor específico | `ProviderConnector` do módulo Affiliate; `signal_sources.source` como **valor** |
| `amazon` | Affiliate / provider | Idem | Idem |
| `mercadolivre` | Affiliate / provider | Idem | Idem |
| `shopee` | Affiliate / provider | Idem | Idem |
| `afiliado` | Affiliate | Modelo comercial de um setor | **valor** `affiliate` de `MeasurementChannel` (em `Jmf\Measurement`) |
| `affiliate` | Affiliate | Idem | Idem — permitido como **valor de canal**, nunca como conceito do Core |
| `comissao_afiliado` | Affiliate | Regra de comissionamento de provider | `revenue_records.commission` como métrica genérica |
| `vendedor_marketplace` | Marketplace | Papel exclusivo de marketplace | **Sem substituto direto** — `x.marketplace.*` (**D-14**) |
| `seller` | Marketplace | Idem | **Sem substituto direto** — idem |
| `pipeline` | CRM | Processo de venda consultiva | `customer.lifecycle_stage` cobre o estágio do **cliente**; o pipeline em si fica em `x.crm.*` |
| `funil` | CRM | Idem | Idem |

#### B — Vocabulário de processo comercial de setor *(acrescentado na v1.1)*

| Termo proibido | Vertical / origem | Motivo | Substituto canônico |
|---|---|---|---|
| `lead` | CRM · Insurance | Jargão de venda consultiva; **caso de referência de `§36.3`** | `Customer` com `lifecycle_stage: prospect` |
| `proposal` | Insurance · CRM | Estágio econômico com nome de setor | `Transaction` com `kind: offer`, `status: pending` |
| `proposta` | Insurance · CRM | Idem (PT) | Idem |
| `quote` | Insurance | Idem | `Transaction` com `kind: offer` · **valor** `quote_requested` de `intent_type` |
| `cotacao` | Insurance | Idem (PT) | Idem |
| `appointment` | Beauty | Compromisso de serviço com nome de setor | `Transaction` com `kind: service`, `status: pending` |
| `agendamento` | Beauty | Idem (PT) | Idem |
| `cart` | Marketplace / e-commerce | Estrutura de um modelo de venda | `product.intent_signaled` com `intent_type: cart_added` |
| `carrinho` | Marketplace / e-commerce | Idem (PT) | Idem |
| `checkout` | Marketplace / e-commerce | Etapa de um modelo de venda | **valor** `checkout_started` de `intent_type` |
| `wishlist` | Marketplace / e-commerce | Idem | `product.intent_signaled` com `intent_type: saved` |
| `renewal` | Insurance | Ciclo comercial de um setor | **novo** `Transaction` · **valor** `renewal` de `ConversionType` (em `Jmf\Measurement`, **SD-15**) |
| `renovacao` | Insurance | Idem (PT) | Idem |
| `claim` | Insurance | Sinistro | **Sem substituto canônico** — `x.insurance.claim.opened`. Legítimo **fora do Core** com outro sentido: `review_claims` em Opportunity Intelligence (`§5`) |

**Total normativo: 35 termos** — 21 de vocabulário de setor + 14 de processo comercial.

> ✅ **`policy` não está** nesta lista machine-readable, e a ausência é **deliberada e ratificada** (18/08/2026). A proibição de `ARCHITECTURE.md §3.3` é **semântica** — vale para `policy` no sentido de **apólice de seguro**, sentido já barrado lexicalmente por **`apolice`**. No sentido **técnico** de política da plataforma a palavra é **permitida**, inclusive dentro do Core. Ver `§10.3` e `§13.1`.

### 10.3 Exceções declaradas

Verificadas como **allowlist explícita**, nunca por omissão:

| Termo | Onde é permitido | Por quê |
|---|---|---|
| `commission` | `modules/Measurement` — coluna `revenue_records.commission` | Métrica genérica de receita de terceiro |
| `offer` | **valor** de `transactions.kind` | Estágio econômico universal, não o substantivo setorial |
| `quote_requested` | **valor** de `product_interactions.intent_type` | Dado, não estrutura |
| `cart_added` | **valor** de `product_interactions.intent_type` | Dado, não estrutura (**D-10**) — `cart` como *conceito ou estrutura* continua proibido |
| `checkout_started` | **valor** de `product_interactions.intent_type` | Idem — `checkout` como *conceito* continua proibido |
| `contract` | **valor** de `transactions.kind` e `conversions.type` | Universal |
| `policy` | sentido **técnico** de política da plataforma, inclusive em `modules/Core`: `Policy` de autorização por recurso (`ARCHITECTURE.md §16`), `CustomerPolicy`, `TenantPolicy`, `ApplyRetentionPolicyJob`, `retention_policies` | A proibição de `§3.3` é **semântica** e alcança apenas o sentido de **apólice de seguro**, já barrado por `apolice`. Por isso `policy` **não** entra no arquivo machine-readable |

> Todas as cinco primeiras exceções estão declaradas em `SYSTEM_DESIGN.md §4.4`; a de `policy` está declarada em `ARCHITECTURE.md §3.3` (notas de exceção) e em `SYSTEM_DESIGN.md §4.4` (nota de ausência deliberada).

### 10.4 Termos que **não** foram acrescentados

Foi feita varredura dos documentos em busca de outros termos claramente exclusivos de vertical. Estes foram avaliados e **deliberadamente não incluídos**, porque a proibição **não** é arquiteturalmente evidente:

| Termo avaliado | Por que não entrou |
|---|---|
| `feira`, `favorite`, `favorito`, `frete`, `pedido` | São extensão **de F2.11** (vertical piloto), declarada em `SYSTEM_DESIGN.md §4`. Antecipá-las aqui seria executar outra subfase |
| `salon`, `salao`, `store`, `loja` | Não constam de `§3.3`; `store` é inclusive **valor** legítimo de `MeasurementChannel` |
| `funnel` (EN) | `§3.3` proíbe `funil` (PT). Existe `product_funnels` em Product Intelligence, **fora** do Core. Incluir o termo em inglês seria criar proibição nova |
| `crm`, `retail`, `marketplace`, `beauty`, `insurance` | São **nomes de módulo e de namespace** (`x.crm.*`, `modules/Verticals/Marketplace`). Proibi-los quebraria a própria convenção de namespace vertical |
| `sale`, `service`, `subscription` | São **valores canônicos** de `TransactionKind` |

---

## 11. Regras de nomenclatura

Fonte: `SYSTEM_DESIGN.md §3` · `ROADMAP.md`, convenções.

| Item | Convenção | Exemplo |
|---|---|---|
| Namespace de módulo | `Jmf\<Modulo>[\<Submodulo>]` | `Jmf\Core\Tenancy`, `Jmf\Intelligence\Customer` |
| Classe de domínio | Substantivo **singular** | `Opportunity`, `RfmScore` |
| Value Object | Substantivo, imutável, `final readonly` | `Money`, `Confidence`, `ScoreValue` |
| Action / Use case | Verbo imperativo + `Action`, método público único `execute()` | `IngestEventBatchAction::execute()` |
| Service | Substantivo de papel + sufixo de função | `EnvelopeValidator`, `RfmCalculator` |
| Job | Verbo + `Job` | `ProcessEventJob` |
| Evento de domínio (interno) | Substantivo + particípio | `ScoreUpdated` |
| Evento canônico (API) | `<entidade>.<ação_no_passado>`, minúsculas, `snake_case`, ponto como separador | `catalog.searched` |
| Evento vertical | `x.<vertical>.<entidade>.<ação>` | `x.beauty.appointment.no_show` |
| Tabela do Core / Intelligence / Measurement | `snake_case` plural, **sem prefixo** | `event_records`, `opportunities` |
| Tabela de vertical | prefixo de **3 letras** + `_` | `mkt_event_mappings`, `ins_policies` |
| Coluna | `snake_case`; sufixos padronizados `_at`, `_id`, `_hash`, `_encrypted`; **nunca** `_json` | `occurred_at`, `email_encrypted` |
| Enum PHP | `PascalCase` singular, *backed* por `string` | `TransactionKind: string` |
| Rota | `/api/v1/<recurso-kebab>` | `/api/v1/customer-profiles` |
| Código de erro | `snake_case` estável | `unsupported_schema_version` |
| Migration | `AAAA_MM_DD_HHMMSS_<intenção>` | `2026_01_01_000300_create_event_records_table` |

**Regra de importação entre módulos:** um módulo só pode importar de `OutroModulo\Contracts\*`. Importar `Domain`, `Application` ou `Infrastructure` alheios é violação de arquitetura e **falha o build**.

---

## 12. Referências e rastreabilidade

### 12.1 Origem de cada capítulo

| Capítulo deste glossário | Fonte normativa |
|---|---|
| `§1` Objetivo e regras | `ARCHITECTURE.md §1.4`, `§2.2`, `§36.3` · `ROADMAP.md` F0.2 · **D-10** |
| `§2` Core | `ARCHITECTURE.md §3.1`, `§3.2` · `SYSTEM_DESIGN.md §7` |
| `§3` Intelligence | `ARCHITECTURE.md §4` · `SYSTEM_DESIGN.md §8` |
| `§4` Measurement | `ARCHITECTURE.md §7`, `§2.1` · `SYSTEM_DESIGN.md §9` |
| `§5` Curadoria humana | `ARCHITECTURE.md §4.5` · `SYSTEM_DESIGN.md §8.3.1.1`, `§8.3.3` · **D-12** |
| `§6` Eventos e integração | `ARCHITECTURE.md §18` · `SYSTEM_DESIGN.md §7.4`, `§14` · **D-13** |
| `§7` Estados e enums | `ARCHITECTURE.md §18.4` · `SYSTEM_DESIGN.md §7.5`, `§8`, `§9` |
| `§8` Métricas comerciais | **D-06** · `ROADMAP.md` bloco **F0.1-F** · ADR `0000` §6 |
| `§9` Mapa vertical → canônico | `ARCHITECTURE.md §5.2`, `§18.5` · `SYSTEM_DESIGN.md §11.1` |
| `§10` Termos proibidos | `ARCHITECTURE.md §3.3` · `SYSTEM_DESIGN.md §4` |
| `§11` Nomenclatura | `SYSTEM_DESIGN.md §3` |

### 12.2 Decisões consumidas por este glossário

| Decisão | O que este documento registra dela |
|---|---|
| **D-01** | Vertical piloto: Marketplace / Feira Esquerda Livre — único adapter da Foundation (`§6`, `§9.4`) |
| **D-02** | Leitura nunca calcula; sem dado suficiente, `available: false` (`§3`, verbete *Score*) |
| **D-03** | Retenção de evento bruto: 180 dias (`§4`, *Attribution Window*, contraste) |
| **D-04** | Janelas de atribuição: 30 dias conversão, 7 dias click (`§4`) |
| **D-06** | ACP como métrica comercial principal; volume de eventos como *fair use* (`§8`) |
| **D-07** | `Transaction` como abstração universal (`§2.3`) |
| **D-08** | `Interaction` promovida ao Core (`§2.3`) |
| **D-09** | `product.intent_signaled` graduado (`§2.3`, `§7.4`, `§7.5`) |
| **D-10** | Vocabulário setorial como **valor de enum**, nunca estrutura (`§1.4`, `§10.3`) |
| **D-12** | Curadoria operada pelo tenant, via papel `curator`; sem cross-tenant (`§5`) |
| **D-13** | Evento canônico de busca: `catalog.searched` (`§2.3`, `§6`, `§9.4`) |
| **D-14** | Seller Intelligence adiada; `seller` permanece proibido no Core (`§9.4`, `§10.2`) |
| **D-24** | `OpportunityType` na Foundation: exatamente `customer` e `retention` (`§3`, `§7.7`) |
| **SD-15** | `renewal` permitido como **valor** de `ConversionType` (`§10.2`) |
| **TD-18** | Quota comercial adiada; rate limit técnico permanece (`§8.4`, `§8.5`) |

### 12.3 Sincronização com o arquivo machine-readable

`docs/glossary/forbidden-core-terms.txt` contém **exatamente** os **35** termos da lista normativa de `§10.2` (blocos A e B), um por linha, em UTF-8, sem comentários, sem duplicidade e em ordem alfabética. Qualquer alteração em `§10.2` obriga a regeneração do arquivo, e vice-versa.

---

## 13. Pendências registradas — todas resolvidas

> **Situação em 18/08/2026: todas as pendências abaixo estão RESOLVIDAS.** Elas foram levantadas por F0.2, ratificadas por decisão humana logo em seguida e aplicadas aos documentos normativos em correção documental cirúrgica. Nenhuma decisão nova foi criada — cada uma apenas tornou explícito o que já estava implícito nas fontes de verdade. O capítulo permanece como registro de rastreabilidade.

### 13.1 `policy` — ✅ RESOLVIDA (18/08/2026)

**Conceito afetado:** o termo `policy` na lista de termos proibidos no Core.

**Documentos em conflito:**

| Documento | O que diz |
|---|---|
| `ARCHITECTURE.md §3.3` | Lista `policy` **(no sentido de seguro)** entre os termos proibidos — proibição **semântica**, com ressalva embutida |
| `SYSTEM_DESIGN.md §4` | Ao especificar o conteúdo de `forbidden-core-terms.txt`, **omite** `policy` — e **não** o declara na tabela de exceções |

**Por que a ressalva não sobrevive ao arquivo:** um arquivo de termos é **lexical**, não semântico — ele não sabe distinguir "apólice" de "política". E a própria arquitetura usa a palavra fora do sentido de seguro:

- `ARCHITECTURE.md §16`: *"Autorização vive em **Policies** por recurso, nunca em `if` dentro de controller"* — o que produz `CustomerPolicy`, `TenantPolicy` etc. **dentro de `modules/Core`**;
- `SYSTEM_DESIGN.md §22`/`§25`: `ApplyRetentionPolicyJob`, job de plataforma;
- `SYSTEM_DESIGN.md §10`: tabela `retention_policies` (F10.4).

Incluir `policy` no arquivo faria o teste de léxico de F1.2 **reprovar a própria arquitetura**.

**Opções possíveis:**

| Opção | Consequência |
|---|---|
| **A** — manter fora do arquivo (situação atual, herdada de `SYSTEM_DESIGN.md §4`) e registrar `policy` como proibição **semântica**, verificada em revisão | O arquivo permanece executável; a proibição de "apólice" depende de `apolice` (PT), que **está** na lista |
| **B** — incluir `policy` no arquivo e adicionar exceções explícitas (`*Policy` de autorização, `retention_policies`, `ApplyRetentionPolicyJob`) à allowlist de F1.2 | Proibição mais forte, ao custo de uma allowlist que cresce a cada Policy nova |
| **C** — trocar a regra por *matching* de palavra inteira com contexto (ex.: proibir `policy` apenas como **substantivo de entidade**) | Exige desenhar a regra do teste de F1.2 agora — o que é escopo de F1.2, não de F0.2 |

**Impacto nas fases seguintes:** **F1.2** (teste de léxico) e, indiretamente, **F1.7** (Policies de autorização) e **F10.4** (`retention_policies`).

**Resolução ratificada — opção A.** `policy` **não** entra em `docs/glossary/forbidden-core-terms.txt`. A regra final, agora explícita nos documentos normativos:

| Sentido de `policy` | Situação |
|---|---|
| **Apólice de seguro** | **Proibido** no Core — proibição **semântica**, cuja barreira lexical é `apolice`, que **está** na lista |
| **Política técnica da plataforma** — `Policy` de autorização por recurso (`ARCHITECTURE.md §16`), `CustomerPolicy`, `TenantPolicy`, `ApplyRetentionPolicyJob`, `retention_policies` | **Permitido**, inclusive dentro de `modules/Core` |

**Onde a decisão passou a viver:** `ARCHITECTURE.md §3.3` — o termo na lista foi anotado como *proibição semântica* e ganhou nota de exceção própria; `SYSTEM_DESIGN.md §4.4` — nota **"ausência deliberada do arquivo, não omissão"** antes da tabela de exceções, mais linha na tabela de exceções deste glossário (`§10.3`).

**Efeito prático:** o teste de léxico de **F1.2** pode executar a lista sem reprovar a própria arquitetura. **Nenhum termo foi adicionado ou removido do arquivo — permanecem 35.**

### 13.2 `cart_added` — ✅ RESOLVIDA (18/08/2026)

**Conceito afetado:** o valor `cart_added` do enum `IntentType`.

**Situação:** `cart` é termo proibido; `cart_added` é **valor** de `product_interactions.intent_type`, tabela **do Core**. A tabela de exceções de `SYSTEM_DESIGN.md §4` declara `quote_requested` e `checkout_started` pelo mesmo raciocínio (**D-10**), mas **não** declara `cart_added`. Como o teste de F1.2 varre "valor de enum estrutural" e trata a allowlist como explícita, `cart_added` reprovaria por omissão.

**Resolução ratificada — opção A.** `cart_added` é **permitido como valor canônico** de `IntentType`, em aplicação direta de **D-10**:

- vocabulário setorial como **dado** → permitido;
- vocabulário setorial como **estrutura** → proibido.

`cart` **continua proibido** como conceito ou estrutura — classe, tabela, coluna ou evento canônico — e **permanece** em `docs/glossary/forbidden-core-terms.txt`.

**Onde a decisão passou a viver:** `SYSTEM_DESIGN.md §4.4` — linha `cart_added` acrescentada à tabela de **Exceções declaradas**, ao lado de `quote_requested` e `checkout_started`, que foram preservadas; `ARCHITECTURE.md §3.3` — nota de exceção correspondente; `§10.3` deste glossário.

### 13.3 Divergência de forma do arquivo — resolvida por precedência, registrada por transparência

`SYSTEM_DESIGN.md §4` ilustra `forbidden-core-terms.txt` com **comentários de seção** (`# vocabulário de setor…`) e termos **separados por `·` na mesma linha**. O requisito operativo desta subfase é **um termo por linha, sem comentário, em ordem alfabética**, para consumo direto por teste. Adotou-se o formato de **um termo por linha**; o conteúdo é idêntico ao de `SYSTEM_DESIGN.md §4`, apenas reformatado.

### 13.4 Tipos de oportunidade da Foundation — ✅ RESOLVIDA (18/08/2026)

`ARCHITECTURE.md §4.5` listava **nove** tipos de oportunidade como "suportados na fundação", contrariando `ROADMAP.md` (revisão v1.1), `SYSTEM_DESIGN.md §8.3` e **D-24**.

**Resolução ratificada:** a redação de `ARCHITECTURE.md §4.5` foi corrigida para declarar **exatamente dois** tipos na Foundation — `CustomerOpportunity` (`type: customer`, subtipos `reactivation` e `intent_not_converted`) e `RetentionOpportunity` (`type: retention`) — e para registrar os sete restantes (`ProductOpportunity`, `SalesOpportunity`, `RenewalOpportunity`, `CrossSellOpportunity`, `UpsellOpportunity`, `RecommendationOpportunity`, `TrendOpportunity`) como **capacidade futura**, que não existe na Foundation nem como valor de enum nem como classe vazia. A natureza **registrável** do catálogo (`OpportunityTypeRegistry`) foi preservada.

**Nenhuma modelagem de `Opportunity` foi alterada**, nenhum tipo novo foi criado e nenhuma fase futura foi antecipada. `§3` e `§7.7` deste glossário já registravam os dois tipos e permanecem inalterados.

---

**Fim do `GLOSSARY.md` — versão 1.0 (F0.2).**

Documento vivo: qualquer decisão futura que crie, renomeie ou aposente um termo canônico obriga a atualização deste glossário **e** de `docs/glossary/forbidden-core-terms.txt` na mesma subfase que a tomou.
