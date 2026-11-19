#!/bin/sh
# Backup independente e cifrado do Tecnocel (lote 6.4, SEC-021, BACKUP_RECOVERY.md). Roda no servico "backup"
# (profile backup), que so recebe a senha do tecnocel_backup (BYPASSRLS, leitura de tudo, sem escrita).
# Junta o banco (pg_dump) e as fotos das OS, grava um manifesto com SHA-256 e cifra com a chave PUBLICA do dono:
# quem guarda o backup nao consegue abri-lo. Apaga backups mais velhos que BACKUP_RETENTION_DAYS.
set -eu
umask 077
DB="${BACKUP_DATABASE:-tecnocel}"
DIAS="${BACKUP_RETENTION_DAYS:-30}"
CHAVE=/chaves/public.asc
[ -s "$CHAVE" ] || { echo "Falta a chave publica do dono em $CHAVE (BACKUP_RECOVERY.md, secao 2)"; exit 1; }
ts=$(date -u +%Y%m%dT%H%M%SZ)
nome="tecnocel-$DB-$ts.tar.gpg"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -m 700 "$tmp/gnupg"

inicio=$(date +%s)
pg_dump --no-password --format=custom --dbname="$DB" --file="$tmp/banco.dump"
tar -C /anexos -cf "$tmp/anexos.tar" .
{
    echo "banco=$DB"
    echo "criado_em_utc=$ts"
    echo "pg_dump=$(pg_dump --version)"
    echo "fotos=$(tar -tf "$tmp/anexos.tar" | grep -c '\.jpg$' || true)"
} > "$tmp/MANIFESTO"
( cd "$tmp" && sha256sum banco.dump anexos.tar MANIFESTO > SHA256SUMS )
tar -C "$tmp" -cf - MANIFESTO SHA256SUMS banco.dump anexos.tar \
    | gpg --batch --quiet --no-tty --homedir "$tmp/gnupg" --trust-model always --recipient-file "$CHAVE" \
        --encrypt --output "/backups/$nome"
( cd /backups && sha256sum "$nome" > "$nome.sha256" )
fim=$(date +%s)

removidos=$(find /backups -maxdepth 1 -name 'tecnocel-*.tar.gpg*' -mtime +"$DIAS" -print -delete | wc -l)
echo "backup=$nome"
echo "tamanho_bytes=$(wc -c < "/backups/$nome")"
echo "sha256=$(cut -d' ' -f1 "/backups/$nome.sha256")"
echo "duracao_s=$((fim - inicio))"
echo "retencao_dias=$DIAS removidos=$removidos"
sed 's/^/manifesto: /' "$tmp/MANIFESTO"
