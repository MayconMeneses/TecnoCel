#!/bin/sh
# Mesmo zeramento do scripts/podman/reset-test-db.sh para o ambiente sem Docker (T-13): apaga o esquema app_private e
# as tabelas do banco de teste descartavel (tecnocel_test, nome fixo) e roda as migracoes de novo.
# Uso, na raiz do projeto: sh scripts/wsl/reset-test-db.sh
set -eu
exec sh "$(dirname "$0")/run.sh" sh -c '
set -eu
php -r "\$p = new PDO(\"pgsql:host=\".(getenv(\"DB_HOST\") ?: \"127.0.0.1\").\";port=\".(getenv(\"DB_PORT\") ?: \"5432\").\";dbname=tecnocel_test\", getenv(\"DB_OWNER_USERNAME\"), getenv(\"DB_OWNER_PASSWORD\"));
if (\$p->query(\"select current_database()\")->fetchColumn() !== \"tecnocel_test\") { fwrite(STDERR, \"banco errado\n\"); exit(1); }
\$p->exec(\"DROP SCHEMA IF EXISTS app_private CASCADE\");"
DB_DATABASE=tecnocel_test php artisan migrate:fresh --database=pgsql_owner --force > /dev/null
echo "banco de teste zerado: tecnocel_test"
'
