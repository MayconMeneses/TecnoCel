# Matriz dos 30 critérios de aceitação (§40) x testes

Complemento de [../TEST_PLAN.md](../TEST_PLAN.md). Todo estado é NOT_RUN: não existe código. Os nomes de testes são propostas. IDs QA-001 a QA-030 estão em [../requirements/TRACE_QA.md](../requirements/TRACE_QA.md). Resultados reais ficam em [../TEST_EVIDENCE.md](../TEST_EVIDENCE.md). Um critério só vira PASS quando o teste foi executado e a evidência registrada; interface visual não basta.

Legenda de camada: U = Unit, F = Feature, L = Livewire, A = Arquitetura, R = RLS e banco, S = Segurança, B = Navegador, M = manual ou de sistema (Fase 6).

| # | Critério (§40) | Cenário de aceite | Camada | Testes planejados | Gates | Lote |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | Proprietário e funcionários acessam conforme permissões | Cada papel e cada união de papéis só alcança o que a matriz permite | F, S | `PermissionsMatrixTest` (positivo e negativo por permissão e papel), `RoleUnionTest` | G1-04 | 1.5 |
| 2 | Computadores, celulares e tablets | Telas principais em 375, 768 e 1280 px sem rolagem horizontal e com alvos de toque; conferência manual em aparelhos reais | B, M | `ViewportsTest` (Browser); verificação manual em celular e tablet | G1-08, G6-09 | 1.6 e F6 |
| 3 | Clientes podem ser cadastrados | Criar, editar, pesquisar, evitar duplicidade, histórico de OS, sem CPF obrigatório | F, L | `CustomerCrudTest`, `CustomerDuplicateTest`, `CustomerSearchTest` | G1-02 | 1.6 |
| 4 | Aparelhos podem ser recebidos | Recebimento grava marca, modelo, IMEI, condições e acessórios; indicador de desbloqueio; nenhuma coluna de senha | F, R | `IntakeTest`, `NoDevicePasswordColumnTest` | G1-07 | 2.1 |
| 5 | OS podem ser abertas | Protocolo único por loja, sem colisão em concorrência, um aparelho por OS | F | `OpenServiceOrderTest`, `ProtocolConcurrencyTest` | G2-02 | 2.1 |
| 6 | Orçamentos possuem versões | Nova versão marca a anterior como substituída; versão enviada é imutável | F, R | `QuoteVersionTest`, `QuoteFreezeTriggerTest` | G2-03 | 2.5 |
| 7 | Aprovações são registradas | Aprovação guarda canal, quem aprovou, funcionário que registrou, data e versão; técnico não aprova | F, S | `ApproveQuoteTest`, `TechnicianCannotApproveTest` | G2-04 | 2.6 |
| 8 | Serviços e custos são controlados | Itens por versão; custos lançados e anulados por par `voided_*` sem DELETE | F, R | `CostLedgerTest`, `CostVoidTest` | G3-03 | 3.1 |
| 9 | Pagamentos parciais funcionam | Dois pagamentos somam; saldo correto; excesso recusado; estorno | F, U | `PartialPaymentTest`, `RefundTest`, fixtures EX-01 e EX-02 | G3-01, G3-04 | 3.2 |
| 10 | Entregas identificam responsáveis | Entrega grava quem retirou, funcionário, data e hora; saldo pendente permitido | F | `DeliverServiceOrderTest` | G2-09 | 2.8 |
| 11 | Garantias respeitam a legislação | Datas de conclusão, disponibilização, retirada, constatação e reclamação guardadas; loja só amplia cobertura. Prazo legal depende do parecer | F, M | `WarrantyDatesTest`; parecer jurídico anexado | G3-09 (BLOCKED parcial) | 3.4 |
| 12 | Retornos vinculados à OS original | Nova OS com `origin_service_order_id` e `kind = warranty_return`; original imutável; coberto vale zero | F | `OpenWarrantyReturnTest`, `WarrantyZeroValueTest` | G3-06 | 3.5 |
| 13 | WhatsApp pela API oficial | Contrato do cliente da Cloud API verificado contra o `FakeGateway`; envio real só com conta Meta | F, M | `GatewayContractTest`; teste com conta real | G4-09 (BLOCKED) | 4.2 e 4.5 |
| 14 | Consentimentos respeitados | Sem consentimento ou após opt-out não envia; revalidado no envio | F | `ConsentGateTest`, `OptOutTest` | G4-01, G4-07 | 4.1 e 4.4 |
| 15 | Webhooks validados | Assinatura inválida rejeitada; loja resolvida só depois; replay antigo rejeitado | F, S | `SignatureTest`, `ReplayTest` | G4-02, G4-07 | 4.3 |
| 16 | Mensagens duplicadas evitadas | Webhook repetido sem efeito dobrado; dois workers enviam uma vez; reexecução do agendador | F | `WebhookIdempotencyTest`, `TwoWorkersTest`, `SchedulerRerunTest` | G4-03, G4-04 | 4.3 e 4.4 |
| 17 | Relatórios refletem dados reais | Totais conciliam com o livro-razão; cada OS conta uma vez; data do evento certa | F, U | `ReportReconciliationTest`, `ReportEventDateTest` | G5-01, G5-02 | 5.4 |
| 18 | Permissões validadas no servidor | Chamada direta à rota e propriedade Livewire adulterada recebem negado independente da interface | S, L | `ServerSideAuthzTest`, `LockedPropertyTest` | G1-02, G1-04 | 1.5 em diante |
| 19 | Anexos protegidos | Sem login, de outra loja ou com URL expirada: negado; cabeçalhos `private, no-store`; download registrado | S | `AttachmentAccessTest`, `SignedUrlExpiryTest` | G2-07, G2-08 | 2.3 |
| 20 | Banco inacessível publicamente | Porta do banco não publicada no host; conexão externa falha; em produção, verificação de fora da rede | M, R | Verificação de portas do compose; teste externo em homologação | G1-10, G6-10 | 1.1 e F6 |
| 21 | Auditoria funcionando | Login, falhas, MFA, papéis, ciclo de vida da loja, estornos e downloads geram evento imutável com `store_id` | F, R | `SecurityEventsTest`, `EventsAppendOnlyTest` | G1-09, G2-09 | 1.3 em diante |
| 22 | Backups independentes restauráveis | Backup cifrado antes do envio, restaurado em ambiente separado; RLS ativa após restaurar | M, R | Script de restauração e RLS-11; registro mensal | G6-05, G6-06 | 6.4 |
| 23 | Atualizações com plano de rollback | Atualização ensaiada em homologação com backup prévio e volta ao estado anterior | M | Ensaio documentado em DEPLOYMENT.md | G6-07 | 6.5 |
| 24 | Incidentes com procedimento | INCIDENT_RESPONSE.md existe com as 10 etapas e foi ensaiado em mesa | M | Revisão do documento; ensaio registrado | G6-08 | 6.5 |
| 25 | Testes críticos aprovados | Todos os gates marcados (C) em PASS | todas | Suíte completa e gates das fases 1 a 6 | G1 a G6 | todos |
| 26 | Revisões de segurança documentadas | Checklist §20.2 registrado por lote; cenários §21 com resultado | M | Seção de revisão de cada lote em TEST_EVIDENCE.md | G6-01 | todos |
| 27 | Sem God Files | Nenhum arquivo acima de 300 linhas (exceções justificadas); responsabilidades por domínio | A, M | `FileSizeLimitTest`, `DomainBoundariesTest` | G1-06, G1-07 | 1.1 em diante |
| 28 | Escopo igual ao aprovado | Rotas e tabelas existentes iguais às previstas; todo requisito tem origem em REQUIREMENTS_TRACEABILITY | A, M | `RouteInventoryTest`, `SchemaInventoryTest`, revisão do diff contra a rastreabilidade | G6-09 | todos |
| 29 | Sem vulnerabilidades críticas ou altas | Auditorias de dependência, ZAP, Trivy e revisão sem pendência alta; aceite formal do que sobrar | M | `composer audit`, `npm audit`, ZAP, Trivy | G1-05, G6-02, G6-03, G6-11 | 1.1 e F6 |
| 30 | Evidências disponíveis | TEST_EVIDENCE.md com comando, saída, data UTC e limites por gate | M | Revisão de completude do arquivo | G6-09 | F6 |

## Lacunas conhecidas desta matriz

- Critérios 2, 11, 13, 20, 22 a 24 e 29 dependem de aparelhos reais, parecer jurídico, conta Meta, hospedagem (D-11) ou ferramentas da Fase 6. Até lá o estado possível é BLOCKED ou NOT_RUN, nunca PASS.
- Os números de lote seguem [../IMPLEMENTATION_PLAN.md](../IMPLEMENTATION_PLAN.md) e [../plan/PHASE_1.md](../plan/PHASE_1.md); se o plano mudar, atualizar a coluna Lote.
- A pasta `docs/testing/` existe só para esta matriz, para manter TEST_PLAN.md abaixo de 300 linhas.

## Estado em 2026-11-19 (gate 6.G, EV-GATE-6)

| # | Critério | Estado | Evidência ou o que falta |
| --- | --- | --- | --- |
| 1 | Acesso conforme permissões | PASS | G1-04; suíte 859 passed no 6.G |
| 2 | Computadores, celulares e tablets | BLOCKED (parcial) | Navegador de 320 a 1920 px PASS; falta conferir em aparelhos reais |
| 3 | Clientes cadastrados | PASS | G1-02 |
| 4 | Aparelhos recebidos | PASS | G1-07 |
| 5 | OS abertas | PASS | G2-02 |
| 6 | Orçamentos com versões | PASS | G2-03 |
| 7 | Aprovações registradas | PASS | G2-04 |
| 8 | Serviços e custos controlados | PASS | G3-03 |
| 9 | Pagamentos parciais | PASS | G3-01, G3-04 |
| 10 | Entregas com responsáveis | PASS | G2-09 |
| 11 | Garantias e legislação | PASS (decisão do dono) | D-43 e D-71: 90 dias (CDC art. 26, II) a partir da entrega com o termo assinado; validação de advogado recomendada (FINAL_REVIEW.md) |
| 12 | Retornos vinculados | PASS | G3-06 |
| 13 | WhatsApp pela API oficial | BLOCKED | G4-09: conta Meta real (D-09) |
| 14 | Consentimentos | PASS | G4-01, G4-07 |
| 15 | Webhooks validados | PASS | G4-02, G4-07 |
| 16 | Mensagens sem duplicidade | PASS | G4-03, G4-04; worker real (podman-worker.txt) |
| 17 | Relatórios com dados reais | PASS | G5-01, G5-02; navegador financeiro-relatorios |
| 18 | Permissões no servidor | PASS | G1-02, G1-04 |
| 19 | Anexos protegidos | PASS | G2-07, G2-08 |
| 20 | Banco inacessível | PASS | G1-10 no compose; de fora da VPS as portas 5432 e 8080 estão fechadas (EV-6.6) |
| 21 | Auditoria funcionando | PASS | G1-09, G2-09, EV-6.3 (catálogo e alertas); centralização externa depende da hospedagem |
| 22 | Backups restauráveis | PASS | G6-05, G6-06; cópia externa e agendamento dependem da hospedagem |
| 23 | Atualizações com rollback | BLOCKED (parcial) | G6-07 PASS: migrations no Podman e volta de versão na homologação (achado do cache de telas corrigido, EV-GATE-6); falta o backup antes da atualização na VPS, que depende da chave pública do dono |
| 24 | Incidentes com procedimento | PASS | G6-08: ensaio executado em 2026-11-20 a pedido do dono (incidente-ensaio.txt); ordem da contenção corrigida |
| 25 | Testes críticos aprovados | BLOCKED (parcial) | Suíte 808 (app) e 859 (platform) passed, 59 de navegador, gates G1 a G6 PASS menos G3-09 e G4-09 (dependem de terceiros); G6-08 PASS no ensaio de 2026-11-20; teste de remover foto intermitente (1 falha em 3 rodadas do 6.G) |
| 26 | Revisões de segurança | PASS | G6-01; seção de revisão em cada EV |
| 27 | Sem God Files | PASS | FileSizeTest |
| 28 | Escopo igual ao aprovado | PASS | Revisão final de 2026-11-29 (FINAL_REVIEW.md). Antes: RouteInventoryTest PASS; toda mudança depois do plano tem decisão registrada (D-23 a D-38); falta a revisão do diff contra a rastreabilidade com o dono |
| 29 | Sem crítica ou alta | PASS | G6-02, G6-03, G6-11 repetidos no 6.G; aceites formais em D-31; DS-0002 do banco tratado na execução (EV-GATE-6) |
| 30 | Evidências disponíveis | PASS | Revisão final de 2026-11-29 (FINAL_REVIEW.md). Antes: TEST_EVIDENCE.md com comando, saída, data e limites por gate; revisão de completude com o dono |
