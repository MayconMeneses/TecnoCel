#!/bin/sh
# Zera o banco de teste descartavel (tecnocel_test) antes de uma rodada completa (T-14). Os testes nao apagam o que
# gravam nos livros somente insercao, entao os dados sinteticos se acumulavam entre rodadas ate estourar a memoria de
# uma tela que lista tudo da loja (UsersLivewireTest, na rodada da D-50). O migrate:fresh apaga as tabelas do esquema
# public; o esquema app_private (funcoes da plataforma) precisa sair a parte, senao a migracao seguinte falha.
# O nome do banco e fixo aqui: o banco de desenvolvimento (tecnocel) nunca e tocado.
# Uso, na raiz do projeto: sh scripts/podman/reset-test-db.sh
set -eu
. "$(dirname "$0")/lib.sh"
sincronizar
docker-compose up -d --wait db > /dev/null
docker-compose run --rm --no-deps -T platform sh -c '
set -eu
php -r "\$p = new PDO(\"pgsql:host=\".getenv(\"DB_HOST\").\";port=5432;dbname=tecnocel_test\", getenv(\"DB_OWNER_USERNAME\"), getenv(\"DB_OWNER_PASSWORD\"));
if (\$p->query(\"select current_database()\")->fetchColumn() !== \"tecnocel_test\") { fwrite(STDERR, \"banco errado\n\"); exit(1); }
\$p->exec(\"DROP SCHEMA IF EXISTS app_private CASCADE\");"
DB_DATABASE=tecnocel_test php artisan migrate:fresh --database=pgsql_owner --force > /dev/null
echo "banco de teste zerado: tecnocel_test"
'
