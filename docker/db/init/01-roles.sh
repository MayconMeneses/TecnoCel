#!/bin/sh
# Cria papeis e bancos no provisionamento (superusuario so aqui). Ver docs/database/07-papeis-rls-funcoes.md.
# Senhas vem do ambiente do servico db (.env.owner), nunca do repositorio.
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname postgres \
    -v owner_pw="$TECNOCEL_OWNER_PASSWORD" \
    -v app_pw="$TECNOCEL_APP_PASSWORD" \
    -v backup_pw="$TECNOCEL_BACKUP_PASSWORD" <<'SQL'
SET password_encryption = 'scram-sha-256';
CREATE ROLE tecnocel_owner LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE PASSWORD :'owner_pw';
CREATE ROLE tecnocel_app LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'app_pw';
CREATE ROLE tecnocel_backup LOGIN NOSUPERUSER BYPASSRLS NOCREATEDB NOCREATEROLE PASSWORD :'backup_pw';
GRANT pg_read_all_data TO tecnocel_backup;
CREATE DATABASE tecnocel OWNER tecnocel_owner;
CREATE DATABASE tecnocel_test OWNER tecnocel_owner;
SQL

for db in tecnocel tecnocel_test; do
    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$db" -v dbn="$db" <<'SQL'
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO tecnocel_app, tecnocel_backup;
GRANT ALL ON SCHEMA public TO tecnocel_owner;
SELECT format('REVOKE ALL ON DATABASE %I FROM PUBLIC', :'dbn') \gexec
SELECT format('GRANT CONNECT ON DATABASE %I TO tecnocel_app, tecnocel_backup, tecnocel_owner', :'dbn') \gexec
SQL
done
