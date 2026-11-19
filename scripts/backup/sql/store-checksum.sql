-- Contagem e MD5, por tabela, das linhas de UMA loja (variavel psql "loja"), mais a linha da propria loja em stores.
-- Rodar como superusuario na origem e no destino de restore-store.sh: a saida tem de ser identica (lote 6.4).
\set ON_ERROR_STOP on
\pset format unaligned
\pset tuples_only on

SELECT 'stores|' || (SELECT count(*) || ':' || md5(coalesce(string_agg(s::text, '|'), '')) FROM public.stores s WHERE s.id = :'loja'::bigint);

SELECT c.relname || '|' || (xpath('/row/h/text()', q))[1]::text
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'store_id' AND NOT a.attisdropped
CROSS JOIN LATERAL query_to_xml(format(
    'SELECT count(*) || '':'' || md5(coalesce(string_agg(x::text, ''|'' ORDER BY x::text), '''')) AS h FROM public.%I x WHERE store_id = %s',
    c.relname, (:'loja')::bigint), false, true, '') q
WHERE n.nspname = 'public' AND c.relkind = 'r'
ORDER BY 1;
