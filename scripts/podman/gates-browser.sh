#!/bin/sh
# Build do frontend no servico node e testes de navegador no Podman; saida em docs/evidence/podman-navegador.txt.
# Uso, na raiz do projeto: sh scripts/podman/gates-browser.sh [filtro do playwright]
R="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$R"
export DOCKER_HOST="unix:///run/user/$(id -u)/podman/podman.sock" DOCKER_CONFIG="$HOME/.config/tecnocel/podman-docker" PATH="$HOME/.local/bin:$PATH"
W="$HOME/tecnocel-podman"
limpa() { sed -e "s#$HOME#~#g" -e 's/\x1b\[[0-9;]*m//g'; }
t=$(mktemp)
trap 'rm -f "$t"' EXIT
sh scripts/podman/compose.sh exec -T node sh -c 'npm ci --no-audit --no-fund --silent && npm run build' > "$t" 2>&1; build=$?
tail -n 4 "$t"
{ echo "# testes de navegador (Chromium + Playwright) - $(date -u +%Y-%m-%dT%H:%M:%SZ) - Podman $(podman --version | cut -d' ' -f3) rootless no WSL (T-14), CSP em bloqueio, cookie Secure"; sh scripts/podman/browser.sh ${1:-} 2>&1; echo "exit=$?"; } | limpa | grep -v 'ADMIN_TEMP_PASSWORD' > "$R/docs/evidence/podman-navegador.txt"
grep -E '✓|✘|passed|failed|flaky|skipped|^exit|Error' "$R/docs/evidence/podman-navegador.txt" | tail -n 60
[ "$build" = 0 ] || echo 'FAIL: build do frontend'
[ "$build" = 0 ] && grep -qx 'exit=0' "$R/docs/evidence/podman-navegador.txt"
