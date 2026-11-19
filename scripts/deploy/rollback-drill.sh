#!/bin/sh
# Ensaio de rollback (lote 6.5, DB-011, G6-07) no Podman: num banco de rascunho, aplica todas as migrations, desfaz
# ate zero, aplica de novo, desfaz as 3 ultimas e reaplica. O esquema (RLS, politicas, gatilhos, privilegios,
# funcoes, donos) tem de voltar identico ao da primeira aplicacao. Uso, no WSL: sh scripts/deploy/rollback-drill.sh
set -eu
RAIZ_REAL="$(cd "$(dirname "$0")/../.." && pwd)"
. "$RAIZ_REAL/scripts/podman/lib.sh"
sincronizar
BANCO=tecnocel_rollback
rs() { docker-compose run --rm -T --no-deps "$@"; }
art() { rs -e DB_DATABASE=$BANCO --entrypoint sh migrate -c "php artisan $* --database=pgsql_owner --force"; }
esquema() { rs restore psql -v ON_ERROR_STOP=1 -qAt -d $BANCO -f /scripts/sql/fingerprint.sql | grep -v '^dados|'; }
T=$(mktemp -d)
limpar() {
    set +e
    rs restore psql -qAt -d postgres -c "DROP DATABASE IF EXISTS $BANCO WITH (FORCE)" > /dev/null 2>&1
    rm -rf "$T"
}
trap limpar EXIT
falha() { echo "FAIL: $*"; exit 1; }

sed 's/\r$//' tests/Browser/db-create.sh | sed "s/tecnocel_browser/$BANCO/g" | docker-compose exec -T db sh -s > /dev/null
total=$(ls database/migrations/*.php | wc -l)
art migrate > /dev/null
esquema > "$T/inicial.txt"
echo "PASS: $total migrations aplicadas ($(grep -c '^politica|' "$T/inicial.txt") politicas, $(grep -c '^gatilho|' "$T/inicial.txt") gatilhos)"

art migrate:reset > "$T/reset.txt" 2>&1 || { tail -n 15 "$T/reset.txt"; falha "migrate:reset"; }
sobra=$(rs restore psql -qAt -d $BANCO -c "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = 'public' AND c.relkind = 'r' AND c.relname <> 'migrations'")
[ "$sobra" = 0 ] && echo "PASS: rollback ate zero (todas as down) sem tabela restante" || falha "sobraram $sobra tabelas depois do reset"

art migrate > /dev/null
esquema > "$T/refeito.txt"
diff -q "$T/inicial.txt" "$T/refeito.txt" > /dev/null && echo "PASS: reaplicadas do zero, esquema identico ao inicial" || { diff "$T/inicial.txt" "$T/refeito.txt" | head; falha "esquema diferente apos reaplicar"; }

art migrate:rollback --step=3 > /dev/null
art migrate > /dev/null
esquema > "$T/passo.txt"
diff -q "$T/inicial.txt" "$T/passo.txt" > /dev/null && echo "PASS: rollback das 3 ultimas e nova aplicacao, esquema identico" || { diff "$T/inicial.txt" "$T/passo.txt" | head; falha "esquema diferente apos rollback parcial"; }
echo "# Ensaio de rollback concluido: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
