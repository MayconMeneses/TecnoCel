#!/bin/sh
# Restauracao completa em banco SEPARADO (lote 6.4, QA-022, G6-05). Roda no servico "restore" (profile restore,
# manual). Uso: sh /scripts/restore.sh <arquivo.tar.gpg> <banco_destino>
# Confere o SHA-256 do arquivo cifrado, decifra com a chave PRIVADA montada so nesta execucao (/chaves/private.asc),
# confere o SHA-256 de cada parte, cria o banco destino e restaura banco e fotos. Nunca restaura em tecnocel nem em
# tecnocel_test: a volta ao banco de producao e um procedimento a parte (BACKUP_RECOVERY.md, secao 5).
# Se a chave privada tiver senha, ela e pedida no terminal (sem aparecer) ou lida da entrada padrao; nunca vai para
# argumento, variavel de ambiente, arquivo nem registro.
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

( cd /backups && sha256sum -c --quiet "$arq.sha256" ) || { echo "FALHA: arquivo cifrado alterado ou corrompido"; exit 1; }
tmp=$(mktemp -d)
trap 'stty echo 2> /dev/null || true; rm -rf "$tmp"' EXIT
trap 'exit 130' INT TERM
mkdir -m 700 "$tmp/gnupg"
gpg --batch --quiet --no-tty --homedir "$tmp/gnupg" --import /chaves/private.asc 2> /dev/null
frase=''
if gpg --batch --no-tty --homedir "$tmp/gnupg" --list-packets /chaves/private.asc 2> /dev/null | grep -q 'protected\]'; then
    if [ -t 0 ]; then
        printf 'Senha da chave do backup (nao aparece enquanto digita): '
        stty -echo
        IFS= read -r frase || true
        stty echo
        echo
    else
        IFS= read -r frase || true
    fi
    [ -n "$frase" ] || { echo "FALHA: a chave privada tem senha e ela nao foi informada"; exit 1; }
fi
inicio=$(date +%s)
printf '%s\n' "$frase" | gpg --batch --quiet --no-tty --homedir "$tmp/gnupg" --pinentry-mode loopback --passphrase-fd 0 \
    --output "$tmp/backup.tar" --decrypt "/backups/$arq" 2> "$tmp/gpg.txt" \
    || { cat "$tmp/gpg.txt"; echo "FALHA: o backup nao abriu (senha errada ou chave que nao e a deste backup)"; exit 1; }
frase=''
tar -C "$tmp" -xf "$tmp/backup.tar"
rm -f "$tmp/backup.tar"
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
