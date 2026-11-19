#!/bin/sh
# Restauracao completa em banco SEPARADO (lote 6.4, QA-022, G6-05). Roda no servico "restore" (profile restore,
# manual). Uso: sh /scripts/restore.sh <arquivo.tar.gpg> <banco_destino>
# Confere o SHA-256 do arquivo cifrado, decifra com a chave PRIVADA montada so nesta execucao (/chaves/private.asc),
# confere o SHA-256 de cada parte, cria o banco destino e restaura banco e fotos. Nunca restaura em tecnocel nem em
# tecnocel_test: a volta ao banco de producao e um procedimento a parte (BACKUP_RECOVERY.md, secao 5).
set -eu
umask 077
arq="${1:?arquivo do backup}"
alvo="${2:?banco destino}"
quem="${RESTORE_OPERATOR:?informe RESTORE_OPERATOR (quem restaura)}"
case "$alvo" in
    tecnocel | tecnocel_test) echo "Recusado: restaure em banco separado, nunca em $alvo"; exit 1 ;;
esac
printf '%s' "$alvo" | grep -Eq '^[a-z][a-z0-9_]{2,40}$' || { echo "Nome de banco invalido: $alvo"; exit 1; }
[ -s /chaves/private.asc ] || { echo "Falta a chave privada em /chaves/private.asc"; exit 1; }

inicio=$(date +%s)
( cd /backups && sha256sum -c --quiet "$arq.sha256" ) || { echo "FALHA: arquivo cifrado alterado ou corrompido"; exit 1; }
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -m 700 "$tmp/gnupg"
gpg --batch --quiet --no-tty --homedir "$tmp/gnupg" --import /chaves/private.asc 2> /dev/null
gpg --batch --quiet --no-tty --homedir "$tmp/gnupg" --decrypt "/backups/$arq" | tar -C "$tmp" -xf -
( cd "$tmp" && sha256sum -c --quiet SHA256SUMS ) || { echo "FALHA: parte do backup nao confere com o manifesto"; exit 1; }

psql -v ON_ERROR_STOP=1 -q -d postgres -c "DROP DATABASE IF EXISTS $alvo WITH (FORCE)" -c "CREATE DATABASE $alvo OWNER tecnocel_owner"
psql -v ON_ERROR_STOP=1 -q -d "$alvo" -c "REVOKE ALL ON DATABASE $alvo FROM PUBLIC" \
    -c "GRANT CONNECT ON DATABASE $alvo TO tecnocel_app, tecnocel_backup, tecnocel_owner"
pg_restore --exit-on-error --no-password --dbname="$alvo" "$tmp/banco.dump"
rm -rf "/restaurado/$alvo"
mkdir -p "/restaurado/$alvo"
tar -C "/restaurado/$alvo" -xf "$tmp/anexos.tar"
fim=$(date +%s)

linha="$(date -u +%Y-%m-%dT%H:%M:%SZ) restauracao por=$quem arquivo=$arq destino=$alvo duracao_s=$((fim - inicio))"
echo "$linha" >> /restaurado/RESTAURACOES.log
echo "$linha"
sed 's/^/manifesto: /' "$tmp/MANIFESTO"
echo "fotos_restauradas=$(find "/restaurado/$alvo" -name '*.jpg' | wc -l)"
