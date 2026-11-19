# Rastreabilidade QA — Qualidade, testes e aceitação

Categoria QA. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| QA-001 | 40.1 | Critério de aceitação: Proprietário e funcionários acessam conforme permissões | F6 | PENDENTE |  |  |  |
| QA-002 | 40.2 | Critério de aceitação: Computadores, celulares e tablets suportados | F6 | PENDENTE |  |  |  |
| QA-003 | 40.3 | Critério de aceitação: Clientes podem ser cadastrados | F6 | PENDENTE |  |  |  |
| QA-004 | 40.4 | Critério de aceitação: Aparelhos podem ser recebidos | F6 | PENDENTE |  |  |  |
| QA-005 | 40.5 | Critério de aceitação: OS podem ser abertas | F6 | PENDENTE |  |  |  |
| QA-006 | 40.6 | Critério de aceitação: Orçamentos possuem versões | F6 | PENDENTE |  |  |  |
| QA-007 | 40.7 | Critério de aceitação: Aprovações são registradas | F6 | PENDENTE |  |  |  |
| QA-008 | 40.8 | Critério de aceitação: Serviços e custos são controlados | F6 | PENDENTE |  |  |  |
| QA-009 | 40.9 | Critério de aceitação: Pagamentos parciais funcionam | F6 | PENDENTE |  |  |  |
| QA-010 | 40.10 | Critério de aceitação: Entregas identificam responsáveis | F6 | PENDENTE |  |  |  |
| QA-011 | 40.11 | Critério de aceitação: Garantias respeitam a legislação | F6 | PENDENTE |  |  |  |
| QA-012 | 40.12 | Critério de aceitação: Retornos vinculados à OS original | F6 | PENDENTE |  |  |  |
| QA-013 | 40.13 | Critério de aceitação: WhatsApp funciona pela API oficial | F6 | PENDENTE |  |  |  |
| QA-014 | 40.14 | Critério de aceitação: Consentimentos são respeitados | F6 | PENDENTE |  |  |  |
| QA-015 | 40.15 | Critério de aceitação: Webhooks são validados | F6 | PENDENTE |  |  |  |
| QA-016 | 40.16 | Critério de aceitação: Mensagens duplicadas são evitadas | F6 | PENDENTE |  |  |  |
| QA-017 | 40.17 | Critério de aceitação: Relatórios refletem dados reais | F6 | PENDENTE |  |  |  |
| QA-018 | 40.18 | Critério de aceitação: Permissões validadas no servidor | F6 | PENDENTE |  |  |  |
| QA-019 | 40.19 | Critério de aceitação: Anexos protegidos | F6 | PENDENTE |  |  |  |
| QA-020 | 40.20 | Critério de aceitação: Banco inacessível publicamente | F6 | PENDENTE |  |  |  |
| QA-021 | 40.21 | Critério de aceitação: Auditoria funcionando | F6 | PENDENTE |  |  |  |
| QA-022 | 40.22 | Critério de aceitação: Backups independentes restauráveis | F6 | CONCLUÍDO | Backup restaurado em banco separado com impressão digital idêntica (30 tabelas, 23 políticas, 28 gatilhos) e fotos idênticas | scripts/backup/drill.sh | EV-6.4 |
| QA-023 | 40.23 | Critério de aceitação: Atualizações com plano de rollback | F6 | PENDENTE |  |  |  |
| QA-024 | 40.24 | Critério de aceitação: Incidentes com procedimento | F6 | PENDENTE |  |  |  |
| QA-025 | 40.25 | Critério de aceitação: Testes críticos aprovados | F6 | PENDENTE |  |  |  |
| QA-026 | 40.26 | Critério de aceitação: Revisões de segurança documentadas | F6 | PENDENTE |  |  |  |
| QA-027 | 40.27 | Critério de aceitação: Sem God Files (verificado por comando, p.ex. contagem de linhas e responsabilidades) | F6 | EM ANDAMENTO | limite de 300 linhas com exceções justificadas | tests/Unit/Hygiene | EV-2026-11-13-01; EV-1.2b |
| QA-028 | 40.28 | Critério de aceitação: Escopo implementado igual ao aprovado | F6 | PENDENTE |  |  |  |
| QA-029 | 40.29 | Critério de aceitação: Sem vulnerabilidades críticas/altas conhecidas sem tratamento e aprovação formal | F6 | PENDENTE |  |  |  |
| QA-030 | 40.30 | Critério de aceitação: Evidências de funcionamento e segurança disponíveis | F6 | PENDENTE |  |  |  |
| QA-031 | 35 | Cada requisito com ID (REQ, SEC, DB, FIN, OS, QA) ligado a implementação, teste e evidência; manter estado, responsável, prioridade, resultado, pendências e aprovação | Transv. | PENDENTE |  |  |  |
| QA-032 | 35 | Definition of Done: requisito atendido, código implementado e revisado, segurança avaliada, testes e regressões executados, documentação atualizada, evidências registradas; tela visual não basta | Transv. | PENDENTE |  |  |  |
| QA-033 | 7 | Suítes de teste organizadas em tests/Unit, Feature, Browser e Security | F1 | EM ANDAMENTO | tests/{Unit,Feature,Security} (Browser a partir do 1.6a) | phpunit.xml com suítes registradas | EV-2026-11-13-01 |
| QA-034 | 20.2 | Testes de segurança cobrem IDOR/BOLA, mass assignment, CSRF, XSS, injeção e escalação de privilégios | F6 | PENDENTE |  |  |  |
| QA-035 | 34 | Cada correção de erro cria ou atualiza teste de regressão | Transv. | PENDENTE |  |  |  |
| QA-036 | 30 | Teste mensal de restauração de backup em ambiente separado, com resultado documentado; metas RPO 1 h e RTO 4 h tratadas como objetivos | F6 | EM ANDAMENTO | Procedimento e registro mensal em BACKUP_RECOVERY.md; RTO medido 16 s na base de teste; RPO depende do agendamento (6.6); ambiente separado de produção: BLOCKED (6.6) | scripts/backup/drill.sh | EV-6.4 |
| QA-037 | 18 | Testes de idempotência de filas/mensagens e de reexecução do agendador | F4 | EM ANDAMENTO | Agendador rodado de novo não duplica; mensagem assumida por um worker | tests/Feature/WhatsApp/AfterSalesSendingTest | EV-4.4 |
| QA-038 | 27 | CSP validada em Report-Only antes do bloqueio | F1 | CONCLUÍDO | Report-Only nos lotes 1.4 a 6.1; bloqueio no 6.2 com os testes de navegador falhando a qualquer violação | tests/Browser/helpers/fixtures.js; Security/Auth/SecurityHeadersTest | EV-6.2 |
| QA-M01 | — | Testes automatizados de isolamento: usuário da loja A não lê, altera, baixa nem lista dados da loja B (HTTP, Livewire, jobs, webhooks, relatórios). DERIVADO: multiempresa. | F1 | PENDENTE |  |  |  |
| QA-M02 | 23 | Testes de RLS: papel da aplicação sem BYPASSRLS, sem contexto retorna zero linhas, contexto trocado entre requisições/jobs não vaza. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | tests/Security/Rls | RlsIsolationTest; RlsContextLeakTest; RlsCatalogTest | EV-1.2b |
| QA-M03 | 30 | Teste de restauração granular de uma loja. DERIVADO: multiempresa. | F6 | CONCLUÍDO | Restauração de uma loja testada: igual à origem em 22 tabelas, outra loja inalterada, nenhuma loja a mais, fotos só da loja | scripts/backup/drill.sh (passo 7) | EV-6.4 |
| QA-D01 | — | Versão do navegador igual à publicada: nenhum aviso aparece. DERIVADO: decisão D-24 (REQ-D01, REQ-D02). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Browser/specs/versao.spec.js | EV-L1.6a-01 |
| QA-D02 | — | Versão publicada nova: o aviso "Nova versão do Tecnocel disponível" aparece ao abrir e, com a aba aberta, após a checagem periódica. DERIVADO: decisão D-24 (REQ-D01, REQ-D03). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Browser/specs/versao.spec.js | EV-L1.6a-01 |
| QA-D03 | — | O botão "Atualizar agora" recarrega a página e o aviso some na versão nova. DERIVADO: decisão D-24 (REQ-D02). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Browser/specs/versao.spec.js | EV-L1.6a-01 |
| QA-D04 | — | Formulário com alteração não salva: o botão pede confirmação; cancelar mantém os dados; sem alteração, recarrega direto. DERIVADO: decisão D-24 (REQ-D04). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Browser/specs/versao.spec.js | EV-L1.6a-01 |
| QA-D05 | — | O endpoint de versão responde sem sessão, devolve só o número da versão (sem dados de loja, usuário ou ambiente), com cache curto e limite de taxa; funciona sob a CSP adotada. DERIVADO: decisão D-24 (REQ-D05). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Security/Version/VersionEndpointTest.php; tests/Browser/specs/versao.spec.js | EV-L1.6a-01 |
| QA-D06 | — | Aviso e botão utilizáveis em 375 px: sem rolagem horizontal, alvo de toque adequado, foco por teclado e leitor de tela. DERIVADO: decisão D-24 (REQ-D01). | F1 | PASS | Aviso de versão (lote 1.6a) | tests/Browser/specs/versao.spec.js, viewports.spec.js, teclado.spec.js | EV-L1.6a-01 |
