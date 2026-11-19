# Rastreabilidade OS — Ordens de serviço, orçamentos e garantias

Categoria OS. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| OS-001 | 10 | Não armazenar senhas ou padrões de desbloqueio de aparelhos | F2 | EM ANDAMENTO | Sem coluna de senha em service_orders (D-06) | ServiceOrders (Feature) | EV-L2.1-01 |
| OS-002 | 11 | Uma OS independente por aparelho | F2 | EM ANDAMENTO | app/Domain/ServiceOrders (uma OS por aparelho) | tests/Feature/ServiceOrders | EV-L2.1-01 |
| OS-003 | 11 | OS reúne cliente (nome, telefone) e aparelho (marca, modelo, IMEI se houver, cor, condições físicas, acessórios) | F2 | EM ANDAMENTO | Abertura de OS com cliente e aparelho (IMEI, busca) | tests/Feature/ServiceOrders | EV-L2.1-01 |
| OS-004 | 11 | Atendimento: defeito informado, diagnóstico, serviço a realizar, técnico responsável, data e hora de entrada, prazo previsto, orçamento | F2 | EM ANDAMENTO | Abertura de OS (defeito, técnico, prazo) | tests/Feature/ServiceOrders | EV-L2.1-01 |
| OS-005 | 11 | Execução: serviços realizados, peças, custos, responsável, data de conclusão | F2 | EM ANDAMENTO | Parcial: execução e conclusão (2.7), custos e peças pelo administrador (3.1); peça usada só pelo administrador na v1 (D-28) | tests/Feature/ServiceOrders, tests/Feature/Finance | EV-L2.1-01, EV-2.7, EV-3.1 |
| OS-006 | 11 | Entrega: data, hora, quem retirou, funcionário responsável, valor cobrado, pagamento, saldo pendente, garantia aplicável | F2 | EM ANDAMENTO | Abertura (2.1) e entrega com quem retirou, funcionário, data e hora e valor cobrado (2.8); pagamento e saldo na Fase 3, garantia na Fase 5 | tests/Feature/ServiceOrders (DeliverServiceOrderTest) | EV-L2.1-01, EV-2.8 |
| OS-007 | 11 | Fotografias opcionais do estado do aparelho | F2 | PENDENTE |  |  |  |
| OS-008 | 12 | Status: Recebido, Em diagnóstico, Aguardando aprovação, Aguardando peça, Em conserto, Pronto para retirada, Entregue, Cancelado | F2 | EM ANDAMENTO | Motor de estados (lote 2.2) | tests/Feature/ServiceOrders; tests/Security/Concurrency | EV-2.2 |
| OS-009 | 12 | Validar transições de status no servidor; sem alteração arbitrária pelo navegador | F2 | EM ANDAMENTO | Motor de estados no servidor (lote 2.2) | tests/Feature/ServiceOrders | EV-2.2 |
| OS-010 | 12 | Registrar status anterior, novo, responsável, data/hora e justificativa quando pertinente; preservar histórico | F2 | EM ANDAMENTO | service_order_events somente inserção | tests/Feature/ServiceOrders | EV-2.2 |
| OS-011 | 12 | OS entregues não são apagadas | F2 | EM ANDAMENTO | Sem exclusão (REVOKE) e gatilho que recusa UPDATE em OS entregue | tests/Feature/ServiceOrders (DeliverServiceOrderTest) | EV-2.2, EV-2.8 |
| OS-012 | 13 | Orçamento versionado: versão, serviços, peças, quantidades, valores, descontos, total, data, responsável, situação, aprovação | F2 | PENDENTE |  |  |  |
| OS-013 | 13 | Alteração relevante gera nova versão; versão aprovada nunca é modificada; identifica qual versão foi aprovada | F2 | PENDENTE |  |  |  |
| OS-014 | 13 | Registrar recusas de orçamento | F2 | PENDENTE |  |  |  |
| OS-015 | 40.7 | Aprovações registradas (quem, como, qual versão) | F2 | PENDENTE |  |  |  |
| OS-016 | 15 | Distinguir garantia legal, contratual, cobertura adicional e cobertura por peça/serviço | F3 | EM ANDAMENTO | Legal (parâmetro), contratual da loja, extra por item; termo do dia em warranties | tests/Feature/Warranty/WarrantyTest, tests/Security/Rls/WarrantyTablesTest | EV-3.4 |
| OS-017 | 15 | Observar CDC arts. 24, 25, 26 e 50; garantia legal de serviço durável conforme a lei | F3 | EM ANDAMENTO | Prazo legal só por warranty_legal_parameters; BLOCKED até o parecer (G-13) | tests/Feature/Warranty/WarrantyTest, tests/Security/Rls/WarrantyTablesTest | EV-3.4 |
| OS-018 | 15 | Distinguir conclusão do serviço, disponibilização, retirada efetiva, início da garantia legal e prazo contratual adicional | F3 | EM ANDAMENTO | Conclusão, disponibilização e retirada separadas; marco legal pelo parâmetro | tests/Feature/Warranty/WarrantyTest, tests/Security/Rls/WarrantyTablesTest | EV-3.4 |
| OS-019 | 15 | Configuração administrativa não pode reduzir direito legal | F3 | EM ANDAMENTO | Contratual de 0 a 3650 dias, só soma (CHECK e validação) | tests/Feature/Warranty/WarrantyTest, tests/Security/Rls/WarrantyTablesTest | EV-3.4 |
| OS-020 | 15 | Termos da loja validados juridicamente antes da produção | F6 | PENDENTE |  |  |  |
| OS-021 | 40.12 | Retornos em garantia vinculados à OS original | F3 | PENDENTE |  |  |  |
| OS-022 | 17.1 | Registro de entrega dispara verificação de consentimento e criação da tarefa de pós-venda (7 dias) | F4 | PENDENTE |  |  |  |
| OS-M01 | 11 | Numeração/protocolo da OS único por loja. DERIVADO: multiempresa. | F2 | EM ANDAMENTO | Protocolo por loja (contador em store_settings) | ProtocolConcurrencyTest (duas conexões) | EV-L2.1-01 |
| OS-D01 | 12/13 | Recusar executa em uma só transação: versão do orçamento recusada, outcome = not_repaired e status Pronto para retirada. DERIVADO: decisão D-02. | F2 | PENDENTE |  |  |  |
| OS-D02 | 13 | OS com outcome not_repaired tem valor cobrado zero e não gera garantia. DERIVADO: decisão D-02. | F2 | PENDENTE |  |  |  |
| OS-D03 | 11 | Entrega de OS not_repaired registra devolução sem conserto e não cria garantia. DERIVADO: decisão D-02. | F2 | PENDENTE |  |  |  |
| OS-D04 | 15 | Retorno em garantia é nova OS (kind = warranty_return) vinculada à original, só se a original está entregue com outcome repaired e dentro do prazo. DERIVADO: decisão D-03. | F3 | PENDENTE |  |  |  |
| OS-D05 | 15 | Cobertura da garantia registrada (covered ou not_covered, autor, data, motivo) e imutável ao iniciar o conserto; coberto pula orçamento e aprovação e tem valor zero. DERIVADO: decisão D-03. | F3 | PENDENTE |  |  |  |
| OS-D06 | 9 | Administração da plataforma só por comandos artisan (criar, suspender, reativar loja; criar primeiro administrador com senha temporária exibida uma vez, troca e MFA no primeiro acesso), com auditoria. DERIVADO: decisão D-13. | F1 | EM ANDAMENTO | Parcial: criar, listar, suspender e reativar loja com auditoria; 1o administrador no lote 1.5 | Feature/Platform/StoreCommandsTest | EV-L1.3-01 |
| OS-D07 | 13 | Recusa grava somente ator e hora do servidor, em um clique, sem canal nem motivo. DERIVADO: decisão D-14. | F2 | PENDENTE |  |  |  |
| OS-D08 | 12 | Ação "Devolver sem conserto" a partir de Em diagnóstico, Aguardando peça ou Em conserto leva a Pronto para retirada com outcome = not_repaired, com motivo obrigatório. DERIVADO: decisão D-15. | F2 | EM ANDAMENTO | Ação devolver sem conserto no motor | tests/Feature/ServiceOrders (TransitionEngineTest, ExecutionScreenTest) | EV-2.2, EV-2.7 |
| OS-D09 | 12 | Ação "Voltar para conserto" de Pronto para retirada (repaired) para Em conserto antes da entrega, com motivo obrigatório. DERIVADO: decisão D-16. | F2 | EM ANDAMENTO | Ação voltar para conserto no motor | tests/Feature/ServiceOrders (TransitionEngineTest, ExecutionScreenTest) | EV-2.2, EV-2.7 |
| OS-D10 | 13 | Cliente que desfaz a recusa gera nova OS; não há taxa de diagnóstico na v1. DERIVADO: decisão D-21. | F2 | EM ANDAMENTO | Sem ação que desfaça a recusa; nova OS segue o fluxo normal | tests/Feature/ServiceOrders/ExecutionScreenTest | EV-2.7 |
| OS-D11 | 20.2 | Transições com lockForUpdate, coluna version (conflito devolve 409) e request_key único por (store_id, OS, chave) contra duplo clique. DERIVADO: decisão D-02 (T-08). | F2 | PENDENTE |  |  |  |
| OS-D12 | 12 | Um único motor de transição escreve o status; CHECK exige outcome em pronto_para_retirada e entregue; cancelar só de Recebido ou Em diagnóstico, com motivo e sem pagamento confirmado. DERIVADO: decisão D-02 (T-08). | F2 | EM ANDAMENTO | Motor único de transição, CHECK de outcome | tests/Feature/ServiceOrders | EV-2.2 |
