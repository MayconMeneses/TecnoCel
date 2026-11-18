#!/bin/sh
# Ambiente sem Docker (T-13): cria papeis e bancos no PostgreSQL do WSL reaproveitando docker/db/init/01-roles.sh
# e grava os segredos so no Linux ($HOME/.config/tecnocel, permissao 700), nunca no repositorio nem no OneDrive.
# Uso (pede a senha do sudo uma vez): sh scripts/wsl/provision.sh
set -eu
RAIZ="$(cd "$(dirname "$0")/../.." && pwd)"
CFG="$HOME/.config/tecnocel"
if [ -f "$CFG/app.env" ]; then
    echo "Ja provisionado ($CFG)."
    exit 0
fi
umask 077
mkdir -p "$CFG"
rnd() { head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9'; }
OWNER=$(rnd)
APP=$(rnd)
BACKUP=$(rnd)
KEY="base64:$(head -c 32 /dev/urandom | base64)"

sed -e "s|CHANGE_ME_APP_DB|$APP|g" -e "s|CHANGE_ME_APP_KEY|$KEY|g" -e "s|^DB_HOST=.*|DB_HOST=127.0.0.1|" \
    "$RAIZ/.env.example" > "$CFG/app.env.tmp"
printf 'DB_OWNER_USERNAME=tecnocel_owner\nDB_OWNER_PASSWORD=%s\n' "$OWNER" > "$CFG/owner.env.tmp"

sudo -u postgres env POSTGRES_USER=postgres TECNOCEL_OWNER_PASSWORD="$OWNER" TECNOCEL_APP_PASSWORD="$APP" \
    TECNOCEL_BACKUP_PASSWORD="$BACKUP" sh "$RAIZ/docker/db/init/01-roles.sh"

mv "$CFG/app.env.tmp" "$CFG/app.env"
mv "$CFG/owner.env.tmp" "$CFG/owner.env"
echo "Pronto: papeis e bancos criados; segredos em $CFG."
