#!/bin/sh
# Equivalente Linux/macOS de scripts/setup.ps1.
set -e
cd "$(dirname "$0")/.."
rnd() { head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' ; }
if [ ! -f .env ] && [ ! -f .env.db ] && [ ! -f .env.owner ]; then
    APPDB=$(rnd); SUPER=$(rnd); OWNER=$(rnd); BACKUP=$(rnd)
    KEY="base64:$(head -c 32 /dev/urandom | base64)"
    for par in .env.example:.env .env.db.example:.env.db .env.owner.example:.env.owner; do
        sed -e "s|CHANGE_ME_APP_DB|$APPDB|g" -e "s|CHANGE_ME_SUPER|$SUPER|g" \
            -e "s|CHANGE_ME_OWNER|$OWNER|g" -e "s|CHANGE_ME_BACKUP|$BACKUP|g" \
            -e "s|CHANGE_ME_APP_KEY|$KEY|g" "${par%%:*}" > "${par##*:}"
    done
fi
# Servico backup (lote 6.4): so a senha do tecnocel_backup, tirada do .env.db (tambem em instalacoes antigas).
[ -f .env.backup ] || sed -n 's/^TECNOCEL_BACKUP_PASSWORD=/PGPASSWORD=/p' .env.db > .env.backup
sh scripts/db/ensure-platform-role.sh
docker compose up -d --build --wait
echo "Pronto: http://localhost:8080/up"
