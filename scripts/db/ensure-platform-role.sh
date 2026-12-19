#!/bin/sh
# Garante o papel tecnocel_platform num banco que ja existe (o init do volume so roda na primeira vez). Roda na raiz
# do projeto, antes das migrations: gera a senha que faltar (.env.db e .env, sem exibi-la), sobe so o banco e aplica
# docker/db/init/02-platform-role.sh como superusuario. Uso: sh scripts/db/ensure-platform-role.sh [comando compose]
# O comando compose padrao e "docker compose"; no Podman: sh scripts/db/ensure-platform-role.sh docker-compose
set -eu
COMPOSE="${1:-docker compose}"
rnd() { head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 32; }

if ! grep -q '^TECNOCEL_PLATFORM_PASSWORD=.' .env.db || grep -q '^TECNOCEL_PLATFORM_PASSWORD=CHANGE_ME' .env.db; then
    senha=$(rnd)
    sed -i '/^TECNOCEL_PLATFORM_PASSWORD=/d' .env.db
    printf 'TECNOCEL_PLATFORM_PASSWORD=%s\n' "$senha" >> .env.db
    sed -i '/^DB_PLATFORM_USERNAME=/d; /^DB_PLATFORM_PASSWORD=/d' .env
    printf 'DB_PLATFORM_USERNAME=tecnocel_platform\nDB_PLATFORM_PASSWORD=%s\n' "$senha" >> .env
    senha=''
    echo "senha do tecnocel_platform gerada (nao exibida)"
fi

senha=$(sed -n 's/^TECNOCEL_PLATFORM_PASSWORD=//p' .env.db | tail -1 | tr -d '\r')
$COMPOSE up -d --wait db
printf '%s' "$senha" | $COMPOSE exec -T db sh -c \
    'TECNOCEL_PLATFORM_PASSWORD=$(cat) sh /docker-entrypoint-initdb.d/02-platform-role.sh'
senha=''
echo "papel tecnocel_platform conferido"
