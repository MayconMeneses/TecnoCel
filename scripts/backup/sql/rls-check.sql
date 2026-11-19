-- RLS-11 (lote 6.4): no banco restaurado a RLS continua valendo. Rodar como superusuario; o SET ROLE abaixo faz as
-- consultas valerem com os privilegios do tecnocel_app. Cada problema sai numa linha "FALHA ..."; sem problema, so
-- a linha final "OK".
\set ON_ERROR_STOP on
\pset format unaligned
\pset tuples_only on

SELECT 'FALHA tecnocel_app com BYPASSRLS ou superusuario'
FROM pg_roles WHERE rolname = 'tecnocel_app' AND (rolbypassrls OR rolsuper);

SELECT 'FALHA tabela de loja sem RLS ativa e forcada com politica: ' || c.relname
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'store_id' AND NOT a.attisdropped
WHERE n.nspname = 'public' AND c.relkind = 'r'
  AND NOT (c.relrowsecurity AND c.relforcerowsecurity AND EXISTS (SELECT 1 FROM pg_policy p WHERE p.polrelid = c.oid));

SELECT 'FALHA tabela pertence ao tecnocel_app: ' || c.relname
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public' AND pg_get_userbyid(c.relowner) = 'tecnocel_app';

SELECT 'FALHA tecnocel_app pode alterar ou apagar livro somente insercao: ' || t || ' (' || p || ')'
FROM unnest(ARRAY['payments', 'security_events', 'service_order_events']) t
CROSS JOIN unnest(ARRAY['UPDATE', 'DELETE', 'TRUNCATE']) p
WHERE to_regclass('public.' || t) IS NOT NULL AND has_table_privilege('tecnocel_app', 'public.' || t, p);

SET ROLE tecnocel_app;
SELECT set_config('app.store_id', '', false);
SELECT 'FALHA sem contexto de loja o tecnocel_app ve ' || (xpath('/row/n/text()', q))[1]::text || ' linhas em ' || c.relname
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'store_id' AND NOT a.attisdropped
CROSS JOIN LATERAL query_to_xml(format('SELECT count(*) AS n FROM public.%I', c.relname), false, true, '') q
WHERE n.nspname = 'public' AND c.relkind = 'r' AND has_table_privilege('tecnocel_app', c.oid, 'SELECT')
  AND (xpath('/row/n/text()', q))[1]::text <> '0';
RESET ROLE;

SELECT 'OK verificacao RLS-11 concluida';
