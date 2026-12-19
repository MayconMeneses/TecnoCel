#!/bin/sh
# Testes de navegador (Chromium + Playwright) no Podman (T-14); equivalente a tests/Browser/run.ps1. Precisa da pilha no
# ar (scripts/podman/compose.sh up -d --wait) e do build do frontend. Usa o banco descartavel tecnocel_browser.
# Uso: sh scripts/podman/browser.sh [filtro do playwright]
set -eu
. "$(dirname "$0")/lib.sh"
sincronizar
# COMPOSE_EXTRA: arquivo de compose adicional (o ensaio de backup usa); MANTER=1 deixa banco e servicos no ar.
dc() { docker-compose -f compose.yaml -f tests/Browser/compose.yaml ${COMPOSE_EXTRA:+-f "$COMPOSE_EXTRA"} "$@"; }
op='--operator=teste-navegador'

limpar() {
    set +e
    mkdir -p "$RAIZ/tests/Browser/out"
    rsync -rt tests/Browser/out/ "$RAIZ/tests/Browser/out/" 2> /dev/null
    [ "${MANTER:-0}" = 1 ] && return 0
    dc rm -sf app-browser app-browser-v2 web-browser playwright > /dev/null 2>&1
    podman volume rm -f tecnocel_browser_node_modules > /dev/null 2>&1
    sed 's/\r$//' tests/Browser/db-drop.sh | dc exec -T db sh -s > /dev/null 2>&1
}
trap limpar EXIT

sed 's/\r$//' tests/Browser/db-create.sh | dc exec -T db sh -s
dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser --entrypoint sh migrate -c 'php artisan migrate --database=pgsql_owner --force'
loja=$(dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create 'Loja Navegador' $op | sed -n 's/.*id \([0-9][0-9]*\).*/\1/p' | head -1)
[ -n "$loja" ] || { echo 'nao achei o id da loja'; exit 1; }
senha=$(dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create-admin "$loja" 'Admin Navegador' 'admin@navegador.test' $op \
    | sed -n 's/.*agora; entregue por canal seguro): \([^ ]*\).*/\1/p' | head -1)
[ -n "$senha" ] || { echo 'nao achei a senha provisoria'; exit 1; }
# Fase 5 (D-86): uma loja em atraso e uma bloqueada, cada uma com o seu administrador (mensalidade.spec.js).
for situacao in atraso bloqueada; do
    l=$(dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create "Loja $situacao" $op | sed -n 's/.*id \([0-9][0-9]*\).*/\1/p' | head -1)
    s=$(dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create-admin "$l" "Admin $situacao" "admin@$situacao.test" $op \
        | sed -n 's/.*agora; entregue por canal seguro): \([^ ]*\).*/\1/p' | head -1)
    [ -n "$l" ] && [ -n "$s" ] || { echo "nao achei a loja ou a senha de $situacao"; exit 1; }
    sed 's/\r$//' tests/Browser/billing-seed.sh | dc exec -T -e LOJA="$l" -e SITUACAO="$situacao" db sh -s
    [ "$situacao" = atraso ] && senha_atraso=$s || senha_bloqueada=$s
done
dc up -d --wait web-browser
dc run --rm -e ADMIN_EMAIL=admin@navegador.test -e "ADMIN_TEMP_PASSWORD=$senha" -e "ATRASO_TEMP_PASSWORD=$senha_atraso" \
    -e "BLOQUEADA_TEMP_PASSWORD=$senha_bloqueada" playwright sh -c "npm install --no-audit --no-fund --silent && npx playwright test ${1:-}"
