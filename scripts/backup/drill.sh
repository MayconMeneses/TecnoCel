#!/bin/sh
# Ensaio de backup e restauracao no Podman (lote 6.4: G6-05, G6-06, RLS-11; BACKUP_RECOVERY.md). Uso, no WSL:
#   sh scripts/backup/drill.sh
# Dados reais dos testes de navegador (banco descartavel tecnocel_browser) e uma segunda loja; backup cifrado com um
# par de chaves descartavel; restauracao em banco separado; impressao digital igual a da origem; RLS-11; restauracao
# de uma loja num banco novo; recusas esperadas. Remove bancos, volumes e chaves ao fim. Cada passo diz PASS ou FAIL.
set -eu
RAIZ_REAL="$(cd "$(dirname "$0")/../.." && pwd)"
. "$RAIZ_REAL/scripts/podman/lib.sh"
sincronizar
EXTRA=scripts/backup/drill.compose.yaml
dc() { docker-compose -f compose.yaml -f tests/Browser/compose.yaml -f "$EXTRA" "$@"; }
rs() { dc run --rm -T --no-deps "$@"; }
sql() { rs restore psql -v ON_ERROR_STOP=1 -qAt "$@"; }
CH="$WORK/.backup-ensaio"
T=$(mktemp -d)
falha() { echo "FAIL: $*"; exit 1; }

limpar() {
    set +e
    rm -rf "$CH" "$T"
    # MANTER_ENSAIO=1 deixa bancos e volumes para depurar (as chaves descartaveis saem sempre).
    [ "${MANTER_ENSAIO:-0}" = 1 ] && return 0
    dc rm -sf app-browser app-browser-v2 web-browser playwright > /dev/null 2>&1
    for b in tecnocel_browser tecnocel_restaurado tecnocel_loja_alvo; do
        sql -d postgres -c "DROP DATABASE IF EXISTS $b WITH (FORCE)" > /dev/null 2>&1
    done
    podman volume rm -f tecnocel_ensaio_anexos tecnocel_ensaio_backups tecnocel_ensaio_restaurado tecnocel_browser_node_modules > /dev/null 2>&1
    rm -rf "$CH" "$T"
}
trap limpar EXIT

echo "# 1. Dados reais: testes de navegador no banco tecnocel_browser, com as fotos num volume do ensaio"
COMPOSE_EXTRA="$EXTRA" MANTER=1 sh "$RAIZ_REAL/scripts/podman/browser.sh" > "$T/navegador.txt" 2>&1 || { tail -n 20 "$T/navegador.txt"; falha "testes de navegador"; }
grep -E '^\s+[0-9]+ passed' "$T/navegador.txt" | sed 's/^ */navegador: /'
cd "$WORK"
dc stop app-browser app-browser-v2 web-browser > /dev/null 2>&1
L1=$(sql -d tecnocel_browser -c "SELECT id FROM stores WHERE name = 'Loja Navegador'")
rs -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create 'Loja Ensaio B' --operator=ensaio-backup > /dev/null
L2=$(sql -d tecnocel_browser -c "SELECT id FROM stores WHERE name = 'Loja Ensaio B'")
rs -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create-admin "$L2" 'Admin Ensaio B' 'admin-b@ensaio.test' --operator=ensaio-backup > /dev/null 2>&1
echo "lojas: L1=$L1 (dados do navegador) L2=$L2 (segunda loja); fotos na origem: $(podman run --rm -v tecnocel_ensaio_anexos:/a:ro docker.io/library/tecnocel-db:dev sh -c "find /a -name '*.jpg' | wc -l")"

echo "# 2. Par de chaves descartavel, com senha (so neste ensaio; nunca no repositorio nem na evidencia)"
mkdir -p "$CH" && chmod 700 "$CH"
podman run --rm -v "$CH:/k" docker.io/library/tecnocel-db:dev sh -c '
    mkdir -m 700 /k/g && gpg --batch -q --homedir /k/g --passphrase "frase do ensaio" --pinentry-mode loopback \
        --quick-generate-key "Ensaio Tecnocel <ensaio@backup.test>" default default never 2> /dev/null &&
    gpg --batch -q --homedir /k/g --armor --export > /k/public.asc &&
    gpg --batch -q --homedir /k/g --pinentry-mode loopback --passphrase "frase do ensaio" --armor --export-secret-keys > /k/private.asc &&
    rm -rf /k/g'
[ -s "$CH/public.asc" ] && [ -s "$CH/private.asc" ] && echo "PASS: chaves descartaveis geradas"

echo "# 3. Backup cifrado (servico backup, papel tecnocel_backup, chave publica)"
sql -d tecnocel_browser -f /scripts/sql/fingerprint.sql > "$T/origem.txt"
BACKUP_DATABASE=tecnocel_browser BACKUP_PUBLIC_KEY=./.backup-ensaio/public.asc rs backup > "$T/backup.txt"
cat "$T/backup.txt"
ARQ=$(sed -n 's/^backup=//p' "$T/backup.txt")
[ -n "$ARQ" ] || falha "backup sem arquivo"
rs restore sh -c "! pg_restore --list /backups/$ARQ > /dev/null 2>&1 && ! tar -tf /backups/$ARQ > /dev/null 2>&1" && echo "PASS: o arquivo nao e dump nem tar legivel (cifrado)"
rs restore sh -c "! gpg --batch -q --homedir /tmp --decrypt /backups/$ARQ > /dev/null 2>&1" && echo "PASS: sem a chave privada o backup nao abre"

echo "# 4. Recusas esperadas"
rs restore sh -c "cp /backups/$ARQ /backups/adulterado.tar.gpg && printf x | dd of=/backups/adulterado.tar.gpg bs=1 seek=200 conv=notrunc 2> /dev/null && sed 's/$ARQ/adulterado.tar.gpg/' /backups/$ARQ.sha256 > /backups/adulterado.tar.gpg.sha256"
if rs -v "$CH/private.asc:/chaves/private.asc:ro" -e RESTORE_OPERATOR=ensaio restore sh /scripts/restore.sh adulterado.tar.gpg tecnocel_restaurado > "$T/r.txt" 2>&1; then falha "backup adulterado foi aceito"; fi
grep -q 'FALHA: arquivo cifrado alterado' "$T/r.txt" && echo "PASS: backup adulterado e recusado pelo SHA-256"
if rs -v "$CH/private.asc:/chaves/private.asc:ro" -e RESTORE_OPERATOR=ensaio restore sh /scripts/restore.sh "$ARQ" tecnocel > "$T/r.txt" 2>&1; then falha "restaurou em tecnocel"; fi
grep -q 'Recusado' "$T/r.txt" && echo "PASS: restaurar por cima de tecnocel e recusado"
if rs -e RESTORE_OPERATOR=ensaio restore sh /scripts/restore.sh "$ARQ" tecnocel_restaurado > "$T/r.txt" 2>&1; then falha "restaurou sem chave"; fi
grep -q 'Falta a chave privada' "$T/r.txt" && echo "PASS: sem a chave privada a restauracao para"
for s in '' 'senha errada'; do
    if printf '%s\n' "$s" | rs -v "$CH/private.asc:/chaves/private.asc:ro" -e RESTORE_OPERATOR=ensaio restore sh /scripts/restore.sh "$ARQ" tecnocel_restaurado > "$T/r.txt" 2>&1; then falha "restaurou com a senha '$s'"; fi
    grep -Eq 'FALHA: (a chave privada tem senha|o backup nao abriu)' "$T/r.txt" || falha "recusa da senha '$s' sem aviso"
    [ "$(sql -d postgres -c "SELECT count(*) FROM pg_database WHERE datname = 'tecnocel_restaurado'")" = 0 ] || falha "recusa da senha criou o banco"
    echo "PASS: senha '$s' e recusada com aviso e sem criar o banco"
done

echo "# 5. Restauracao completa em banco separado (RTO medido)"
t0=$(date +%s)
printf '%s\n' 'frase do ensaio' | rs -v "$CH/private.asc:/chaves/private.asc:ro" -e RESTORE_OPERATOR=ensaio-automatico restore sh /scripts/restore.sh "$ARQ" tecnocel_restaurado
sql -d tecnocel_restaurado -f /scripts/sql/fingerprint.sql > "$T/restaurado.txt"
if diff "$T/origem.txt" "$T/restaurado.txt" > "$T/diff.txt"; then
    echo "PASS: impressao digital identica ($(grep -c '^dados|' "$T/origem.txt") tabelas com contagem e MD5; $(grep -c '^politica|' "$T/origem.txt") politicas; $(grep -c '^gatilho|' "$T/origem.txt") gatilhos; privilegios e funcoes)"
else
    head -n 20 "$T/diff.txt"; falha "banco restaurado difere da origem"
fi
rs -v tecnocel_ensaio_anexos:/orig:ro restore sh -c "cd /orig && find . -type f -exec sha256sum {} + | sort > /tmp/a; cd /restaurado/tecnocel_restaurado && find . -type f -exec sha256sum {} + | sort > /tmp/b; cmp -s /tmp/a /tmp/b && echo \"PASS: fotos restauradas identicas (\$(wc -l < /tmp/a) arquivos, SHA-256)\" || { echo 'FAIL: fotos diferentes'; exit 1; }"
sql -d tecnocel_restaurado -f /scripts/sql/rls-check.sql > "$T/rls.txt"
grep -v '^$' "$T/rls.txt"
grep -q '^FALHA' "$T/rls.txt" && falha "RLS-11"
grep -q '^OK verificacao RLS-11' "$T/rls.txt" && echo "PASS: RLS-11 no banco restaurado"
for L in "$L1" "$L2"; do
    a=$(sql -d tecnocel_restaurado -c "SELECT (SELECT count(*) FROM customers WHERE store_id = $L) || '/' || (SELECT count(*) FROM service_orders WHERE store_id = $L) || '/' || (SELECT count(*) FROM payments WHERE store_id = $L)")
    b=$(sql -d tecnocel_restaurado -c "SET ROLE tecnocel_app" -c "SELECT set_config('app.store_id', '$L', false)" \
        -c "SELECT count(*) FROM customers" -c "SELECT count(*) FROM service_orders" -c "SELECT count(*) FROM payments" | tail -n 3 | paste -sd/ -)
    [ "$a" = "$b" ] && echo "PASS: tecnocel_app com contexto da loja $L ve exatamente as linhas dela (clientes/OS/pagamentos $b)" || falha "contexto da loja $L: $a contra $b"
done
t1=$(date +%s)
echo "RTO medido (restaurar e verificar): $((t1 - t0)) s (objetivo: 4 h)"

echo "# 6. Prova de que o RLS-11 pega defeito (alteracao temporaria no banco restaurado)"
sql -d tecnocel_restaurado -c "ALTER TABLE customers NO FORCE ROW LEVEL SECURITY"
sql -d tecnocel_restaurado -f /scripts/sql/rls-check.sql | grep -q '^FALHA tabela de loja sem RLS ativa e forcada com politica: customers' && echo "PASS: sem FORCE em customers, o RLS-11 falha"
sql -d tecnocel_restaurado -c "ALTER TABLE customers FORCE ROW LEVEL SECURITY"

echo "# 7. Restauracao de uma loja num banco novo e migrado"
sed 's/\r$//' tests/Browser/db-create.sh | sed 's/tecnocel_browser/tecnocel_loja_alvo/g' | dc exec -T db sh -s > /dev/null
rs -e DB_DATABASE=tecnocel_loja_alvo --entrypoint sh migrate -c 'php artisan migrate --database=pgsql_owner --force' > /dev/null
rs restore sh /scripts/restore-store.sh tecnocel_restaurado tecnocel_loja_alvo "$L2"
sql -d tecnocel_loja_alvo -v loja="$L2" -f /scripts/sql/store-checksum.sql > "$T/l2-antes.txt"
rs restore sh /scripts/restore-store.sh tecnocel_restaurado tecnocel_loja_alvo "$L1"
sql -d tecnocel_restaurado -v loja="$L1" -f /scripts/sql/store-checksum.sql > "$T/l1-origem.txt"
sql -d tecnocel_loja_alvo -v loja="$L1" -f /scripts/sql/store-checksum.sql > "$T/l1-alvo.txt"
diff -q "$T/l1-origem.txt" "$T/l1-alvo.txt" > /dev/null && echo "PASS: loja $L1 identica a origem em $(wc -l < "$T/l1-alvo.txt") tabelas (contagem e MD5)" || { diff "$T/l1-origem.txt" "$T/l1-alvo.txt" | head; falha "loja $L1 difere"; }
sql -d tecnocel_loja_alvo -v loja="$L2" -f /scripts/sql/store-checksum.sql | diff -q "$T/l2-antes.txt" - > /dev/null && echo "PASS: a loja $L2, ja restaurada, ficou igual depois da restauracao da loja $L1"
outras=$(sql -d tecnocel_loja_alvo -c "SELECT count(*) FROM stores WHERE id NOT IN ($L1, $L2)")
[ "$outras" = 0 ] && echo "PASS: nenhuma outra loja entrou no destino"
if sql -d tecnocel_loja_alvo -c "BEGIN; SET session_replication_role = replica; SET ROLE tecnocel_owner; SELECT set_config('app.store_id', '$L1', true); INSERT INTO customers (store_id, name, phone, phone_digits) VALUES ($L2, 'Intrusa', '1', '1'); COMMIT;" > "$T/neg.txt" 2>&1; then falha "linha de outra loja entrou"; fi
grep -q 'row-level security' "$T/neg.txt" && echo "PASS: no modo de carga (gatilhos desligados) e com o contexto da loja $L1, a RLS forcada recusa linha da loja $L2 (WITH CHECK)"
rs -v tecnocel_ensaio_anexos:/orig:ro restore sh -c "cd /orig/stores/$L1 && find . -type f -exec sha256sum {} + | sort > /tmp/a; cd /restaurado/tecnocel_loja_alvo/stores/$L1 && find . -type f -exec sha256sum {} + | sort > /tmp/b; cmp -s /tmp/a /tmp/b && echo \"PASS: fotos da loja $L1 identicas a origem (\$(wc -l < /tmp/a) arquivos, SHA-256)\" || { echo 'FAIL: fotos da loja diferentes'; exit 1; }"
ls_outras=$(rs restore sh -c "ls /restaurado/tecnocel_loja_alvo/stores | grep -vxE '$L1|$L2' | wc -l")
[ "$ls_outras" = 0 ] && echo "PASS: nenhuma pasta de fotos de outra loja no destino"
echo "# Ensaio concluido: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
