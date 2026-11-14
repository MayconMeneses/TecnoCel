# Plano de implementação do Tecnocel

Plano incremental (§39, §42.17, parecer de arquitetura e decisões D-01 a D-22 / T-01 a T-12). **Não existe código ainda.** O plano é só proposta ordenada de trabalho; nada foi implementado. Fase 1 em detalhe: [plan/PHASE_1.md](plan/PHASE_1.md). Gates e testes: [TEST_PLAN.md](TEST_PLAN.md). Estado: [PROJECT_STATUS.md](PROJECT_STATUS.md).

Marcas: PROVÁVEL = sem fonte consultada hoje; DESCONHECIDO = verificar no lote.

## 1. Princípios

1. Não avançar de fase com gate crítico em FAIL ou BLOCKED (§39).
2. Nada além do pedido (§3): cada lote lista só o que o prompt ou uma decisão exige. Itens não pedidos que o parecer levantou ficam como pergunta ao dono.
3. Segurança antes de dados de negócio: tenancy e RLS (lote 1.2) vêm antes de qualquer tabela de negócio; autenticação e permissões antes de telas de negócio.
4. Lote pequeno, entregável e verificável. Cada lote termina com os gates comuns da seção 4 do TEST_PLAN.md e evidência registrada.
5. Commit, push, deploy e publicação só por pedido explícito do dono. A hospedagem é decidida no final (D-11).

## 2. Formato do lote

Cada lote declara: objetivo; arquivos e módulos; requisitos rastreados (IDs); testes; gate de aceite; dependências; se pode rodar em paralelo; riscos e desconhecidos. Os IDs foram escolhidos pela seção de origem em TRACE_*.md e precisam ser conferidos ao abrir o lote.

## 3. Regras de paralelismo

- Máximo de 5 executores ativos ao mesmo tempo (AGENTS global). O limite é teto, não meta.
- Dois lotes só rodam juntos se não escrevem nos mesmos arquivos nem dependem um do outro.
- **Arquivos compartilhados** têm um dono por vez e não são alterados por lotes paralelos: `composer.json`, `package.json`, `compose.yaml`, `bootstrap/app.php`, `routes/web.php`, `config/app.php` e as migrations de lotes que dependem da ordem. Cada domínio registra suas rotas em `routes/<dominio>.php`, incluído por uma linha no arquivo compartilhado, que o coordenador (ou o lote dono) aplica ao integrar.
- **Documentos de estado** (PROJECT_STATUS.md, TEST_EVIDENCE.md, TRACE_*.md, DECISIONS.md) são atualizados ao fechar cada lote por quem integra, não por executores em paralelo.
- Migrations de lotes paralelos usam carimbos de data e hora distintos e não alteram tabelas um do outro.
- Teste novo de um lote não pode depender de fixture de outro lote que ainda não foi integrado.

## 4. Visão geral

~~~mermaid
flowchart LR
  L11[1.1 Esqueleto + Docker + gates] --> L12a[1.2a Money]
  L11 --> L12b[1.2b Tenancy + RLS]
  L12b --> L13[1.3 Lojas + artisan]
  L13 --> L14[1.4 Fortify + MFA]
  L14 --> L15[1.5 Permissões + usuários]
  L11 --> L16a[1.6a Layout + nome]
  L15 --> L16b[1.6b Clientes + settings]
  L16a --> L16b
  L16b --> G1{{Gate F1}}
  G1 --> L21[2.1 OS e recebimento]
  L21 --> L22[2.2 Motor de estados]
  L21 --> L23[2.3 Anexos]
  L22 --> L24[2.4 Diagnóstico e técnico]
  L22 --> L25[2.5 Orçamento versionado]
  L25 --> L26[2.6 Aprovar e recusar]
  L24 --> L27[2.7 Execução e devoluções]
  L26 --> L27
  L27 --> L28[2.8 Entrega]
  L28 --> G2{{Gate F2}}
  G2 --> F3[Fase 3: financeiro e garantia]
  F3 --> F4[Fase 4: WhatsApp]
  F3 --> F5[Fase 5: relatórios]
  F4 --> F6[Fase 6: auditoria e produção]
  F5 --> F6
~~~

## 5. Fase 1 — Fundação

Resumo (detalhe em [plan/PHASE_1.md](plan/PHASE_1.md)).

| Lote | Objetivo | Depende de | Paralelo com |
| --- | --- | --- | --- |
| 1.1 | Esqueleto Laravel, Docker compose, papéis do banco, Pest, Larastan, Pint, auditorias, testes de higiene | Docker ligado pelo dono | nenhum |
| 1.2a | Classe `Money` em centavos | 1.1 | 1.2b |
| 1.2b | Tenancy, RLS e os testes de RLS | 1.1 | 1.2a |
| 1.3 | Lojas, comandos artisan de plataforma, `security_events` | 1.2b | spike T-12 (só leitura) |
| 1.4 | Fortify, TOTP, sessão em banco, cabeçalhos e CSP Report-Only | 1.3 | nenhum |
| 1.5 | Enums Role/Permission, usuários, MFA por permissão efetiva, criar 1º administrador | 1.4 | 1.6a |
| 1.6a | Layout responsivo e nome do produto em configuração | 1.1 | 1.5 |
| 1.6a (adição D-24) | Aviso de nova versão e botão Atualizar agora (REQ-D01 a REQ-D05); depende de T-12 (CSP/Alpine) para o script | 1.1, T-12 | 1.5 |
| 1.6b | Clientes e `store_settings` | 1.5, 1.6a | nenhum |
| 1.G | Gate da Fase 1 (todos os G1-xx) | 1.6b | nenhum |

## 6. Fase 2 — Assistência

Entra: recebimento e OS, anexos, motor de estados com eventos, diagnóstico, orçamento versionado, aprovação e recusa, execução, devoluções e entrega sem dinheiro (parecer, item 10). Decisões aplicadas: D-02, D-03 (abertura na Fase 3), D-05, D-06, D-14, D-15, D-16, D-21, T-08, T-09.

| Lote | Objetivo e módulos | Requisitos (conferir) | Testes e gate | Depende de | Paralelo com |
| --- | --- | --- | --- | --- | --- |
| 2.1 | `ServiceOrders`: modelo da OS, protocolo único por loja, recebimento (marca, modelo, IMEI, condições, acessórios, indicador de desbloqueio, nunca senha), listagem e busca | OS-001 a OS-006, OS-M01, DB-001 a DB-005 | IntakeTest, ProtocolConcurrencyTest, NoDevicePasswordColumn; G1-07 | 1.G | nenhum |
| 2.2 | Motor `TransitionServiceOrder`, constante de transições, `service_order_events` (P2), `version` e `request_key`, CHECK de `outcome` | OS-008 a OS-011, OS-D08, OS-D09, OS-D12, DB-008 | G2-01, G2-02, G2-09 | 2.1 | 2.3 |
| 2.3 | `Attachments`: upload com reprocessamento GD, armazenamento privado, URL assinada de 5 min, download registrado | OS-007, SEC-014, SEC-015, SEC-M03 | G2-07, G2-08 | 2.1 | 2.2 |
| 2.4 | Diagnóstico, atribuição de técnico, visibilidade do técnico (só OS atribuídas, sem valores) | OS-009, OS-D11 | G2-10 | 2.2 | 2.5 |
| 2.5 | `Quotes`: versões, itens, `Money`, gatilho de congelamento, revisão | OS-012, OS-013, DB-009 | G2-03 | 2.2 | 2.4 |
| 2.6 | Aprovar (canal, quem aprovou, funcionário que registrou) e recusar em um clique (só ator e hora) | OS-012 a OS-015, OS-D01, OS-D02, OS-D07 | G2-04, G2-05 | 2.5 | 2.4 |
| 2.7 | Execução: peça recebida e faltante, novo defeito, concluir (outcome repaired), devolver sem conserto, voltar para conserto, cancelar | OS-008 a OS-011, OS-D08, OS-D09, OS-D10 | G2-06 | 2.4, 2.6 | nenhum |
| 2.8 | Entrega: quem retirou, funcionário, data e hora; saldo pendente permitido; ponto de extensão para a garantia | OS-006, OS-010 | G2-09; critério 10 | 2.7 | nenhum |
| 2.G | Gate da Fase 2 | — | G2-01 a G2-10 | 2.8 | nenhum |

Notas: a constante de transições nasce completa no 2.2 (todas as ações), e os lotes 2.6 e 2.7 ligam as Actions a ela, para 2.4 e 2.5 não editarem o mesmo arquivo. Cancelar só de `recebido` ou `em_diagnostico`, com motivo e sem pagamento confirmado (T-08).

## 7. Fase 3 — Financeiro e garantias

Decisões: D-03, D-04, D-17, D-20, D-21, D-22, T-01, T-11.

| Lote | Objetivo e módulos | Requisitos | Testes e gate | Depende de | Paralelo com |
| --- | --- | --- | --- | --- | --- |
| 3.1 | `service_order_costs` (somente inserção, anulação por `voided_*`), custos e peças usadas | FIN-003, FIN-011, FIN-D03 | CostLedgerTest; G3-03 | 2.7 | 3.2 |
| 3.2 | `payments` (pagamento e estorno, chave de idempotência), `financial_adjustments`, pagamento só após aprovação | FIN-008, FIN-009, FIN-D14 a FIN-D16 | G3-01 a G3-04, G3-08 | 2.6 | 3.1 |
| 3.3 | Valor cobrado fixado na entrega, "a receber", view `service_order_financials` (`security_invoker`), fonte única de fórmulas | FIN-001, FIN-002, FIN-005, FIN-D10 a FIN-D12 | G3-05, G3-07 | 3.1, 3.2, 2.8 | nenhum |
| 3.4 | `Warranty`: garantia da OS consertada, datas separadas (conclusão, disponibilização, retirada, constatação, reclamação); prazo legal | OS-016 a OS-020 | G3-09 (BLOCKED até parecer jurídico, G-13) | 3.3 | nenhum |
| 3.5 | Retorno em garantia: `warranty_claims`, `OpenWarrantyReturn`, nova OS vinculada, cobertura registrada, valor zero | OS-021, OS-D04, OS-D05, FIN-D05, FIN-D06 | G3-06 | 3.4 | nenhum |
| 3.G | Gate da Fase 3 | — | G3-01 a G3-09 | 3.5 | nenhum |

## 8. Fase 4 — WhatsApp

Decisões: D-09, T-04. Gateway `fake` por padrão; envio real desligado até confirmar custo e ter credenciais.

| Lote | Objetivo e módulos | Requisitos | Testes e gate | Depende de | Paralelo com |
| --- | --- | --- | --- | --- | --- |
| 4.1 | Consentimentos (livro P2) e `customer_follow_ups` | REQ-034, OS-022 | G4-01 (parte), G4-07 | 2.8 | 4.2 |
| 4.2 | `whatsapp_accounts`, `whatsapp_templates`, token cifrado por loja, `FakeGateway`, contrato do cliente da Cloud API | REQ-032, REQ-033, REQ-035, REQ-M05, SEC-M02 | G4-05, G4-06 | 1.G | 4.1 |
| 4.3 | Webhook: assinatura, replay, idempotência, função `resolve_store_by_phone_number_id` | SEC-030, SEC-M06, DB-010 | G4-02, G4-03, G4-07 | 4.2 | nenhum |
| 4.4 | Envio por fila `database`, scheduler, pós-venda +7 dias, revalidação de consentimento, `list_active_store_ids` | REQ-036 a REQ-039, SEC-M05, QA-037 | G4-01, G4-04, G4-08 | 4.1, 4.3 | nenhum |
| 4.5 | Conexão real com a Meta (Tech Provider, Embedded Signup ou cadastro manual de token) | REQ-032, G-14 | G4-09 | BLOCKED: credenciais, verificação de negócio, custo oficial (D-09) | nenhum |
| 4.G | Gate da Fase 4 | — | G4-01 a G4-08 (G4-09 BLOCKED) | 4.4 | nenhum |

## 9. Fase 5 — Relatórios

Decisões: D-04, T-11. Catálogo de indicadores depende do dono (G-09).

| Lote | Objetivo e módulos | Requisitos | Testes e gate | Depende de | Paralelo com |
| --- | --- | --- | --- | --- | --- |
| 5.1 | Catálogo de indicadores aprovado pelo dono (sem código) | REQ-029 a REQ-031, G-09 | aprovação registrada | 3.G | 4.x |
| 5.2 | Consultas SQL por indicador na camada `Reports` (única a usar raw), filtros por período | REQ-M06, FIN-006 | G5-03 | 5.1 | nenhum |
| 5.3 | Telas mensal, anual e por período | REQ-029 | G5-04 | 5.2 | nenhum |
| 5.4 | Conciliação com os livros-razão; cada OS conta uma vez | FIN-D04 | G5-01, G5-02 | 5.3 | nenhum |
| 5.G | Gate da Fase 5 | — | G5-01 a G5-04 | 5.4 | nenhum |

## 10. Fase 6 — Auditoria e produção

Hospedagem fica para o final (D-11): nenhum lote anterior depende de provedor.

| Lote | Objetivo | Requisitos | Gate | Depende de |
| --- | --- | --- | --- | --- |
| 6.1 | Revisão de segurança completa e execução dos 19 cenários de ameaça com regressões | SEC-013, SEC-004 | G6-01 | 4.G, 5.G |
| 6.2 | CSP em bloqueio, ZAP baseline, Trivy | SEC-024, SEC-025, QA-038 | G6-02 a G6-04 | 6.1 |
| 6.3 | Auditoria e monitoramento: logs separados, alertas, centralização dos críticos | SEC-026, SEC-027, SEC-M04 | critério 21 | 6.1 |
| 6.4 | Backup cifrado independente, restauração, RLS após restaurar, restauração por loja; `BACKUP_RECOVERY.md` | SEC-021, SEC-M07, DB-M06, QA-022, QA-036, QA-M03 | G6-05, G6-06 | 6.1 |
| 6.5 | `INCIDENT_RESPONSE.md`, `DEPLOYMENT.md`, atualização e rollback | SEC-029, SEC-033, DB-011 | G6-07, G6-08 | 6.4 |
| 6.6 | Escolha de hospedagem (HOSTING_EVALUATION.md) e implantação em homologação | REQ-040, REQ-041, SEC-020 | G6-10 | 6.5 e decisão do dono |
| 6.7 | README final, treinamento e LGPD (contrato operador/controlador, retenção) | REQ-M08, SEC-028 | revisão jurídica | 6.5 |
| 6.G | Fechamento dos 30 critérios e relatório final | QA-001 a QA-030 | G6-09, G6-11 | tudo |

Paralelo na Fase 6: 6.2, 6.3 e 6.4 podem rodar juntos depois de 6.1, se não editarem os mesmos arquivos (6.2 mexe em middleware e cabeçalhos, 6.3 em `Audit`, 6.4 em `scripts/backup` e `docs/`).

## 11. Dependências externas ao código

| Item | Quem | Efeito se faltar |
| --- | --- | --- |
| Ligar o Docker Desktop | Dono | Lote 1.1 BLOCKED |
| Parecer jurídico sobre garantia (G-13), LGPD e incidentes (G-15) e retenção (G-16) | Dono / advogado | G3-09 BLOCKED; textos legais pendentes |
| Preço e regras oficiais da Meta (G-14); conta e verificação de negócio | Dono | Lote 4.5 BLOCKED; pós-venda desligado |
| Catálogo de indicadores (G-09) | Dono | Lote 5.1 não fecha |
| Escopo do MVP: entrega parcial F1 a F3 antes do restante? (G-12) | Dono | Define ponto de uso real |
| Hospedagem (D-11) | Dono | Lote 6.6 |
| Confirmação de suposições de PERMISSIONS_MATRIX.md seção 9 | Dono | Ajustes no lote 1.5 |

## 12. Ajustes em relação ao roteiro pedido

1. A tabela `security_events` nasce no lote 1.3 (e não no 1.4), porque D-13 exige auditar o ciclo de vida da loja desde os primeiros comandos.
2. A obrigatoriedade de MFA por permissão efetiva é aplicada no 1.5, quando a permissão existe. O 1.4 entrega TOTP, códigos de recuperação e confirmação de senha.
3. O comando de criar o primeiro administrador fica no 1.5 (precisa de usuários e papéis); criar, suspender e reativar loja ficam no 1.3.
4. O lote 1.2 foi dividido em 1.2a e 1.2b e o 1.6 em 1.6a e 1.6b para permitir trabalho paralelo sem arquivos em comum.
5. A decisão do Alpine com CSP (T-12) é tomada no início do 1.4, onde nascem as primeiras telas Livewire.
