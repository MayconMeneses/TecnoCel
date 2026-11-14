# Rastreabilidade REQ — Requisitos gerais e funcionais

Categoria REQ. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| REQ-001 | 2.1 | Fluxo principal: Recebimento, Cadastro, Diagnóstico, Orçamento, Aprovação, Conserto, Finalização, Entrega, Garantia, Pós-venda | F2 | PENDENTE |  |  |  |
| REQ-002 | 2.2 | Arquitetura preparada para estoque, vendas, compras, fornecedores, financeiro geral e novas unidades, sem desenvolver esses módulos | F1 | PENDENTE |  |  |  |
| REQ-003 | 3 | Não implementar telas, tabelas, campos, integrações ou recursos não solicitados; expansão de escopo exige justificativa e aprovação | Transv. | PENDENTE |  |  |  |
| REQ-004 | 3 | Antes de cada implementação, responder às 7 perguntas de necessidade (problema, requisito, solicitado, necessário, mais simples, custo/risco, interferência) | Transv. | PENDENTE |  |  |  |
| REQ-005 | 3.1 | Sem dashboards, configurações, APIs, pacotes, integrações ou abstrações sem finalidade; não coletar dados desnecessários | Transv. | PENDENTE |  |  |  |
| REQ-006 | 4 | Aplicar KISS, DRY, YAGNI, SOLID, alta coesão e baixo acoplamento; interface simples para funcionários | Transv. | PENDENTE |  |  |  |
| REQ-007 | 5 | Proibido God Files/Objects (classes, controllers, services, models, componentes Livewire, jobs, helpers); responsabilidade por operação (criar OS, aprovar orçamento etc.) | Transv. | PENDENTE |  |  |  |
| REQ-008 | 5.1 | Revisão avalia tamanho, responsabilidades, dependências, complexidade, duplicação e testabilidade; refatorar com testes de regressão | Transv. | PENDENTE |  |  |  |
| REQ-009 | 6 | Stack: PHP, Laravel, Livewire, Blade, Tailwind, JavaScript/Alpine.js, PostgreSQL; Node apenas para ferramentas de frontend | F1 | EM ANDAMENTO | composer.json, package.json (Livewire, Tailwind e Alpine entram nos lotes que os usam) | tests/Unit/Architecture | EV-2026-11-13-01 |
| REQ-010 | 6 | Sem outras linguagens/frameworks nem backend Node independente sem justificativa | F1 | EM ANDAMENTO | só PHP/Laravel; Node apenas para ferramentas de frontend | tests/Unit/Architecture | EV-2026-11-13-01 |
| REQ-011 | 6.1 | Política de versões: documentação oficial, versão estável com suporte, CVE/GHSA, changelog, compatibilidade, testes, decisão documentada; manter composer.lock e package-lock.json; auditar transitivas | F1 | EM ANDAMENTO | composer.lock, package-lock.json; versões em research/VERSIONS.md | composer audit; npm audit | EV-2026-11-13-01 |
| REQ-012 | 7 | Monólito Modular, sem microsserviços; organização por domínios (Clientes, Assistência, OS, Orçamentos, Financeiro, Garantias, WhatsApp, Pós-venda, Relatórios, Administração) | F1 | EM ANDAMENTO | monólito modular: app/Domain, app/Support | tests/Unit/Architecture | EV-2026-11-13-01 |
| REQ-013 | 7 | Regras críticas, cálculos financeiros definitivos e segurança no backend, nunca na interface | Transv. | PENDENTE |  |  |  |
| REQ-014 | 7 | Estrutura de diretórios conforme necessidade efetiva (app/, database/, resources/, routes/, tests/Unit-Feature-Browser-Security, docs/) | F1 | EM ANDAMENTO | estrutura app/, database/, resources/, routes/, tests/ | tests/Unit/Architecture | EV-2026-11-13-01 |
| REQ-015 | 8 | Interface responsiva para computador, smartphone e tablet | F1 | PENDENTE |  |  |  |
| REQ-016 | 8 | Navegação simples, formulários objetivos, validação, mensagens claras, feedback das operações, acessibilidade, identidade visual consistente | F1 | EM ANDAMENTO | Parcial: telas de login, TOTP e troca de senha em Blade (lote 1.4); Livewire no 1.5 | Feature/Auth/LoginTest | EV-L1.4-01 |
| REQ-017 | 8 | Testar resoluções diferentes | F6 | PENDENTE |  |  |  |
| REQ-018 | 8 | PWA só se melhorar a experiência; se existir, proteger sessões e dados; sem offline para operações críticas | F1 | PENDENTE |  |  |  |
| REQ-019 | 9 | Três perfis iniciais: Administrador/Proprietário, Atendente, Técnico, com as capacidades listadas | F1 | PENDENTE |  |  |  |
| REQ-020 | 9 | Administrador/Proprietário: usuários, configurações, financeiro, relatórios, operações, históricos, ações administrativas autorizadas | F1 | PENDENTE |  |  |  |
| REQ-021 | 9 | Atendente: clientes, abrir OS, registrar aparelhos, consultar OS autorizadas, atendimento, comunicações autorizadas, entregas conforme permissão | F1 | PENDENTE |  |  |  |
| REQ-022 | 9 | Técnico: OS atribuídas ou autorizadas, diagnósticos, serviços, peças, etapas técnicas | F1 | PENDENTE |  |  |  |
| REQ-023 | 9 | Acumulação de funções por usuário quando necessária | F1 | PENDENTE |  |  |  |
| REQ-024 | 9 | Matriz de permissões implementada (docs/PERMISSIONS_MATRIX.md) | F1 | PENDENTE |  |  |  |
| REQ-025 | 10 | Cliente: nome, telefone, WhatsApp, data de cadastro, observações | F1 | PENDENTE |  |  |  |
| REQ-026 | 10 | Clientes: cadastro, consulta, pesquisa, histórico de OS, preferências de comunicação | F1 | PENDENTE |  |  |  |
| REQ-027 | 10 | Evitar duplicidade de clientes | F1 | PENDENTE |  |  |  |
| REQ-028 | 10 | Não exigir CPF ou endereço sem necessidade | F1 | PENDENTE |  |  |  |
| REQ-029 | 16 | Relatórios mensais, anuais e por período | F5 | PENDENTE |  |  |  |
| REQ-030 | 16 | Relatórios com: aparelhos recebidos/entregues, OS abertas/concluídas/canceladas, serviços, clientes atendidos, custos, faturamento, recebimentos, pendências, resultado bruto, retornos em garantia | F5 | PENDENTE |  |  |  |
| REQ-031 | 16 | Cada indicador usa a data real do evento; não confundir recebimento, conclusão e entrega | F5 | PENDENTE |  |  |  |
| REQ-032 | 17 | WhatsApp exclusivamente pela API oficial da Meta; sem automação não oficial | F4 | PENDENTE |  |  |  |
| REQ-033 | 17 | Envio automatizado, acompanhamento, notificações autorizadas, webhooks, histórico, status, filas, retentativas, idempotência, proteção de tokens, controle de consentimento | F4 | PENDENTE |  |  |  |
| REQ-034 | 17.1 | Pós-venda: ao registrar entrega, checar preferências e consentimento, criar tarefa para 7 dias depois, reverificar elegibilidade no envio, usar modelo aprovado, fila, registrar ID, processar webhook, atualizar situação | F4 | PENDENTE |  |  |  |
| REQ-035 | 17.1 | Não enviar sem consentimento ou condição válida; prevenir duplicatas; registrar falhas; tentativas controladas e falha definitiva | F4 | PENDENTE |  |  |  |
| REQ-036 | 17.1 | Respeitar regras vigentes da Meta (janelas de atendimento, templates, categorias, comunicações iniciadas pela empresa) | F4 | PENDENTE |  |  |  |
| REQ-037 | 17.1 | Registrar solicitações de interrupção de comunicações (opt-out) | F4 | PENDENTE |  |  |  |
| REQ-038 | 18 | Filas e agendador do Laravel; começar com fila no PostgreSQL se adequada; sem Redis sem necessidade | F4 | PENDENTE |  |  |  |
| REQ-039 | 18 | Scheduler, jobs, tentativas, backoff, locks, idempotência, registro de falhas, reprocessamento; agendamentos sobrevivem a reinício e reexecução sem duplicar | F4 | PENDENTE |  |  |  |
| REQ-040 | 24, 24.1 | Avaliar Hostinger VPS (CPU, RAM, disco, rede, região, SO, acesso, tráfego, backup, preço, renovação, responsabilidades) sem escolher só pelo menor preço | F0 | PENDENTE |  |  |  |
| REQ-041 | 25 | Comparar custo total com alternativas (AWS como comparação); preços só de fornecedor, com moeda, região, renovação e custos extras | F0 | PENDENTE |  |  |  |
| REQ-042 | 36 | Descobrir Skills e MCPs; antes de adicionar dependência checar origem, licença, manutenção, vulnerabilidades, transitivas, compatibilidade e justificativa | Transv. | PENDENTE |  |  |  |
| REQ-043 | 37 | Informações atuais com documentação oficial, data e fonte; distinguir fato e hipótese; auditorias abrangentes buscam ~30 fontes quando viável | F0 | PENDENTE |  |  |  |
| REQ-044 | 38 | Manter os 18 documentos obrigatórios (AGENTS.md, README, PROJECT_STATUS, ARCHITECTURE, DATABASE_SCHEMA, SECURITY_BASELINE, THREAT_MODEL, PERMISSIONS_MATRIX, FINANCIAL_RULES, WARRANTY_RULES, WHATSAPP_INTEGRATION, INCIDENT_RESPONSE, BACKUP_RECOVERY, HOSTING_EVALUATION, REQUIREMENTS_TRACEABILITY, TEST_EVIDENCE, DECISIONS, DEPLOYMENT) compatíveis com o código | Transv. | PENDENTE |  |  |  |
| REQ-045 | 39 | Seguir as 6 fases em ordem sem avançar ignorando problemas críticos | Transv. | PENDENTE |  |  |  |
| REQ-046 | 41 | Consultar docs/repositório antes de alterar; atualizar PROJECT_STATUS.md ao fim de cada etapa; resumo de continuidade | Transv. | PENDENTE |  |  |  |
| REQ-047 | 42 | Executar os 17 passos da primeira ordem (ler, examinar, skills, MCPs, versões, CVEs, hospedagem, custos, arquitetura, banco, permissões, ameaças, WhatsApp, testes, decisões, plano incremental) | F0 | PENDENTE |  |  |  |
| REQ-048 | 42 | Não modificar produção sem autorização; não presumir infraestrutura funcionando sem comprovação | Transv. | PENDENTE |  |  |  |
| REQ-M01 | — | Entidade loja (store): toda linha operacional pertence a exatamente uma loja; sistema único atende várias lojas. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | Store, tabela stores, BelongsToStore, StoreStatusGuard | Security/Tenancy/BelongsToStoreTest, SuspendedStoreTest | EV-L1.3-01 |
| REQ-M02 | — | Loja ativa derivada da sessão autenticada no servidor, nunca de parâmetro livre. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | Loja da sessão autenticada: SetStoreContext (Authenticate antes dele, via prependToPriorityList em bootstrap/app.php); loja inválida responde 403 | Security/Auth/SessionIsolationTest; RlsContextLeakTest (RLS-05) | EV-L1.4-01 |
| REQ-M03 | — | Cada usuário vinculado a uma loja; perfis (Administrador, Atendente, Técnico) valem dentro da loja. DERIVADO: multiempresa. Ver GAPS G-01. | F1 | EM ANDAMENTO | Tabela users com store_id e e-mail único global; login pelo find_login_by_email; papéis em user_roles no lote 1.5 | Security/Auth/LoginFunctionTest; Feature/Auth/LoginTest | EV-L1.4-01 |
| REQ-M04 | — | Cadastro/ativação/suspensão de lojas e do primeiro administrador por operador da plataforma (papel fora do §9). Depende de decisão. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | Comandos artisan de loja em app/Console/Commands/Platform (1o administrador pendente, lote 1.5) | Feature/Platform/StoreCommandsTest | EV-L1.3-01 |
| REQ-M05 | 17 | Credenciais e número WhatsApp por loja; templates e webhooks roteados pela loja. DERIVADO: multiempresa. Ver GAPS G-01. | F4 | PENDENTE |  |  |  |
| REQ-M06 | 16 | Todos os relatórios restritos à loja do usuário. DERIVADO: multiempresa. | F5 | PENDENTE |  |  |  |
| REQ-M07 | — | Nome do sistema (Tecnocel) e marca lidos de configuração central; dados da loja (nome, contato) lidos das configurações da loja. DERIVADO: multiempresa. | F1 | PENDENTE |  |  |  |
| REQ-M08 | 29 | Tecnocel como operador e loja como controladora: contrato de tratamento, termos de uso e política de privacidade por loja. DERIVADO: multiempresa. | F6 | PENDENTE |  |  |  |
| REQ-D01 | — | Ao abrir o sistema com versão do navegador diferente da publicada, mostrar aviso discreto "Nova versão do Tecnocel disponível". DERIVADO: decisão D-24. | F1 | PENDENTE |  |  |  |
| REQ-D02 | — | Botão "Atualizar agora" no aviso recarrega a página com a versão nova; sem aviso quando já está na versão atual. DERIVADO: decisão D-24. | F1 | PENDENTE |  |  |  |
| REQ-D03 | — | Checagem periódica da versão com a aba aberta (ao voltar o foco e a cada poucos minutos), para quem não recarrega. DERIVADO: decisão D-24. | F1 | PENDENTE |  |  |  |
| REQ-D04 | — | Proteção de formulário não salvo: com alteração pendente, o botão Atualizar pede confirmação antes de recarregar; sem atualização automática sem clique. DERIVADO: decisão D-24. | F1 | PENDENTE |  |  |  |
| REQ-D05 | — | Versão vem de configuração central gerada na implantação (APP_VERSION/tag de release), nunca digitada pelo usuário; a checagem não exige login e não expõe além do número da versão. DERIVADO: decisão D-24. | F1 | PENDENTE |  |  |  |
