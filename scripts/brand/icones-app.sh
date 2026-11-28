#!/bin/sh
# D-69: gera public/brand/icon-192.png, icon-512.png e icon-maskable-512.png (instalador pelo navegador) a partir de
# public/favicon.svg, no Chromium do Playwright, com o fundo escuro da barra. Uso (Podman, T-14): sh scripts/brand/icones-app.sh
set -eu
P="$(cd "$(dirname "$0")/../.." && pwd)"; S="$P/scripts/brand"
export DOCKER_HOST="unix:///run/user/$(id -u)/podman/podman.sock" PATH="$HOME/.local/bin:$PATH"
W="$HOME/tecnocel-podman"
mkdir -p "$W/tests/Browser/out"
cp "$P/public/favicon.svg" "$W/tests/Browser/out/favicon.svg"
cp "$S/icones-app.mjs" "$W/tests/Browser/out/icones-app.mjs"
podman run --rm -v "$W/tests/Browser:/work" -v tecnocel_browser_node_modules:/work/node_modules -w /work mcr.microsoft.com/playwright:v1.65.1-noble sh -c "npm install --no-audit --no-fund --silent && node out/icones-app.mjs"
for f in icon-192.png icon-512.png icon-maskable-512.png; do cp "$W/tests/Browser/out/$f" "$P/public/brand/$f"; rm -f "$W/tests/Browser/out/$f"; done
rm -f "$W/tests/Browser/out/favicon.svg" "$W/tests/Browser/out/icones-app.mjs"
echo feito
