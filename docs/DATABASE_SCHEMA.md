# Modelo do banco de dados — Tecnocel (índice)

Status: FASE 0 (planejamento). Nada foi criado no banco. Data: 2026-11-13.
Fontes: [PROMPT_MESTRE.md](requirements/PROMPT_MESTRE.md) §10 a §19, [DECISIONS.md](DECISIONS.md) (D-01 a D-12), parecer de arquitetura (advisor) e decisões D-13 a D-22 do coordenador.
Marcas: CONFIRMADO (decisão do dono ou texto do prompt), PROVÁVEL (conhecimento técnico de PostgreSQL/Laravel **sem fonte consultada hoje**), DESCONHECIDO. Nenhum fato técnico abaixo foi testado em banco real: tudo é PROVÁVEL até a Fase 1 rodar os testes de catálogo e de RLS.

Este índice descreve as convenções, o inventário e o diagrama. Cada tabela tem colunas, chaves, CHECKs, índices, RLS e imutabilidade nos arquivos de domínio:

| Arquivo | Conteúdo |
|---|---|
| [01-plataforma-identidade.md](database/01-plataforma-identidade.md) | stores, store_settings, users, user_roles |
| [02-clientes-comunicacao.md](database/02-clientes-comunicacao.md) | customers, communication_consents, customer_follow_ups |
| [03-ordens-servico.md](database/03-ordens-servico.md) | service_orders, service_order_events, service_order_attachments |
| [04-orcamentos-financeiro.md](database/04-orcamentos-financeiro.md) | quote_versions, quote_items, costs, payments, financial_adjustments, view service_order_financials |
| [05-garantia-whatsapp.md](database/05-garantia-whatsapp.md) | warranty_legal_parameters, warranties, warranty_claims, whatsapp_* |
| [06-seguranca-plataforma.md](database/06-seguranca-plataforma.md) | security_events, sessions, jobs, failed_jobs, cache, cache_locks |
| [07-papeis-rls-funcoes.md](database/07-papeis-rls-funcoes.md) | papéis do banco, GRANTs, funções SECURITY DEFINER, gatilhos, testes de catálogo |

## 1. Convenções (valem para todas as tabelas)

- **Identificadores:** `id bigint GENERATED ALWAYS AS IDENTITY` como PK. IDs nunca autorizam (§19): toda autorização usa Policy + escopo de loja + RLS. Tabelas expostas em URL (customers, service_orders, service_order_attachments) têm também `public_id uuid` único, usado nas rotas, para evitar enumeração (PROVÁVEL; defesa em profundidade, não é controle de acesso).
- **Loja:** toda tabela de dado de loja tem `store_id bigint NOT NULL` (D-01; nome `store_id`, nunca `company_id`). Toda tabela-pai tem `UNIQUE (store_id, id)` e toda FK de filha é composta `(store_id, pai_id) → pai (store_id, id)`. Assim o banco recusa vínculo entre lojas mesmo se a RLS for contornada (DB-M01). Verificações de integridade referencial ignoram RLS no PostgreSQL (PROVÁVEL).
- **Exclusão:** `ON DELETE RESTRICT` em tudo. Não há exclusão física de OS, cliente com OS, orçamento, pagamento ou evento (§12). Exceções: anexos (retenção), linhas de fila e cache.
- **Tempo:** `timestamptz`, gravado em UTC (`timezone = 'UTC'` na conexão); exibição e agrupamento de relatórios em `America/Fortaleza` via `AT TIME ZONE`. O fuso é fixo na v1 (G-01e), logo não há coluna de fuso por loja. Datas de calendário (`date`) só em parâmetros legais. DB-004.
- **Dinheiro:** `NUMERIC(14,2)`, nunca `float`/`real`/`double precision`/`money` (D-20, DB-006, FIN-007). No PHP: classe Money em centavos inteiros. Sempre `CHECK` de faixa. Somas no SQL com `SUM(numeric)`.
- **Listas fechadas:** `text` com `CHECK (col IN (...))`, sem tipos `ENUM` do PostgreSQL (alterar CHECK é mais simples que `ALTER TYPE`; PROVÁVEL). Os valores em inglês técnico; rótulos em pt-BR ficam na aplicação. Os 8 status da OS mantêm os nomes do §12 em snake_case (`recebido`, `em_diagnostico`, `aguardando_aprovacao`, `aguardando_peca`, `em_conserto`, `pronto_para_retirada`, `entregue`, `cancelado`).
- **Auditoria de linha:** `created_at timestamptz NOT NULL DEFAULT now()` em todas; `updated_at` só em tabelas mutáveis. Autoria em `*_user_id` com FK composta para users.
- **Senha do aparelho:** nenhuma coluna, nem cifrada (D-06, OS-001). Um teste de catálogo falha se surgir coluna com nome `password`/`pin`/`pattern`/`lock_code` fora de `users`.
- **Nomes:** tabelas no plural em inglês, snake_case. Texto livre com `CHECK (char_length(col) <= N)`.
- **Migrations:** feitas por `tecnocel_owner`, só de esquema (sem backfill de dado de loja, pois `FORCE RLS` exige contexto). Reversíveis quando não destroem dado legítimo (DB-011).

## 2. Padrões de segurança por tabela (referenciados nos arquivos)

| Padrão | Regra |
|---|---|
| **P1** (mutável de loja) | `ENABLE` + `FORCE ROW LEVEL SECURITY`. Política única `FOR ALL`: `USING` e `WITH CHECK` iguais a `store_id = (SELECT NULLIF(current_setting('app.store_id', true), '')::bigint)`. Sem contexto, o resultado é 0 linhas e `INSERT` falha. |
| **P2** (somente inserção) | P1 + `REVOKE UPDATE, DELETE, TRUNCATE` do papel da aplicação + gatilho `tg_block_mutation` (lança erro em UPDATE/DELETE). Correção só por nova linha. |
| **P3** (plataforma, sem RLS) | Sem dado pessoal de cliente. Privilégios mínimos ao papel da aplicação. Está numa lista explícita do teste de catálogo. |
| **P4** (`store_id` anulável) | Política: `USING (store_id = ctx)` e `WITH CHECK (store_id IS NULL OR store_id = ctx)`. Linhas órfãs (`store_id` nulo) só o papel de backup/owner lê. |

Detalhes de papéis, funções e gatilhos: [07-papeis-rls-funcoes.md](database/07-papeis-rls-funcoes.md).

## 3. Inventário e justificativa (§19: "avaliar cada tabela")

| Tabela | Padrão | Por que existe (e por que não é duplicada) | Req. |
|---|---|---|---|
| stores | P3 | Entidade loja (D-01). Só nome, status e datas: o administrador da plataforma toca somente nela (D-07). | REQ-M01, DB-M01 |
| store_settings | P1 | Substitui `company_settings` (DB-M04). 1:1 com a loja; dados de contato, garantia contratual, contador de OS e chave do pós-venda. Fica separada de `stores` para o operador da plataforma não ler dados da loja. | DB-M04, D-09 |
| users | P1 | Contas da loja (um usuário, uma loja, D-07). Inclui campos de MFA do Fortify. | REQ-M03, SEC-003 |
| user_roles | P1 | Acúmulo de funções (§9) sem tabelas roles/permissions (D-19). | D-19 |
| customers | P1 | Cadastro (§10). Sem CPF nem endereço. | OS-003 |
| communication_consents | P2 | Livro de consentimento/revogação; o estado atual é a última linha. | REQ-034, SEC-030 |
| customer_follow_ups | P1 | Tarefa de pós-venda +7 dias (§17.1). Mutável (status). | OS-022 |
| service_orders | P1 | Núcleo (§11). Um aparelho por OS; sem tabela devices (dados do aparelho moram na OS, pois não há ciclo de vida próprio nem reuso pedido). | OS-002..006, OS-M01 |
| service_order_events | P2 | Histórico de status e fatos (§12). | OS-010, DB-008 |
| service_order_attachments | P1 | Fotos opcionais (§11). Só metadados; arquivo em disco privado. | OS-007 |
| service_order_tracking_links | P1 (só cancelamento) | Link de acompanhamento do cliente; um ativo por OS, sem guardar o endereço. | D-99 |
| service_order_signatures | P1 + gatilho | Assinatura do comprovante de entrada, criptografada; uma por OS. | D-101 |
| service_order_quote_versions | P1 + gatilho | Orçamento versionado (§13), congelado após envio. | OS-012..015, DB-009 |
| service_order_quote_items | P1 + gatilho | **Escolha:** esta tabela substitui `service_order_items` do §19. Itens só existem dentro de uma versão; uma tabela "service_order_items" separada duplicaria o conteúdo da versão aprovada. | OS-012 |
| service_order_costs | P1 (só anulação) | Custos diretos e peças usadas (§11, §14); peça do estoque opcional, com baixa no livro. | FIN-003, D-100 |
| payments | P2 | Livro de pagamentos e estornos (D-04). | FIN-008, FIN-009 |
| financial_adjustments | P2 | Ajustes assinados do valor cobrado. | FIN-001, FIN-009 |
| warranty_legal_parameters | P3 | Prazo legal e marco inicial definidos após parecer jurídico, fora do alcance da loja (§15). | OS-017, OS-019 |
| warranties | P2 | Fotografia dos termos da loja na entrega de OS consertada. | OS-016, OS-018 |
| warranty_claims | P2 | **Fora da lista do §19.** Decisão de cobertura do retorno (D-03) e datas do art. 26. Em tabela própria para não alargar service_orders com 8 colunas quase sempre nulas. | OS-021 |
| whatsapp_accounts | P1 | **Fora da lista do §19.** Conta/número/token cifrado por loja (D-01, G-01c). `whatsapp_messages` sozinha não guarda token. | SEC-M02 |
| whatsapp_templates | P1 | **Fora da lista do §19.** Templates pertencem à conta da loja; envio exige APPROVED. | REQ-035 |
| whatsapp_messages | P1 | Histórico, status, idempotência. | REQ-033 |
| whatsapp_webhook_events | P4 | **Fora da lista do §19.** Deduplicação e reprocessamento de webhooks. | SEC-M06 |
| security_events | P4 + P2 | **Fora da lista do §19.** Log de segurança protegido (§28), separado do histórico de negócio. | SEC-026, SEC-027 |
| sessions | P3 | Sessão em banco (lida antes de existir contexto de loja). | SEC-003, SEC-022 |
| jobs, failed_jobs | P3 | Fila em PostgreSQL (§18, DB-010). | DB-010 |
| cache, cache_locks | P3 | Limitador de login e locks (WithoutOverlapping). | SEC-M05 |

## 4. Tabelas do §19 que NÃO serão criadas, e o motivo

| Item | Decisão |
|---|---|
| `roles`, `permissions` | Não criadas (D-19). Perfis fixos (G-18a) viram `enum Role`/`enum Permission` no código e a tabela `user_roles`. Desvio do §19 a registrar em DECISIONS.md. DB-M05 fica atendido pelo catálogo global no código e atribuição por loja em user_roles. Reavaliar se o dono pedir perfis editáveis. |
| `company_settings` | Substituída por `store_settings` (nome coerente com D-01). |
| `service_order_items` | Substituída por `service_order_quote_items` (ver inventário). |
| `devices` | Não criada: um aparelho por OS, sem histórico de aparelho pedido. |
| `password_reset_tokens` | Não criada: sem e-mail transacional no escopo; a redefinição é feita por administrador da loja (senha temporária). Fortify com a função de reset desligada. |
| `job_batches` | Não criada: não usaremos `Bus::batch`. |
| `platform_admins` | Não criada: administração da plataforma por comandos artisan (D-13), executados com credencial de servidor, auditados em `security_events`. |
| `payment_methods`, `products`, `notifications` | Não criadas: métodos são lista fechada no CHECK (D-21); sem notificação interna no escopo. O estoque entrou pela D-50 como `stock_items` (cadastro do item: peça, acessório ou aparelho com IMEI; código de barras único na loja) e `stock_movements` (livro somente inserção; o saldo é a soma), com RLS forçada; `store_sales` ganhou os campos do aparelho e `stock_item_id`. |
| `customer_debts` e livros do fiado (D-72) | Criadas: `customer_debts` (fiado de uma venda ou de um fechamento do carrinho, cliente obrigatório, valor, data combinada, aberto e fechado), `customer_debt_receipts` (recebimentos, com os detalhes de cartão e troco), `customer_debt_writeoffs` (abatimentos com motivo), `service_order_credit_terms` (data combinada do fiado da OS, sem copiar valor) e `debt_reminder_dismissals` (o "x" do aviso por usuário e ciclo). `store_sales` e `store_checkouts` ganharam `credit_amount`, e `method` ficou opcional só quando tudo é fiado (CHECK). RLS forçada, FK composta, somente inserção (a dívida só muda `closed_at` e `closed_reason`). Migration `2026_12_10_100000`. `customer_debt_receipt_reversals` (D-78): estorno de um recebimento, um por recebimento, com motivo; RLS forçada, FK composta, somente inserção. Migration `2026_12_12_100000`. |
| `store_sales.discount_amount` e `store_checkouts.discount_amount` (D-120) | Criadas: `numeric(14,2)`, zero por padrão. `store_sales_amount_check` passou a `amount = unit_price * quantity - discount_amount`; `store_sales_discount_check` exige desconto a partir de zero e valor maior que zero. Imutáveis depois da venda. |
| `card_machines` (D-67) | Criada: maquininhas da loja (apelido único na loja, empresa, modelo, `debit_rate_bp`, `credit_rates` jsonb com 12 posições em pontos-base, `active`, `rates_reviewed_at`), com RLS forçada. `store_settings` ganhou `pix_key`, `pix_merchant_name` e `pix_merchant_city` (os três ou nenhum). `store_sales`, `store_checkouts` e `payments` ganharam `card_machine_id`, `card_installments`, `card_fee_payer`, `card_surcharge`, `card_fee` e `cash_tendered`, com CHECKs (detalhe de cartão só em cartão, débito só 1x, valor entregue só em dinheiro); na venda, as colunas novas entram na trava de somente inserção. Migrations `2026_12_08_100000` e `2026_12_08_110000`. |
| Impressão de cupom (D-114) | Criadas com RLS forçada: `print_devices` (impressoras da loja e o que cada uma imprime sozinha) e `print_jobs` (fila de cupons da ordem, da venda e de teste; a primeira via da ordem é única, cada cupom é entregue uma vez e vence se ficar esquecido). |
| `password_history`, `personal_access_tokens` | Não criadas: sem API pública nem política de histórico pedida. |

## 5. Diagrama ER (Mermaid)

~~~mermaid
erDiagram
  stores ||--|| store_settings : "1:1"
  stores ||--o{ users : "pertence"
  users ||--o{ user_roles : "acumula"
  stores ||--o{ customers : ""
  customers ||--o{ communication_consents : "livro"
  customers ||--o{ service_orders : "abre"
  customers ||--o{ customer_follow_ups : ""
  service_orders ||--o{ service_orders : "origem (retorno em garantia)"
  service_orders ||--o{ service_order_events : "historico"
  service_orders ||--o{ service_order_attachments : "fotos"
  service_orders ||--o{ service_order_quote_versions : "versoes"
  service_order_quote_versions ||--o{ service_order_quote_items : "itens"
  service_orders ||--o{ service_order_costs : "custos"
  service_orders ||--o{ payments : "pagamentos"
  payments ||--o{ payments : "estorno"
  service_orders ||--o{ financial_adjustments : "ajustes"
  service_orders ||--o| warranties : "garantia"
  service_orders ||--o| warranty_claims : "cobertura do retorno"
  service_orders ||--o{ customer_follow_ups : "pos-venda"
  stores ||--o| whatsapp_accounts : "numero"
  whatsapp_accounts ||--o{ whatsapp_templates : ""
  whatsapp_templates ||--o{ whatsapp_messages : ""
  customer_follow_ups ||--o| whatsapp_messages : "gera"
  stores ||--o{ security_events : "eventos"
  stores ||--o{ whatsapp_webhook_events : "eventos"
~~~

Tabelas de plataforma sem relação de loja: warranty_legal_parameters, sessions, jobs, failed_jobs, cache, cache_locks.

## 6. Pontos abertos que afetam o esquema

- **G-13 (jurídico):** valores de `warranty_legal_parameters` só entram por migration/comando após parecer. Enquanto vazia, o sistema mostra "pendente de definição" e não calcula prazo.
- **G-16 (retenção):** sem prazos legais inventados; colunas `deleted_at`/jobs de retenção ficam para a política do dono. Afeta attachments, whatsapp_messages, whatsapp_webhook_events, failed_jobs.
- **Unicidade de telefone por loja** (customers): decisão de produto PROVÁVEL; ver [02](database/02-clientes-comunicacao.md).
- **Versão do PostgreSQL:** `security_invoker` em view exige PostgreSQL 15 ou superior (PROVÁVEL); a versão a fixar está DESCONHECIDA em [VERSIONS.md](research/VERSIONS.md).
- **Conferência obrigatória na Fase 1:** todo item marcado PROVÁVEL (RLS com FK, `FORCE` para dono, `SECURITY DEFINER`, colunas geradas) vira teste PASS/FAIL real em banco com o papel `tecnocel_app`.

## 7. Modo Suporte (fase 4 do Master único, D-85, T-21)

- **`support_sessions`:** uma linha por entrada do suporte pelo link do Master. Guarda `master_session_id` (único por loja), o usuário Suporte, o e-mail de quem do Master entrou, o prazo, a entrada e a saída. RLS por loja.
- **`support_grants`:** áreas liberadas pelo administrador naquela sessão (`finance`, `customers`, `settings`), com quem liberou e quem desfez. No máximo uma liberação aberta por área. RLS por loja.
- **`users.kind`:** `staff` ou `support`, com um único usuário Suporte por loja. O login (`find_login_by_email`) só acha `staff`.
- **`audit_entries.support_session_id` e `stock_movements.support_session_id`:** opcionais, com FK composta pela loja. Marcam o que o suporte fez.
- **Migrations:** `2026_12_19_100000`, `2026_12_19_100100` e `2026_12_19_100200`, todas aditivas.

## 8. Link de ativação (D-109)

- **`login_activations`:** um código por administrador de loja nova. Guarda só o hash SHA-256, o prazo (72 h) e o uso. FK composta pela loja e RLS por loja. Só o `tecnocel_platform` lê e grava; o `tecnocel_app` não tem acesso.
- **Migration:** `2026_12_25_100000`, aditiva.
