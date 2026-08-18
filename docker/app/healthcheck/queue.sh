#!/bin/bash
# Health check do serviço `queue`: heartbeat em Redis com frescor < 60 s
# (SYSTEM_DESIGN §39.2). O worker grava a chave a cada volta do laço; um worker
# travado para de renovar e o container fica unhealthy — que é exatamente o
# sinal que um `pgrep` no processo não daria.
set -euo pipefail
exec php /var/www/html/artisan jmf:heartbeat-check queue --max-age=60
