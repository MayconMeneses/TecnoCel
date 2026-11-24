# Catálogo de indicadores — proposta para aprovação do dono (lote 5.1)

> **APROVADO pelo dono em 2026-11-19 (D-29), com as recomendações R-1 a R-6 aceitas.** Resolve G-09.
> Fonte: prompt §16 (lista de indicadores), D-04 (faturamento = recebido), D-17 (cobrado na entrega, garantia em linha
> própria), T-11 (instantes em UTC, agrupamento no fuso da loja), FINANCIAL_RULES.md (fórmulas) e o que o banco já
> registra nos lotes 2.1 a 4.4.

## 1. Regras que valem para todos os indicadores

1. **Período:** mês, ano ou intervalo de dias escolhido na tela. Os dias são do fuso da loja (America/Fortaleza na v1);
   um evento às 22:30 do dia 30 em Fortaleza conta no dia 30, mesmo já sendo o dia seguinte em UTC (EX-08).
2. **Data real do evento:** cada indicador usa a data do próprio fato (recebimento, conclusão, entrega, pagamento...).
   Recebimento, conclusão e entrega nunca se confundem (§16).
3. **Cada OS conta uma vez por indicador** no período (regra do Reparo360, RN-070 e RN-071).
4. **Período fechado não muda:** os indicadores leem datas que não são reescritas depois (datas da OS que só são
   gravadas uma vez, histórico de eventos imutável e livros financeiros somente inserção). Correção aparece no período
   da correção (estorno, anulação de custo, ajuste), nunca reescrevendo o mês anterior.
5. **Só a loja do usuário** (REQ-M06): o relatório nunca soma lojas.
6. **Quem vê:** só quem tem `report.view` (administrador, com MFA). Exportar exige `report.export` e senha recente.
   Atendente e técnico não acessam relatórios (PERMISSIONS_MATRIX).
7. **Dinheiro:** valores em reais com duas casas, somados no banco; "a receber" aparece separado do faturamento e nunca
   é somado a ele (FIN-D02).

## 2. Indicadores

| # | Indicador | Pergunta que responde | Data do evento | Fórmula | Inclui | Exclui |
|---|---|---|---|---|---|---|
| 1 | Aparelhos recebidos | Quantos aparelhos entraram na loja? | Recebimento (`received_at`) | Número de OS recebidas no período | OS normais e retornos em garantia (mostrados à parte) | — |
| 2 | Aparelhos entregues | Quantos aparelhos saíram para o cliente? | Entrega (`delivered_at`) | Número de OS entregues no período | Consertados e sem conserto (mostrados à parte) | Canceladas (o aparelho não passa pela entrega) |
| 3 | OS abertas | Quantas OS foram abertas? | Recebimento | Igual ao indicador 1 (uma OS por aparelho) | Ver decisão R-1 | — |
| 4 | OS concluídas | Quantos consertos foram terminados? | Conclusão do serviço (evento "concluir serviço") | Número de OS com conclusão no período, contando a **primeira** conclusão (decisão R-2) | Só desfecho "consertado" | Devolvidas sem conserto e recusadas (indicador 4b) |
| 4b | OS finalizadas sem conserto | Quantas OS acabaram sem conserto? | Recusa do orçamento ou "devolver sem conserto" | Número de OS que chegaram a "pronto para retirada" sem conserto no período | Recusa (D-14) e devolução (D-15) | — |
| 5 | OS canceladas | Quantas OS foram canceladas? | Cancelamento (evento de status para "cancelado") | Número de OS canceladas no período | — | — |
| 6 | Serviços realizados | Que serviços foram feitos? | Conclusão do serviço (mesma do indicador 4) | Itens de serviço da versão aprovada vigente das OS concluídas no período: quantidade de itens e lista por descrição | Itens de tipo "serviço" | Peças (vêm em custos); OS sem conserto |
| 7 | Clientes atendidos | Quantas pessoas a loja atendeu? | Recebimento | Clientes distintos com OS recebida no período | Ver decisão R-3 | Cliente anonimizado (LGPD) conta, mas sem nome |
| 8 | Custos | Quanto a loja gastou com as OS? | Lançamento do custo; a anulação conta na data dela | Custos diretos lançados no período menos anulados no período; custo de garantia em linha própria (D-17) | Peças, serviço terceirizado, outros | — |
| 9 | Faturamento | Quanto dinheiro entrou de fato? | Data de cada pagamento e de cada estorno | Pagamentos no período menos estornos no período (D-04); pode ser negativo no mês de um estorno | Todos os métodos | Valor orçado, aprovado ou cobrado que não foi pago |
| 10 | Recebimentos | Como o dinheiro entrou? | Data de cada pagamento | Pagamentos no período por método (dinheiro, Pix, débito, crédito), com estornos à parte | — | — |
| 11 | Pendências (a receber) | Quanto os clientes ainda devem? | Posição no último dia do período | Soma de max(0, cobrado − recebido) das OS entregues até o fim do período, com pagamentos e ajustes até essa data | Só OS entregues (D-17) | OS não entregues (antes da entrega não existe cobrado) |
| 12 | Resultado bruto | Quanto sobrou? | Mesmas datas de 8 e 9 | Faturamento − custos diretos − custos de garantia (D-17) | — | A receber (não é dinheiro recebido) |
| 13 | Retornos em garantia | Quantos aparelhos voltaram na garantia? | Abertura do retorno (recebimento da OS de retorno) | Número de OS de retorno abertas no período, por decisão: coberto, não coberto e pendente | — | — |
| 14 | Cobrado no período (realização) | Quanto foi fixado para cobrança? | Entrega e data de cada ajuste | Valor cobrado fixado nas entregas do período mais ajustes do período | Visão secundária pedida no §14.2 (FIN-006), rotulada "Cobrado", nunca "faturamento" | — |

| 6b | Serviços realizados por OS (D-52) | O que foi feito e para quem? | Primeira conclusão do serviço no período | Uma linha por OS: cliente, aparelho, itens do orçamento aprovado e etapa; abre a OS | Só na tela (dado pessoal); fora do CSV | — |
| 15 | Vendas no balcão: peças, acessórios e aparelhos (D-42, D-50) | Quanto entrou com venda no balcão? | Hora da venda; a anulação conta na data dela | Soma das vendas do período menos as anuladas no período | Fora do faturamento (D-04) | — |
| 16 | Custo das vendas (D-42) | Quanto custaram os itens vendidos? | Igual ao 15 | Soma do custo informado nas vendas (opcional) | Venda sem custo informado entra com custo zero | — |
| 17 | Despesas da loja (D-42) | Quanto a loja gastou para funcionar? | Dia da despesa; a anulação conta na data dela | Soma das despesas do período menos as anuladas no período | Só custos de operação | — |
| 18 | Receita total e lucro líquido (D-42) | Quanto a loja ganhou de fato? | — | Receita total = faturamento + vendas; lucro líquido = resultado bruto + vendas − custo das vendas − despesas | Base dos gráficos "Lucro e gastos" | — |

## 3. Decisões que dependem do dono

- **R-1 — "OS abertas":** (a) OS abertas **no período** (igual a aparelhos recebidos); ou (b) OS **em andamento no
  último dia do período** (recebidas e ainda não entregues nem canceladas naquela data). **Recomendação:** mostrar as
  duas, com nomes diferentes: "OS abertas no período" e "OS em andamento no fim do período".
- **R-2 — Conclusão repetida (voltar para conserto, D-16):** uma OS concluída em outubro, que volta para conserto e é
  concluída de novo em novembro, conta (a) na **primeira** conclusão (outubro; o mês fechado não muda) ou (b) na
  **última** (novembro; outubro muda depois de fechado). **Recomendação:** (a), lendo o histórico imutável de eventos.
- **R-3 — "Clientes atendidos":** contar quem (a) **trouxe aparelho** no período; ou (b) **recebeu aparelho** no
  período. **Recomendação:** (a), porque o atendimento começa no recebimento.
- **R-4 — "Pendências":** além do a receber (indicador 11), mostrar também OS paradas no fim do período (aguardando
  aprovação ou aguardando peça)? **Recomendação:** sim, como contagem simples, sem valores.
- **R-5 — "Serviços realizados" (atualizado pela D-48: inclui as peças, com o tipo):** a descrição do serviço é texto livre no orçamento, então "Troca de tela" e "troca da
  tela" aparecem como linhas diferentes. **Recomendação:** na v1, agrupar ignorando maiúsculas e espaços; catálogo de
  serviços padronizado fica fora do escopo atual.
- **R-6 — Exportação:** formato da exportação (CSV é o mais simples; PDF fica fora da v1). **Recomendação:** CSV.

## 4. Como cada indicador será conferido (Fase 5, lotes 5.2 a 5.4)

- Consultas só na camada `Reports`, com `store_id` explícito (AGENTS.md seção 7), uma por indicador.
- Testes com dados calculados à mão, inclusive fronteira de mês e de fuso (G5-03), e conciliação com os livros:
  faturamento = soma de pagamentos − estornos; resultado bruto = faturamento − custos; cada OS uma vez (G5-01, G5-02).
- Resultado de um mês fechado é o mesmo antes e depois de correções lançadas em meses seguintes (regra 4).
