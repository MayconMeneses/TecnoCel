# Fase 1 — Fundação: lotes em detalhe

Detalhe dos lotes 1.1 a 1.6 do [IMPLEMENTATION_PLAN.md](../IMPLEMENTATION_PLAN.md) (§39, parecer de arquitetura, D-01 a D-22, T-01 a T-12). Ainda não existe código. Caminhos de arquivos são propostas de organização conforme [ARCHITECTURE.md](../ARCHITECTURE.md). Gates G1-xx estão em [TEST_PLAN.md](../TEST_PLAN.md). Marcas: PROVÁVEL = sem fonte consultada hoje; DESCONHECIDO = verificar no início do lote.

Convenções: IDs de requisito vêm de [../requirements/](../requirements/); os da coluna "Requisitos" foram escolhidos pela seção de origem e devem ser conferidos nos arquivos TRACE_* ao abrir o lote. Todo lote cumpre também os gates comuns da seção 4 do TEST_PLAN.md (suíte, Pint, Larastan, arquitetura, auditorias, revisão §20.2, isolamento A/B, documentos, evidência).

Ordem e paralelismo da fase:

~~~
1.1 -> 1.2a (Money) ┐
1.1 -> 1.2b (tenancy + RLS) ┴-> 1.3 -> 1.4 -> 1.5 -> 1.6b -> 1.G
                              1.5 ∥ 1.6a (layout)            (1.6a antes de 1.6b)
Spike T-12 (somente leitura/rascunho) pode rodar em paralelo a 1.3.
~~~

## Lote 1.1 — Esqueleto Laravel, Docker compose e gates de qualidade

- **Objetivo:** ambiente reproduzível que roda a aplicação vazia com banco, filas e ferramentas de qualidade funcionando, sem regra de negócio.
- **Arquivos e módulos:** `composer.json` e `composer.lock`, `package.json` e `package-lock.json`, `vite.config.js`, `artisan`, `app/`, `bootstrap/`, `config/`, `routes/`, `resources/`; `compose.yaml` (serviços app, web, db, node, worker e scheduler, T-03); `docker/php/Dockerfile`, `docker/nginx/default.conf`, `docker/db/init/` (cria `tecnocel_owner`, `tecnocel_app`, `tecnocel_backup` e o banco `tecnocel_test`); `.env.example` (sem segredo real), `.gitignore`, `.dockerignore`, `.gitattributes` (fim de linha LF em scripts, para não quebrar no contêiner Linux); `pint.json`, `phpstan.neon`, configuração do Pest; `tests/Unit/Architecture` e `tests/Unit/Hygiene` (limite de 300 linhas com lista de exceções justificadas, nome antigo montado por concatenação, `.env` não versionado); `README.md` mínimo (§38); atualização de `docs/` afetados.
- **Passos principais:** gerar o projeto Laravel dentro de contêiner (PHP, Composer e psql não existem na máquina, ENV_CHECK.md); fixar versões de VERSIONS.md (PHP 8.5, `laravel/framework ^13.42`, `pestphp/pest ^5.3`, `larastan/larastan ^3.15`, `laravel/pint ^1.32`, Node 24 LTS, PostgreSQL 18); `vendor` e `node_modules` em volumes nomeados (D-18); banco só na rede interna do compose, SCRAM-SHA-256; Livewire, Fortify, Tailwind e Alpine entram nos lotes que os usam, exceto o que o esqueleto exigir.
- **Requisitos:** REQ-009, REQ-010, REQ-011, REQ-012, REQ-013, REQ-014, REQ-044 (README), SEC-016, SEC-017, SEC-018, SEC-023, SEC-031, QA-033, QA-027 (começa aqui).
- **Testes:** smoke (rota de saúde responde 200, sem debug); conexão do banco como `tecnocel_app` e RLS-04 (não superusuário, sem BYPASSRLS, não dono); `composer audit`, `npm audit`; gitleaks em modo diretório; higiene (300 linhas, nome antigo); arquitetura inicial (`Domain` sem `Livewire`/`Http`, sem `Gate::before`).
- **Gate de aceite:** G1-05, G1-10, G1-12; parte de G1-06 e G1-07; ambiente sobe do zero com um comando documentado no README; evidência EV-... com versões efetivas.
- **Dependências:** o dono liga o Docker Desktop (D-10). Sem o motor do Docker o lote fica BLOCKED. Instalações de imagens e pacotes estão autorizadas para desenvolvimento (D-10); produção e publicação não.
- **Paralelo:** não; os demais lotes dependem dele.
- **Riscos e desconhecidos:** imagem `php:8.5-fpm` e extensões do Laravel 13 (`pdo_pgsql`, `mbstring`, `intl`, `gd` e outras) DESCONHECIDAS; compatibilidade de Pest 5, Larastan 3 e Pint com Laravel 13 e PHP 8.5 DESCONHECIDA (se falhar, registrar e recuar de versão com decisão documentada); pasta no OneDrive com acento e espaço (D-18); `git init` e commits só por pedido do dono (gitleaks em modo diretório até lá).

## Lote 1.2 — Money, tenancy e RLS com testes de RLS

Dividido em dois sublotes sem arquivos em comum, que podem rodar em paralelo.

### 1.2a — Money

- **Objetivo:** dinheiro exato em centavos inteiros (D-20, T-01).
- **Arquivos:** `app/Support/Money/Money.php`, `MoneyCast.php`, `MoneyParser.php` (entrada pt-BR); `tests/Unit/Money/*`; `tests/Unit/Architecture/NoFloatInMoneyTest` (proíbe `float`, `floatval`, `round(` em `app/Domain/Finance` e `app/Domain/Quotes`).
- **Requisitos:** FIN-007, FIN-D13, DB-006.
- **Testes:** soma e subtração; multiplicação por inteiro; percentual com arredondamento meio para cima uma só vez; rateio sem perder centavo; "1.234,56" e rejeição de formatos ambíguos; cast lê "123.45" por texto sem passar por float; valores negativos e estouro; cobertura de casos de EX-05 (desconto e arredondamento).
- **Gate:** parte de G3-07 antecipada; Unit verde.
- **Dependências:** 1.1. **Paralelo:** com 1.2b.

### 1.2b — Tenancy e RLS

- **Objetivo:** isolamento por loja na aplicação e no banco antes de qualquer tabela de negócio (T-02, D-08).
- **Arquivos:** `app/Support/Tenancy/CurrentStore.php`, `BelongsToStore.php` (escopo global que falha fechado), `StoreScope.php`, middleware de requisição que abre a transação e define `set_config('app.store_id', id, true)`, middleware de job (abre transação e contexto, recusa rodar sem `store_id`); conexões `pgsql` (app) e `pgsql_owner` (migrations e preparo de teste) em `config/database.php`; migration com função auxiliar que aplica ENABLE, FORCE e a política padrão P1 a uma tabela; `tests/Security/Rls/*` (`DatabaseTruncation`) com tabela-sonda criada pelo papel dono.
- **Requisitos:** SEC-017, SEC-018, SEC-019, SEC-M01, DB-M01, DB-M02, DB-M03, REQ-M02, QA-M01, QA-M02, SEC-005 (raw só em Reports), SEC-006 (`store_id` fora de mass assignment).
- **Testes:** RLS-01, RLS-02, RLS-04, RLS-05, RLS-06, RLS-08 e RLS-09 na tabela-sonda; RLS-03 e RLS-07 como esqueleto (passam sem tabelas reais e ganham força no 1.3); `BelongsToStore` lança exceção sem contexto; mass assignment de `store_id`; consultas raw só em classes autorizadas (arquitetura).
- **Gate:** G1-01 parcial (RLS-01, 02, 04, 05, 06, 09).
- **Dependências:** 1.1. **Paralelo:** com 1.2a.
- **Riscos:** conexão reaproveitada em PHP-FPM e em worker; `RefreshDatabase` mistura `SET LOCAL` (por isso `DatabaseTruncation`); `ALTER DEFAULT PRIVILEGES` para o papel app; fatos de RLS e `set_config` PROVÁVEIS até rodar; chamada HTTP externa nunca dentro da transação da requisição.

## Lote 1.3 — Lojas e comandos de plataforma (D-13)

- **Objetivo:** existir a entidade loja e o operador poder criar, suspender e reativar lojas por artisan, com auditoria.
- **Arquivos:** `app/Domain/Stores/{Models/Store.php, Enums/StoreStatus.php, Actions/CreateStore.php, SuspendStore.php, ReactivateStore.php}`; `app/Console/Commands/Platform/StoreCreate.php, StoreSuspend.php, StoreReactivate.php`; migrations `stores` (padrão P3, sem RLS, sem dado de cliente) e `security_events` (P4 + P2: somente inserção); `app/Domain/Audit/{Models/SecurityEvent.php, Actions/RecordSecurityEvent.php}`; função `list_active_store_ids` (SECURITY DEFINER); `tests/Feature/Platform`, `tests/Security/Rls` (agora com tabelas reais).
- **Requisitos:** REQ-M01, REQ-M04, DB-M01, SEC-M04, SEC-026, SEC-D01, SEC-D03, SEC-D04, OS-D06 (parte).
- **Testes:** criar, suspender e reativar loja; repetir o comando é seguro; cada comando grava evento com ator informado, hora, ação e loja; nenhuma rota HTTP de plataforma na lista de rotas; comandos não leem tabelas de cliente (`NoCustomerDataTest`); `security_events` recusa UPDATE e DELETE; RLS-03, RLS-07 e RLS-08 sobre tabelas reais.
- **Gate:** G1-01 completo (RLS-01 a 10 que se aplicam); parte de G1-09.
- **Dependências:** 1.2b.
- **Paralelo:** o spike de CSP/Alpine (T-12) e a verificação de compatibilidade do Fortify, só leitura ou em pasta de rascunho, podem rodar em paralelo.
- **Ajuste ao pedido:** a criação da tabela `security_events` foi antecipada do 1.4 para o 1.3, porque D-13 exige auditar o ciclo de vida da loja desde o primeiro comando. O 1.4 passa a registrar login e MFA nessa tabela.
- **Pontos a confirmar:** como identificar o "ator" de um comando (proposta: opção obrigatória `--operator` gravada no evento); como inserir evento de uma loja sem ler dados dela (ver padrão P4 em DATABASE_SCHEMA.md e [../database/07-papeis-rls-funcoes.md](../database/07-papeis-rls-funcoes.md)).

## Lote 1.4 — Fortify, MFA e eventos de segurança

- **Objetivo:** autenticação segura com TOTP, sessão em banco e cabeçalhos de segurança, antes de existir qualquer tela de negócio.
- **Verificar primeiro:** compatibilidade de `laravel/fortify ^1.42` com Laravel 13 e PHP 8.5; se o Fortify bloqueia reuso do mesmo código TOTP na janela (senão, guardar o último passo usado); decisão do Alpine com CSP (T-12): build compatível com CSP funciona com Livewire 4? Registrar a decisão em [../decisions/TECHNICAL.md](../decisions/TECHNICAL.md).
- **Arquivos:** migration `users` (P1, com campos de MFA e `must_change_password`) e `sessions` (P3); `app/Domain/Identity/{Models/User.php, Actions/*}`; `config/fortify.php` e `FortifyServiceProvider` (cadastro, e-mail e reset por e-mail desligados; sem e-mail transacional); telas `app/Livewire/Identity/{Login, TwoFactorSetup, TwoFactorChallenge, ConfirmPassword, ForcePasswordChange}` e `resources/views/auth/*`; função `find_login_by_email` (SECURITY DEFINER, `search_path` fixo, GRANT só ao app); middleware `SecurityHeaders` e `ContentSecurityPolicyReportOnly` com endpoint de relatório; limitadores por usuário e IP; `tests/Feature/Auth`, `tests/Security/Auth`, `tests/Security/Csrf`, `tests/Security/Leaks`.
- **Requisitos:** SEC-003 (parcial), SEC-022, SEC-024, SEC-025, QA-038, SEC-026, REQ-M03, SEC-D10, SEC-D11, SEC-D08.
- **Testes:** login com sucesso e falha com mensagem genérica (sem enumerar usuário); bloqueio por tentativas; sessão regenerada no login e invalidada no logout; cadastro e desafio de TOTP, códigos de recuperação, reuso de código na janela; confirmação de senha recente; loja suspensa não loga; troca de senha obrigatória no primeiro acesso; CSRF em rotas que mudam estado; cabeçalhos presentes; logs sem senha, token nem telefone; eventos de login e MFA em `security_events`; RLS-07 para `find_login_by_email`.
- **Gate:** G1-03 parcial (a obrigatoriedade por permissão efetiva fecha no 1.5); G1-11.
- **Dependências:** 1.3 (users referenciam stores; eventos).
- **Riscos:** Fortify atende um guard só (administrador de plataforma é por artisan, D-13); perda de MFA do administrador único (comando do operador, D-26, lote 1.6c); CSP e Alpine DESCONHECIDOS.

## Lote 1.5 — Matriz de permissões e usuários

- **Objetivo:** autorização por permissão efetiva, gestão de usuários pela loja e criação do primeiro administrador (D-13, D-19, T-06, T-07).
- **Arquivos:** `app/Domain/Identity/Enums/{Role.php, Permission.php}`; mapa papel para permissões em arquivo próprio (para não passar de 300 linhas); migration `user_roles` (P1); Policies base; `app/Http/Middleware/EnsureMfaForAdmins.php`; `app/Domain/Identity/Actions/{CreateUser, ChangeUserRoles, DeactivateUser, ResetUserMfa, ResetUserPassword}`; `app/Livewire/Identity/Users/{Index, Form}`; comando `app/Console/Commands/Platform/StoreCreateAdmin.php` (senha temporária exibida uma vez); `tests/Feature/Permissions`, `tests/Security/Permissions`.
- **Requisitos:** REQ-019 a REQ-024, SEC-001, SEC-002, SEC-003, SEC-006, SEC-008, SEC-D01, SEC-D02, SEC-D05, SEC-D06, SEC-D07, SEC-D08, SEC-D09, REQ-M03, REQ-M04, OS-D06.
- **Testes:** `PermissionsMatrixTest` compara código e [../PERMISSIONS_MATRIX.md](../PERMISSIONS_MATRIX.md) (marcadores PERM-MATRIX) e gera caso positivo e negativo por permissão e papel; união de papéis; ninguém sem permissão chega a uma rota; usuário com MFA pendente só alcança cadastro do TOTP e logout; troca de papel derruba sessões; admin só gerencia usuários da própria loja; reautenticação em ações REAUTH; `StoreCreateAdmin` não grava a senha em log, força troca e MFA; redefinição de MFA por outro administrador, auditada; sem `Gate::before` (arquitetura).
- **Gate:** G1-03 completo; G1-04; G1-09 completo.
- **Dependências:** 1.4.
- **Paralelo:** o layout (1.6a) pode andar junto, pois 1.5 usa `app/Domain/Identity`, `app/Livewire/Identity`, `app/Console` e `tests/Feature/Permissions`, e 1.6a usa `resources/views/layouts`, `resources/css` e `config/tecnocel.php`.
- **Pontos para o dono (sem implementar até decidir):** impedir que a loja fique sem administrador; confirmação das suposições da seção 9 de PERMISSIONS_MATRIX.md. Segregação de funções decidida (D-27): sem bloqueio por acúmulo, só auditoria do autor. Recuperação de MFA do administrador único decidida (D-26): lote 1.6c.

## Lote 1.6 — Clientes, store_settings, layout responsivo e nome em configuração

Dividido em dois sublotes.

### 1.6a — Layout e nome do produto (D-12)

- **Arquivos:** `config/tecnocel.php` (nome do produto lido de um único lugar), `resources/views/layouts/app.blade.php`, componentes de navegação e formulários (rótulos visíveis, mensagens claras), `resources/css/app.css` (Tailwind), `tests/Browser/ViewportsTest`.
- **Requisitos:** REQ-015, REQ-016, REQ-017 (parcial), REQ-M07.
- **Testes:** 375, 768 e 1280 px sem rolagem horizontal; alvos de toque; navegação por teclado e foco visível; nenhum texto fixo com nome do produto fora da configuração; teste de higiene do nome antigo.
- **Dependências:** 1.1 (Tailwind e Vite), usa as telas do 1.4 como consumidoras. **Paralelo:** com 1.5.
- **Fora do lote:** PWA (REQ-018 só se melhorar a experiência; não pedido agora).
- **Adição (D-24):** aviso de nova versão ("Atualizar agora"): `config/tecnocel.php` lê a versão (APP_VERSION gerada na implantação), endpoint de versão, componente do layout e script leve; requisitos REQ-D01 a REQ-D05; testes QA-D01 a QA-D06. **Dependência:** estratégia de CSP e Alpine (T-12), decidida no início do 1.4; o script do aviso só é escrito depois dela e não pode afrouxar a CSP.

### 1.6b — Clientes e configurações da loja

- **Arquivos:** migrations `customers` e `store_settings` (P1); `app/Domain/Customers/{Models/Customer.php, Actions/CreateCustomer.php, UpdateCustomer.php, Policies/CustomerPolicy.php}`; `app/Domain/Stores/Models/StoreSettings.php`; `app/Livewire/Customers/{Index, Form, Show}` e `app/Livewire/Settings/StoreSettingsForm`; `tests/Feature/Customers`, `tests/Security/Isolation/CustomerIdorTest`, `tests/Security/Xss`.
- **Requisitos:** REQ-025, REQ-026, REQ-027, REQ-028, DB-M04, REQ-M06 (base), SEC-005.
- **Testes:** criar, editar, pesquisar; duplicidade conforme [../database/02-clientes-comunicacao.md](../database/02-clientes-comunicacao.md); sem CPF ou endereço obrigatórios; IDOR por HTTP e Livewire (propriedade adulterada, ID de outra loja responde 404); escape de saída em campos livres; técnico sem acesso (matriz).
- **Gate:** G1-02, G1-07, G1-08.
- **Dependências:** 1.5 e 1.6a.

### 1.6c — Recuperação de MFA do administrador único (D-26)

- **Objetivo:** o operador redefine o MFA do único administrador de uma loja que perdeu o dispositivo, sem tela web e sem backdoor.
- **Arquivos:** comando pp/Console/Commands/Platform/UserResetMfa.php (platform:user-reset-mfa, --operator obrigatório) usando a Action ResetUserMfa do 1.5; 	ests/Feature/Platform/UserResetMfaTest.
- **Requisitos:** SEC-D04, SEC-D12, SEC-M04.
- **Testes:** zera o MFA e grava evento em security_events com operador, hora e loja; invalida as sessões do usuário; próximo acesso exige novo TOTP; recusa usuário inexistente; sem rota HTTP.
- **Dependências:** 1.5. **Observação:** pode ser antecipado ao lote seguinte cabível se o 1.6 já estiver fechado.

## Gate da Fase 1 (1.G)

Rodar todos os G1-xx em ambiente limpo, registrar em TEST_EVIDENCE.md, atualizar PROJECT_STATUS.md, REQUIREMENTS_TRACEABILITY e os documentos afetados. Item crítico em FAIL ou BLOCKED impede iniciar a Fase 2 (§39: não avançar ignorando problemas críticos).
