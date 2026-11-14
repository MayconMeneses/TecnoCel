#!/bin/sh
# Cria o banco descartavel tecnocel_browser (mesmos grants de docker/db/init/01-roles.sh). Roda dentro do servico db.
set -e
export PGPASSWORD="$POSTGRES_PASSWORD"
psql -v ON_ERROR_STOP=1 -U postgres -d postgres -c "DROP DATABASE IF EXISTS tecnocel_browser WITH (FORCE)"
psql -v ON_ERROR_STOP=1 -U postgres -d postgres -c "CREATE DATABASE tecnocel_browser OWNER tecnocel_owner"
psql -v ON_ERROR_STOP=1 -U postgres -d tecnocel_browser -v dbn=tecnocel_browser <<'SQL'
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO tecnocel_app, tecnocel_backup;
GRANT ALL ON SCHEMA public TO tecnocel_owner;
SELECT format('REVOKE ALL ON DATABASE %I FROM PUBLIC', :'dbn') \gexec
SELECT format('GRANT CONNECT ON DATABASE %I TO tecnocel_app, tecnocel_backup, tecnocel_owner', :'dbn') \gexec
SQL
exit 0
