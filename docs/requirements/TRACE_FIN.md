# Rastreabilidade FIN — Financeiro

Categoria FIN. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| FIN-001 | 14 | Separar valor orçado, aprovado, cobrado, descontos, custos diretos, pagamentos, estornos, ajustes, pendentes e resultado bruto | F3 | EM ANDAMENTO | View service_order_financials separa aprovado, ajustes, recebido, cobrado, a receber e custos; resultado bruto por período; telas de relatório na Fase 5 | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-002 | 14.2 | Faturamento = valores cobrados conforme regra documentada (docs/FINANCIAL_RULES.md) | F3 | EM ANDAMENTO | Faturamento = recebido líquido por data (D-04), PeriodResultCalculator | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-003 | 14.2 | Custos diretos = peças, serviços terceirizados e outros custos associados | F3 | EM ANDAMENTO | service_order_costs (somente inserção, anulação), RecordServiceOrderCost e VoidServiceOrderCost, tela de custos; custo de garantia e relatórios nas próximas fases | tests/Feature/Finance/CostLedgerTest, tests/Security/Rls/ServiceOrderCostsTest | EV-3.1 |
| FIN-004 | 14.2 | Resultado bruto = receita operacional menos custos diretos | F3 | PENDENTE |  |  |  |
| FIN-005 | 14.2 | A receber = faturado menos recebido e ajustes válidos | F3 | EM ANDAMENTO | receivable_amount = max(0, cobrado − recebido) na view | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-006 | 14.2 | Relatórios distinguem regime de realização e de recebimento | F5 | PENDENTE |  |  |  |
| FIN-007 | 14.2 | Nunca usar ponto flutuante em dinheiro (aritmética no PHP incluída) | F1 | EM ANDAMENTO | app/Support/Money/Money.php (centavos inteiros) | tests/Unit/Money; Architecture/NoFloatInMoneyTest | EV-1.2a |
| FIN-008 | 14.2 | Pagamentos parciais com método, data, valor e responsável | F3 | EM ANDAMENTO | payments, RecordPayment e bloco Pagamentos; data retroativa fora da v1 | tests/Feature/Finance/PaymentLedgerTest, tests/Security/Rls/PaymentLedgerDbTest | EV-3.2 |
| FIN-009 | 14.2 | Transação confirmada não é editada silenciosamente; correção por estorno/ajuste rastreável | F3 | EM ANDAMENTO | Somente inserção (REVOKE e gatilho); correção por estorno e ajuste | tests/Feature/Finance/PaymentLedgerTest, tests/Security/Rls/PaymentLedgerDbTest | EV-3.2 |
| FIN-010 | 13 | Propostas recusadas não contam como faturamento realizado | F3 | EM ANDAMENTO | Recusa sem cobrado nem faturamento (EX-03) | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-011 | 14.1 | Sem contabilidade completa no MVP; só controles necessários a resultados corretos e rastreáveis | F3 | PENDENTE |  |  |  |
| FIN-012 | 20.2 | Cálculos financeiros no servidor, com revisão especial e proteção contra concorrência e duplicidade | F3 | PENDENTE |  |  |  |
| FIN-M01 | 14 | Todos os agregados e consultas financeiras filtrados por loja. DERIVADO: multiempresa. | F3 | PENDENTE |  |  |  |
| FIN-M02 | 19 | Fuso e moeda por loja ou fixos (America/Fortaleza, BRL): definir. DERIVADO: multiempresa. Ver GAPS. | F3 | PENDENTE |  |  |  |
| FIN-D01 | 14.2 | Faturamento do período = Σ pagamentos − Σ estornos pela data do lançamento. DERIVADO: decisão D-04. | F3 | EM ANDAMENTO | PeriodResultCalculator: pagamentos menos estornos pela data de cada um | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-D02 | 14.2 | "A receber" exibido separado do faturamento, nunca somado. DERIVADO: decisão D-04. | F3 | EM ANDAMENTO | A receber só na view por OS, nunca somado ao faturamento do período | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-D03 | 14.2 | Pagamentos e estornos são lançamentos imutáveis (sem UPDATE e DELETE), corrigidos por estorno. DERIVADO: decisão D-04. | F3 | EM ANDAMENTO | payments sem UPDATE e DELETE, nem para o dono | tests/Feature/Finance/PaymentLedgerTest, tests/Security/Rls/PaymentLedgerDbTest | EV-3.2 |
| FIN-D04 | 16 | Agrupamento por dia e mês no fuso da loja, instantes em UTC no banco. DERIVADO: decisão D-04. | F3 | PENDENTE |  |  |  |
| FIN-D05 | 15 | OS de garantia coberta: cobrado zero e pagamento e acréscimo bloqueados. DERIVADO: decisão D-03. | F3 | PENDENTE |  |  |  |
| FIN-D06 | 14 | Custos de OS de garantia ficam em categoria própria (custo de garantia). DERIVADO: decisão D-03. | F3 | PENDENTE |  |  |  |
| FIN-D07 | 13 | Recusa fora de faturamento e de a receber; recusas aparecem só como informação. DERIVADO: decisão D-02. | F3 | PENDENTE |  |  |  |
| FIN-D08 | 14.2 | Estorno abate o faturamento na data do estorno; período passado não é reescrito. DERIVADO: decisão D-04. | F3 | PENDENTE |  |  |  |
| FIN-D09 | 12 | Devolver sem conserto: cobrado zero, custos lançados permanecem e a transição é bloqueada com pagamento confirmado até o estorno. DERIVADO: decisão D-15. | F3 | PENDENTE |  |  |  |
| FIN-D10 | 14 | O valor cobrado se fixa no registro da entrega; antes dela existe só valor aprovado. DERIVADO: decisão D-17. | F3 | EM ANDAMENTO | charged_amount só depois da entrega (lotes 2.8 e 3.3) | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-D11 | 14.2 | "A receber" nasce na entrega (cobrado − recebido). DERIVADO: decisão D-17. | F3 | EM ANDAMENTO | receivable_amount nasce na entrega | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-D12 | 14 | Resultado bruto = faturamento − custos diretos − custos de garantia, com garantia em linha própria. DERIVADO: decisão D-17. | F3 | EM ANDAMENTO | Resultado bruto = faturamento − custos diretos − custos de garantia; garantia em linha própria (0 até o 3.5) | tests/Feature/Finance/PeriodFormulasTest, tests/Security/Rls/ServiceOrderFinancialsViewTest | EV-3.3 |
| FIN-D13 | 14.2 | Banco NUMERIC(14,2), classe Money em centavos e teste que barra float em código de dinheiro. DERIVADO: decisão D-20. | F1 | EM ANDAMENTO | app/Support/Money/{Money,MoneyCast,MoneyParser}.php | tests/Unit/Money; NoFloatInMoneyTest (detector léxico) | EV-1.2a |
| FIN-D14 | 14.2 | Métodos de pagamento: dinheiro, Pix, cartão de débito e cartão de crédito. DERIVADO: decisão D-21. | F3 | EM ANDAMENTO | PaymentMethod e CHECK payments_method_check | tests/Feature/Finance/PaymentLedgerTest, tests/Security/Rls/PaymentLedgerDbTest | EV-3.2 |
| FIN-D15 | 13 | Sem taxa de diagnóstico na v1. DERIVADO: decisão D-21. | F3 | PENDENTE |  |  |  |
| FIN-D16 | 14.2 | Pagamento só depois de existir versão aprovada; o sinal posterior à aprovação é pagamento parcial. DERIVADO: decisão D-22. | F3 | EM ANDAMENTO | Action e gatilho tg_money_guard recusam dinheiro sem versão aprovada | tests/Feature/Finance/PaymentLedgerTest, tests/Security/Rls/PaymentLedgerDbTest | EV-3.2 |
