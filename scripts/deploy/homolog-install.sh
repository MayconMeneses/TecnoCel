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
trap 'rm -f "$TECNOCEL_INSTALADOR_DO_PACOTE"' EXIT

mkdir -p "$D"
cd "$D"
tar -xzf "$PACOTE"
sh scripts/deploy/prune-release.sh "$D" "$PACOTE"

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
sed -i '/^APP_VERSION=/d' .env
echo "APP_VERSION=$VERSAO" >> .env

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R 33:33 storage bootstrap/cache
sh scripts/db/ensure-platform-role.sh
docker compose up -d --build --wait
# O app recriado pode ganhar outro endereco na rede; o nginx guarda o antigo e responde 502 (achado de 2026-12-29).
docker compose exec -T web nginx -s reload
# D-56: o volume vendor so e preenchido na primeira subida (entrypoint); dependencia nova do composer.lock (ex.: dompdf)
# precisa entrar a cada versao.
docker compose exec -T app composer install --no-interaction --prefer-dist 2>&1 | tail -n 1
# Telas compiladas sao conferidas pela data do arquivo; numa volta de versao os arquivos chegam mais antigos e o
# Blade continuaria servindo a tela nova (achado do ensaio de rollback do 6.G). Limpar sempre.
docker compose exec -T app php artisan view:clear > /dev/null
docker compose exec -T node sh -c 'npm ci --no-audit --no-fund --silent && npm run build' | tail -n 2
docker compose ps --format '{{.Service}} {{.State}} {{.Health}}'
# So termina como instalado se o site responder por dentro, passando pelo nginx.
i=0
until curl -fsS -m 5 -o /dev/null http://127.0.0.1:8080/up; do
    i=$((i + 1))
    [ "$i" -lt 10 ] || { echo "FALHOU: o site nao responde depois da troca (versao $VERSAO)"; exit 1; }
    sleep 2
done
echo "instalado: versao $VERSAO em $D"
