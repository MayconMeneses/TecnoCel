# Banco — orçamentos e financeiro

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Dinheiro sempre `NUMERIC(14,2)` (D-20). Regras de cálculo em [FINANCIAL_RULES.md](../FINANCIAL_RULES.md). Faturamento = valor **recebido** (D-04); "a receber" nasce na entrega (D-17); pagamento só após orçamento aprovado (D-22).

## service_order_quote_versions (P1 + gatilho de congelamento)

**Finalidade:** versão do orçamento da OS (§13). Uma versão enviada nunca muda de conteúdo (OS-013, DB-009).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta → service_orders |
| number | integer | não | 1, 2, 3... por OS; CHECK ≥ 1 |
| status | text | não | `'draft'`; CHECK IN ('draft','sent','approved','refused','superseded') |
| subtotal_amount | numeric(14,2) | não | 0; CHECK ≥ 0; calculado no servidor |
| discount_amount | numeric(14,2) | não | 0; CHECK ≥ 0 e ≤ subtotal |
| total_amount | numeric(14,2) | não | CHECK = subtotal − desconto |
| notes | varchar(1000) | sim | |
| created_by_user_id | bigint | não | FK composta |
| created_at | timestamptz | não | now() |
| sent_at / sent_by_user_id | timestamptz / bigint | sim | obrigatórios quando status ≠ 'draft' (CHECK) |
| decision | text | sim | CHECK IN ('approved','refused'); permanece mesmo se a versão virar 'superseded' (identifica qual foi aprovada) |
| decided_at / decided_by_user_id | timestamptz / bigint | sim | funcionário que registrou (D-05, D-14) |
| decision_channel | text | sim | CHECK IN ('in_person','phone','whatsapp'); só na aprovação |
| approved_by_name | varchar(120) | sim | quem aprovou (cliente ou terceiro autorizado); só na aprovação |

**CHECKs:** `ck_approval`: decision='approved' ⇒ decided_at, decided_by_user_id, decision_channel e approved_by_name não nulos. `ck_refusal`: decision='refused' ⇒ decided_at e decided_by_user_id não nulos **e** decision_channel e approved_by_name nulos (D-14: só ator e hora). `ck_status_decision`: status 'approved' ⇒ decision='approved'; status 'refused' ⇒ decision='refused'.

**Índices:** UNIQUE (store_id, service_order_id, number); UNIQUE parcial (store_id, service_order_id) WHERE status IN ('draft','sent') — uma versão aberta por OS; UNIQUE parcial (store_id, service_order_id) WHERE status='approved' — uma aprovada vigente; (store_id, decided_at) para relatórios de aprovação/recusa.

**Gatilho `tg_quote_frozen` (BEFORE UPDATE/DELETE):**

- Em `draft`: edição livre; DELETE permitido (descartar rascunho).
- Em `draft → sent`: confere `subtotal_amount = SUM(items.line_total)`, ao menos 1 item, e grava `sent_at`.
- Fora de `draft`: bloqueia mudança de number, service_order_id, subtotal, desconto, total, notes, created_*; DELETE negado.
- Transições de status permitidas: sent→approved, sent→refused, sent→superseded, approved→superseded (só pela ação "novo defeito"). Colunas de decisão só podem ser preenchidas uma vez (de nulo para valor).

**Regras na aplicação:** quem aprova (técnico não, D-05); revisar cria nova versão (a atual vira `superseded`); pagamentos exigem versão aprovada (D-22). Sem validade/expiração (o prompt não pede).
**RLS:** P1. **Requisitos:** OS-012..015, DB-009, FIN-010, FIN-002.

## service_order_quote_items (P1 + gatilho)

**Finalidade:** serviços e peças de uma versão. **Escolha:** esta tabela é o "service_order_items" do §19; os itens do orçamento aprovado **são** os itens da OS, e uma tabela paralela duplicaria dado (DB-001). Peças realmente usadas e custo ficam em `service_order_costs`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | |
| quote_version_id | bigint | não | FK composta (store_id, quote_version_id) → quote_versions |
| position | smallint | não | CHECK > 0 e ≤ 50 |
| kind | text | não | CHECK IN ('service','part') |
| description | varchar(200) | não | CHECK char_length(trim) ≥ 2 |
| quantity | integer | não | CHECK BETWEEN 1 AND 1000 (inteira na v1) |
| unit_price | numeric(14,2) | não | CHECK BETWEEN 0 AND 100000.00 (limites herdados do Reparo360; PROVÁVEL, confirmar com o dono) |
| line_total | numeric(14,2) | não | `GENERATED ALWAYS AS (quantity * unit_price) STORED` (aritmética exata; PROVÁVEL em PG ≥ 12) |
| warranty_extra_days | integer | não | 0; CHECK BETWEEN 0 AND 3650; cobertura adicional por item (OS-016), só estende |

- **Chaves:** UNIQUE (store_id, id) (alvo da FK de warranty_claims); UNIQUE (quote_version_id, position); índice (store_id, quote_version_id).
- **Gatilho `tg_quote_frozen`:** INSERT/UPDATE/DELETE só quando a versão está em `draft`.
- **RLS:** P1.

## service_order_costs (P1, anulação em vez de exclusão)

**Finalidade:** custos diretos da OS: peças, serviço terceirizado, outros (§11, §14.2, FIN-003). "Peças utilizadas" (OS-005) são linhas `kind='part'`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta |
| kind | text | não | CHECK IN ('part','third_party_service','other') |
| description | varchar(200) | não | CHECK char_length(trim) ≥ 2 |
| quantity | integer | não | 1; CHECK BETWEEN 1 AND 1000 |
| amount | numeric(14,2) | não | **custo total da linha**; CHECK BETWEEN 0 AND 100000.00 (mesmo teto do preço do orçamento) |
| incurred_at | timestamptz | não | now(); data do gasto (regime de caixa, advisor) |
| recorded_by_user_id | bigint | não | FK composta |
| created_at | timestamptz | não | now() |
| voided_at / voided_by_user_id / voided_reason | timestamptz / bigint / varchar(200) | sim | os três juntos (CHECK); correção por anulação e nova linha |

- **Privilégios:** SELECT, INSERT e `UPDATE (voided_at, voided_by_user_id, voided_reason)`; sem DELETE. Sem TRUNCATE. Gatilho `tg_service_order_cost_immutable` (lote 3.1, no lugar do `tg_cost_void_once` previsto): recusa DELETE, mudança fora das colunas de anulação e mudança em linha já anulada, até para o dono; outro gatilho recusa TRUNCATE.
- **Índices:** (store_id, service_order_id); (store_id, incurred_at) WHERE voided_at IS NULL.
- **Item do estoque (D-117 e D-118):** `stock_items.name` pode ser corrigido pela aplicação. `removed_at` (nulo nos itens em uso; exige `archived_at`) marca o item apagado, que some das telas sem perder vendas nem movimentos.
- **Peça do estoque (D-100):** `stock_item_id` opcional (FK composta para `stock_items`, só com `kind='part'`, imutável). Ao lançar, `stock_movements` recebe `order_use`; ao anular, `order_return`, os dois com `service_order_cost_id` e no máximo um de cada por custo.
- **Custo de garantia (D-03/D-17):** não há coluna própria; é a soma dos custos das OS `warranty_return` com cobertura `covered` (ver view).
- **Visibilidade:** técnico lê/grava custos de peça mas não vê valores cobrados (G-17, permissão de aplicação).
- **RLS:** P1. **Requisitos:** FIN-003, OS-005.

## payments (P2, livro de pagamentos e estornos)

**Finalidade:** cada recebimento e cada estorno (FIN-008, FIN-009). Pagamento parcial é natural: várias linhas por OS. Nunca editado.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta |
| type | text | não | CHECK IN ('payment','refund') |
| amount | numeric(14,2) | não | **sempre positivo**; CHECK > 0 |
| method | text | não | CHECK IN ('cash','pix','debit_card','credit_card') (D-21; sem parcelamento na v1) |
| occurred_at | timestamptz | não | now() (hora do servidor; data retroativa só com permissão, motivo e auditoria, e fica fora da v1) |
| recorded_by_user_id | bigint | não | FK composta |
| refund_of_payment_id | bigint | sim | FK composta (store_id, refund_of_payment_id) → payments(store_id, id) |
| reason | varchar(300) | sim | obrigatório no estorno |
| idempotency_key | varchar(64) | não | UNIQUE (store_id, idempotency_key) — duplo clique não cobra duas vezes |
| created_at | timestamptz | não | now() |

- **CHECKs:** `(type='payment') = (refund_of_payment_id IS NULL)`; `type <> 'refund' OR (reason IS NOT NULL AND char_length(trim(reason)) >= 5)`.
- **Gatilho `tg_money_guard` (BEFORE INSERT, também em financial_adjustments):** trava a linha da OS (`FOR UPDATE`) e valida: (a) pagamento só se existir versão `approved` (D-22); (b) a soma líquida não ultrapassa o teto = `COALESCE(charged_base_amount, total aprovado) + Σ ajustes`; (c) estorno: refund_of aponta um `payment` da mesma OS e Σ estornos do original + valor ≤ valor original; (d) OS `warranty_return` com cobertura `covered` ou OS `not_repaired`: nenhum pagamento nem ajuste. É backstop do que a Action já valida (PROVÁVEL; testado em concorrência com duas transações).
- **Índices:** (store_id, service_order_id, occurred_at); (store_id, occurred_at) para o faturamento por período; (store_id, refund_of_payment_id) WHERE NOT NULL.
- **Imutabilidade:** P2. Erro de digitação = estorno + novo pagamento. Implementado no lote 3.2: o gatilho trava só a OS (o app não tem UPDATE em payments, então não usa FOR UPDATE na linha do pagamento); CHECKs extras: `amount <= 1000000.00` e formato da chave de idempotência. A regra (d) de garantia coberta entra no lote 3.5.
- **RLS:** P1. **Requisitos:** FIN-008, FIN-009, FIN-012, DB-007.

## financial_adjustments (P2)

**Finalidade:** ajuste assinado do valor cobrado (desconto pós-aprovação, acréscimo), exigido pelas fórmulas do §14.2. Sem ele, "a receber" não fecha.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta |
| amount | numeric(14,2) | não | assinado; CHECK <> 0 (positivo acrescenta, negativo abate) |
| reason | varchar(300) | não | CHECK char_length(trim) ≥ 5 |
| created_by_user_id | bigint | não | FK composta; permissão de administrador |
| created_at | timestamptz | não | now() |

- **Gatilho:** `tg_money_guard`: o valor cobrado resultante nunca fica negativo nem abaixo do recebido líquido.
- **Índice:** (store_id, service_order_id). **Imutabilidade:** P2; corrige-se com novo ajuste. **RLS:** P1.

## View service_order_financials (security_invoker)

**Finalidade:** uma fonte única de cobrado, recebido, a receber e custo por OS, para PHP e SQL não divergirem. Nada de coluna "saldo" mantida à mão. Agregados por período leem `payments` e `service_order_costs` diretamente.

~~~sql
CREATE VIEW service_order_financials WITH (security_invoker = on) AS
SELECT so.store_id, so.id AS service_order_id, so.kind, so.status, so.outcome,
  COALESCE(q.total_amount, 0) AS approved_amount,
  CASE WHEN so.status = 'entregue'
       THEN so.charged_base_amount + COALESCE(a.adj, 0) END AS charged_amount,
  COALESCE(p.net, 0) AS received_net,
  CASE WHEN so.status = 'entregue' AND so.outcome = 'repaired'
       THEN so.charged_base_amount + COALESCE(a.adj, 0) - COALESCE(p.net, 0) END AS receivable_amount,
  CASE WHEN wc.coverage = 'covered' THEN 0 ELSE COALESCE(c.cost, 0) END AS direct_cost,
  CASE WHEN wc.coverage = 'covered' THEN COALESCE(c.cost, 0) ELSE 0 END AS warranty_cost
FROM service_orders so
LEFT JOIN service_order_quote_versions q
  ON q.store_id = so.store_id AND q.service_order_id = so.id AND q.status = 'approved'
LEFT JOIN warranty_claims wc ON wc.store_id = so.store_id AND wc.service_order_id = so.id
LEFT JOIN LATERAL (SELECT SUM(amount) AS adj FROM financial_adjustments x
  WHERE x.store_id = so.store_id AND x.service_order_id = so.id) a ON true
LEFT JOIN LATERAL (SELECT SUM(CASE type WHEN 'payment' THEN amount ELSE -amount END) AS net
  FROM payments x WHERE x.store_id = so.store_id AND x.service_order_id = so.id) p ON true
LEFT JOIN LATERAL (SELECT SUM(amount) AS cost FROM service_order_costs x
  WHERE x.store_id = so.store_id AND x.service_order_id = so.id AND x.voided_at IS NULL) c ON true;
~~~

- **Implementado no lote 3.3** com três diferenças: aprovada por LATERAL (a de maior número, para não duplicar a OS), a receber e crédito com GREATEST(0, ...), e colunas extras `adjustments_amount`, `ceiling_amount`, `credit_amount` e `accepts_money`; `warranty_cost` fica 0 até o lote 3.5. O gatilho `tg_money_guard` lê esta view.
- **`security_invoker = on`** faz a view respeitar a RLS do usuário que consulta; sem ele ela rodaria com os privilégios do dono (PROVÁVEL; exige PostgreSQL 15 ou superior, versão a fixar, DESCONHECIDA). Teste de catálogo: toda view tem `security_invoker`.
- **Cobrado em OS `pronto_para_retirada`:** nulo até a entrega (D-17); recusa e garantia coberta têm base 0, logo a receber 0 e fora do faturamento (FIN-010).
- **Faturamento do período** (não está na view): Σ payments − Σ refunds por `occurred_at` no período, agrupado por `AT TIME ZONE 'America/Fortaleza'` (D-04). **Resultado bruto** = faturamento − Σ direct_cost, com **warranty_cost em linha própria** (D-17).
- **Grant:** SELECT ao papel da aplicação.
