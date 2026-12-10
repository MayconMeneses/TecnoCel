#!/bin/sh
# Backup diario da homologacao (BACKUP_RECOVERY.md, secao 11). Roda NA VPS, como root.
#   sh homolog-backup.sh instalar   confere a chave publica, faz um backup na hora e so entao agenda (todo dia, 06:15 UTC)
#   sh homolog-backup.sh rodar      um backup agora; e o que o agendamento chama
# So a chave PUBLICA fica no servidor: ele cria backups e nao consegue abri-los.
set -eu
D="${TECNOCEL_DIR:-/opt/tecnocel}"
CRON="${TECNOCEL_CRON:-/etc/cron.d/tecnocel-backup}"
LOG="${TECNOCEL_BACKUP_LOG:-/var/log/tecnocel-backup.log}"
CHAVE="${BACKUP_PUBLIC_KEY:-$D/.backup/public.asc}"

rodar() {
    # Sem este teste o Docker criaria uma PASTA vazia no lugar da chave que falta.
    [ -f "$CHAVE" ] || { echo "Falta a chave publica em $CHAVE"; return 1; }
    if ! grep -q 'BEGIN PGP PUBLIC KEY BLOCK' "$CHAVE" || grep -q 'PRIVATE KEY' "$CHAVE"; then
        echo "O arquivo $CHAVE nao e uma chave publica (a privada nunca vai para o servidor)"
        return 1
    fi
    cd "$D"
    BACKUP_PUBLIC_KEY="$CHAVE" docker compose --profile backup run --rm --no-deps -T backup
}

case "${1:-}" in
    rodar)
        echo "== $(date -u +%Y-%m-%dT%H:%M:%SZ) inicio"
        if rodar; then echo "== backup OK"; else echo "== backup FALHOU"; exit 1; fi
        ;;
    instalar)
        rodar || { echo "Backup de teste falhou: nada foi agendado"; exit 1; }
        {
            echo 'PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin'
            echo "15 6 * * * root flock -n /run/tecnocel-backup.lock sh $D/scripts/deploy/homolog-backup.sh rodar >> $LOG 2>&1"
        } > "$CRON"
        chmod 644 "$CRON"
        echo "agendado em $CRON; registro em $LOG"
        ;;
    *)
        echo "Uso: sh homolog-backup.sh instalar|rodar"
        exit 2
        ;;
esac
