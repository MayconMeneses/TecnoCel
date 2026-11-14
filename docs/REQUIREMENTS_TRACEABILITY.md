# Rastreabilidade de requisitos

Índice. Cada requisito extraído do [PROMPT_MESTRE.md](requirements/PROMPT_MESTRE.md) (leitura integral, seção 35 define as categorias) recebe ID, seção de origem, prioridade por fase (item 39) e estado. Estado inicial de todos: PENDENTE. Tabelas por categoria em `docs/requirements/`.

| Categoria | Arquivo | Itens (total) | Itens -M (multiempresa) | Itens -D (derivados de decisões) |
|---|---|---|---|---|
| REQ | [TRACE_REQ.md](requirements/TRACE_REQ.md) | 56 | 8 | 0 |
| SEC | [TRACE_SEC.md](requirements/TRACE_SEC.md) | 54 | 7 | 11 |
| DB | [TRACE_DB.md](requirements/TRACE_DB.md) | 17 | 6 | 0 |
| FIN | [TRACE_FIN.md](requirements/TRACE_FIN.md) | 30 | 2 | 16 |
| OS | [TRACE_OS.md](requirements/TRACE_OS.md) | 35 | 1 | 12 |
| QA | [TRACE_QA.md](requirements/TRACE_QA.md) | 41 | 3 | 0 |`n| Total | | 233 | 27 | 39 |

## Legenda

- Prioridade: F1 Fundação, F2 Assistência, F3 Financeiro e garantias, F4 WhatsApp, F5 Relatórios, F6 Auditoria e produção, F0 análise, Transv. contínuo. O prompt usa o termo MVP só na seção 14.1 e não o define; ver GAPS (pendência de definição de MVP).
- Estados permitidos: PENDENTE, EM ANDAMENTO, IMPLEMENTADO, VERIFICADO (PASS), FALHOU, BLOQUEADO, NÃO APLICÁVEL. VERIFICADO exige teste e evidência preenchidos.
- IDs com `-M` e a marca `DERIVADO: multiempresa` nascem da decisão do dono de operar um sistema único para várias lojas; não estão no texto do prompt.
- Requisitos de processo transversais (Transv.) são verificados por revisão a cada entrega, não por uma única tarefa.
- Lacunas e contradições: [GAPS_AND_QUESTIONS.md](requirements/GAPS_AND_QUESTIONS.md).

Os requisitos do prompt estão agrupados por tema quando a verificação é a mesma; subdividir ao planejar cada fase se necessário.
