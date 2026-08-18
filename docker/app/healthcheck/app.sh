#!/bin/bash
# Health check do serviço `app`: o PHP-FPM responde ao ping no socket FastCGI.
# Fala direto com o FPM (porta 9000), sem passar pelo Nginx — o objetivo é
# provar que ESTE container está saudável, não a cadeia inteira.
set -euo pipefail

RESPONSE="$(SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET \
    cgi-fcgi -bind -connect 127.0.0.1:9000 2>/dev/null)"

echo "$RESPONSE" | grep -q "pong" || {
    echo "php-fpm nao respondeu pong ao /ping" >&2
    exit 1
}
