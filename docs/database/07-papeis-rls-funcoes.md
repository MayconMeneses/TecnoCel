# Banco — papéis, RLS, funções e gatilhos

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Base: D-08, T- (parecer do advisor), SEC-016 a SEC-019. Todo comportamento de PostgreSQL abaixo é PROVÁVEL até o teste da Fase 1 rodar em banco real; a versão do PostgreSQL está DESCONHECIDA ([VERSIONS.md](../research/VERSIONS.md)).

## 1. Papéis do banco

| Papel | Atributos | Uso |
|---|---|---|
| `tecnocel_owner` | LOGIN, dono de todos os objetos; **sem** SUPERUSER, **sem** BYPASSRLS | Migrations, CI de deploy e comandos de plataforma (`platform`: criar/suspender/reativar loja, 1º administrador, parâmetros legais). Credencial **ausente** do ambiente do PHP-FPM e do worker. |
| `tecnocel_app` | LOGIN; sem SUPERUSER, CREATEDB, CREATEROLE, BYPASSRLS, REPLICATION; **não é dono** de nada | PHP-FPM, fila e scheduler. Só DML conforme a seção 2. SCRAM-SHA-256 (SEC-017). |
| `tecnocel_backup` | LOGIN; **BYPASSRLS**; SELECT em tudo | `pg_dump`; só no job de backup, fora da aplicação (SEC-021, DB-M06). |
| `tecnocel_lookup` | NOLOGIN; sem BYPASSRLS | **Não criado no lote 1.4 (desvio documentado, seção 4).** Previsto como dono das 3 funções SECURITY DEFINER. |

- **Criação:** pelo script de inicialização do banco, executado por superusuário só no provisionamento (BYPASSRLS exige superusuário). Os testes e o Postgres local usam **`tecnocel_app`**, nunca o superusuário do container: rodando como dono ou superusuário, tudo passa sem a RLS valer (armadilha principal do advisor).
- **Rede:** PostgreSQL só em rede privada, sem porta pública (SEC-016).
- **Senhas:** geradas fora do repositório; nada de segredo real em compose ou imagem (D-10).

## 2. Privilégios do `tecnocel_app` (negar por padrão)

Sem `ALTER DEFAULT PRIVILEGES`: cada migration concede explicitamente. Teste de catálogo falha se o app tiver privilégio em tabela fora do mapa.

| Classe | Tabelas | GRANT ao app |
|---|---|---|
| Somente leitura | stores, warranty_legal_parameters, migrations, service_order_financials | SELECT |
| Mutável sem DELETE | store_settings, users, customers, service_orders, service_order_quote_versions (DELETE só via gatilho, em draft), whatsapp_accounts, whatsapp_templates, whatsapp_messages, customer_follow_ups | SELECT, INSERT, UPDATE |
| Mutável com DELETE | user_roles, service_order_quote_items (gatilho: só draft) | SELECT, INSERT, UPDATE, DELETE |
| Atualização por coluna | service_order_costs (`voided_*`), service_order_attachments (`deleted_*`), whatsapp_webhook_events (`processed_at`, `attempts`, `error`) | SELECT, INSERT, UPDATE(colunas) |
| Somente inserção (P2) | service_order_events, communication_consents, payments, financial_adjustments, warranties, warranty_claims, security_events | SELECT, INSERT; **REVOKE** UPDATE, DELETE, TRUNCATE |
| Plataforma | sessions, jobs, cache, cache_locks | SELECT, INSERT, UPDATE, DELETE |
| Plataforma limitada | failed_jobs | SELECT, INSERT, DELETE |

Identity columns dispensam GRANT em sequência (PROVÁVEL; confirmar).

## 3. Política RLS padrão e contexto

~~~sql
ALTER TABLE customers ENABLE ROW LEVEL SECURITY;
ALTER TABLE customers FORCE  ROW LEVEL SECURITY;
CREATE POLICY store_isolation ON customers
  USING      (store_id = (SELECT NULLIF(current_setting('app.store_id', true), '')::bigint))
  WITH CHECK (store_id = (SELECT NULLIF(current_setting('app.store_id', true), '')::bigint));
~~~

- **Contexto:** `SELECT set_config('app.store_id', :id, true)` (terceiro argumento `true` = local à transação, equivale a `SET LOCAL`). Some no commit/rollback: seguro com conexão reaproveitada, worker de vida longa e PgBouncer em modo transação. **Proibido** `set_config(..., false)` (sessão), que poderia entregar a loja A ao usuário seguinte.
- **Sem contexto:** `current_setting` devolve vazio → `NULLIF` → nulo → a comparação é falsa: 0 linhas e INSERT recusado (falha fechada). O `SELECT` interno tende a ser avaliado uma vez por consulta (PROVÁVEL).
- **Origem do contexto:** a sessão do usuário autenticado; nunca URL, corpo da requisição ou propriedade Livewire. Em job: `store_id` do payload; o middleware de job se recusa a rodar sem ele e falha se o contexto já estava definido.
- **Requisição web:** middleware abre `DB::transaction` e define o contexto antes de carregar o usuário. Chamada HTTP externa **nunca** dentro dessa transação (WhatsApp vai por fila; job divide em duas transações curtas com a chamada fora).
- **Variante P4:** `WITH CHECK (store_id IS NULL OR store_id = ctx)` em security_events e whatsapp_webhook_events.
- **Armadilha `INSERT ... RETURNING`:** para linha com `store_id` nulo, o `RETURNING` exige passar pela política de leitura e falha; usar insert sem retorno (PROVÁVEL).
- **FKs e RLS:** verificações de integridade referencial ignoram a RLS (PROVÁVEL); as FKs compostas fecham o vazamento por referência.
- **Testes de dados:** `RefreshDatabase` envolve cada teste numa transação e mistura os contextos locais; os testes de RLS usam `DatabaseTruncation` ou conexão dedicada.

## 4. Funções SECURITY DEFINER (cinco)

**Desde 2026-12-22** há mais duas além das três abaixo: `delete_linked_store` (D-95, T-23; EXECUTE só do `tecnocel_platform`) e o gatilho `check_login_email` (D-96, T-24; sem EXECUTE para ninguém). `find_login_by_email` passou a devolver uma linha por loja ativa.

**Desvio no lote 1.4 (T-06):** o papel `tecnocel_lookup` não foi criado. `find_login_by_email` roda como `tecnocel_owner`, com a política `lookup_read TO tecnocel_owner` em `users`, que lhe permite ler sob `FORCE ROW LEVEL SECURITY`. Valem como escritas as demais regras: `search_path` fixo, sem EXECUTE público, EXECUTE só ao `tecnocel_app`, retorno mínimo (`user_id` e `store_id`). Onde o texto abaixo cita `tecnocel_lookup` como dono ou destinatário de política e GRANT, leia `tecnocel_owner` para o que já existe. `resolve_store_by_phone_number_id` existe desde o lote 4.3 (migration `2026_11_17_100200`): dono `tecnocel_owner`, política `lookup_read` em `whatsapp_accounts` só para o dono e só SELECT, `search_path = pg_catalog, pg_temp`, EXECUTE só ao `tecnocel_app`, retorno `bigint` (store_id) e só de loja ativa. Com ela são as três funções do limite (`find_login_by_email`, `resolve_store_by_phone_number_id`, `list_active_store_ids`); qualquer outra exige decisão nova.

Esquema `app_private`. Dono: `tecnocel_lookup`. Todas com `SET search_path = pg_catalog, pg_temp` (objetos sempre qualificados com `public.`), `REVOKE ALL ... FROM PUBLIC` e `GRANT EXECUTE` somente a `tecnocel_app`. O dono lê as tabelas por **política dedicada** e SELECT por coluna, sem BYPASSRLS:

~~~sql
CREATE POLICY lookup_read ON users FOR SELECT TO tecnocel_lookup USING (true);
GRANT SELECT (id, store_id, email, status) ON users TO tecnocel_lookup;
CREATE POLICY lookup_read ON whatsapp_accounts FOR SELECT TO tecnocel_lookup USING (true);
GRANT SELECT (store_id, phone_number_id) ON whatsapp_accounts TO tecnocel_lookup;
GRANT SELECT (id, status) ON stores TO tecnocel_lookup;
~~~

**Por que não "dono das tabelas": o advisor propôs funções do dono, mas com `FORCE ROW LEVEL SECURITY` o dono também é filtrado e a função veria 0 linhas; por isso o papel `tecnocel_lookup` com política própria** (PROVÁVEL; confirmar no teste 7).

~~~sql
-- 1. login: antes de existir contexto; devolve só IDs
CREATE FUNCTION app_private.find_login_by_email(p_email text)
RETURNS TABLE (user_id bigint, store_id bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
  SELECT u.id, u.store_id FROM public.users u
  JOIN public.stores s ON s.id = u.store_id
  WHERE u.email = lower(p_email) AND u.status = 'active' AND s.status = 'active' $$;

-- 2. webhook: só depois de validar a assinatura
CREATE FUNCTION app_private.resolve_store_by_phone_number_id(p_id text)
RETURNS bigint LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
  SELECT a.store_id FROM public.whatsapp_accounts a
  JOIN public.stores s ON s.id = a.store_id
  WHERE a.phone_number_id = p_id AND s.status = 'active' $$;

-- 3. scheduler: um job por loja ativa; cada job define o próprio contexto
CREATE FUNCTION app_private.list_active_store_ids()
RETURNS SETOF bigint LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
  SELECT id FROM public.stores WHERE status = 'active' $$;
~~~

- **Login:** a aplicação define o contexto com o `store_id` devolvido e **só então** carrega o usuário e confere a senha. Resposta de falha é genérica (usuário inativo, loja suspensa e senha errada indistinguíveis).
- **Sem papel de acesso cruzado** além do backup: o scheduler nunca lê dados de várias lojas numa consulta.
- **Tabela `stores`:** sem RLS e sem dado de cliente; o administrador da plataforma só a toca (D-07).

## 5. Gatilhos (cinco)

| Gatilho | Tabelas | Regra |
|---|---|---|
| `tg_block_mutation` | todas as P2 + warranty_legal_parameters | BEFORE UPDATE OR DELETE → `RAISE EXCEPTION`; também BEFORE TRUNCATE (statement) |
| `tg_quote_frozen` | quote_versions, quote_items | congela versão enviada; ver [04](04-orcamentos-financeiro.md) |
| `tg_cost_void_once` | service_order_costs | só permite anular uma vez |
| `tg_service_order_signature_immutable` | service_order_signatures | assinatura não muda; só a retenção apaga (D-101) |
| `tg_money_guard` | payments, financial_adjustments | trava a OS (`FOR UPDATE`) e valida aprovação, teto, estorno e garantia coberta |
| `tg_service_order_delivered_frozen` | service_orders | OS `entregue` aceita só campos autorizados (opcional; PROVÁVEL, decidir na Fase 2) |

Todos os gatilhos de validação são backstop: a regra primária fica nas Actions e nas Policies. Funções de gatilho sem `SECURITY DEFINER`; executam com os privilégios do chamador e dentro da RLS.

## 6. Ordem das migrations

1. stores · 2. store_settings · 3. users · 4. user_roles · 5. customers · 6. communication_consents · 7. service_orders · 8. service_order_events · 9. service_order_attachments · 10. quote_versions · 11. quote_items · 12. service_order_costs · 13. payments · 14. financial_adjustments · 15. warranty_legal_parameters · 16. warranties · 17. warranty_claims · 18. customer_follow_ups · 19. whatsapp_accounts · 20. whatsapp_templates · 21. whatsapp_messages · 22. whatsapp_webhook_events · 23. security_events · 24. sessions, jobs, failed_jobs, cache, cache_locks · 25. view service_order_financials · 26. papéis, GRANTs, políticas RLS, funções e gatilhos.

A RLS, os papéis e os testes de isolamento (seção 7) entram **antes** de qualquer tabela de negócio ser usada pela aplicação (Fase 1, advisor).

## 7. Testes obrigatórios (PASS/FAIL real, banco real, papel `tecnocel_app`)

1. Sem contexto: SELECT devolve 0 linhas e INSERT falha.
2. Com contexto A: não lê, altera nem apaga linhas de B; INSERT com `store_id` de B recusado (WITH CHECK).
3. **Catálogo:** toda tabela com coluna `store_id` tem RLS ativa **e** forçada, com a política esperada; tabela sem RLS só passa se estiver na lista explícita de plataforma (stores, warranty_legal_parameters, sessions, jobs, failed_jobs, cache, cache_locks, migrations).
4. `tecnocel_app` não é superusuário, não tem BYPASSRLS e não é dono (`pg_roles`, `pg_class`).
5. O contexto não vaza entre requisições na mesma conexão (após commit, rollback e exceção).
6. Job sem contexto falha; com a loja A nunca enxerga B.
7. As cinco funções: `search_path` fixo e EXECUTE mínimo (só as três de leitura ao app); as de leitura retornam apenas o previsto; usuário inativo e loja suspensa não aparecem.
8. FKs compostas barram vínculo entre lojas (toda FK para tabela de loja é composta: consulta a `pg_constraint`).
9. Consulta SQL crua sem filtro, rodando como app, continua devolvendo só a loja atual.
10. Toda tabela P2 recusa UPDATE/DELETE/TRUNCATE pelo app **e** pelo gatilho.
11. Nenhuma coluna `float`/`real`/`double precision`/`money`; toda coluna monetária é `numeric(14,2)`; nenhum `timestamp without time zone`.
12. Nenhuma coluna chamada `password`/`pin`/`pattern`/`lock_code` fora de `users` (D-06).
13. Toda view tem `security_invoker = on`.
14. Restauração: o backup restaura e a RLS continua ativa; restaurar uma só loja tem procedimento próprio (DB-M06).
15. Concorrência: duas transações no mesmo pagamento/estorno/transição de OS — uma vence, a outra recebe erro tratável.
16. Limite de 300 linhas por arquivo, aplicado também a este conjunto de documentos e às migrations (exceções justificadas em lista).
