#!/bin/sh
# Papel tecnocel_platform (fase 3, T-20): so o cadastro de lojas vindo do Master. Idempotente: roda sozinho na
# criacao do volume e de novo, como superusuario, em instalacoes que ja existem (scripts/db/ensure-platform-role.sh).
# Sem superusuario, sem BYPASSRLS, sem criar papel nem banco, nao e dono de nada. A senha vem do .env.db.
set -e
if [ -z "${TECNOCEL_PLATFORM_PASSWORD:-}" ]; then
    # Volume novo sem a senha: nao derruba o provisionamento; a migration que da privilegios ao papel falha com aviso.
    echo "AVISO: TECNOCEL_PLATFORM_PASSWORD ausente; rode scripts/db/ensure-platform-role.sh"
    exit 0
fi
export PGPASSWORD="${PGPASSWORD:-$POSTGRES_PASSWORD}"

psql -v ON_ERROR_STOP=1 -q --username "${POSTGRES_USER:-postgres}" --dbname postgres \
    -v platform_pw="$TECNOCEL_PLATFORM_PASSWORD" <<'SQL'
SET password_encryption = 'scram-sha-256';
SELECT 'CREATE ROLE tecnocel_platform LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE NOREPLICATION'
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tecnocel_platform') \gexec
ALTER ROLE tecnocel_platform LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'platform_pw';
SQL

for db in tecnocel tecnocel_test; do
    psql -v ON_ERROR_STOP=1 -q --username "${POSTGRES_USER:-postgres}" --dbname "$db" -v dbn="$db" <<'SQL'
GRANT USAGE ON SCHEMA public TO tecnocel_platform;
SELECT format('GRANT CONNECT ON DATABASE %I TO tecnocel_platform', :'dbn') \gexec
SQL
done
