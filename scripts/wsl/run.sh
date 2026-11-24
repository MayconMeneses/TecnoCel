#!/bin/sh
# Ambiente sem Docker (T-13): copia o projeto para o disco do Linux (fora do OneDrive, D-18), instala as dependencias
# do composer.lock e roda o comando pedido com as credenciais de $HOME/.config/tecnocel. A pasta do OneDrive continua
# sendo a fonte; a copia em $HOME/tecnocel e descartavel. Uso: sh scripts/wsl/run.sh php artisan test
set -eu
RAIZ="$(cd "$(dirname "$0")/../.." && pwd)"
CFG="$HOME/.config/tecnocel"
WORK="$HOME/tecnocel"
if [ ! -f "$CFG/app.env" ]; then
    echo "Rode antes: sh scripts/wsl/provision.sh"
    exit 1
fi

mkdir -p "$WORK"
rsync -a --delete --exclude=/.git --exclude=/vendor --exclude=/node_modules --exclude=/.env --exclude=/.env.db --exclude=/.env.owner \
    --exclude=/storage/logs --exclude=/storage/framework --exclude=/storage/app/dompdf --exclude=/bootstrap/cache "$RAIZ/" "$WORK/"
cp "$CFG/app.env" "$WORK/.env"
cd "$WORK"
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

set -a
. "$CFG/owner.env"
set +a
export ATTACHMENTS_PATH="$HOME/.local/share/tecnocel/attachments"
mkdir -p "$ATTACHMENTS_PATH"
exec "$@"
