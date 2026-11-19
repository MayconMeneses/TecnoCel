#!/bin/sh
# Bloco do Caddy para a homologacao (lote 6.6, D-34). Roda NA VPS, como root. Faz copia do Caddyfile (padrao do
# servidor: Caddyfile.bak-<data>), acrescenta SO o bloco de tecnocel.mmsystem.tech, valida e so entao recarrega;
# se a validacao falhar, volta a copia e nao recarrega. Os outros sites do arquivo nao sao tocados.
set -eu
F=/etc/caddy/Caddyfile
if grep -q '^tecnocel\.mmsystem\.tech' "$F"; then
    echo "bloco ja existe; nada a fazer"
    exit 0
fi
COPIA="$F.bak-$(date +%Y%m%d%H%M)-tecnocel"
cp -p "$F" "$COPIA"
cat >> "$F" <<'CADDY'

# Tecnocel, homologacao (D-34): o sistema escuta so em 127.0.0.1:8080 (compose em /opt/tecnocel).
tecnocel.mmsystem.tech {
	encode zstd gzip
	reverse_proxy 127.0.0.1:8080
}
CADDY
if ! caddy validate --config "$F" --adapter caddyfile > /tmp/caddy-validate.log 2>&1; then
    cp -p "$COPIA" "$F"
    echo "FALHA na validacao; Caddyfile restaurado, nada recarregado"
    tail -n 5 /tmp/caddy-validate.log
    exit 1
fi
systemctl reload caddy
echo "bloco adicionado, validado e recarregado (copia em $COPIA)"
