# JMF Intelligence Platform

Plataforma genérica de inteligência de dados. Recebe eventos canônicos de aplicações independentes, interpreta comportamento, produz oportunidades explicáveis e mede se a previsão estava correta.

**Estado atual:** Fase 0 (definição de produto) concluída · **F1.1** (ambiente Docker e esqueleto Laravel 12), **F1.2** (estrutura modular e testes de arquitetura), **F1.3** (Tenant e TenantContext) e **F1.3.1** (hardening multi-tenant) concluídas. A fundação de isolamento existe e é verificada; o primeiro domínio de negócio começa em F1.4.

| Documento | O que define |
|---|---|
| [`PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md`](PRODUCT_VISION_JMF_INTELLIGENCE_PLATFORM.md) | Por que a plataforma existe |
| [`ARCHITECTURE.md`](ARCHITECTURE.md) | Estrutura, limites e regras |
| [`SYSTEM_DESIGN.md`](SYSTEM_DESIGN.md) | Contratos técnicos concretos |
| [`ROADMAP.md`](ROADMAP.md) | O que se constrói, em que ordem |
| [`docs/GLOSSARY.md`](docs/GLOSSARY.md) | Linguagem ubíqua |
| [`docs/openapi/v1.yaml`](docs/openapi/v1.yaml) | Contrato HTTP da Foundation |
| [`docs/events/`](docs/events/) | Catálogo canônico de eventos (23 JSON Schemas) |
| [`docs/FOUNDATION_ACCEPTANCE.md`](docs/FOUNDATION_ACCEPTANCE.md) | Quando a Foundation está pronta |
| [`docs/runbooks/local-environment.md`](docs/runbooks/local-environment.md) | Operação do ambiente local |

---

## Pré-requisitos

**Apenas Docker.** Nenhum comando deste projeto exige PHP, Composer, MySQL, Redis ou Node instalados na máquina — tudo roda em container (`SYSTEM_DESIGN §39.6`, regra 10).

| Item | Versão | Nota |
|---|---|---|
| Docker Desktop | 24+ | Validado com 29.6.1 |
| Docker Compose | v2+ | Validado com v5.3.0 |
| Git Bash / PowerShell / WSL | — | Windows é ambiente de desenvolvimento oficial |
| Espaço em disco | ~3 GB | Imagens + volumes |

> **Windows:** o projeto é desenvolvido em Windows e implantado em Linux, **com a mesma imagem**. Se você usa Git Bash, prefixe comandos `docker` com `MSYS_NO_PATHCONV=1` quando eles passarem caminhos absolutos.

---

## Primeira subida

```bash
# 1. Copie o modelo de ambiente. .env NUNCA é versionado.
cp .env.example .env

# 2. Defina as senhas locais em .env:
#      DB_PASSWORD=...  e  DB_ROOT_PASSWORD=...
#    Valores locais, sem relação com produção.

# 3. Construa as imagens.
docker compose build

# 4. Gere a APP_KEY (32 bytes) e cole em .env.
#    A ausência de APP_KEY ABORTA o start do container, de propósito.
docker compose run --rm --no-deps -e JMF_WAIT_FOR_DEPENDENCIES=false \
  --entrypoint php app -r 'echo "base64:".base64_encode(random_bytes(32)),PHP_EOL;'

# 5. Suba o ambiente e espere todos os serviços ficarem healthy.
docker compose up -d --wait

# 6. Instale as dependências de desenvolvimento no volume vendor.
docker compose exec app composer install

# 7. Confirme.
curl http://localhost:8080/health/live
curl http://localhost:8080/health/ready
```

`GET /health/ready` deve responder `200` com:

```json
{"status":"ok","components":{"mysql":"ok","redis":"ok"}}
```

---

## Serviços

Seis serviços, uma network interna (`jmf_internal`) e uma única porta publicada.

| Serviço | Imagem | Papel | Porta no host |
|---|---|---|---|
| `nginx` | `jmf/nginx:dev` | Front HTTP → PHP-FPM | `8080` |
| `app` | **`jmf/app:dev`** | `php-fpm` | — |
| `queue` | **`jmf/app:dev`** | `queue:work --queue=ingestion,default` | — |
| `scheduler` | **`jmf/app:dev`** | `schedule:work` | — |
| `mysql` | `mysql:8.0` | Banco | `33061` (inspeção) |
| `redis` | `redis:7-alpine` | Cache, fila, locks | `63791` (inspeção) |

**`app`, `queue` e `scheduler` compartilham a MESMA imagem** e diferem apenas no comando. Build único, versão idêntica, zero divergência entre o código que serve requisição e o que processa fila:

```bash
for s in app queue scheduler; do
  docker inspect --format '{{.Image}}' "$(docker compose ps -q $s)"
done   # os três digests devem ser idênticos
```

---

## Comandos do dia a dia

Tudo passa por `docker compose exec` — **nada exige PHP no host.**

```bash
# Subir / parar
docker compose up -d --wait
docker compose stop                 # para, preserva dados
docker compose down                 # remove containers, PRESERVA volumes
docker compose down -v              # remove TAMBÉM os volumes (apaga o banco)

# Estado e logs
docker compose ps
docker compose logs -f app
docker compose logs -f queue scheduler

# Suíte de testes (DENTRO do container)
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=HealthCheckService

# Composer
docker compose exec app composer install
docker compose exec app composer show

# Artisan
docker compose exec app php artisan about
docker compose exec app php artisan route:list

# Shell
docker compose exec app sh
docker compose exec mysql mysql -u root -p"$DB_ROOT_PASSWORD" jmf
docker compose exec redis redis-cli
```

---

## Migrations — sempre manuais

**O entrypoint NÃO aplica migrations**, de propósito (`SYSTEM_DESIGN §39.6`, regra 12). `app`, `queue` e `scheduler` compartilham a imagem e podem ter réplicas; migrar no start faria N processos disputarem DDL simultaneamente.

```bash
# Desenvolvimento: manual, quando você decidir.
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:status
```

Em produção a migration é **passo one-shot do deploy** (`SYSTEM_DESIGN §39.4.1`), com o usuário `DB_MIGRATION_USERNAME` — o único com DDL.

> **F1.1 não tem migration alguma.** As tabelas entram nas subfases correspondentes do `ROADMAP.md`. As migrations padrão do esqueleto Laravel **não foram executadas** — ver `docs/runbooks/local-environment.md`.

---

## Fila e scheduler

O worker consome **apenas** as filas da Foundation: `ingestion` e `default` (**D-15**). As seis filas de `ARCHITECTURE.md §21` são capacidade futura e não estão ativas.

```bash
docker compose logs -f queue
docker compose restart queue          # recarrega código após alteração
docker compose exec redis redis-cli llen queues:ingestion
```

`--max-time=3600` recicla o worker de hora em hora: contorna vazamento de memória sem perder job — ele termina o job corrente antes de sair.

O `scheduler` roda em **processo separado** (`schedule:work`), nunca dentro do `app`.

```bash
docker compose exec app php artisan schedule:list
```

**Health check de `queue` e `scheduler`** é um *heartbeat* em Redis: o processo renova uma chave e o Docker verifica o frescor dela. Um worker travado mantém o processo vivo mas para de renovar — e é exatamente esse caso que o health check precisa capturar.

```bash
docker compose exec queue /usr/local/bin/healthcheck/queue.sh
docker compose exec scheduler /usr/local/bin/healthcheck/scheduler.sh
```

---

## Health endpoints

| Endpoint | Verifica | Resposta |
|---|---|---|
| `GET /health/live` | Processo respondendo | `200` |
| `GET /health/ready` | MySQL **e** Redis | `200` saudável · `503` com dependência fora |

`/health/live` é **liveness** e não toca em dependência externa: um liveness que depende do banco faz o orquestrador matar um container saudável quando o banco oscila.

Nenhum dos dois devolve dado sensível — sem versão, sem hostname, sem detalhe explorável.

`/health/deep` **não existe** nesta fase: é F1.9.

---

## Troubleshooting

| Sintoma | Causa provável | O que fazer |
|---|---|---|
| `APP_KEY ausente — o start foi abortado` | `.env` sem `APP_KEY` | Gere a chave (passo 4 da primeira subida). É proteção deliberada, não bug. |
| `DB_PASSWORD obrigatoria — defina em .env` | `.env` incompleto | Preencha `DB_PASSWORD` e `DB_ROOT_PASSWORD`. |
| `queue`/`scheduler` em `Restarting` | `vendor/` vazio no volume | `docker compose exec app composer install` e `docker compose restart queue scheduler`. |
| `/health/ready` em `503` | MySQL ou Redis fora | `docker compose ps` mostra qual; a resposta nomeia o componente. |
| `mysql indisponivel apos 60s` no start | MySQL ainda inicializando | Primeira subida inicializa o datadir. Aguarde e repita `docker compose up -d --wait`. |
| Porta `8080` ocupada | Outro serviço no host | Ajuste `APP_HTTP_PORT` no `.env`. |
| Alteração de código sem efeito | Cache de config | Em dev não há `config:cache`; se você o gerou, `docker compose exec app php artisan config:clear`. |
| Lentidão de I/O | Bind mount no Windows | `vendor/`, `storage/` e `bootstrap/cache` já são volumes nomeados por isso. |
| `Access denied ... to database 'jmf_testing'` ao rodar a suíte | Volume do MySQL criado antes da F1.3.1 | O banco de teste é criado por um script de init que roda **uma vez**, na inicialização do datadir. `docker compose down -v && docker compose up -d --wait`. |
| `tenants doesn't exist` | Migrations não aplicadas | `docker compose exec app php artisan migrate`. As migrations dos módulos são descobertas automaticamente pelos ServiceProviders. |
| `class not found` após instalar pacote | Autoload desatualizado | `docker compose exec app composer dump-autoload`. |

Diagnóstico mais profundo, incluindo reconstrução do ambiente: [`docs/runbooks/local-environment.md`](docs/runbooks/local-environment.md).

---

## Segurança do ambiente local

- **Nenhum segredo é versionado.** `.env` está no `.gitignore` **e** no `.dockerignore`.
- `.env.example` traz **nomes e formatos**, jamais valores reais.
- Os containers rodam como **usuário não-root** (`jmf`, uid 1000).
- MySQL e Redis **nunca** vivem dentro do container da aplicação.
- A imagem construída **não contém** `.env`, `.git/`, `tests/`, `docs/` nem `storage/logs/` — verificado no CI.

---

## CI

`.github/workflows/ci.yml` executa, em todo push e pull request:

| Job | O que faz |
|---|---|
| **Scan de segredos** | `gitleaks` sobre o histórico completo — bloqueia o merge |
| **Lint OpenAPI** | `spectral` sobre `docs/openapi/v1.yaml` |
| **Build e testes** | Constrói `jmf/app`, verifica `.dockerignore` e non-root, sobe os 6 serviços, roda a suíte **dentro do container** e valida o ciclo `503 → 200` de `/health/ready` |

CI ≠ CD: **não existe passo de deploy**. Publicação de imagem e deploy são F10.1.
