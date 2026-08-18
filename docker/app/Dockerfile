# =============================================================================
# jmf/app — UMA imagem, TRÊS papéis (SYSTEM_DESIGN §39.2)
#
# app        → php-fpm
# queue      → php artisan queue:work --queue=ingestion,default
# scheduler  → php artisan schedule:work
#
# Os três compartilham esta imagem e diferem APENAS no comando: build único,
# versão idêntica, zero divergência entre o código que serve requisição e o que
# processa fila. Verificado por comparação de digest em F1.1.
# =============================================================================

# -----------------------------------------------------------------------------
# Estágio 1 — composer-deps
# Reaproveitado enquanto composer.json/composer.lock não mudam (SYSTEM_DESIGN §39.3).
# -----------------------------------------------------------------------------
FROM composer:2.8 AS composer-deps

WORKDIR /app

# Só o manifesto: qualquer alteração em código-fonte não invalida esta camada.
COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-scripts \
        --no-progress \
        --no-interaction \
        --ignore-platform-reqs

# -----------------------------------------------------------------------------
# Estágio 2 — runtime
# PHP 8.3 FPM alpine + extensões obrigatórias (SYSTEM_DESIGN §2.1) + usuário não-root.
# -----------------------------------------------------------------------------
FROM php:8.3-fpm-alpine AS runtime

# Versão da minor fixada pela imagem base; nunca `latest`.
ARG APP_UID=1000
ARG APP_GID=1000

# fcgi  -> cgi-fcgi, usado pelo health check do PHP-FPM (ping)
# mysql-client -> apenas o cliente; o SERVIDOR MySQL nunca vive aqui (regra inviolável 1)
RUN apk add --no-cache \
        bash \
        fcgi \
        icu-libs \
        libsodium \
        libzip \
        oniguruma \
        tzdata \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libsodium-dev \
        libzip-dev \
        oniguruma-dev \
        linux-headers \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        bcmath \
        intl \
        opcache \
        pcntl \
        zip \
        sodium \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear

# Extensões conferidas contra SYSTEM_DESIGN §2.1: pdo_mysql, redis, bcmath, intl,
# opcache, pcntl, mbstring, openssl, json, sodium, zip.
# mbstring, openssl e json já vêm compiladas na imagem oficial php:8.3-fpm-alpine.

# Usuário não-root (regra inviolável 8). uid 1000 conforme §39.3.
RUN addgroup -g ${APP_GID} -S jmf \
    && adduser -u ${APP_UID} -S jmf -G jmf -s /bin/bash \
    && mkdir -p /var/www/html \
    && chown -R jmf:jmf /var/www/html

# Composer DENTRO da imagem: é o que sustenta o Definition of Done de F1.1 —
# nenhum comando do projeto exige PHP nem Composer instalados no host
# (regra inviolável 10: tudo passa por `docker compose exec`).
COPY --from=composer-deps /usr/bin/composer /usr/local/bin/composer

COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-jmf.ini
COPY docker/app/php-fpm.d/zz-jmf.conf /usr/local/etc/php-fpm.d/zz-jmf.conf
COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/app/healthcheck/ /usr/local/bin/healthcheck/

RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/healthcheck/*.sh

WORKDIR /var/www/html

# -----------------------------------------------------------------------------
# Estágio 3 — app
# Produção: vendor do estágio 1 + código. Dev: o bind mount do compose sobrepõe
# o código, e o vendor vem do volume nomeado (SYSTEM_DESIGN §39.4).
# -----------------------------------------------------------------------------
FROM runtime AS app

COPY --from=composer-deps --chown=jmf:jmf /app/vendor ./vendor
COPY --chown=jmf:jmf . .

# Diretórios que o Laravel precisa escrever. Criados aqui porque o .dockerignore
# deliberadamente exclui o conteúdo de storage/ e bootstrap/cache/ da imagem.
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R jmf:jmf storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

USER jmf

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
