# Banco — segurança e tabelas de plataforma

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Tabelas de plataforma não têm `store_id` (exceto security_events) nem dado de cliente.

## security_events (P4 + somente inserção)

**Finalidade:** log de segurança em banco (§28), separado do histórico de negócio (`service_order_events`). Também sai para um canal de log JSON próprio. Centralização externa dos eventos críticos: DESCONHECIDA/custo (D-11).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | sim | nulo em evento sem loja (login de e-mail desconhecido, comando de plataforma) |
| user_id | bigint | sim | FK composta (store_id, user_id) para users (criada no lote 1.4); nula quando store_id ou user_id forem nulos |
| type | varchar(60) | não | CHECK ~ '^[a-z_.]+$'; catálogo no código (login_ok, login_failed, mfa_failed, role_granted, role_revoked, password_changed, attachment_downloaded, export_generated, webhook_invalid, store_created, store_suspended, store_reactivated, security_alert_raised...); lista completa em SECURITY_BASELINE.md, seção 8 (catálogo conferido por teste) |
| severity | text | não | `'info'`; CHECK IN ('info','warning','critical') |
| ip | inet | sim | existe na tabela, mas os eventos de autenticação não o preenchem: gravam `ip_hash` no contexto |
| user_agent | varchar(200) | sim | truncado |
| context | jsonb | não | `'{}'`; CHECK objeto e ≤ 4000 bytes. Eventos de autenticação guardam `subject_hash` (HMAC do e-mail) e `ip_hash` (HMAC do IP) em vez de e-mail e IP em claro (`Fingerprint::of`). **Proibido:** senha, token, segredo, corpo de webhook, dados pessoais em claro |
| occurred_at | timestamptz | não | now() |

- **Índices:** (store_id, occurred_at DESC); (store_id, type, occurred_at DESC); (occurred_at) para retenção.
- **Imutabilidade:** P2 (REVOKE UPDATE, DELETE, TRUNCATE + `tg_block_mutation`); remoção só por job de retenção como owner (prazo pendente, G-16).
- **RLS:** P4. Linhas com `store_id` nulo só o papel de backup/owner lê. Inserir evento sem loja: sem `RETURNING` (mesma armadilha de whatsapp_webhook_events).
- **Requisitos:** SEC-026, SEC-027, SEC-M04.

## sessions (P3)

**Finalidade:** sessão em banco (SEC-003, SEC-022). O Laravel lê a sessão **antes** de existir contexto de loja, por isso a tabela não tem RLS nem `store_id`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | varchar(255) | não | PK (ID de sessão, regenerado no login) |
| user_id | bigint | sim | índice; sem FK (a leitura ocorre sem contexto de loja); sessões órfãs saem por limpeza agendada |
| ip_address | varchar(45) | sim | |
| user_agent | varchar(255) | sim | |
| payload | text | não | **cifrado** (`SESSION_ENCRYPT=true`); guarda `store_id` e dados mínimos |
| last_activity | integer | não | índice; expiração |

- **Risco:** quem obtiver um ID de sessão assume o usuário (como em qualquer sessão). Mitigações: cookie Secure/HttpOnly/SameSite, regeneração no login, exclusão por `user_id` ao trocar papel ou senha.
- **Privilégios:** SELECT, INSERT, UPDATE, DELETE ao app. Sem dado de negócio.

## jobs (P3)

**Finalidade:** fila `database` (§18, DB-010; sem Redis). Colunas padrão do Laravel: `id bigint identity` PK, `queue varchar(255)` com índice, `payload text`, `attempts smallint`, `reserved_at integer` nulo, `available_at integer`, `created_at integer`.

- **Regra de conteúdo:** o payload leva **store_id e IDs**, nunca o modelo serializado com dados pessoais (SEC-M05). Um middleware de job recusa rodar sem contexto de loja.
- **Atomicidade:** job criado na mesma transação da regra de negócio (mesmo banco). O comportamento de `after_commit` com driver `database` no Laravel 13 é DESCONHECIDO: testar.
- **Privilégios:** SELECT, INSERT, UPDATE, DELETE ao app.

## failed_jobs (P3)

**Finalidade:** registro de falhas e reprocessamento controlado (§18). Colunas padrão: `id bigint identity`, `uuid varchar(255)` UNIQUE, `connection text`, `queue text`, `payload text`, `exception text`, `failed_at timestamptz default now()`.

- **Risco:** `exception` pode conter trechos de SQL com parâmetros ou mensagens com dado pessoal. Mitigação: exceções de domínio sem dados pessoais na mensagem; retenção curta (prazo a definir, G-16); acesso só por comando artisan do operador, que não vê dados de cliente (D-07).
- **Privilégios:** SELECT, INSERT, DELETE (reprocessar/limpar) ao app.

## cache e cache_locks (P3)

**Finalidade:** limitador de tentativas de login e locks de jobs (`WithoutOverlapping`, `ShouldBeUnique`). Colunas padrão: `cache(key varchar(255) PK, value text, expiration integer)` e `cache_locks(key varchar(255) PK, owner varchar(255), expiration integer)`.

- **Regras:** toda chave inclui o prefixo da loja (`s{store_id}:...`) quando for de dado de loja; **nunca** guardar dado pessoal no valor. Permissões de usuário não são cacheadas (matriz em código, D-19), o que elimina o vazamento clássico de cache de permissões entre filas.
- **Privilégios:** SELECT, INSERT, UPDATE, DELETE ao app.

## migrations (P3)

Tabela padrão do Laravel; só `tecnocel_owner` escreve. O app tem SELECT apenas (para o comando de verificação de estado).

## Tabelas padrão do Laravel NÃO criadas

`password_reset_tokens`, `job_batches`, `personal_access_tokens` (ver justificativas no índice). A migration padrão que as cria é removida ou editada na Fase 1 (decisão registrada em DECISIONS.md).
