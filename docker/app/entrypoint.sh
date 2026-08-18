#!/bin/bash
# =============================================================================
# entrypoint.sh — responsabilidades EXATAS de SYSTEM_DESIGN §39.3
#
#   1. aguardar MySQL e Redis saudáveis (com timeout e falha ruidosa);
#   2. validar variáveis obrigatórias — ausência de APP_KEY aborta o start;
#   3. config:cache, route:cache, event:cache em produção;
#   4. exec do comando recebido.
#
# O ENTRYPOINT NÃO APLICA MIGRATIONS (regra inviolável 12). app, queue e
# scheduler compartilham a imagem e podem ter réplicas (--scale queue=N);
# migrar no start faria N processos disputarem DDL simultaneamente. A migration
# é passo one-shot do deploy (§39.4.1).
# =============================================================================
set -euo pipefail

log() { printf '{"level":"%s","component":"docker.entrypoint","message":"%s"}\n' "$1" "$2" >&2; }
die() { log error "$1"; exit 1; }

WAIT_TIMEOUT="${JMF_DEPENDENCY_WAIT_TIMEOUT:-60}"

# -----------------------------------------------------------------------------
# 1. Aguardar dependências — com timeout e falha ruidosa, nunca espera infinita.
# -----------------------------------------------------------------------------
wait_for() {
    local name="$1" host="$2" port="$3" waited=0
    log info "aguardando ${name} em ${host}:${port}"
    until php -r '
        $fp = @fsockopen($argv[1], (int) $argv[2], $errno, $errstr, 2);
        if ($fp === false) { exit(1); }
        fclose($fp);
        exit(0);
    ' "$host" "$port" 2>/dev/null; do
        waited=$((waited + 2))
        if [ "$waited" -ge "$WAIT_TIMEOUT" ]; then
            die "${name} indisponivel em ${host}:${port} apos ${WAIT_TIMEOUT}s — abortando o start"
        fi
        sleep 2
    done
    log info "${name} disponivel"
}

if [ "${JMF_WAIT_FOR_DEPENDENCIES:-true}" = "true" ]; then
    wait_for mysql "${DB_HOST:-mysql}" "${DB_PORT:-3306}"
    wait_for redis "${REDIS_HOST:-redis}" "${REDIS_PORT:-6379}"
fi

# -----------------------------------------------------------------------------
# 2. Variáveis obrigatórias — ausência aborta o start, nunca degrada em silêncio.
#    JMF_IDENTITY_PEPPER (§39.5) passa a ser exigida quando a resolução de
#    identidade existir (F2.9); em F1.1 ainda não há consumidor.
# -----------------------------------------------------------------------------
[ -n "${APP_KEY:-}" ] || die "APP_KEY ausente — o start foi abortado (SYSTEM_DESIGN §39.3)"

# -----------------------------------------------------------------------------
# 3. Cache de configuração — SOMENTE em produção. Em dev o cache esconderia
#    alteração de .env e produziria comportamento não reproduzível.
# -----------------------------------------------------------------------------
if [ "${APP_ENV:-local}" = "production" ]; then
    log info "gerando cache de configuracao, rotas e eventos"
    php artisan config:cache
    php artisan route:cache
    php artisan event:cache
fi

# -----------------------------------------------------------------------------
# 4. exec — o processo do container é o processo real, não um filho de shell.
#    Sem isso, sinais e `docker stop` não chegam ao PHP-FPM nem ao worker.
# -----------------------------------------------------------------------------
log info "iniciando: $*"
exec "$@"
