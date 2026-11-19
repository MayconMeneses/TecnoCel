-- Tabelas de uma loja na ordem das chaves estrangeiras (pais antes dos filhos), com as colunas gravaveis (sem as
-- geradas). Saida "profundidade|tabela|colunas". Usada por restore-store.sh (lote 6.4, DB-M06).
\set ON_ERROR_STOP on
\pset format unaligned
\pset tuples_only on

WITH RECURSIVE t AS (
    SELECT c.oid, c.relname
    FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
    WHERE n.nspname = 'public' AND c.relkind = 'r'
      AND (c.relname = 'stores' OR EXISTS (
          SELECT 1 FROM pg_attribute a WHERE a.attrelid = c.oid AND a.attname = 'store_id' AND NOT a.attisdropped))
), fk AS (
    SELECT DISTINCT con.conrelid AS filho, con.confrelid AS pai
    FROM pg_constraint con JOIN t f ON f.oid = con.conrelid JOIN t p ON p.oid = con.confrelid
    WHERE con.contype = 'f' AND con.conrelid <> con.confrelid
), prof AS (
    SELECT oid, 0 AS d FROM t
    UNION ALL
    SELECT fk.filho, prof.d + 1 FROM prof JOIN fk ON fk.pai = prof.oid WHERE prof.d < 50
)
SELECT max(p.d) || '|' || t.relname || '|' || (
    SELECT string_agg(quote_ident(a.attname), ',' ORDER BY a.attnum)
    FROM pg_attribute a WHERE a.attrelid = t.oid AND a.attnum > 0 AND NOT a.attisdropped AND a.attgenerated = '')
FROM t JOIN prof p ON p.oid = t.oid
GROUP BY t.oid, t.relname
ORDER BY max(p.d), t.relname;
