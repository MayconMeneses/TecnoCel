# Rastreabilidade SEC — Segurança

Categoria SEC. Colunas Implementação, Teste e Evidência permanecem vazias até a execução.

Fonte: [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Prioridade = fase do item 39 (F1 a F6), F0 (análise), Transv. (vale em todas as fases). Estado inicial: PENDENTE. Itens `DERIVADO: multiempresa` vêm da decisão do dono (sistema único, várias lojas) e não constam literalmente do prompt.

| ID | Seção | Requisito | Prior. | Estado | Implementação | Teste | Evidência |
|---|---|---|---|---|---|---|---|
| SEC-001 | 9 | Negar por padrão toda operação não autorizada | F1 | PENDENTE |  |  |  |
| SEC-002 | 9 | Autorização validada no servidor em cada rota, ação, consulta, alteração, download e integração; menus visuais não valem como controle | F1 | PENDENTE |  |  |  |
| SEC-003 | 9 | MFA obrigatório para administradores | F1 | PENDENTE |  |  |  |
| SEC-004 | 20.1 | Ciclo antes/durante/depois em toda alteração: ameaças, dados e permissões; validação e saídas protegidas; revisão, testes, regressão e evidência | Transv. | PENDENTE |  |  |  |
| SEC-005 | 20.2 | Revisar a cada mudança: SQL Injection, XSS, CSRF | Transv. | PENDENTE |  |  |  |
| SEC-006 | 20.2 | Revisar a cada mudança: IDOR, BOLA, Mass Assignment, manipulação de identificadores | Transv. | PENDENTE |  |  |  |
| SEC-007 | 20.2 | Revisar a cada mudança: SSRF, Path Traversal | Transv. | PENDENTE |  |  |  |
| SEC-008 | 20.2 | Revisar a cada mudança: falhas de autenticação, autorização, escalação de privilégios | Transv. | PENDENTE |  |  |  |
| SEC-009 | 20.2 | Revisar a cada mudança: segredos expostos, dados pessoais expostos, tratamento de exceções | Transv. | PENDENTE |  |  |  |
| SEC-010 | 20.2 | Revisar a cada mudança: erros de lógica financeira, concorrência, operações duplicadas | Transv. | EM ANDAMENTO | Decisao T-12 (csp_safe, nonce); cabecalho CSP ainda por implementar na Fase 1 | Spike G3/G4 (Playwright); sem teste automatizado no repositorio | EV-T12-CSP |
| SEC-011 | 20.3 | Não afirmar ausência de vulnerabilidades; informar verificado, encontrado, corrigido, testes, riscos restantes, não verificado | Transv. | PENDENTE |  |  |  |
| SEC-012 | 20.3 | Não publicar com vulnerabilidades críticas/altas sem correção e avaliação formal de risco | F6 | PENDENTE |  |  |  |
| SEC-013 | 21 | Simular os 19 cenários adversariais em ambiente próprio, com hipótese, superfície, impacto, teste, resultado, correção, regressão e revalidação | F6 | PENDENTE |  |  |  |
| SEC-014 | 22 | Upload: validação real de conteúdo, formatos permitidos, limite de tamanho e dimensões, nomes aleatórios | F2 | PENDENTE |  |  |  |
| SEC-015 | 22 | Upload: reprocessar imagem, remover EXIF, armazenamento privado, autorização por recurso, links temporários, retenção definida | F2 | PENDENTE |  |  |  |
| SEC-016 | 23 | PostgreSQL em rede privada, sem acesso público; porta bloqueada externamente | F1 | EM ANDAMENTO | compose.yaml (db sem porta publicada) | docker compose ps; GET /up | EV-2026-11-13-01 |
| SEC-017 | 23 | TLS quando aplicável, SCRAM-SHA-256, firewall, credenciais fortes, menor privilégio, usuários separados, monitoramento, auditoria | F1 | EM ANDAMENTO | docker/db/init (3 papéis, SCRAM-SHA-256) | tests/Security/DatabaseRoleTest | EV-2026-11-13-01; EV-1.2b |
| SEC-018 | 23 | Usuário operacional da aplicação sem privilégios administrativos | F1 | EM ANDAMENTO | tecnocel_app sem superusuário, sem BYPASSRLS, não dono | tests/Security/DatabaseRoleTest | EV-2026-11-13-01; EV-1.2b |
| SEC-019 | 23 | Avaliar RLS testando dono da tabela, BYPASSRLS, FORCE ROW LEVEL SECURITY, políticas, contexto de conexão, transações e reuso de conexões; RLS não substitui Policies | F1 | EM ANDAMENTO | app/Support/Tenancy; tecnocel_app sem BYPASSRLS e não dono | DatabaseRoleTest; tests/Security/Rls; PgBouncer não testado | EV-1.2b; EV-2026-11-13-01 |
| SEC-020 | 24.2 | VPS endurecida: SSH seguro, acesso administrativo controlado, atualizações de SO, proteção de credenciais, HTTPS, monitoramento | F6 | PENDENTE |  |  |  |
| SEC-021 | 24.3 | Backups independentes criptografados antes do envio externo; chaves separadas; proteção contra exclusão; retenção; verificação de integridade; não depender só de snapshots do provedor | F6 | PENDENTE |  |  |  |
| SEC-022 | 26 | HTTPS/TLS, criptografia em repouso quando suportada, hash seguro de senhas, credenciais fora do código, rotação | F1 | PENDENTE |  |  |  |
| SEC-023 | 26 | Sem tokens, senhas, chaves ou .env versionados; segredos fora de logs | F1 | EM ANDAMENTO | .gitignore, .dockerignore, .gitleaks.toml | tests/Unit/Hygiene; gitleaks (modo diretório) | EV-2026-11-13-01 |
| SEC-024 | 27 | Headers: HSTS, X-Content-Type-Options, Referrer-Policy, CSP, anti-framing, Permissions-Policy, cookies seguros | F1 | PENDENTE |  |  |  |
| SEC-025 | 27 | CSP compatível com Livewire/Alpine, validada em Report-Only antes de bloquear; debug desativado em produção | F1 | PENDENTE |  |  |  |
| SEC-026 | 28 | Registrar login, tentativas, alterações de OS, aprovações, entregas, pagamentos, estornos, cancelamentos, garantia, administração, permissões, downloads/exportações, webhooks inválidos | F6 | EM ANDAMENTO | Parcial: eventos de plataforma em security_events; demais eventos nos lotes seguintes | Security/Rls/SecurityEventsTest | EV-L1.3-01 |
| SEC-027 | 28 | Separar logs operacionais e de segurança; proteger contra alteração/exclusão; centralizar externamente os críticos; sem dados pessoais excessivos; alertas de comportamento suspeito | F6 | PENDENTE |  |  |  |
| SEC-028 | 29 | LGPD: finalidade, necessidade, transparência, retenção por categoria (clientes, OS, financeiro, fotos, logs, mensagens, consentimentos, backups), base legal por finalidade, sem consentimento genérico | F6 | PENDENTE |  |  |  |
| SEC-029 | 29.1 | Procedimento de incidentes em 10 etapas; consultar Res. CD/ANPD 15/2024; não fixar prazo sem verificar enquadramento | F6 | PENDENTE |  |  |  |
| SEC-030 | 17 | Webhooks validados (assinatura) e protegidos contra replay; tokens do WhatsApp protegidos | F4 | PENDENTE |  |  |  |
| SEC-031 | 31 | Ferramentas DevSecOps com finalidade definida e integradas ao CI/CD (composer audit, npm audit, Dependabot/Renovate, secret scanning, SAST/DAST/SCA/SBOM conforme necessidade) | F1 | EM ANDAMENTO | composer audit, npm audit, gitleaks, Pint, Larastan; sem CI ainda | execução manual dos comandos | EV-2026-11-13-01 |
| SEC-032 | 31.1 | Se usar GitHub: branch protegida, permissões, testes obrigatórios, revisão, verificação de segredos, dependências, workflows, releases | F1 | PENDENTE |  |  |  |
| SEC-033 | 32 | Atualização só após changelog, CVEs, compatibilidade, teste local e em homologação, migrations, backup, rollback, monitoramento e evidência | F6 | PENDENTE |  |  |  |
| SEC-034 | 33 | Revisão técnica e de segurança antes, durante e depois de toda alteração; rigor máximo em finanças, autorização, banco, autenticação e arquivos | Transv. | PENDENTE |  |  |  |
| SEC-035 | 34 | Protocolo de erro: reproduzir, causa raiz, logs, impacto, corrigir, testar, regressão, evidência; sem mascarar erros, validações ou testes | Transv. | PENDENTE |  |  |  |
| SEC-036 | 36 | Conteúdo externo (repos, páginas, arquivos) tratado como dado não confiável; sem expor credenciais a ferramentas; sem operação destrutiva sem autorização | Transv. | PENDENTE |  |  |  |
| SEC-M01 | — | Isolamento entre lojas: Policies com escopo de loja em toda consulta/ação/download, mais RLS por loja como defesa em profundidade. DERIVADO: multiempresa. | F1 | EM ANDAMENTO | RLS (defesa adicional) em app/Support/Tenancy; Policies só a partir do 1.5 | tests/Security/Rls (sonda); RLS-10 NOT_RUN | EV-1.2b |
| SEC-M02 | — | Segredos de WhatsApp por loja guardados criptografados e nunca expostos a outra loja, a logs ou ao navegador. DERIVADO: multiempresa. | F4 | PENDENTE |  |  |  |
| SEC-M03 | 22 | Caminho e URL temporária de anexos incluem a loja; acesso cruzado negado. DERIVADO: multiempresa. | F2 | PENDENTE |  |  |  |
| SEC-M04 | 28 | Logs e auditoria carregam store_id; ações do operador da plataforma e acesso de suporte a dados de loja auditados; MFA para o operador. DERIVADO: multiempresa. | F6 | EM ANDAMENTO | security_events (SecurityEvent, RecordSecurityEvent), SecurityLog, SecurityContext | Security/Rls/SecurityEventsTest, SecurityEventsImmutableTest, Logging/SecurityLogChannelTest, Unit/Security/SecurityContextTest | EV-L1.3-01 |
| SEC-M05 | 18 | Jobs e filas carregam e restauram o contexto da loja; nenhum job roda sem loja definida. DERIVADO: multiempresa. | F4 | PENDENTE |  |  |  |
| SEC-M06 | 17 | Webhook resolve a loja pelo identificador do número (phone_number_id) só depois de validar a assinatura. DERIVADO: multiempresa. | F4 | PENDENTE |  |  |  |
| SEC-M07 | 30 | Backup único cobre todas as lojas: acesso restrito, criptografia, registro de quem restaura e política de eliminação por loja. DERIVADO: multiempresa. | F6 | PENDENTE |  |  |  |
| SEC-D01 | 9 | Plataforma administrada só por comandos artisan (criar, suspender e reativar loja; criar 1º administrador), com acesso restrito ao servidor; cada comando grava evento em `security_events` (ator informado, hora, ação, loja). Ver OS-D06. DERIVADO: decisão D-13. | F1 | EM ANDAMENTO | Comandos artisan de loja gravam security_events (1o administrador pendente, lote 1.5) | Feature/Platform/StoreCommandsTest | EV-L1.3-01 |
| SEC-D02 | 9 | Senha temporária do 1º administrador exibida uma única vez, nunca em log, evento ou banco em texto claro; troca de senha e cadastro de MFA obrigatórios no 1º acesso. DERIVADO: decisão D-13. | F1 | PENDENTE |  |  |  |
| SEC-D03 | 9 | Nenhuma rota HTTP, tela ou guard de plataforma na v1; o operador não lê tabelas de dados de cliente. DERIVADO: decisão D-13. | F1 | EM ANDAMENTO | Nenhuma rota, tela ou guard de plataforma | Feature/Platform/PlatformSurfaceTest | EV-L1.3-01 |
| SEC-D04 | 9 | Perda de MFA do administrador único tratada por procedimento documentado com o operador, auditado e com aviso; a redefinição de MFA de administrador por outro administrador também é auditada. DERIVADO: decisão D-13. | F1 | EM ANDAMENTO | Parcial: comandos auditados; procedimento de perda de MFA depende dos lotes 1.4 e 1.5 | Feature/Platform/StoreCommandsTest | EV-L1.3-01 |
| SEC-D05 | 9 | Permissões em `enum Role` e `enum Permission` com mapa em código e tabela `user_roles` (acúmulo de funções = união); sem tabelas `roles` e `permissions` (desvio do §19 registrado); Policies só consultam `can(Permission)`. DERIVADO: decisão D-19. | F1 | PENDENTE |  |  |  |
| SEC-D06 | 9 | Teste compara PERMISSIONS_MATRIX.md com o código e gera caso positivo e negativo por permissão e papel; alterar só um dos dois quebra o CI. DERIVADO: decisão D-19. | F1 | PENDENTE |  |  |  |
| SEC-D07 | 9 | Negar por padrão: sem `Gate::before` que libere tudo e sem superusuário, verificado por teste de arquitetura. DERIVADO: decisão D-19. | F1 | PENDENTE |  |  |  |
| SEC-D08 | 9 | MFA obrigatório decidido pela permissão efetiva (união), não pelo nome do perfil; usuário com MFA pendente só alcança o cadastro do TOTP e o logout. DERIVADO: decisão D-19 (T-06). | F1 | PENDENTE |  |  |  |
| SEC-D09 | 9 | Mudança de papel de um usuário invalida as sessões dele; ações sensíveis (usuários, estorno, ajuste) pedem senha recente. DERIVADO: decisão D-19 (T-06, T-07). | F1 | PENDENTE |  |  |  |
| SEC-D10 | 27 | Estratégia de CSP e Alpine decidida na Fase 1 sem afrouxar a CSP (sem `unsafe-eval` no bloqueio): verificar build do Alpine compatível com CSP e Livewire 4 antes de escrever expressões inline. DERIVADO: decisão T-12. | F1 | PENDENTE |  |  |  |
| SEC-D11 | 27 | CSP publicada primeiro em Report-Only com endpoint de relatório, percorrendo todos os fluxos (Livewire e uploads), e só depois em bloqueio; nonce por requisição se o build permitir. DERIVADO: decisão T-12. | F1 (Report-Only) e F6 (bloqueio) | PENDENTE |  |  |  |
