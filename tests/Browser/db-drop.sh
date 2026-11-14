#!/bin/sh
# Remove o banco descartavel dos testes de navegador. Roda dentro do servico db.
set -e
export PGPASSWORD="$POSTGRES_PASSWORD"
psql -v ON_ERROR_STOP=1 -U postgres -d postgres -c "DROP DATABASE IF EXISTS tecnocel_browser WITH (FORCE)"
exit 0
