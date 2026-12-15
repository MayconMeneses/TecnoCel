#!/bin/sh
# Remove da instalacao os arquivos que a versao anterior trouxe e a nova nao tem mais (auditoria de 2026-12-10, item 15).
# Uso: sh prune-release.sh <pasta da instalacao> <pacote.tgz ja extraido nela>
# So apaga o que esta na lista da versao anterior (.release-files): nada que o servidor criou (.env, fotos, chaves,
# registros) aparece nela. Na primeira vez nao ha lista: nada e apagado, so se grava a lista desta versao.
set -eu
D="${1:?pasta da instalacao}"
PACOTE="${2:?pacote}"
cd "$D"
L=.release-files
tar -tzf "$PACOTE" > "$L.tar"
sed 's#^\./##' "$L.tar" | grep -v '/$' | LC_ALL=C sort -u > "$L.novo"
rm -f "$L.tar"
[ "$(wc -l < "$L.novo")" -ge 100 ] || [ "${PRUNE_TESTE:-0}" = 1 ] || { echo "pacote com arquivos de menos: nada removido"; rm -f "$L.novo"; exit 1; }
if [ -s "$L" ]; then
    LC_ALL=C comm -23 "$L" "$L.novo" | while IFS= read -r f; do
        case "$f" in
            /* | *..* | .env* | .backup/* | storage/* | bootstrap/cache/* | vendor/* | node_modules/* | public/build/* | public/storage*) continue ;;
        esac
        if [ -f "$f" ]; then
            rm -f -- "$f"
            echo "removido: $f"
        fi
    done
fi
mv "$L.novo" "$L"
