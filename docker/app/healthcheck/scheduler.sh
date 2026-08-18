#!/bin/bash
# Health check do serviço `scheduler`: heartbeat em Redis com frescor < 120 s
# (SYSTEM_DESIGN §39.2). O scheduler renova a chave a cada minuto.
set -euo pipefail
exec php /var/www/html/artisan jmf:heartbeat-check scheduler --max-age=120
