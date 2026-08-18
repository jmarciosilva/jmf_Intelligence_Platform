# JMF Intelligence Platform

## Nova Visão Estratégica e Arquitetural

**Status:** Visão de Produto --- Fundação para Reescrita\
**Versão:** 1.0\
**Data:** 17/08/2026

------------------------------------------------------------------------

## 1. Visão Executiva

O **JMF Intelligence Platform** será uma plataforma central de
inteligência capaz de receber dados e sinais provenientes de diferentes
aplicações, interpretar esses dados e transformá-los em **insights,
scores, recomendações e oportunidades comerciais mensuráveis**.

A plataforma não será um PDV, CRM, marketplace, sistema para corretoras
ou plataforma de afiliados. Esses sistemas continuarão existindo como
produtos independentes e poderão se conectar ao JMF por APIs, SDKs,
eventos e conectores.

A função do JMF será responder:

> **O que estes dados significam, o que provavelmente acontecerá e qual
> oportunidade comercial existe a partir deles?**

**Missão:** Transformar dados de clientes, produtos e mercado em
decisões e oportunidades comerciais.

------------------------------------------------------------------------

## 2. Problema que a Plataforma Resolve

Empresas e aplicações acumulam dados fragmentados entre vendas,
clientes, produtos, pesquisas, campanhas, navegação, atendimento e
fontes externas. O JMF cria uma camada independente de inteligência
sobre esses sistemas.

``` text
DADOS E SINAIS
      ↓
ENTENDIMENTO
      ↓
INTELIGÊNCIA
      ↓
OPORTUNIDADE
      ↓
AÇÃO
      ↓
RESULTADO
      ↓
FEEDBACK
```

O objetivo não é apenas produzir dashboards, mas transformar informação
em algo acionável e mensurável.

------------------------------------------------------------------------

## 3. Princípio Arquitetural Fundamental

O JMF será uma **plataforma de inteligência**, e não um sistema
operacional vertical.

``` text
                    JMF INTELLIGENCE PLATFORM
                              │
        ┌─────────────────────┼─────────────────────┐
        │                     │                     │
   DATA / SIGNALS        INTELLIGENCE           ACTION
        │                     │                     │
   Eventos               Scoring               Recomendações
   Clientes              Segmentação           Oportunidades
   Produtos              Tendências            Alertas
   Vendas                Propensão             APIs
   Leads                 Matching              Integrações
   Interações            Performance
        │                     │
        └─────────────────────┼─────────────────────┘
                              │
                         API / SDK / EVENTS
                              │
      ┌──────────────┬────────┼────────┬───────────────┐
      ▼              ▼        ▼        ▼               ▼
   LucraOne      Corretora   CRM   Feira Esquerda   Clube
   SaaS/PDV      Seguros           Livre            do Salão
                              │
                              ▼
                     Curadoria/Afiliados
              Magalu / Amazon / Mercado Livre / etc.
```

Cada aplicação é responsável pelo seu domínio operacional. O JMF é
responsável pela interpretação inteligente dos dados.

------------------------------------------------------------------------

## 4. O que o JMF Não Será

Para evitar novamente mistura excessiva de responsabilidades, o JMF
**não será**:

-   um sistema PDV ou ERP;
-   um CRM operacional completo;
-   um sistema operacional de corretora;
-   um marketplace;
-   um sistema de agendamento para salões;
-   uma plataforma exclusiva de afiliados;
-   uma ferramenta exclusiva da Magazine Luiza;
-   um CMS ou plataforma de publicação social.

Esses sistemas poderão **consumir inteligência do JMF**.

------------------------------------------------------------------------

## 5. Os Quatro Pilares de Inteligência

### 5.1 Customer Intelligence

**Pergunta:** Quem é meu cliente, como ele se comporta e o que
provavelmente fará?

Capacidades planejadas:

-   Customer 360;
-   segmentação;
-   RFM;
-   engagement score;
-   lead/customer score;
-   jornada;
-   propensão de compra;
-   risco de churn;
-   previsão de retorno;
-   lifetime value;
-   next best action;
-   next best product;
-   reativação;
-   afinidade cliente-produto.

### 5.2 Product Intelligence

**Pergunta:** O que está acontecendo com meus produtos e quais possuem
maior potencial?

Capacidades:

-   performance;
-   popularidade;
-   afinidade;
-   produtos relacionados;
-   comportamento de visualização;
-   conversão;
-   produtos emergentes;
-   cross-sell e upsell;
-   product matching;
-   recomendação;
-   análise de demanda.

### 5.3 Market Intelligence

**Pergunta:** O que está acontecendo fora da empresa e quais sinais
merecem atenção?

Capacidades:

-   market signals;
-   trend intelligence;
-   watchlists;
-   keywords e hashtags;
-   trend score;
-   crescimento, recorrência e estabilidade;
-   purchase intent;
-   sinais externos;
-   sazonalidade;
-   comparação entre sinais internos e externos.

### 5.4 Opportunity Intelligence

**Pergunta:** Diante do que sabemos sobre clientes, produtos e mercado,
onde existe uma oportunidade comercial?

Capacidades:

-   Customer Opportunity;
-   Product Opportunity;
-   Sales Opportunity;
-   Recommendation Opportunity;
-   opportunity scoring;
-   priority scoring;
-   explicabilidade;
-   human-in-the-loop;
-   atribuição;
-   mensuração de resultado;
-   feedback.

``` text
Customer Intelligence ─────┐
                           │
Product Intelligence ──────┼──→ Opportunity Intelligence
                           │
Market Intelligence ───────┘
```

------------------------------------------------------------------------

## 6. JMF Intelligence Core

O núcleo deverá permanecer pequeno e independente dos setores atendidos.

``` text
JMF INTELLIGENCE CORE
│
├── Identity & Multi-Tenancy
│   ├── Applications
│   ├── Tenants
│   ├── API Keys / Tokens
│   ├── Users
│   └── Permissions
│
├── Data Ingestion
│   ├── Events
│   ├── Customers
│   ├── Products
│   ├── Transactions
│   └── External Signals
│
├── Customer Intelligence
├── Product Intelligence
├── Market Intelligence
├── Opportunity Intelligence
│
└── Measurement
    ├── Impressions
    ├── Clicks
    ├── Conversions
    ├── Revenue
    ├── Commission
    ├── Attribution
    └── Feedback
```

------------------------------------------------------------------------

## 7. Modelo de Integração

Aplicações externas não precisam conhecer a implementação interna do
JMF. A comunicação poderá ocorrer progressivamente por:

-   REST API;
-   SDK;
-   eventos;
-   filas;
-   webhooks quando necessários;
-   importações estruturadas;
-   conectores especializados.

``` text
Sistema externo
      ↓
envia eventos/dados
      ↓
JMF Intelligence
      ↓
processa
      ↓
gera inteligência
      ↓
Sistema externo consulta/recebe resultado
```

------------------------------------------------------------------------

## 8. Módulos Verticais

Os módulos verticais adaptam o Core aos diferentes contextos comerciais
sem transformar esses contextos no núcleo.

### 8.1 Retail Intelligence --- LucraOne / SaaS PDV

O LucraOne continua responsável por PDV, vendas, estoque, produtos,
clientes, fiscal, pagamentos e operação comercial.

Dados enviados:

``` text
Customer
Product
Sale
SaleItem
Inventory
Price
Payment
Store
```

Inteligência retornada:

``` text
Customer Score
RFM
Segmentação
Produtos relacionados
Propensão de recompra
Risco de churn
Next Best Product
Cross-sell
Upsell
Tendências de venda
Oportunidades comerciais
```

### 8.2 Insurance Intelligence --- Corretoras de Seguros e Planos de Saúde

A aplicação da corretora permanece responsável por leads, clientes,
empresas, cotações, propostas, apólices, planos, renovações, atendimento
e comissões.

Dados enviados:

``` text
Lead
Customer
Company
Quote
Proposal
Policy
InsuranceProduct
Renewal
Interaction
Commission
```

Inteligência:

``` text
Lead Score
Propensão de fechamento
Produto recomendado
Cross-sell
Upsell
Risco de perda
Probabilidade de renovação
Oportunidade de contato
Clientes sem determinada cobertura
Prioridade comercial
```

### 8.3 CRM Intelligence

O CRM cuida do processo operacional:

``` text
Lead
Opportunity
Pipeline
Task
Contact
Interaction
Salesperson
```

O JMF acrescenta:

``` text
Lead Score
Opportunity Score
Propensão de fechamento
Prioridade
Next Best Action
Risco de abandono
Recomendação
Segmentação
```

**O CRM executa. O JMF interpreta.**

### 8.4 Marketplace Intelligence --- Feira Esquerda Livre

A Feira Esquerda Livre permite coletar sinais comportamentais próprios:

``` text
product_view
search
favorite
add_to_cart
remove_from_cart
checkout_started
purchase
seller_view
follow_seller
share_product
```

Esses eventos alimentam Customer Intelligence, Product Intelligence,
Seller Intelligence, Recommendation, Marketplace Trends e Opportunity
Intelligence.

Exemplos:

> Este produto recebe muitas visualizações e favoritos, mas possui baixa
> conversão.

> Esta categoria cresceu significativamente nos últimos sete dias.

> Este vendedor possui produtos compatíveis com uma tendência emergente.

### 8.5 Beauty Intelligence --- Clube do Salão

Dados:

``` text
Customer
Salon
Professional
Service
Product
Appointment
Purchase
Cancellation
Interaction
```

Inteligência:

``` text
Previsão de retorno
Risco de abandono
Cliente para reativação
Próximo serviço provável
Produto recomendado
Segmentação
Frequência
Ticket médio
LTV
Cross-sell
Oportunidades
```

### 8.6 Product Opportunity Intelligence --- Curadoria e Afiliados

Providers poderão incluir Magalu, Amazon, Mercado Livre, Shopee, outros
programas e catálogos próprios.

``` text
Market Signals
      ↓
Trend Intelligence
      ↓
Purchase Intent
      ↓
Product Catalog
      ↓
Product Matching
      ↓
Product Opportunity
      ↓
Human Curation
      ↓
Recommendation
      ↓
Affiliate Link
      ↓
Click
      ↓
Conversion
      ↓
Revenue / Commission
      ↓
Feedback
```

Os providers são fontes/canais conectados ao módulo, e não dependências
estruturais do Core.

------------------------------------------------------------------------

## 9. Internal Signals × External Signals

### Internal Signals

Sinais produzidos pelas aplicações conectadas:

``` text
vendas
buscas
visualizações
favoritos
carrinho
agendamentos
propostas
renovações
cancelamentos
atendimentos
conversões
```

### External Signals

Sinais provenientes do mercado:

``` text
tendências
keywords
hashtags
pesquisas
marketplaces
fontes públicas
providers autorizados
dados importados
```

``` text
INTERNAL SIGNALS
        +
EXTERNAL SIGNALS
        ↓
JMF INTELLIGENCE
        ↓
OPPORTUNITY
```

Essa combinação será um dos principais diferenciais da plataforma.

------------------------------------------------------------------------

## 10. Modelo Universal de Eventos

A plataforma deverá evoluir para possuir uma linguagem comum de eventos.

``` text
customer.created
customer.updated

product.viewed
product.searched
product.favorited
product.added_to_cart

transaction.created
transaction.completed

lead.created
proposal.created
proposal.accepted

appointment.created
appointment.completed
appointment.cancelled

affiliate.clicked
affiliate.converted
```

Cada aplicação poderá produzir eventos específicos, mas o Core deverá
possuir uma linguagem comum sempre que possível.

------------------------------------------------------------------------

## 11. Opportunity como Conceito Central

Possíveis tipos:

``` text
CustomerOpportunity
ProductOpportunity
SalesOpportunity
RetentionOpportunity
RenewalOpportunity
CrossSellOpportunity
UpsellOpportunity
RecommendationOpportunity
TrendOpportunity
```

Uma oportunidade deverá responder progressivamente:

-   **WHAT?** Qual oportunidade foi encontrada?
-   **WHY?** Por que o JMF acredita nela?
-   **WHO?** Qual cliente/produto/empresa está envolvido?
-   **WHEN?** Qual sua urgência?
-   **VALUE?** Qual valor econômico potencial?
-   **ACTION?** Qual ação é recomendada?
-   **RESULT?** O que aconteceu depois?

------------------------------------------------------------------------

## 12. Explainable Intelligence

Scores importantes devem ser explicáveis.

``` text
Opportunity Score: 87

Motivos:
+ Alta intenção comercial
+ Tendência crescente
+ Forte afinidade com o produto
+ Histórico positivo de conversão
- Comissão abaixo da média
```

O princípio vale para Customer Score, Lead Score, Trend Score, Purchase
Intent, Product Match, Opportunity Score e Recommendation Score.

------------------------------------------------------------------------

## 13. Measurement & Feedback

Uma inteligência comercial só possui valor se puder ser confrontada com
resultados reais.

``` text
Prediction
      ↓
Action
      ↓
Result
      ↓
Measurement
      ↓
Feedback
```

Exemplo:

``` text
JMF previu:
Opportunity Score = 91

Resultado:
Clicks = 150
Conversions = 12
Revenue = R$ 4.500
Commission = R$ 225

        ↓

Prediction vs Reality
```

Essa base permitirá calibrar regras e, futuramente, modelos estatísticos
ou de Machine Learning.

------------------------------------------------------------------------

## 14. Human-in-the-loop

``` text
JMF encontra oportunidade
        ↓
Score + explicação
        ↓
Humano analisa
        ↓
Aprova / Rejeita / Ajusta
        ↓
Ação
        ↓
Resultado
```

As decisões humanas também são dados úteis para aprendizado futuro.

------------------------------------------------------------------------

## 15. Machine Learning --- Somente Quando Houver Dados

``` text
Regras determinísticas
        ↓
Dados reais
        ↓
Histórico
        ↓
Prediction vs Reality
        ↓
Dataset confiável
        ↓
Modelos estatísticos
        ↓
Machine Learning
```

Machine Learning não deve ser requisito inicial da nova plataforma.

------------------------------------------------------------------------

## 16. Arquitetura Modular

``` text
JMF Intelligence Platform
│
├── Core
├── Customer Intelligence
├── Product Intelligence
├── Market Intelligence
├── Opportunity Intelligence
├── Measurement & Attribution
│
└── Modules
    ├── Retail Intelligence
    ├── Insurance Intelligence
    ├── CRM Intelligence
    ├── Marketplace Intelligence
    ├── Beauty Intelligence
    └── Affiliate / Curator Intelligence
```

**O Core não depende dos módulos verticais. Os módulos dependem do
Core.**

------------------------------------------------------------------------

## 17. Multi-Tenancy

Multi-tenancy será requisito estrutural.

``` text
Tenant / Organization
        │
        ├── Application A
        ├── Application B
        └── Application C
```

Uma organização poderá conectar PDV, CRM, e-commerce ou outras
aplicações ao mesmo contexto de inteligência, respeitando isolamento,
autorização e governança.

------------------------------------------------------------------------

## 18. API First

O JMF deve ser pensado como plataforma API-first.

Aplicações poderão consultar inteligência e enviar dados/eventos por
contratos estáveis. URLs e contratos definitivos serão definidos no
System Design.

------------------------------------------------------------------------

## 19. Segurança e Governança

Desde a fundação deverão ser considerados:

-   tenant isolation;
-   autenticação e autorização;
-   API tokens;
-   rate limiting;
-   audit log;
-   consentimento;
-   minimização e retenção de dados;
-   rastreabilidade;
-   idempotência;
-   proteção de dados pessoais;
-   LGPD;
-   logs sem exposição desnecessária de dados.

------------------------------------------------------------------------

## 20. Roadmap Macro Proposto

### Fase 0 --- Product Definition

Visão, problemas, usuários, domínios, limites, linguagem comum e
métricas de sucesso.

### Fase 1 --- Foundation

Multi-tenancy, applications, autenticação, autorização, API tokens,
auditoria, observabilidade e padrões arquiteturais.

### Fase 2 --- Event Intelligence

Event ingestion, schema, idempotência, sessions, behavioral events e
agregações básicas.

### Fase 3 --- Customer Intelligence

Customer 360, segmentação, RFM, engagement, scoring inicial e jornada.

### Fase 4 --- Market Intelligence

External signals, watchlists, trends, snapshots, trend score e purchase
intent.

### Fase 5 --- Product Intelligence

Catálogo, performance, afinidade, product matching e recomendações
básicas.

### Fase 6 --- Opportunity Intelligence

Oportunidades, scoring, explicabilidade, prioridade e lifecycle.

### Fase 7 --- Human Curation

Review queue, approve, reject, histórico e auditoria.

### Fase 8 --- Measurement & Attribution

Impressions, clicks, conversions, revenue, commission e attribution.

### Fase 9 --- Analytics & Feedback

Prediction vs Reality, performance, feedback e calibração.

### Fase 10 --- Production Hardening

Performance, segurança, observabilidade, testes, documentação, SDK/API e
deployment.

------------------------------------------------------------------------

## 21. Evoluções Futuras

Somente após o núcleo estar operacional e possuir dados reais
considerar:

``` text
Machine Learning
Advanced Recommendation
Predictive Analytics
AI Assistants
Content Generation
Marketing Automation
Fraud Intelligence
Automated Actions
Advanced Connectors
```

Esses recursos não devem contaminar o Core inicial.

------------------------------------------------------------------------

## 22. Estratégia para a Reescrita

O projeto atual deverá ser tratado como **LEGACY / REFERENCE**.

Ele contém conceitos, experimentos, regras e aprendizados importantes,
mas não deve ditar automaticamente a arquitetura da nova implementação.

A nova versão deve começar com:

``` text
Clean Database
Clean Migrations
Clear Domain Boundaries
New Roadmap
New Architecture
Explicit Module Contracts
```

Para cada funcionalidade legacy perguntar:

> Esta funcionalidade pertence ao Core, a um módulo ou não pertence mais
> à visão atual?

------------------------------------------------------------------------

## 23. Critérios para uma Funcionalidade Entrar no Core

Uma funcionalidade só deve fazer parte do Core se for necessária para
múltiplos módulos.

``` text
Multi-tenancy
→ Core

Events
→ Core

Attribution
→ Core/Measurement

Customer Segmentation
→ Intelligence

Emissão de NFC-e
→ LucraOne, NÃO Core

Apólice
→ Insurance Module, NÃO Core

Agenda de salão
→ Clube do Salão, NÃO Core

Affiliate Provider Magalu
→ Affiliate Module, NÃO Core
```

Essa regra protege a arquitetura contra nova mistura de
responsabilidades.

------------------------------------------------------------------------

## 24. Métrica de Sucesso

O sucesso não será medido pelo número de módulos ou quantidade de
código.

``` text
Detectou oportunidade?
        ↓
A oportunidade foi utilizada?
        ↓
Gerou uma ação?
        ↓
A ação produziu resultado?
        ↓
O resultado pode ser atribuído?
        ↓
A previsão estava correta?
```

Objetivo final:

``` text
DATA
 ↓
INTELLIGENCE
 ↓
OPPORTUNITY
 ↓
ACTION
 ↓
RESULT
 ↓
LEARNING
```

------------------------------------------------------------------------

## 25. Definição Final

> **JMF Intelligence Platform é uma plataforma modular de inteligência
> que transforma dados de clientes, produtos, transações e sinais de
> mercado em insights, previsões, recomendações e oportunidades
> comerciais mensuráveis para diferentes aplicações e setores.**

Produtos consumidores como LucraOne, sistemas de corretoras, CRM, Feira
Esquerda Livre, Clube do Salão e módulos de curadoria permanecem
independentes.

O JMF fornece a camada comum de inteligência que conecta esses
ecossistemas.

``` text
                    APPLICATIONS
                         ↓
                 DATA / MARKET SIGNALS
                         ↓
              JMF INTELLIGENCE PLATFORM
                         ↓
        ┌────────────────┼────────────────┐
        ↓                ↓                ↓
     CUSTOMER          PRODUCT          MARKET
   INTELLIGENCE      INTELLIGENCE     INTELLIGENCE
        └────────────────┼────────────────┘
                         ↓
                OPPORTUNITY INTELLIGENCE
                         ↓
                       ACTION
                         ↓
                      RESULT
                         ↓
                     FEEDBACK
```

------------------------------------------------------------------------

## 26. Próxima Sequência Documental

Com esta visão aprovada:

``` text
PRODUCT_VISION.md
        ↓
ARCHITECTURE.md
        ↓
ROADMAP.md
        ↓
SYSTEM_DESIGN.md
        ↓
IMPLEMENTATION
```

A implementação não deve começar antes de os limites entre **Core**,
**Intelligence Domains** e **Vertical Modules** estarem claramente
documentados.
