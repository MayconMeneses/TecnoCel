# Rastreabilidade DB — Banco de dados

Categoria DB. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| DB-001 | 19 | Avaliar cada tabela antes de criar; sem tabelas desnecessárias nem informação duplicada | Transv. | EM ANDAMENTO | Tabelas de OS avaliadas (docs/database) | tests/Unit/Hygiene | EV-L2.1-01 |
| DB-002 | 19 | Tabelas candidatas: customers, users, service_orders, service_order_items, service_order_quote_versions, payments, service_order_costs, financial_adjustments, service_order_events, warranties, service_order_attachments, communication_consents, customer_follow_ups, whatsapp_messages, company_settings, roles, permissions | F1 | EM ANDAMENTO | Parcial: service_orders, service_order_events, whatsapp_messages | tests/Feature | EV-L2.1-01; EV-2.2; EV-4.3 |
| DB-003 | 19 | Relacionamentos, índices, constraints, migrations e transações | F1 | EM ANDAMENTO | Migrations com FK composta e índices por store_id | tests/Security/Rls | EV-L2.1-01 |
| DB-004 | 19 | Timestamps consistentes (UTC no armazenamento é PROVÁVEL; ver GAPS) e exibição em America/Fortaleza | F1 | EM ANDAMENTO | Timestamps nas tabelas novas | tests/Feature | EV-L2.1-01 |
| DB-005 | 19 | IDs são identificadores, nunca autorização | F1 | EM ANDAMENTO | IDs por UUID nas rotas; IDOR responde 404 | ServiceOrderIdorTest | EV-L2.1-01 |
| DB-006 | 14 | Valores monetários em DECIMAL/NUMERIC, nunca ponto flutuante | F1 | EM ANDAMENTO | MoneyCast (leitura por texto); colunas NUMERIC(14,2) só a partir do 1.3 | tests/Unit/Money; leitura NUMERIC via PDO real a partir do 1.3 | EV-1.2a |
| DB-007 | 14.1 | Estruturas para pagamentos, custos por OS, ajustes, estornos e histórico financeiro | F3 | PENDENTE |  |  |  |
| DB-008 | 12 | Histórico de status e eventos preservado e não editável; OS entregues não são apagadas | F2 | EM ANDAMENTO | service_order_events imutável com gatilho | tests/Feature/ServiceOrders | EV-2.2 |
| DB-009 | 13 | Versões de orçamento preservadas; versão aprovada não é alterada | F2 | PENDENTE |  |  |  |
| DB-010 | 18 | Fila e jobs no PostgreSQL com registro de falhas | F4 | EM ANDAMENTO | Parcial: whatsapp_webhook_events com dedup_key UNIQUE; fila database | tests/Feature/WhatsApp | EV-4.3 |
| DB-011 | 32 | Migrations reversíveis/compatíveis; rollback sem destruir transações legítimas | F6 | CONCLUÍDO | As 37 migrations têm down(); ensaio aplica, desfaz até zero, reaplica e desfaz as 3 últimas com o esquema idêntico; DEPLOYMENT.md prefere corrigir para frente quando houver dado novo | scripts/deploy/rollback-drill.sh | EV-6.5 |
| DB-M01 | — | store_id em toda tabela operacional; FK composta (store_id, id) impede relação entre lojas. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | app/Support/Tenancy; tabelas stores e security_events com RLS | Security/Rls (RLS-02, RLS-07, RLS-08) | EV-1.2b, EV-L1.3-01 |
| DB-M02 | — | Unicidade por loja (número da OS, cliente por telefone, etc.). DERIVADO: multiempresa. | F1 | PENDENTE |  |  |  |
| DB-M03 | 23 | RLS por loja com FORCE, papel da aplicação sem BYPASSRLS e contexto da loja definido por transação/requisição. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | app/Support/Tenancy (set_config local por transação); função auxiliar ENABLE+FORCE | tests/Security/Rls (RLS-01, 02, 03, 05, 06, 09 na sonda) | EV-1.2b |
| DB-M04 | 19 | company_settings vira configurações por loja; configurações globais da plataforma ficam fora das tabelas de loja. DERIVADO: multiempresa. | F1 | VERIFICADO | StoreSettings (app/Domain/Settings); migration create_store_settings_table; UpdateStoreSettings | tests/Feature/Customers/StoreSettingsTest; RLS-03 (catálogo) | EV-1.6b-01; EV-GATE-1 |
| DB-M05 | 19 | roles/permissions: catálogo global de permissões, atribuição por loja. DERIVADO: multiempresa. | F1 | PENDENTE |  |  |  |
| DB-M06 | 30 | Restauração de dados de uma única loja a partir do backup comum (procedimento e teste). DERIVADO: multiempresa. | F6 | CONCLUÍDO | scripts/backup/restore-store.sh: uma loja num banco novo e migrado, como tecnocel_owner com o contexto da loja (WITH CHECK barra outra loja), fotos stores/<id>/, sequências acertadas | scripts/backup/drill.sh (passo 7) | EV-6.4 |
