# Regras financeiras — Tecnocel

Base: seções 13, 14, 14.1, 14.2 e 16 do [PROMPT_MESTRE.md](requirements/PROMPT_MESTRE.md) e decisões D-02 a D-04 e D-14 a D-22 de [DECISIONS.md](DECISIONS.md). Data: 2026-11-13. Não é contabilidade completa (§14.1): só os controles para resultados corretos e rastreáveis. Não é orientação fiscal ou tributária; nada aqui foi validado por contador (DESCONHECIDO).

Marcas: CONFIRMADO = vem do prompt ou da decisão do dono; PROPOSTA = escolha do analista, ainda sem decisão do dono. As lacunas G-19 a G-22 foram resolvidas por D-17, D-21 e D-22 (ver [GAPS_AND_QUESTIONS.md](requirements/GAPS_AND_QUESTIONS.md)). Os exemplos numéricos da seção 9 usam os códigos EX-01 a EX-09 para não colidir com as decisões técnicas T-01 a T-12.

## 1. Princípios

1. Faturamento é o dinheiro efetivamente recebido, no dia em que entrou (D-04, CONFIRMADO).
2. "A receber" aparece separado do faturamento e nunca é somado a ele.
3. Nenhum valor monetário usa ponto flutuante, nem no banco, nem no PHP, nem no JavaScript, nem em relatórios (FIN-007, DB-006).
4. Lançamento confirmado não é editado nem apagado; corrige-se com estorno ou ajuste auditado (FIN-009).
5. Todo cálculo definitivo é feito no servidor; a tela apenas exibe (REQ-013, FIN-012).
6. Todo valor e consulta pertence a uma loja (FIN-M01); nada agrega entre lojas.

## 2. Definições

Todos os valores são por OS, em reais com duas casas, salvo indicação.

| Termo | Definição exata | Observação |
|---|---|---|
| Valor orçado | Total de uma versão do orçamento: soma de (quantidade × preço unitário) dos itens, menos o desconto da versão. Cada versão tem o seu. | Informativo. Nunca entra em faturamento nem em a receber (FIN-010). |
| Valor aprovado | Valor orçado da versão marcada como aprovada (D-05). Só existe uma versão aprovada vigente por vez. | Nova versão exige nova aprovação; a anterior permanece intacta (OS-013). |
| Valor cobrado | Valor devido pelo cliente pela OS: o valor aprovado vigente, fixado no registro da entrega (D-17), mais ou menos os ajustes de cobrança. É 0 em OS sem conserto (not_repaired), OS de garantia coberta e OS cancelada. | CONFIRMADO (D-17). Antes da entrega não existe valor cobrado. |
| Desconto | Redução do subtotal. Dentro da versão do orçamento (valor fixo ou percentual) ou posterior, como ajuste de cobrança. Nunca maior que o subtotal. | O desconto da versão já está dentro do aprovado; o posterior é ajuste. |
| Custo direto | Peças, serviços terceirizados e outros custos associados a uma OS normal (FIN-003). Lançamento com valor, categoria, OS, data e responsável. | Não inclui custo de OS de garantia. |
| Custo de garantia | Mesmos tipos de custo, lançados em OS de garantia (D-03). Fica numa categoria própria e é reportado à parte. | Custo da loja; o cliente paga 0. |
| Pagamento | Lançamento de dinheiro efetivamente recebido, com valor maior que 0, método (dinheiro, Pix, cartão de débito ou cartão de crédito; D-21), data/hora, responsável e OS. Só é aceito depois de existir versão aprovada (D-22). Só se registra o que já foi recebido; não há pagamento pendente. | Parcial permitido. Valor líquido de troco. |
| Estorno | Lançamento que devolve, total ou parcialmente, um pagamento: valor maior que 0, pagamento de origem, motivo, data/hora, responsável. | Abate o recebido na data do estorno (D-04). |
| Ajuste | Lançamento auditado que corrige a cobrança: abatimento (reduz o cobrado) ou acréscimo (aumenta o cobrado). Tem valor maior que 0, tipo, motivo obrigatório, responsável e data/hora. | Não mexe no recebido. Correção de custo usa estorno de custo (seção 5). |
| Recebido (da OS) | Soma dos pagamentos da OS menos a soma dos estornos da OS. | Pode ser negativo só no relatório de um período, nunca no total da OS. |
| A receber (da OS) | Maior valor entre 0 e (cobrado − recebido). Nasce na entrega (D-17). | Aparece separado do faturamento (D-04). |
| Crédito do cliente | Maior valor entre 0 e (recebido − cobrado). | Ocorre se o cobrado cai depois de pago; tratado por estorno. |
| Resultado bruto | Faturamento do período menos custos diretos do período menos custos de garantia do período. O custo de garantia aparece em linha própria (D-17). | Seção 3. |

## 3. Fórmulas

Notação: P = período (mês, ano ou intervalo); o evento é a data/hora do lançamento, convertida para o fuso da loja (seção 4).

1. valor_orçado(versão) = Σ(qtd × preço) dos itens − desconto da versão.
2. valor_cobrado(OS) = valor_aprovado_vigente + Σ acréscimos − Σ abatimentos; vale 0 nos casos da seção 2.
3. recebido(OS) = Σ pagamentos − Σ estornos.
4. a_receber(OS) = max(0, valor_cobrado(OS) − recebido(OS)).
5. recebido_líquido(P) = Σ pagamentos com data em P − Σ estornos com data em P. Pode ser negativo.
6. **Faturamento(P) = recebido_líquido(P).** Receita operacional = faturamento (D-04).
7. custos_diretos(P) = Σ custos de OS normais com data de lançamento em P, menos estornos de custo em P. Com a anulação de T-11, o "estorno de custo" é a anulação: o custo anulado entra em P pela data de lançamento (`incurred_at`) e sai no período da data de anulação (`voided_at`); um período fechado não muda. Por OS, o total ignora os anulados.
8. custos_garantia(P) = Σ custos de OS de garantia com data de lançamento em P, menos estornos de custo em P.
9. **Resultado bruto(P) = Faturamento(P) − custos_diretos(P) − custos_garantia(P).**
10. A_receber(em T) = Σ a_receber(OS) calculado com os eventos até T. Fotografia na data T, não soma de período.
11. Visão de realização (secundária, FIN-006): cobrado(P) = Σ valor_cobrado das OS cujo cobrado foi fixado em P. Rotulada como "Cobrado", nunca como faturamento.
12. Resultado bruto por OS (acumulado, sem período) = recebido(OS) − custos diretos da OS − custos de garantia das OS vinculadas a ela. Evita distorção quando custo e pagamento caem em meses diferentes.

Distorção conhecida e aceita (PROPOSTA): como o faturamento é por caixa e o custo pela data do lançamento, uma peça comprada num mês e paga pelo cliente no seguinte deixa o resultado bruto do primeiro mês menor e o do segundo maior. A fórmula 12 mostra o resultado real da OS.

## 4. Data de evento de cada indicador

Todos os instantes ficam em UTC no banco (DB-004) e são agrupados por dia e mês no fuso da loja. Padrão America/Fortaleza (FIN-M02 e G-01e em aberto). Um evento às 22:30 do dia 30 em Fortaleza cai em novembro, mesmo sendo dezembro em UTC.

| Indicador | Data de evento | Observação |
|---|---|---|
| Valor orçado | Criação da versão | Informativo |
| Valor aprovado | Registro da aprovação (D-05) | Informativo |
| Valor cobrado | Fixação do cobrado no registro da entrega (D-17) e data de cada ajuste de cobrança | CONFIRMADO |
| Pagamento | Data/hora do recebimento informada no registro, não futura | Define o mês do faturamento |
| Estorno | Data/hora do registro do estorno | O mês do pagamento original não muda |
| Faturamento | Data de cada pagamento menos data de cada estorno | Seção 3, fórmula 6 |
| Custo direto, custo de garantia | Data/hora do registro do custo, gravada pelo sistema | Não editável |
| A receber | Posição em uma data T | Fotografia |
| OS recusada | Data/hora da recusa (D-02) | Conta como recusa, não como receita |
| Retorno em garantia | Data/hora da abertura da OS de garantia | Contagem em REQ-030 |
| Aparelho entregue, OS concluída | Eventos próprios de OS | Não confundir com recebimento (REQ-031) |

## 5. Imutabilidade e correções

1. Pagamento, estorno, ajuste, custo e estorno de custo são lançamentos append-only: depois de gravados não sofrem UPDATE nem DELETE, nem pela aplicação nem pela interface (FIN-009, SEC-026). Aplicação sem esse privilégio no banco; gatilho como reforço. O mecanismo está em T-11 ([decisions/TECHNICAL.md](decisions/TECHNICAL.md)).
2. Pagamento lançado por engano: estorno do valor total, com motivo, e novo pagamento correto. O estorno tem data própria; o mês errado continua como foi.
3. Total estornado de um pagamento nunca excede o valor dele.
4. Cobrança errada: ajuste de abatimento ou de acréscimo, com motivo e responsável. Quem pode lançar ajuste e estorno segue a matriz de permissões (atendente não tem essa permissão por padrão; PROPOSTA, a definir em PERMISSIONS_MATRIX.md).
5. Custo lançado errado: estorno de custo (lançamento de sinal oposto que referencia o original), seguido de novo custo. Mesmo critério de data. Implementação (T-11, lote 3.1): o estorno é a anulação da própria linha (`voided_at`, `voided_by_user_id`, `voided_reason`), gravada uma vez só, pelo servidor; a data da anulação faz o papel da data do estorno (fórmula 7). INTERPRETAÇÃO que concilia este texto com T-11, informada ao dono em 2026-11-18.
6. Todo lançamento guarda loja, OS, valor, responsável, data/hora UTC e, quando aplicável, motivo e referência ao original. Pagamento e estorno guardam também uma chave de idempotência para evitar duplicidade por duplo clique ou reenvio.
7. OS entregue permanece imutável. Correção financeira posterior é só por estorno ou ajuste.
8. Cancelamento de OS com recebido maior que 0 é bloqueado até o estorno (PROPOSTA). OS cancelada tem cobrado 0.
9. Verificação de saldo e gravação do lançamento acontecem atomicamente na mesma transação, com bloqueio da OS contra concorrência (FIN-012). Meses fechados não existem: o histórico é a lista de eventos.

## 6. Pagamentos parciais

- Qualquer número de pagamentos por OS, com método, data, valor e responsável (FIN-008).
- Cada pagamento é um fato isolado e conta no mês da sua data.
- Pagamento antes de existir versão aprovada é recusado (D-22). Depois da aprovação, o sinal é um pagamento parcial comum: aceito, conta como faturamento no mês, limitado ao valor aprovado vigente, e não cria a_receber nem crédito até o cobrado ser fixado na entrega (D-17). Depois da entrega, pagamento maior que o a_receber é recusado.
- Métodos de pagamento (D-21): dinheiro, Pix, cartão de débito e cartão de crédito. Nenhum fornecedor de maquininha, taxa ou conciliação é considerado.
- Entrega com saldo pendente é permitida e deixa o a_receber visível na OS (OS-006). Se a loja pode bloquear a entrega com saldo é decisão do dono, fora deste documento.

## 7. Arredondamento e representação

- Banco: NUMERIC(14,2) para valores; PHP com a classe Money em inteiros de centavos, sem float (D-20, T-01 em [decisions/TECHNICAL.md](decisions/TECHNICAL.md)).
- Preço unitário já está em centavos. Quantidade inteira no MVP. Se houver quantidade fracionária (PROPOSTA), arredonda-se uma só vez, no total da linha.
- Desconto percentual: calcula-se subtotal × percentual em precisão exata e arredonda-se uma só vez para o centavo, meio para cima (0,5 centavo sobe). Fórmula em centavos inteiros: (subtotal_centavos × pontos_base + 5000) ÷ 10000, divisão inteira, com percentual em pontos-base (10% = 1000).
- Sem rateio de desconto entre itens: o desconto vale para o orçamento. Indicador por serviço com desconto depende de nova decisão.
- Somas e comparações são feitas com valores já arredondados. Todos os valores gravados são positivos; o sentido vem do tipo do lançamento.
- Teste automatizado barra float em código monetário e confere os exemplos da seção 9.

## 8. Fluxos especiais

**Recusa de orçamento (D-02).** Ao clicar em "Recusar", numa transação: a versão fica recusada; a OS é marcada sem conserto; o status vai a Pronto para retirada. Financeiro: cobrado 0, nenhum pagamento esperado, a_receber 0, fora do faturamento. O valor orçado recusado pode aparecer em relatório de recusas como informação. Custo já incorrido antes da recusa (se existir) é custo direto sem receita. Não há taxa de diagnóstico na v1 (D-21). A recusa registra só ator e hora, sem canal nem motivo (D-14), e quem muda de ideia depois gera nova OS (D-21). Sem garantia, pois nada foi consertado.

**Retorno em garantia (D-03).** Nova OS, tipo garantia, vinculada à original. O responsável classifica: relacionado ao serviço original (sim/não), dentro do prazo (sim/não), com justificativa. Prazo calculado só com o parâmetro jurídico de [WARRANTY_RULES.md](WARRANTY_RULES.md), hoje pendente. Se relacionado e no prazo: cobrado 0, o sistema bloqueia pagamento e ajuste de acréscimo, e todo custo vai para custo de garantia. Se não relacionado ou fora do prazo: OS normal paga, sem tratamento de garantia. Um defeito novo descoberto durante uma garantia vira OS normal separada, não item da OS de garantia.

**Devolver sem conserto (D-15) e voltar para conserto (D-16).** Devolver sem conserto leva a OS a Pronto para retirada com outcome = not_repaired: cobrado 0, sem garantia, custos já lançados permanecem como custo direto, e é bloqueado se houver pagamento confirmado até o estorno. Voltar para conserto, antes da entrega, não tem efeito financeiro, porque o cobrado só se fixa na entrega.

**Cancelamento.** OS cancelada tem cobrado 0. Custos já lançados permanecem e continuam sendo custo direto do período em que foram lançados.
- **Cartão com maquininha (D-67):** `amount` é sempre o preço (o que conta como faturamento). Se o cliente paga o juros, o total na máquina é ⌈preço × 10000 ÷ (10000 − taxa em pontos-base)⌉ em centavos; o acréscimo (`card_surcharge`) é total − preço e a taxa estimada (`card_fee`) é a taxa sobre o total, arredondada meio para cima. Se a loja paga, o total é o preço, o acréscimo é zero e a taxa é sobre o preço. Débito é sempre 1x pago pela loja. Parcelas: total ÷ n, com os centavos que sobram na primeira. Tudo refeito no servidor com a taxa guardada.
- **Desconto (D-120):** `unit_price` é o preço cheio, `discount_amount` a parte do desconto na linha e `amount = unit_price × quantity − discount_amount`. O fechamento guarda `total` já com o desconto e o `discount_amount` da venda; a soma das linhas é igual ao do fechamento. Porcentagem arredonda para o centavo mais próximo (meio sobe). Fiado e taxa do cartão partem do valor com desconto.
- **Fiado (D-72):** a venda e o carrinho guardam o preço em `amount` e a parte fiada em `credit_amount`; vendas contam `amount − credit_amount` no dia, e cada recebimento de fiado conta no dia em que entrou (D-04). Tudo fiado deixa a venda sem forma de pagamento. Cartão, Pix e troco valem só para o pago agora. A OS usa o "a receber" que já existe (D-17).
- **Estorno de fiado (D-78):** recebido de fiado no período = recebimentos do período − recebimentos estornados no período (pela data do estorno). Saldo da dívida = valor − recebimentos não estornados − abatimentos; o fiado em aberto no fim do período considera só estornos feitos até lá. A taxa e o acréscimo da maquininha dos recebimentos de fiado entram nos totais de cartão.
- **Dinheiro com troco (D-67):** `cash_tendered` guarda o que o cliente entregou (≥ valor); o troco é a diferença e não é lançamento.

## 9. Exemplos numéricos de teste

Valores em reais; a implementação deve usar centavos inteiros. Todos os pagamentos são líquidos de troco. Datas de 2026, no fuso da loja.

### EX-01 — Pagamento parcial (D-04, FIN-008)

OS-A: cobrado 500,00 fixado na entrega, em 05/11.

| Data | Evento | Recebido da OS | A receber da OS |
|---|---|---|---|
| 05/11 | Pagamento 200,00 | 200,00 | 300,00 |
| 20/11 | Pagamento 300,00 | 500,00 | 0,00 |

Faturamento de novembro = 500,00. Variante: segundo pagamento em 02/12 → novembro 200,00, dezembro 300,00; a_receber em 30/11 = 300,00.

### EX-02 — Estorno no mês seguinte (D-04)

OS-B: cobrado 400,00; pagamento de 400,00 em 28/10; estorno de 400,00 em 03/11.

- Faturamento de outubro = 400,00, sem mudar depois do estorno.
- Faturamento de novembro = −400,00 (só o estorno; sem outros pagamentos).
- A receber em 04/11 = 400,00 se o serviço continua devido. Se o serviço foi desfeito, o ajuste de abatimento de 400,00 leva o cobrado a 0 e o a_receber a 0,00.

### EX-03 — Recusa (D-02, FIN-010)

OS-C: orçado v1 = 350,00; clique em "Recusar".

- OS: sem conserto, status Pronto para retirada.
- Cobrado 0,00; recebido 0,00; a_receber 0,00.
- Faturamento 0,00; resultado bruto 0,00 se não houve custos.
- Relatório de recusas: 1 recusa, com 350,00 informativo, fora de todos os totais financeiros.

### EX-04 — Retorno em garantia (D-03)

OS-D1 normal: cobrado 300,00; pagamento 300,00 em 10/10; custo de peça 90,00 em 08/10.
OS-D2 de garantia, vinculada a D1, aberta em 15/11, classificada como relacionada e no prazo; custos em 16/11: peça 120,00 e terceirizado 30,00. Cobrado 0,00; tentativa de pagamento recusada.

| Indicador | Outubro | Novembro |
|---|---|---|
| Faturamento | 300,00 | 0,00 |
| Custos diretos | 90,00 | 0,00 |
| Custo de garantia | 0,00 | 150,00 |
| Resultado bruto | 210,00 | −150,00 |
| Retornos em garantia | 0 | 1 |

Resultado bruto por OS de D1 (fórmula 12) = 300,00 − 90,00 − 150,00 = 60,00.

### EX-05 — Desconto e arredondamento (seção 7)

- Serviços 400,00 + peças 150,00 = subtotal 550,00; desconto 10% = 55,00; cobrado 495,00.
- Subtotal 123,45; desconto 10%: 12.345 centavos × 1000 = 12.345.000; mais 5.000 = 12.350.000; ÷ 10.000 = 1.235 centavos = 12,35 (12,345 arredondado para cima); cobrado 111,10.
- Desconto fixo de 600,00 sobre subtotal 550,00 é recusado (desconto maior que o subtotal).

### EX-06 — Ajuste de cobrança

OS-F: cobrado 600,00; pagamento de 450,00 em 12/11; em 14/11 ajuste de abatimento de 100,00 (motivo "cortesia", responsável com permissão).

- Cobrado líquido = 500,00; recebido = 450,00; a_receber = 50,00.
- Faturamento de novembro = 450,00 (o ajuste não é dinheiro recebido).
- Tentativa de editar o ajuste: negada; correção só por novo ajuste.

### EX-07 — Duplicidade e excesso

OS-G: a_receber 100,00. Dois envios do mesmo pagamento de 100,00 com a mesma chave de idempotência geram 1 só lançamento. Um pagamento de 150,00 depois é recusado (excede o a_receber, que agora é 0,00).

### EX-08 — Fuso na virada do mês

Pagamento registrado em 30/11/2026 às 22:30 em Fortaleza = 01/12/2026 01:30 UTC. Conta em novembro. Fortaleza em UTC−3 sem horário de verão é PROVÁVEL (verificar no tzdata ao implementar).

### EX-09 — Sinal depois da aprovação (D-17, D-22)

OS-H aprovada por 800,00 em 01/11; sinal de 300,00 em 02/11 (permitido, pois já há versão aprovada); serviço concluído em 10/11; entrega e cobrado de 800,00 em 12/11. Um sinal tentado em 31/10, antes da aprovação, é recusado (D-22).

- Faturamento de novembro = 300,00 pelo sinal. Entre 02/11 e 12/11: cobrado inexistente, a_receber 0.
- Em 12/11, na entrega: a_receber = 800,00 − 300,00 = 500,00. Se o cliente pagar 500,00 nesse dia, o faturamento de novembro fecha em 800,00.
- Se em 11/11 a OS voltar para conserto (D-16), nada muda no financeiro: o cobrado ainda não existe.

### EX-10 — Crédito parcelado com o juros do cliente (D-67)

Preço 100,00; taxa de 3x = 5,09% (509 pontos-base). Total = ⌈10000 × 10000 ÷ 9491⌉ = 10537 centavos = 105,37. Parcelas: 35,13 + 35,12 + 35,12. Acréscimo = 5,37; taxa estimada = 5,09% de 105,37 = 5,36; a loja recebe 100,01. Grava `amount` 100,00. Com o juros da loja: total 100,00, acréscimo 0,00, taxa 5,09. Teste: `InstallmentQuoteTest`, `PaymentDetailsTest`.

### EX-11 — Fiado (D-72)

Venda de 300,00 com 100,00 pagos no Pix e 200,00 fiado. No dia: `amount` 300,00, `credit_amount` 200,00; "Vendas no balcão (pago na hora)" soma 100,00; a dívida do cliente é 200,00 e entra em "Fiado de vendas em aberto" (fora do faturamento). Dias depois o cliente paga 50,00 em dinheiro: "Recebido de fiado" soma 50,00 no mês do recebimento e o aberto cai para 150,00. Abater (perdoar) não é dinheiro: reduz o aberto e não entra no faturamento. O custo da venda conta no dia da venda. Teste: `CustomerDebtTest` (faturamento).

## 10. Pendências

| ID | Pergunta | Onde |
|---|---|---|
| G-19 | Quando nasce o valor cobrado | RESOLVIDO: na entrega (D-17); pagamento só após aprovação (D-22) |
| G-20 | Métodos de pagamento | RESOLVIDO (D-21) |
| G-21 | Desfazer recusa | RESOLVIDO (D-21): nova OS |
| G-22 | Diagnóstico cobrado na recusa | RESOLVIDO (D-21): sem taxa na v1 |
| — | Validação contábil e fiscal das fórmulas (DESCONHECIDO) | todo o documento |
| — | Permissões para ajuste e estorno (PERMISSIONS_MATRIX.md, Fase 0 posterior) | seção 5 |
