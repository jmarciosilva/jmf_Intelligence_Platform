# Runbook — ambiente local de desenvolvimento

**Subfase:** F1.1 — Ambiente Docker e esqueleto Laravel 12
**Escopo:** operação do ambiente local. Deploy, produção e observabilidade avançada **não** pertencem a este runbook.
**Fontes:** `ARCHITECTURE.md §37` · `SYSTEM_DESIGN.md §39` · `ROADMAP.md` F1.1

> Setup inicial e comandos do dia a dia estão no [`README.md`](../../README.md). Este runbook cobre **operação e diagnóstico**: o que fazer quando algo não está como deveria.

---

## 1. Topologia

```mermaid
flowchart TB
    subgraph NET["network jmf_internal"]
        NGX["nginx:1.27-alpine<br/>única porta publicada"]
        APP["app · jmf/app<br/>php-fpm"]
        QUE["queue · jmf/app<br/>queue:work ingestion,default"]
        SCH["scheduler · jmf/app<br/>schedule:work"]
        MSQ[("mysql:8.0<br/>volume jmf_mysql")]
        RDS[("redis:7-alpine<br/>volume jmf_redis · AOF")]
    end
    HOST["host: localhost:8080"] --> NGX
    NGX --> APP
    APP --> MSQ & RDS
    QUE --> MSQ & RDS
    SCH --> MSQ & RDS
```

**Uma imagem, três papéis.** `app`, `queue` e `scheduler` são a mesma `jmf/app`, diferindo apenas no comando.

---

## 2. Volumes

| Volume | Conteúdo | Perder apaga o quê |
|---|---|---|
| `jmf_mysql` | Datadir do MySQL | **O banco.** Só remova deliberadamente. Contém `jmf` (desenvolvimento) e `jmf_testing` (suíte). |
| `jmf_redis` | AOF do Redis | Cache e fila. Reconstruíveis — o AOF existe para não perder job em restart, não para recuperação de desastre. |
| `jmf_vendor` | `vendor/` | Nada permanente — o volume é repopulado a partir da imagem. |
| `jmf_storage` | `storage/` | Nada permanente em F1.1. Log da aplicação vai para stdout. |
| `jmf_bootstrap_cache` | `bootstrap/cache/` | Nada. É cache gerado. |

**Por que `vendor/`, `storage/` e `bootstrap/cache` são volumes nomeados e não bind mount** — dois motivos somados:

1. bind mount degrada I/O no Windows (`SYSTEM_DESIGN §39.4`);
2. o bind mount do Docker Desktop no Windows entrega os subdiretórios como `root:root 0755`, e o container roda como **não-root** (regra inviolável 8) — sem volume nomeado, o Laravel não consegue escrever em `bootstrap/cache` e o container morre no boot.

São artefatos **gerados**, não código-fonte: não precisam existir no host.

**Por que `vendor/` é volume nomeado, e não apenas o bind mount** — isto é **requisito**, não
otimização de I/O. O bind mount cobre `/var/www/html` inteiro com o diretório do host, e num
checkout limpo — CI, clone novo — o host **não tem** `vendor/`. Sem o volume, o `vendor/` que a
imagem carrega fica mascarado por um diretório inexistente e o container morre em
`require vendor/autoload.php`. Um volume nomeado vazio é populado pelo Docker **a partir da
imagem**, então o container sempre enxerga o vendor do artefato construído.
`tests/Architecture/ContainerDependencyIntegrityTest.php` reprova o compose se esse volume sumir.

**Por que `queue` e `scheduler` esperam `app` ficar healthy** — os três sobem da **mesma** imagem e
compartilham `jmf_storage` e `jmf_bootstrap_cache`. Partindo simultaneamente, disputavam a população
inicial do volume e a subida morria com `failed to mkdir .../storage/framework: file exists`. Era uma
corrida, então falhava de forma intermitente — inclusive no CI. Serializar o start pelo
`depends_on: app: condition: service_healthy` elimina a disputa sem abrir mão dos volumes (F1.3.1).

```bash
docker volume ls | grep jmf
docker volume inspect jmf_jmf_mysql
```

---

## 3. Verificações de sanidade

Roteiro completo, na ordem em que se degrada.

```bash
# 3.1 — os seis serviços estão healthy?
docker compose ps
# esperado: 6 linhas com (healthy)

# 3.2 — a aplicação responde?
curl -s http://localhost:8080/health/live   # {"status":"ok"}
curl -s http://localhost:8080/health/ready  # {"status":"ok","components":{...}}

# 3.3 — os três papéis usam a mesma imagem?
for s in app queue scheduler; do
  docker inspect --format '{{.Image}}' "$(docker compose ps -q $s)"
done
# esperado: três digests idênticos

# 3.4 — o container é non-root?
docker compose exec app id
# esperado: uid=1000(jmf) gid=1000(jmf)

# 3.5 — as extensões PHP exigidas estão carregadas?
docker compose exec app php -m | grep -E '^(pdo_mysql|redis|bcmath|intl|pcntl|sodium|zip|mbstring|openssl|json)$'
docker compose exec app php -m | grep -i opcache

# 3.6 — conectividade real com MySQL e Redis?
docker compose exec redis redis-cli ping
docker compose exec mysql mysqladmin ping -h 127.0.0.1 -u root -p"$DB_ROOT_PASSWORD"

# 3.7 — os heartbeats estão frescos?
docker compose exec queue /usr/local/bin/healthcheck/queue.sh
docker compose exec scheduler /usr/local/bin/healthcheck/scheduler.sh
docker compose exec redis redis-cli keys '*heartbeat*'

# 3.8 — a suíte passa DENTRO do container?
docker compose exec app php artisan test
```

---

## 4. Procedimentos

### 4.1 Reiniciar um serviço

```bash
docker compose restart app        # após alterar php.ini ou o pool do FPM
docker compose restart queue      # após alterar código consumido pelo worker
docker compose restart scheduler
```

> O worker **não recarrega código sozinho**. Depois de alterar algo que ele executa, reinicie — em produção isso é `queue:restart`, que o `--max-time=3600` também resolve por reciclagem.

### 4.2 Reconstruir a imagem

```bash
docker compose build app                 # usa cache
docker compose build --no-cache app      # do zero (após mudar extensões PHP)
docker compose up -d --force-recreate app queue scheduler
```

Alterou `composer.json` ou `composer.lock`? O estágio `composer-deps` é invalidado e o `vendor/` da imagem é refeito. Como em dev o `vendor/` vem do **volume**, atualize-o também:

```bash
docker compose exec app composer install
```

### 4.3 Parar sem perder dados

```bash
docker compose stop     # containers parados, volumes intactos
docker compose down     # containers removidos, volumes INTACTOS
```

`docker compose down` **preserva** os volumes. Já validado: dado gravado no MySQL sobrevive a `down` seguido de `up`.

### 4.4 Recomeçar do zero — destrutivo

```bash
docker compose down -v          # APAGA jmf_mysql, jmf_redis e os demais
docker compose build
docker compose up -d --wait
docker compose exec app composer install
```

Use quando o datadir do MySQL estiver corrompido ou quando quiser um ambiente virgem. **Apaga o banco local.**

### 4.5 Migrations

Nunca automáticas (regra inviolável 12) — mas **descobertas** automaticamente.

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:status
```

Migrations de módulo vivem em `modules/<Modulo>/Database/migrations/` e só são enxergadas pelo
`migrate` porque o ServiceProvider do módulo as registra:

```php
public function boot(): void
{
    $this->loadMigrationsFrom(__DIR__.'/Database/migrations');
}
```

**Esquecer essa linha faz a migration existir no disco e ser invisível** — foi exatamente a falha
que a F1.3.1 corrigiu. `tests/Feature/Tenancy/ModuleMigrationDiscoveryTest.php` reprova qualquer
módulo com `Database/migrations` cujo provider não a registre; ao criar um módulo novo, registre o
caminho antes mesmo de existir a primeira migration.

### 4.5.1 Banco dedicado da suíte de testes

A suíte roda contra **`jmf_testing`**, nunca contra `jmf`. `RefreshDatabase` executa `migrate:fresh`,
que derruba todas as tabelas do banco em que roda — apontá-lo para o banco de trabalho destruiria o
ambiente a cada execução.

O banco é criado por `docker/mysql/initdb/01-create-test-database.sh`, que o MySQL executa **uma
vez**, na inicialização do datadir. Se o volume `jmf_mysql` foi criado antes da F1.3.1, o banco não
existe e a suíte falha com `Access denied ... to database 'jmf_testing'`. A correção é recriar o
volume:

```bash
docker compose down -v
docker compose up -d --wait
```

### 4.6 Inspecionar a imagem construída

```bash
# .dockerignore é eficaz?
docker run --rm --entrypoint sh jmf/app:dev -c 'ls -a /var/www/html | head -30'
docker run --rm --entrypoint sh jmf/app:dev -c '[ -e /var/www/html/.env ] && echo FALHA || echo ok'
docker run --rm --entrypoint sh jmf/app:dev -c '[ -d /var/www/html/.git ] && echo FALHA || echo ok'

# camadas e tamanho
docker image history jmf/app:dev
docker image inspect jmf/app:dev --format '{{.Config.User}} {{.Config.Entrypoint}} {{.Config.Cmd}}'
```

---

## 5. Diagnóstico por sintoma

### 5.1 `queue` ou `scheduler` em `Restarting`

```bash
docker compose logs queue --tail=40
```

| Mensagem | Causa | Ação |
|---|---|---|
| `bootstrap/cache directory must be present and writable` | Volume de cache não populado | `docker compose down && docker compose up -d --wait` |
| `Failed to open stream: vendor/autoload.php` | `vendor/` vazio | `docker compose exec app composer install` |
| `APP_KEY ausente` | `.env` incompleto | Gere a chave; ver README |
| `mysql indisponivel apos 60s` | MySQL inicializando | Aguarde; o entrypoint falha **ruidosamente**, de propósito |

### 5.2 `/health/ready` devolvendo `503`

A resposta **nomeia** o componente:

```bash
curl -s http://localhost:8080/health/ready
# {"status":"fail","components":{"mysql":"fail","redis":"ok"}}
```

O detalhe da exceção fica no **log**, nunca na resposta HTTP:

```bash
docker compose logs app --tail=30 | grep health.dependency_unavailable
```

Isso é comportamento correto, não bug: a resposta pública não expõe versão, hostname nem detalhe explorável.

### 5.3 Nginx respondendo `502`

O `app` está fora ou o PHP-FPM não aceita conexão.

```bash
docker compose ps app
docker compose exec app /usr/local/bin/healthcheck/app.sh
docker compose logs app --tail=40
```

### 5.4 `Permission denied` ao escrever

Indica que algum caminho de escrita voltou a ser bind mount. Confirme que os três volumes de runtime estão montados:

```bash
docker compose exec app sh -c 'touch storage/logs/.probe && echo ok && rm storage/logs/.probe'
docker inspect "$(docker compose ps -q app)" --format '{{range .Mounts}}{{.Type}} {{.Destination}}{{"\n"}}{{end}}'
```

Esperado: `volume /var/www/html/vendor`, `volume /var/www/html/storage`, `volume /var/www/html/bootstrap/cache` e `bind /var/www/html`.

---

## 6. Log

Os containers escrevem em **stdout/stderr**; nenhum arquivo de log é gerenciado dentro do container (`SYSTEM_DESIGN §33.1`).

Cada serviço declara rotação do driver de log — `max-size: 10m`, `max-file: 3` (§39.4.2). Sem esse limite, o horizonte de log passa a ser o disco.

```bash
docker compose logs -f --tail=100
docker compose logs app | grep '"level":"error"'
```

Log estruturado JSON, redator de PII, `correlation_id` propagado e métricas são **F1.9**. Alertas e painel são **F10.5**. Nada disso existe aqui.

---

## 7. O que este ambiente ainda NÃO tem

Registro explícito, para evitar que a ausência seja lida como defeito:

| Ausente | Subfase |
|---|---|
| Estrutura modular `modules/` e testes de arquitetura | **F1.2** |
| Tenant, Application, API Key, autenticação, autorização | F1.3 – F1.7 |
| Audit log, observabilidade, `/health/deep` | F1.8, F1.9 |
| Envelope de API, rate limit, idempotência HTTP | F1.10 |
| Filas além de `ingestion` e `default` | capacidade futura (**D-15**) |
| Qualquer migration ou tabela de domínio | F1.3 em diante |
| Ingestão de eventos, adapter da vertical piloto | F2.1, F2.11 |
| Inteligência, oportunidade, curadoria, measurement | F3 – F8 |
| `docker-compose.prod.yml`, TLS, deploy | **F10.1** |

---

## 8. Nota sobre as migrations padrão do esqueleto Laravel

O esqueleto `laravel/laravel` v12 traz três migrations em `database/migrations/`: `users`/`password_reset_tokens`/`sessions`, `cache` e `jobs`.

**Elas não foram executadas em F1.1, e o arquivo foi deixado como veio do esqueleto.** Motivo: `SYSTEM_DESIGN.md §7` especifica a tabela `users` com forma própria, para **F1.6**, e a plataforma usa **Redis** para cache e fila — as tabelas `cache` e `jobs` não têm consumidor.

Aplicá-las agora criaria schema que contradiz o design aprovado e antecipa F1.6.

> **Item para decisão humana antes de F1.6:** manter, ajustar ou remover essas três migrations do esqueleto. F1.1 não decidiu por conta própria — apenas não as executou.
