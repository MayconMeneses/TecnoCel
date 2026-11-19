#!/bin/sh
# Restauracao de UMA loja (lote 6.4, DB-M06, QA-M03, G6-06), no servico "restore". Uso:
#   sh /scripts/restore-store.sh <banco_origem_restaurado> <banco_destino_migrado> <store_id>
# Copia as linhas da loja de um banco restaurado para um banco novo e migrado, tabela por tabela na ordem das chaves
# estrangeiras. A gravacao e feita como tecnocel_owner com o contexto da loja: a RLS forcada (WITH CHECK) recusa
# qualquer linha de outra loja. Depois acerta as sequencias e copia so as fotos stores/<id>/.
# No banco de producao os livros sao somente insercao: nao ha "apagar e repor"; ver BACKUP_RECOVERY.md, secao 6.
set -eu
umask 077
origem="${1:?banco origem}"
destino="${2:?banco destino}"
loja="${3:?store_id}"
printf '%s' "$loja" | grep -Eq '^[0-9]+$' || { echo "store_id invalido"; exit 1; }
for b in "$origem" "$destino"; do
    printf '%s' "$b" | grep -Eq '^[a-z][a-z0-9_]{2,40}$' || { echo "Nome de banco invalido: $b"; exit 1; }
done
case "$destino" in tecnocel | tecnocel_test) echo "Recusado: destino tem de ser banco separado"; exit 1 ;; esac

tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
psql -v ON_ERROR_STOP=1 -q -d "$origem" -f /scripts/sql/store-tables.sql > "$tmp/tabelas"
carga="$tmp/carga.sql"
# printf, nunca echo: o echo do dash le "\c" (de \copy) como "pare aqui" e a carga saia vazia sem erro.
# Gatilhos de usuario desligados na carga (como pg_restore --disable-triggers): as linhas vem de um backup ja validado
# e a ordem das tabelas nao segue as regras de negocio (dinheiro so apos orcamento aprovado). A RLS forcada NAO e
# gatilho e continua valendo: o WITH CHECK recusa linha de outra loja.
{
    printf '%s\n' '\set ON_ERROR_STOP on' 'BEGIN;' 'SET session_replication_role = replica;' 'SET ROLE tecnocel_owner;'
    printf "SELECT set_config('app.store_id', '%s', true);\n" "$loja"
} > "$carga"
while IFS='|' read -r _ tabela colunas; do
    [ -n "$tabela" ] || continue
    filtro="store_id = $loja"
    [ "$tabela" = stores ] && filtro="id = $loja"
    psql -v ON_ERROR_STOP=1 -q -d "$origem" -c "\\copy (SELECT $colunas FROM public.$tabela WHERE $filtro ORDER BY 1) TO '$tmp/$tabela.csv' WITH (FORMAT csv)"
    printf '%s\n' "CREATE TEMP TABLE s_$tabela (LIKE public.$tabela) ON COMMIT DROP;" \
        "\\copy s_$tabela ($colunas) FROM '$tmp/$tabela.csv' WITH (FORMAT csv)" \
        "INSERT INTO public.$tabela ($colunas) OVERRIDING SYSTEM VALUE SELECT $colunas FROM s_$tabela;" >> "$carga"
done < "$tmp/tabelas"
printf '%s\n' 'COMMIT;' >> "$carga"
grep -c '^\\copy ' "$carga" | grep -qx "$(grep -c '|' "$tmp/tabelas")" || { echo "FALHA: arquivo de carga incompleto"; exit 1; }
psql -q -d "$destino" -f "$carga" > /dev/null

# Sequencias: cada coluna com sequencia propria volta a apontar para o maior id gravado.
psql -v ON_ERROR_STOP=1 -q -At -d "$destino" -c "
    SELECT format('SELECT setval(%L, GREATEST((SELECT coalesce(max(%I), 0) FROM public.%I), 1));',
                  pg_get_serial_sequence(format('public.%I', c.relname), a.attname), a.attname, c.relname)
    FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace JOIN pg_attribute a ON a.attrelid = c.oid
    WHERE n.nspname = 'public' AND c.relkind = 'r' AND a.attnum > 0 AND NOT a.attisdropped
      AND pg_get_serial_sequence(format('public.%I', c.relname), a.attname) IS NOT NULL" > "$tmp/seq.sql"
psql -v ON_ERROR_STOP=1 -q -At -d "$destino" -f "$tmp/seq.sql" > /dev/null

if [ -d "/restaurado/$origem/stores/$loja" ]; then
    rm -rf "/restaurado/$destino/stores/$loja"
    mkdir -p "/restaurado/$destino/stores"
    cp -a "/restaurado/$origem/stores/$loja" "/restaurado/$destino/stores/$loja"
fi
echo "loja $loja copiada de $origem para $destino: $(grep -c '|' "$tmp/tabelas") tabelas, $(find "/restaurado/$destino/stores/$loja" -name '*.jpg' 2> /dev/null | wc -l) fotos"
