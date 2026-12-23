# Banco — plataforma e identidade

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Padrões P1 a P4 e convenções estão no índice. Marcas: CONFIRMADO / PROVÁVEL / DESCONHECIDO.

## stores (P3, sem RLS)

**Finalidade:** a loja cliente do Tecnocel (D-01). Única tabela que o administrador da plataforma manipula (D-07, D-13). Não contém nenhum dado de cliente final.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| name | varchar(120) | não | nome comercial; é dado cadastrado, não texto do sistema |
| status | text | não | `'active'`; CHECK IN ('active','suspended') |
| created_at | timestamptz | não | now() |
| suspended_at | timestamptz | sim | CHECK (status='suspended') = (suspended_at IS NOT NULL) |
| suspended_reason | varchar(300) | sim | obrigatório quando suspensa |
| updated_at | timestamptz | não | now() |

- **Chaves:** PK (id). Sem `store_id` (a própria linha é a loja).
- **Índices:** UNIQUE (lower(name)) para evitar loja duplicada (PROVÁVEL; nome é rótulo, não identidade).
- **Acesso:** o papel da aplicação só tem SELECT. Criar, suspender e reativar são feitos pelos comandos artisan da plataforma (D-13) com a conexão `platform` (papel `tecnocel_owner`), cuja credencial **não** existe no ambiente do PHP-FPM nem do worker. PROVÁVEL; revisar na arquitetura.
- **Loja suspensa:** `find_login_by_email` não devolve usuários dela; sessões existentes são recusadas pelo middleware; jobs pulam a loja (`list_active_store_ids`).
- **Requisitos:** REQ-M01, REQ-M04, SEC-M01.

## store_settings (P1)

**Finalidade:** configuração por loja (DB-M04, substitui `company_settings`). Separada de `stores` para que a plataforma não leia estes dados e para que o contador de OS fique sob RLS.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| store_id | bigint | não | PK e FK → stores(id) |
| legal_name | varchar(160) | sim | razão social, dado da loja |
| tax_id | varchar(18) | sim | CNPJ/CPF da loja; CHECK char_length ≤ 18 (dado da empresa, não do cliente) |
| phone | varchar(20) | sim | contato da loja |
| address | varchar(300) | sim | endereço da loja |
| next_service_order_number | bigint | não | 1; CHECK ≥ 1 |
| contractual_warranty_days | integer | não | 0; CHECK ≥ 0 (só estende a legal; D-03, OS-019) |
| warranty_terms_text | text | sim | termo da loja; CHECK char_length ≤ 8000; passa por validação jurídica (OS-020) |
| warranty_terms_version | integer | não | 1; sobe a cada edição do texto |
| whatsapp_after_sales_enabled | boolean | não | **false** (D-09: só liga após confirmar custo) |
| updated_at / updated_by_user_id | timestamptz / bigint | não / sim | now() / FK composta users |
| order_label_size | varchar(8) | sim | D-104: tamanho da etiqueta da OS; nulo = desligada. CHECK em '40x25', '50x30', '60x40' |

- **Chaves:** PK (store_id); UNIQUE (store_id, id) não se aplica (1:1).
- **Numeração da OS:** `UPDATE store_settings SET next_service_order_number = next_service_order_number + 1 WHERE store_id = ctx RETURNING next_service_order_number - 1`, dentro da transação de criação da OS. A trava de linha serializa criações concorrentes e um rollback devolve o número (sem lacunas). OS-M01. PROVÁVEL. **Implementado (D-58):** colunas `last_service_order_number` e `service_order_number_year`; a primeira OS de cada ano recebe 1 e a reserva roda com `SELECT ... FOR UPDATE` na linha da loja.
- **Fuso e moeda:** não há colunas; são fixos America/Fortaleza e BRL na v1 (FIN-M02, G-01e). Nome do produto: configuração da aplicação (D-12), não tabela.
- **RLS:** P1. Linha criada junto com a loja pelo comando artisan.
- **Auditoria:** mudança em warranty_terms_text, contractual_warranty_days e whatsapp_after_sales_enabled gera `security_events` com valor anterior (sem o texto completo).

## users (P1)

**Finalidade:** contas dos funcionários da loja. Um usuário pertence a uma única loja (D-07).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | FK → stores(id); UNIQUE (store_id, id) |
| name | varchar(120) | não | |
| email | varchar(254) | não | gravado em minúsculas (CHECK email = lower(email)) |
| password | varchar(255) | não | hash Argon2id ou bcrypt (PROVÁVEL; algoritmo a fixar na arquitetura) |
| status | text | não | `'active'`; CHECK IN ('active','inactive') |
| password_must_change | boolean | não | true para senha temporária (D-13) |
| two_factor_secret | text | sim | cifrado pela aplicação (cast `encrypted`) |
| two_factor_recovery_codes | text | sim | cifrado |
| two_factor_confirmed_at | timestamptz | sim | MFA ativo quando preenchido |
| last_login_at | timestamptz | sim | |
| remember_token | varchar(100) | sim | desligado na v1 (PROVÁVEL) |
| created_at / updated_at | timestamptz | não | now() |

- **Índices:** UNIQUE (store_id, email) e gatilho que recusa o e-mail já usado em outra loja sem liberação do Master (D-96, T-24; antes era UNIQUE (email) global, D-07). Violação de unicidade revela que o e-mail existe em outra loja; mitigar com mensagem genérica no cadastro. UNIQUE (store_id, id). INDEX (store_id, status).
- **CHECK:** `email = lower(email)`. A regra "administrador precisa de MFA" fica no middleware `EnsureMfaForAdmins`, por permissão efetiva, e não em CHECK, porque o Fortify grava o segredo antes de confirmar (G-05).
- **RLS:** P1. Antes do contexto, só a função `find_login_by_email` lê (ver [07](07-papeis-rls-funcoes.md)). A aplicação nunca lista usuários de outra loja.
- **Sem exclusão:** usuário com histórico vira `inactive`; FKs de autoria usam RESTRICT.
- **Implementado no lote 1.4 (EV-L1.4-01):** tabela com `store_id`, e-mail único global, RLS forçada e privilégios SELECT, INSERT e UPDATE ao app, sem DELETE. A busca antes do contexto usa `app_private.find_login_by_email`, executada como `tecnocel_owner` com a política `lookup_read` (desvio do papel `tecnocel_lookup`, ver [07](07-papeis-rls-funcoes.md)). `remember_token` não é usado ("lembrar-me" descartado). `security_events` referencia o usuário por FK composta (store_id, user_id).
- **Requisitos:** SEC-003, REQ-M03, D-13. Senhas e segredos nunca aparecem em log.

## user_roles (P1)

**Finalidade:** perfis do §9 por usuário, permitindo acúmulo de funções. O mapa perfil → permissões fica em código (`enum Role`/`enum Permission`, D-19) e é conferido por teste contra `docs/PERMISSIONS_MATRIX.md`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| store_id | bigint | não | |
| user_id | bigint | não | FK composta (store_id, user_id) → users |
| role | text | não | CHECK IN ('administrator','attendant','technician') |
| granted_by_user_id | bigint | sim | FK composta; nulo para o 1º administrador criado por comando |
| created_at | timestamptz | não | now() |

- **Chaves:** PK (user_id, role); FK composta como acima.
- **Mutabilidade:** linhas podem ser removidas ao revogar um perfil (DELETE permitido ao app). Cada concessão ou revogação grava `security_events` (tipo `role_granted`/`role_revoked`) e invalida as sessões do usuário.
- **Regra de aplicação (não CHECK):** a loja nunca fica sem administrador ativo com MFA; um administrador não se remove sozinho.
- **RLS:** P1.
- **Requisitos:** D-19, DB-M05, REQ-017.
