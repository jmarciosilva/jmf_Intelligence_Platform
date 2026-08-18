# ADR 0000 — Decisões de produto da Foundation (F0.1)

**Status:** **Aceita** — todas as decisões de produto do escopo de F0.1 estão fechadas. D-06 foi escalada para decisão humana e **respondida em 18/08/2026**.
**Data:** 17/08/2026 · **atualizada em 18/08/2026** (fechamento de D-06)
**Subfase:** F0.1 — Fechamento das decisões de produto pendentes — **✅ CONCLUÍDA**
**Fontes de verdade:** `PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md` · `ARCHITECTURE.md` v1.1.2 · `ROADMAP.md` v1.1.2 · `SYSTEM_DESIGN.md` v1.0.4

> **Numeração:** este ADR usa `0000` porque `0001` a `0007` já estão reservados pelo `ROADMAP.md` para subfases posteriores (`0001-modular-boundaries` em F1.2, `0002-multi-tenancy-strategy` em F1.3, `0003-canonical-event-catalog` em F2.3, `0004-transaction-as-universal-exchange` em F2.7, `0005-explainable-scores` em F3.1, `0006-attribution-strategy` em F8.3, `0007-vertical-pilot-adapter` em F2.11). Criá-los agora seria executar subfases não autorizadas.

---

## Contexto

`ARCHITECTURE.md` deixou decisões de produto explicitamente em aberto, e o `ROADMAP.md` atribuiu a F0.1 a tarefa de fechá-las **antes** de qualquer código. A justificativa registrada é direta: F1.1 pode começar sem elas, mas F3 (qual domínio de inteligência), F6 (quais tipos de oportunidade) e F8 (janelas de atribuição) não podem — decidir depois significa construir para o cenário errado.

F0.1 é **documental**. Nenhuma linha de código, migration, container ou dependência foi produzida.

## Decisões

### 1. Vertical piloto — D-01 · ratificada

**Marketplace / Feira Esquerda Livre.** É a única aplicação com dados reais, sob controle direto e já em operação, capaz de alimentar o ciclo completo sem depender de negociação com terceiro nem de provider externo.

Consequência preservada: a Foundation implementa **um Vertical Pilot Adapter** (F2.11), não um módulo vertical completo. As outras cinco verticais permanecem bounded contexts reservados, sem código.

### 2. Cold start — D-02 · ratificada e detalhada

Comportamento já decidido e mantido: leitura **nunca** calcula sob demanda; sem resultado utilizável a API responde `200` com `available: false`, `reason` e `detail`; `confidence` deriva de volume e recência; nenhuma heurística genérica de partida é usada.

**O que F0.1 fechou:** o volume mínimo por `score_type` — sem ele, F3.3 e F3.5 não sabem quando publicar. A tabela normativa está em `ROADMAP.md`, bloco **F0.1-C**, e é ruleset versionado, configurável por tenant.

Três regras acompanham a tabela:

1. Score com `confidence` baixa é preferível a score omitido — **exceto** abaixo do volume mínimo, onde o silêncio honesto é a resposta correta.
2. A plataforma não inventa perfil médio de mercado para preencher lacuna.
3. Oportunidade nunca nasce de score não publicado.

### 3. Retenção e janelas de atribuição — D-03 e D-04 · confirmadas sem alteração

| Parâmetro | Valor | Configurável por tenant |
|---|---|:--:|
| Retenção de evento bruto | 180 dias | ✅ |
| Janela de conversão | 30 dias | ✅ |
| Janela de click | 7 dias | ✅ |
| Agregados | 5 anos | ➖ |
| Auditoria | 5 anos (mínimo de segurança) | ❌ |
| Log | 90 dias | ➖ |

Agregados sobrevivem à purga do bruto — é o que permite reduzir retenção sem perder inteligência.

### 4. Os seis pontos da revisão v1.1 — ratificados

| Ponto | Decisão | Resultado |
|---|---|---|
| `Transaction` como abstração universal | D-07 | Ratificada sem alteração |
| `Interaction` promovida ao Core | D-08 | Ratificada sem alteração |
| Vocabulário setorial como **valor de enum** | D-10 | Ratificada sem alteração |
| Nome do evento canônico de busca | **D-13** | Ratificada: **`catalog.searched`** |
| Lugar do "Seller Intelligence" | **D-14** | Adiamento ratificado — capacidade futura, não bloqueante |
| Quem opera a curadoria humana | **D-12** | Ratificada: o próprio tenant, via papel `curator` |

Ratificada junto: **D-09** (`product.intent_signaled` graduado), que sustenta o funil `catalog.searched → product.viewed → product.intent_signaled → transaction.completed`.

**Correção decorrente, autorizada pelo DoD de F0.1** ("`ARCHITECTURE.md` corrigido se alguma decisão contrariar o documento"): o `ARCHITECTURE.md` ainda listava `product.searched` em três lugares. Alinhado à D-13 — o evento sai do grupo `product.*` (que passa a ter 6) e nasce o grupo `Catalog` (com 1). **O total de 22 eventos da classe A é preservado**, como exige o critério de aceite de F0.3.

### 5. Base legal assumida — registro exigido pela subfase

| Item | Premissa |
|---|---|
| Papéis | Tenant = **controlador**; JMF = **operador** |
| Base legal | De responsabilidade do tenant, declarada em contrato — tipicamente execução de contrato ou legítimo interesse sobre a própria base de clientes |
| Consequência | O JMF não solicita consentimento ao titular; registra o que o tenant informar e propaga a revogação como bloqueio de processamento |
| Minimização | Dado que só serve para operar e nunca para interpretar **não é ingerido** |
| Limite | Contrato jurídico e política de privacidade estão **fora** de F0.1 e são dependência externa de F10.4 |

Se o texto jurídico contrariar esta premissa, D-03, D-04 e F10.4 são reabertos.

### 6. Modelo de cobrança — D-06 · ✅ resolvida por decisão humana (18/08/2026)

F0.1 escalou esta decisão porque a dimensão de cobrança é escolha de negócio e não é derivável dos documentos; inventá-la seria fabricar premissa comercial. A resposta veio do responsável do produto e está registrada abaixo.

**Decisão:** a **métrica comercial principal** da plataforma é **ACP — Active Customer Profiles**. O **volume de eventos processados** é **métrica secundária**, de *fair use* e proteção operacional.

**Definição normativa de ACP:**

> **ACP** é a quantidade de **perfis canônicos de clientes únicos** que tiveram **atividade válida (elegível) processada** pela JMF Intelligence Platform **dentro do período de cobrança**. A métrica é **tenant-scoped**.

O mesmo `Customer` canônico **não é contado mais de uma vez** no mesmo período: com **10**, **100** ou **1.000** eventos, continua sendo **1 ACP**. A unidade é o **perfil canônico** — não o evento, não a sessão, não o identificador de origem. A definição exata de **"atividade elegível"** poderá ser detalhada em **F10.5**, quando a métrica de uso for implementada; aqui registra-se **somente a regra conceitual**.

**Por que ACP:** aproxima a cobrança do valor econômico entregue; funciona melhor entre verticais com perfis de volume muito diferentes; evita punir tenants que enviam muitos eventos; é compatível com Marketplace, CRM, Retail, Insurance, Beauty e Affiliate; permite comparar consumo entre aplicações heterogêneas; mantém volume de eventos como proteção operacional; e não obriga a Foundation a implementar billing.

**Papel do volume de eventos:** *fair use*; proteção contra uso operacional desproporcional; observabilidade de consumo; futura definição de limites por plano; suporte futuro a quotas comerciais. **Não é a unidade principal de cobrança** — a plataforma não deve desestimular o envio de dados apenas porque um tenant produz muitos sinais.

**Fora desta decisão, deliberadamente:** preço, planos comerciais, franquias, faturamento, invoice, billing engine, gateway, integração financeira, pricing, trial, desconto, upgrade/downgrade, cartão, PIX, NF, quota comercial efetiva e bloqueio por consumo comercial.

**Na Foundation, apenas conceitualmente:** a medição técnica necessária, o **rate limit de segurança** e a **capacidade futura** de medir ACP e volume de eventos por tenant. Nenhuma quota comercial (**TD-18**); nenhum código de cobrança; `quota_exceeded` documentado e não emitido. Enquanto a monetização não existir, a distinção permanece explícita: **rate limit técnico ≠ quota comercial**.

**Impacto arquitetural:** D-06 **não altera** Core, eventos canônicos, schemas atuais, Docker, APIs da Foundation, Opportunity Intelligence, Measurement da Foundation nem o Vertical Pilot Adapter. Afeta principalmente **F10.5** (métricas de uso por tenant) e, depois, uma futura capacidade de **Billing**. **Não se cria agora** módulo Billing, tabela de billing, enum `Plan` ou `PricingService`.

**TD-18 permanece válida.** O que mudou: ACP passa a ser a unidade comercial principal escolhida e o volume de eventos a métrica secundária de *fair use*; o *enforcement* comercial continua adiado; e o gatilho de pagamento passa a ser a **definição real de planos e monetização** — não mais o simples fechamento de D-06.

## Consequências

- **F0.1 está concluída:** nenhum item do escopo declarado da subfase permanece em aberto. Nenhuma linha de código, migration, container ou dependência foi produzida.
- F3, F6 e F8 podem ser construídas sem decisão de produto pendente.
- F10.5 consolida a métrica de uso por tenant já sabendo a resposta de D-06: **ACP** como principal e **volume de eventos processados** como secundária — é a única subfase afetada, e está fora da Foundation. É lá que "atividade elegível" ganha definição operacional.
- Decisões abertas restantes: **2** — D-05 (painel web, F10.6) e D-19 (RPO/RTO, F10.7). D-14 permanece adiada e não bloqueante.
- `ARCHITECTURE.md` está em v1.1.2; `ROADMAP.md` passou a **v1.1.2** com o fechamento de D-06; `SYSTEM_DESIGN.md` permanece em v1.0.4, já consistente com `catalog.searched` e **não afetado por D-06**.

## Alternativas rejeitadas

| Alternativa | Motivo da rejeição |
|---|---|
| Adiar o volume mínimo de cold start para F3 | F3.3 e F3.5 têm critério de aceite que depende dele; decidir dentro da implementação é exatamente o que o roadmap proíbe |
| Escolher o modelo de cobrança por conta própria | Decisão de negócio; a escolha errada distorce o que a plataforma mede e vira retrabalho em F10.5. **A escolha veio do humano em 18/08/2026** |
| **D-06:** cobrar por **volume de evento ingerido** | Pune o cliente por enviar dado e incentiva enviar menos, degradando a própria inteligência que ele compra. Rebaixada a métrica **secundária** de *fair use* |
| **D-06:** cobrar por **oportunidade publicada/acionada** | Alinhamento máximo com o resultado, mas receita imprevisível, sujeita a manipulação de limiar e só mensurável depois de F6/F8 |
| **D-06:** **assinatura fixa** por tenant + limites | Simples de vender, mas descola preço de uso e força negociação caso a caso entre verticais de volume muito diferente |
| **D-06:** definir preço, planos e franquias junto com a métrica | A decisão pedida era a **unidade de cobrança**; fixar preço agora seria inventar premissa comercial e obrigaria a Foundation a modelar billing sem necessidade |
| Deixar `product.searched` no `ARCHITECTURE.md` | Contradiz D-13 e quebraria o teste de catálogo fechado de F2.3 |
| Marcar F0.1 como concluída com D-06 aberta | O item pertence ao escopo declarado da subfase; encerrá-la esconderia uma pendência real. **Resolvido em 18/08/2026: a decisão humana chegou e F0.1 fechou com o item respondido, não escondido** |
