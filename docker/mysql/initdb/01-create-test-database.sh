#!/bin/bash
# =============================================================================
# Banco DEDICADO à suíte de testes (F1.3.1).
#
# A suíte roda com `migrate:fresh`, que derruba TODAS as tabelas do banco em que
# roda. Apontá-la para o banco de desenvolvimento seria destruir o ambiente do
# desenvolvedor a cada execução — e, antes da F1.3.1, o defeito era o oposto e
# igualmente ruim: a suíte escrevia no banco de desenvolvimento e deixava os
# registros lá entre execuções, tornando a segunda execução dependente da
# primeira.
#
# A imagem oficial do MySQL concede privilégios ao usuário da aplicação apenas
# sobre MYSQL_DATABASE. Este script roda UMA vez, na inicialização do datadir, e
# estende o mesmo direito ao banco de teste.
#
# Nome fixo `jmf_testing`, espelhado em phpunit.xml. Nenhum segredo é escrito
# aqui: usuário e senha vêm do ambiente do próprio container.
# =============================================================================
set -euo pipefail

TEST_DATABASE="${JMF_TEST_DATABASE:-jmf_testing}"

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${TEST_DATABASE}\`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

GRANT ALL PRIVILEGES ON \`${TEST_DATABASE}\`.* TO '${MYSQL_USER}'@'%';

FLUSH PRIVILEGES;
SQL

echo "[jmf] banco de teste '${TEST_DATABASE}' pronto para '${MYSQL_USER}'"
