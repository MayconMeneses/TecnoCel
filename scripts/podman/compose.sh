#!/bin/sh
# docker compose sobre o Podman (T-14), no WSL. Mesmo compose.yaml e mesmos servicos do Docker Desktop.
# Uso, na raiz do projeto:
#   sh scripts/podman/compose.sh up -d --build --wait
#   sh scripts/podman/compose.sh exec app php artisan test
#   sh scripts/podman/compose.sh down
set -eu
. "$(dirname "$0")/lib.sh"
sincronizar
exec docker-compose "$@"
