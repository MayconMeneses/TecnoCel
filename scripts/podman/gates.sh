#!/bin/sh
# Rodada completa no Podman (T-14): zera o banco de teste (reset-test-db.sh, para nao acumular dados sinteticos entre
# rodadas), roda a suite no app e no platform, Pint, Larastan e as auditorias de dependencias. Saidas em
# docs/evidence/podman-*.txt. Uso, na raiz do projeto: sh scripts/podman/gates.sh
R="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$R"
out="$R/docs/evidence"
export DOCKER_HOST="unix:///run/user/$(id -u)/podman/podman.sock" DOCKER_CONFIG="$HOME/.config/tecnocel/podman-docker" PATH="$HOME/.local/bin:$PATH"
W="$HOME/tecnocel-podman"
limpa() { sed -e "s#$HOME#~#g" -e 's/\x1b\[[0-9;]*m//g'; }
cab() { echo "# $1 - $(date -u +%Y-%m-%dT%H:%M:%SZ) - Podman $(podman --version | cut -d' ' -f3) rootless no WSL (T-14), servico app (PHP $(cd $W && docker-compose exec -T app php -r 'echo PHP_VERSION;'), usuario www-data, papel tecnocel_app)"; }
# Qualquer etapa reprovada ou bloqueada termina a rodada com codigo 1 (antes, terminava sempre com 0).
falhou=0
t=$(mktemp)
trap 'rm -f "$t"' EXIT
conferir() { grep -qx 'exit=0' "$out/$1" || { echo "FAIL: $1"; falhou=1; }; }
sh scripts/podman/reset-test-db.sh > "$t" 2>&1 || { echo 'FAIL: reset-test-db.sh'; falhou=1; }
tail -n 1 "$t"
# Antes de cada etapa, confere se app e node estao no ar; se cairam (ex.: a sessao do WSL encerrou a pilha), sobe de
# novo e registra. Assim um servico parado nao vira "teste reprovado" nem etapa que nao rodou sem aviso.
garantir() {
    for t in 1 2 3; do
        if (cd "$W" && docker-compose ps --status running --services 2>/dev/null | grep -qx app)             && (cd "$W" && docker-compose ps --status running --services 2>/dev/null | grep -qx node); then
            return 0
        fi
        echo "pilha incompleta antes de: $1 (tentativa $t); subindo de novo"
        (cd "$R" && sh scripts/podman/compose.sh up -d --wait 2>&1 | grep -viE "^ *Container .* (Running|Healthy|Waiting|Started|Starting|Created|Creating)" | tail -n 4)
    done
    echo "BLOCKED: app ou node nao subiu antes de: $1"
    falhou=1
}
garantir 'suite completa'
cd "$W"
{ cab 'suite completa'; docker-compose exec -T app php artisan test --colors=never 2>&1; echo "exit=$?"; } | limpa > "$out/podman-suite.txt"
grep -E 'Tests:|^exit' "$out/podman-suite.txt"
conferir podman-suite.txt
garantir 'suite platform'
{ cab 'suite completa no servico platform (com a credencial do dono)'; docker-compose run --rm -T platform php artisan test --colors=never 2>&1; echo "exit=$?"; } | limpa > "$out/podman-suite-platform.txt"
grep -E 'Tests:|^exit' "$out/podman-suite-platform.txt"
conferir podman-suite-platform.txt
garantir 'pint e larastan'
{
    cab 'pint e larastan'
    docker-compose exec -T app vendor/bin/pint --test > "$t" 2>&1; pint=$?
    tail -n 2 "$t"
    docker-compose exec -T app vendor/bin/phpstan analyse --memory-limit=1G --no-progress > "$t" 2>&1; larastan=$?
    grep -E 'OK|ERROR' "$t"
    echo "exit=$((pint + larastan))"
} | limpa > "$out/podman-qualidade.txt"
cat "$out/podman-qualidade.txt"
conferir podman-qualidade.txt
garantir 'auditorias'
{ cab 'composer audit'; docker-compose exec -T app composer audit --no-interaction 2>&1; echo "exit=$?"; } | limpa > "$out/podman-composer-audit.txt"
{ cab 'npm audit (servico node)'; docker-compose exec -T node sh -c 'npm ci --no-audit --no-fund --silent && npm audit' 2>&1; echo "exit=$?"; } | limpa > "$out/podman-npm-audit.txt"
tail -n 3 "$out/podman-composer-audit.txt"; tail -n 3 "$out/podman-npm-audit.txt"
conferir podman-composer-audit.txt
conferir podman-npm-audit.txt
[ "$falhou" = 0 ] && echo 'GATES: PASS' || echo 'GATES: FAIL'
exit "$falhou"
