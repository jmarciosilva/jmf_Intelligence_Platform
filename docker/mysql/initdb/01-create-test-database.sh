#!/bin/bash
# =============================================================================
# Banco DEDICADO à suíte de testes (F1.3.1).
#
# A suíte roda com `migrate:fresh`, que derruba TODAS as tabelas do banco em que
# roda. Apontá-la para o banco de desenvolvimento seria destruir o ambiente do
# desenvolvedor a cada execução — e, antes da F1.3.1, o defeito era o oposto e
# igualmente ruim: a suíte escrevia no banco de desenvolvimento e deixava os
# registros lá entre execuções.
#
# A imagem oficial do MySQL concede privilégios ao usuário da aplicação apenas
# sobre MYSQL_DATABASE. Este script roda UMA vez, na inicialização do datadir, e
# estende o mesmo direito ao banco de teste.
#
# -----------------------------------------------------------------------------
# NENHUM `set` AQUI, E ISSO É DELIBERADO.
#
# O entrypoint oficial do MySQL trata os arquivos de /docker-entrypoint-initdb.d
# assim:
#
#     *.sh)  if [ -x "$f" ]; then "$f"        # executa em subprocesso
#            else                 . "$f"      # SOURCE no shell do entrypoint
#            fi
#
# Quando o arquivo não é executável ele é lido com `source`, e qualquer `set -u`
# daqui passa a valer para o entrypoint. Algumas linhas adiante o entrypoint
# referencia `$MYSQL_ONETIME_PASSWORD`, que é opcional e normalmente não está
# definida — e a inicialização do MySQL aborta com:
#
#     docker-entrypoint.sh: line 342: MYSQL_ONETIME_PASSWORD: unbound variable
#
# O bit de execução está no índice do git (100755), então o caminho normal é o
# subprocesso. Mas o bit não sobrevive a todo checkout, e o Docker Desktop no
# Windows reporta 0755 para qualquer arquivo em bind mount — foi por isso que a
# falha só apareceu no runner Linux do CI. Não depender do bit é o que torna
# este script correto nos dois caminhos.
#
# Pelo mesmo motivo, toda expansão abaixo é protegida com `${VAR:-}`: sob um
# `set -u` herdado, uma variável ausente derrubaria o entrypoint pai.
# =============================================================================

jmf_test_database="${JMF_TEST_DATABASE:-jmf_testing}"

if [ -z "${MYSQL_ROOT_PASSWORD:-}" ] || [ -z "${MYSQL_USER:-}" ]; then
    echo "[jmf] MYSQL_ROOT_PASSWORD ou MYSQL_USER ausente — banco de teste NAO criado" >&2
    exit 1
fi

if ! mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${jmf_test_database}\`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

GRANT ALL PRIVILEGES ON \`${jmf_test_database}\`.* TO '${MYSQL_USER}'@'%';

FLUSH PRIVILEGES;
SQL
then
    echo "[jmf] falha ao criar o banco de teste '${jmf_test_database}'" >&2
    exit 1
fi

echo "[jmf] banco de teste '${jmf_test_database}' pronto para '${MYSQL_USER}'"

unset jmf_test_database
