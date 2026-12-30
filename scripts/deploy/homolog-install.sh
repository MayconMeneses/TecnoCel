#!/bin/sh
# Instalacao ou atualizacao da homologacao na VPS (lote 6.6, D-34). Roda NA VPS, como root, com o pacote do projeto
# em /opt/tecnocel-release.tgz. Uso: sh homolog-install.sh <versao>
# Projeto Docker proprio (tecnocel), rede propria e porta so em 127.0.0.1:8080: nao toca nos outros sistemas da VPS.
# Na primeira vez gera .env, .env.db, .env.owner e .env.backup com senhas aleatorias, so no servidor (chmod 600);
# nenhuma senha e impressa.
set -eu
VERSAO="${1:?versao}"
D="${TECNOCEL_DIR:-/opt/tecnocel}"
PACOTE="${TECNOCEL_RELEASE:-/opt/tecnocel-release.tgz}"
URL=https://tecnocel.mmsystem.tech

# O sh le o script aos poucos: se o tar abaixo trocar este arquivo, roda a versao velha (achado de 2026-12-19, a
# versao 1d5ef60 rodou sem criar o papel tecnocel_platform). Por isso roda sempre o instalador que vem no pacote,
# copiado para um arquivo temporario que o tar nao toca.
if [ -z "${TECNOCEL_INSTALADOR_DO_PACOTE:-}" ]; then
    novo=$(mktemp)
    tar -xzOf "$PACOTE" scripts/deploy/homolog-install.sh > "$novo" || { rm -f "$novo"; exit 1; }
    TECNOCEL_INSTALADOR_DO_PACOTE="$novo" exec sh "$novo" "$VERSAO"
fi
# Pasta de preparo, ao lado da instalacao: pacotes do PHP e telas da versao nova ficam prontos antes da troca.
N="$D-preparo"
CONGELADO=''
# Pelo identificador: "docker compose unpause" pode sair com sucesso sem liberar (visto no ensaio de 2026-12-30).
liberar_web() {
    [ -n "$CONGELADO" ] || return 0
    docker unpause "$CONGELADO" > /dev/null || true
    [ "$(docker inspect -f '{{.State.Paused}}' "$CONGELADO")" = false ] || docker restart "$CONGELADO"
    CONGELADO=''
    echo "web liberado $(date -u +%T)"
}
limpar() {
    saida=$?
    trap - EXIT
    liberar_web || true
    rm -rf "$N" "$TECNOCEL_INSTALADOR_DO_PACOTE"
    exit "$saida"
}
trap limpar EXIT
trap 'exit 1' HUP INT TERM

mkdir -p "$D"
cd "$D"
[ -f compose.yaml ] || tar -xzf "$PACOTE"

if [ ! -f .env ] && [ ! -f .env.db ]; then
    rnd() { head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 32; }
    APPDB=$(rnd); SUPER=$(rnd); OWNER=$(rnd); BACKUP=$(rnd)
    KEY="base64:$(head -c 32 /dev/urandom | base64)"
    umask 077
    for par in .env.example:.env .env.db.example:.env.db .env.owner.example:.env.owner .env.backup.example:.env.backup; do
        sed -e "s|CHANGE_ME_APP_DB|$APPDB|g" -e "s|CHANGE_ME_SUPER|$SUPER|g" -e "s|CHANGE_ME_OWNER|$OWNER|g" \
            -e "s|CHANGE_ME_BACKUP|$BACKUP|g" -e "s|CHANGE_ME_APP_KEY|$KEY|g" "${par%%:*}" > "${par##*:}"
    done
    sed -i -e 's|^APP_ENV=.*|APP_ENV=production|' -e "s|^APP_URL=.*|APP_URL=$URL|" \
        -e 's|^TRUSTED_PROXIES=.*|TRUSTED_PROXIES=172.16.0.0/12,127.0.0.1|' .env
    echo "segredos gerados no servidor (nao exibidos)"
fi
chmod 600 .env .env.db .env.owner .env.backup

# 1. Preparo, com o site no ar e sem tocar nele. Falha aqui deixa a versao atual intacta.
rm -rf "$N"
mkdir -p "$N"
tar -xzf "$PACOTE" -C "$N"
# O compose exige os arquivos de ambiente; no preparo ficam vazios, sem nenhuma senha.
touch "$N/.env" "$N/.env.db" "$N/.env.owner" "$N/.env.backup"
mkdir -p "$N/storage/framework/cache" "$N/storage/framework/sessions" "$N/storage/framework/views" "$N/storage/logs" "$N/bootstrap/cache"
chown -R 33:33 "$N"
(cd "$N" && docker compose build app db)
docker run --rm -v "$N:/var/www/html" --entrypoint composer tecnocel-php:dev install --no-interaction --prefer-dist 2>&1 | tail -n 1
docker run --rm -v "$N:/app" -w /app node:24-alpine sh -c 'npm ci --no-audit --no-fund --silent && npm run build' | tail -n 2
[ -f "$N/vendor/autoload.php" ] && [ -f "$N/public/build/manifest.json" ] || { echo "PAROU: preparo incompleto; nada foi trocado"; exit 1; }
docker compose run --rm --no-deps -T -v "$N/vendor:/novo:ro" --entrypoint sh app -c \
    'rm -rf vendor/.novo vendor/.velho && cp -a /novo vendor/.novo'
# O web com configuracao nova e refeito aqui, ainda com a versao antiga: refeito depois da troca, perderia a fila.
if [ -n "$(docker compose ps -q --status running web)" ]; then
    refazer=''
    cmp -s "$N/docker/nginx/default.conf.template" docker/nginx/default.conf.template || refazer=--force-recreate
    cp "$N/compose.yaml" compose.yaml
    cp "$N/docker/nginx/default.conf.template" docker/nginx/default.conf.template
    docker compose up -d --no-deps --wait $refazer web
fi

# 2. Troca. O web congelado guarda as visitas na fila: quem clicar espera a troca acabar em vez de receber erro.
docker compose stop worker scheduler
WEB=$(docker compose ps -q --status running web)
if [ -n "$WEB" ]; then
    CONGELADO="$WEB"
    docker pause "$WEB" > /dev/null
    echo "web congelado $(date -u +%T)"
fi
docker compose stop app
tar -xzf "$PACOTE"
sh scripts/deploy/prune-release.sh "$D" "$PACOTE"
sed -i '/^APP_VERSION=/d' .env
echo "APP_VERSION=$VERSAO" >> .env
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
cp "$N"/bootstrap/cache/*.php bootstrap/cache/
chown -R 33:33 storage bootstrap/cache
rm -rf public/build
mv "$N/public/build" public/build
docker compose run --rm --no-deps -T --entrypoint sh app -c '
    set -e
    cd vendor
    mkdir .velho
    for f in $(ls -A); do case "$f" in .novo | .velho) ;; *) mv "$f" .velho/ ;; esac; done
    for f in $(ls -A .novo); do mv ".novo/$f" .; done
    rmdir .novo'
sh scripts/db/ensure-platform-role.sh
docker compose up -d --wait app worker scheduler
docker compose exec -T app php artisan view:clear > /dev/null
liberar_web

# 3. Na primeira instalacao sobe o web; nas outras ele ja esta no ar. Os pacotes antigos saem por ultimo.
docker compose up -d --no-deps --wait web node
docker compose exec -T app rm -rf vendor/.velho
docker compose ps --format '{{.Service}} {{.State}} {{.Health}}'
i=0
until curl -fsS -m 5 -o /dev/null http://127.0.0.1:8080/up; do
    i=$((i + 1))
    [ "$i" -lt 10 ] || { echo "FALHOU: o site nao responde depois da troca (versao $VERSAO)"; exit 1; }
    sleep 2
done
echo "instalado: versao $VERSAO em $D"
