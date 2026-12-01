# Revisão final de escopo e evidências (2026-11-29)

Feita a pedido do dono ("a revisão final você já pode fazer"). Cobre os critérios 28 (escopo igual ao aprovado) e 30 (evidências disponíveis) da [ACCEPTANCE_MATRIX.md](ACCEPTANCE_MATRIX.md) e diz o que ainda impede o uso real. Não substitui o que depende do dono ou de terceiros.

## 1. Escopo (critério 28): PASS

| Verificação | Como | Resultado |
| --- | --- | --- |
| Nada do que está fora do escopo (AGENTS.md §3) | Busca no código por nota fiscal, NF-e/NFC-e, SEFAZ, e-mail transacional (`Mail::`, `Mailable`), service worker (PWA offline) e rotas de portal, planos, cobrança ou painel web da plataforma | Nenhum. Só comentários do tipo "sem nota fiscal" e a palavra "confere" |
| Toda funcionalidade nova tem decisão do dono | Decisões D-23 a D-71 em `DECISIONS.md`; vendas (D-42), estoque e aparelhos (D-50), carrinho (D-53), pagamentos (D-67), senha protegida (D-70) e guarda (D-71) | Toda mudança depois do plano tem decisão registrada |
| Rotas de escrita revisadas | `RouteInventoryTest` lista cada rota que não é GET | PASS na suíte |
| Sem god file | `FileSizeTest` (300 linhas) e varredura de `app`, `resources`, `routes` e `tests` | Nenhum arquivo acima de 300 linhas |
| Nome antigo da loja | Teste de higiene da suíte | PASS |

## 2. Evidências (critério 30): PASS, com uma correção

- Cada decisão de D-39 a D-71 tem evidência em `TEST_EVIDENCE.md`, menos a **D-45**, que não muda código: o comportamento é coberto pelo teste "a entrega de OS consertada cria a tarefa de pós-venda; recusa não cria" (`ConsentAndFollowUpTest`). Agora está citado em EV-REVIEW.
- Cada evidência diz comando, data, resultado (PASS, FAIL, BLOCKED ou NOT_RUN) e o que não foi verificado.
- Achados de cada lote estão registrados com a correção e a repetição do teste (exemplos recentes: menu do celular 200,34 px na D-67; campo proibido `secrets` no registro de segurança na D-71).

## 3. Critérios que mudaram de estado

| # | Critério | Antes | Agora | Por quê |
| --- | --- | --- | --- | --- |
| 11 | Garantias e legislação | BLOCKED | PASS (decisão do dono) | D-43 e D-71: 90 dias do CDC art. 26, II, a partir da entrega com o termo assinado. Validação de advogado continua recomendada |
| 25 | Testes críticos aprovados | BLOCKED (parcial) | BLOCKED (parcial) | Suítes e navegador passam (ver EV-D71); continua parcial só pelo WhatsApp real (G4-09) |
| 28 | Escopo igual ao aprovado | A conferir | PASS | Seção 1 |
| 30 | Evidências disponíveis | A conferir | PASS | Seção 2 |

## 4. O que ainda impede o uso real

| Item | Estado | Quem resolve | Impede o uso na loja do dono? |
| --- | --- | --- | --- |
| Chave pública do backup no servidor (`docker/backup/owner.pub` não existe na homologação) | BLOCKED | Dono gera o par de chaves (BACKUP_RECOVERY.md §2) | **Sim.** Sem ela não há backup automático cifrado nem backup antes de atualizar (critério 23) |
| `APP_KEY` guardada no cofre do dono, separada dos backups | NOT_RUN | Dono | **Sim.** Desde a D-71 ela abre fotos e senhas; perder é perder esses dados |
| Teste em aparelhos reais ([REAL_DEVICES.md](REAL_DEVICES.md)) | NOT_RUN | Dono ou equipe da loja | **Sim** (critério 2): câmera, leitor, impressora e maquininha só no aparelho físico |
| Sessão de mesa ao vivo com o dono (INCIDENT_RESPONSE.md) | NOT_RUN | Dono, cerca de 45 min | Recomendado antes; o ensaio técnico já passou (G6-08) |
| Conta Meta do WhatsApp | BLOCKED | Dono e Meta | **Não.** O pós-venda fica desligado (D-09) até lá |
| Eventos de segurança com 12 meses | Decisão pendente antes de 2027-11 | Dono | Não agora; apagar exige uma função privilegiada acima do limite de três |
| Validação de advogado (garantia, LGPD, guarda) | Recomendado | Advogado | Não para a loja do dono; recomendado antes de vender a outras lojas |

## 5. Conclusão

O que é código está pronto e testado. **A liberação para uso real na loja do dono depende de três ações dele:** chave do backup no servidor, `APP_KEY` no cofre e o teste em aparelhos reais. O WhatsApp e o parecer de advogado não impedem o uso na loja do dono. Esta revisão não declara o sistema livre de falhas: vale para o código do commit em que foi feita e os testes listados em EV-D71 e EV-REVIEW.
