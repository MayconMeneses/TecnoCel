-- Impressao digital de seguranca e de dados de um banco do Tecnocel (lote 6.4, RLS-11). Rodar como superusuario
-- no banco original e no restaurado: a saida tem de ser identica. Inclui RLS, politicas, gatilhos, privilegios,
-- funcoes, donos e, por tabela, a contagem e o MD5 de todas as linhas.
\set ON_ERROR_STOP on
\pset format unaligned
\pset tuples_only on

SELECT 'rls|' || c.relname || '|' || c.relrowsecurity || '|' || c.relforcerowsecurity
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') ORDER BY 1;

SELECT 'politica|' || tablename || '|' || policyname || '|' || cmd || '|' || coalesce(qual, '') || '|'
    || coalesce(with_check, '') || '|' || array_to_string(roles, ',')
FROM pg_policies WHERE schemaname = 'public' ORDER BY 1;

SELECT 'gatilho|' || tgrelid::regclass::text || '|' || tgname || '|' || tgenabled::text
FROM pg_trigger WHERE NOT tgisinternal ORDER BY 1;

SELECT 'privilegio|' || table_name || '|' || grantee || '|' || string_agg(privilege_type, ',' ORDER BY privilege_type)
FROM information_schema.role_table_grants
WHERE table_schema = 'public' AND grantee IN ('tecnocel_app', 'tecnocel_backup', 'tecnocel_owner', 'PUBLIC')
GROUP BY table_name, grantee ORDER BY 1;

SELECT 'funcao|' || p.proname || '|' || p.prosecdef || '|' || coalesce(array_to_string(p.proconfig, ','), '')
    || '|' || coalesce(array_to_string(p.proacl::text[], ','), '')
FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace WHERE n.nspname = 'public' ORDER BY 1;

SELECT 'dono|' || c.relname || '|' || pg_get_userbyid(c.relowner)
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public' AND c.relkind IN ('r', 'v', 'S') ORDER BY 1;

SELECT 'dados|' || c.relname || '|' || (xpath('/row/n/text()', q))[1]::text || '|' || (xpath('/row/h/text()', q))[1]::text
FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
CROSS JOIN LATERAL query_to_xml(format(
    'SELECT count(*) AS n, md5(coalesce(string_agg(x::text, ''|'' ORDER BY x::text), '''')) AS h FROM public.%I x',
    c.relname), false, true, '') q
WHERE n.nspname = 'public' AND c.relkind = 'r' ORDER BY 1;
