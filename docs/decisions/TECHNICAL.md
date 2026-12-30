# Decisões técnicas (T-xx) — Tecnocel

Origem: parecer de arquitetura (advisor) de 2026-11-13, aceito pelo coordenador com as decisões D-13 a D-23 de [../DECISIONS.md](../DECISIONS.md). Convenções iguais às de DECISIONS.md. Fatos sobre PostgreSQL, Laravel e pacotes **não foram conferidos em fonte oficial hoje**: ficam PROVÁVEL ou DESCONHECIDO até a verificação na Fase 1 (ver [../research/VERSIONS.md](../research/VERSIONS.md)). Identificador de loja: `store_id` em todo o projeto (não `company_id`).

## Índice

| ID | Tema | Status |
|---|---|---|
| T-01 | Dinheiro: classe Money em centavos | DECIDIDO |
| T-02 | Tenancy e RLS: contexto por transação e papéis do banco | DECIDIDO |
| T-03 | Ambiente Docker próprio | DECIDIDO |
| T-04 | Fila no PostgreSQL (driver database) | DECIDIDO |
| T-05 | Estrutura de módulos por domínio | DECIDIDO |
| T-06 | Autenticação com Fortify e MFA por permissão efetiva | DECIDIDO |
| T-07 | Permissões em matriz de código | DECIDIDO |
| T-08 | Máquina de estados da OS com coluna outcome | DECIDIDO |
| T-09 | Uploads de fotos com reprocessamento por GD | DECIDIDO |
| T-10 | Ferramentas de qualidade e testes | DECIDIDO |
| T-11 | Lançamentos imutáveis e trilhas de auditoria | DECIDIDO |
| T-12 | CSP e Alpine | DECIDIDO |
| T-13 | Ambiente provisório sem Docker (WSL Ubuntu) | SUBSTITUÍDO por T-14 nos gates |
| T-14 | Podman sem root no WSL no lugar do Docker Desktop | DECIDIDO |
| T-15 | Backup cifrado com GnuPG por chave pública e limites dos alertas | DECIDIDO |
| T-16 | Laravel 13.45.0 pela falha de validação de 2026-12-03 | DECIDIDO |
| T-17 | Bibliotecas de passkey atualizadas pelos avisos de 2026-12-04 e 05 | DECIDIDO |
| T-18 | `nesbot/carbon` 3.15.2 pelos avisos de 2026-12-10 | DECIDIDO |
| T-19 | Laravel 13.46.0, Guzzle 8.6.5 e cabeçalhos do proxy | DECIDIDO |
| T-22 | Mensalidade: bloqueio da loja por lista fechada, leitura pela conexão da plataforma e pagamento fora da transação (fase 5) | DECIDIDO |
| T-23 | Exclusão de loja: função única no banco para o papel da plataforma | DECIDIDO |
| T-24 | E-mail de login liberado: gatilho no banco e escolha da loja no servidor | DECIDIDO |
| T-25 | Avisos de segurança de dezembro: 14 bibliotecas, Symfony 8.1.15 e Fortify 1.45.0 | DECIDIDO |

## T-01 — Dinheiro: classe Money em centavos

- **Status / data:** DECIDIDO, 2026-11-13 (D-20).
- **Contexto:** O prompt exige DECIMAL no banco e proíbe float (§14.2), sem dizer como calcular em PHP (G-06).
- **Decisão:** Coluna NUMERIC(14,2). No PHP, classe própria Money sobre inteiros em centavos (cerca de 60 a 80 linhas). Cast do Eloquent lê a string do banco ("123.45") por texto, sem passar por float. Operações: soma, subtração, multiplicação por inteiro, percentual com arredondamento explícito (meio para cima, uma só vez) e rateio. Entrada pt-BR ("1.234,56") convertida por função testada; valores em Livewire trafegam como string. Somas no SQL com SUM(numeric) e volta como string.
- **Motivo:** Exatidão, zero dependência, regra de arredondamento única e testável.
- **Alternativas descartadas:** brick/money (traz moedas, câmbio e modos que não usamos; reavaliar se surgirem frações ou impostos); BCMath (trunca e depende de escala global); float (proibido).
- **Consequências:** Regra de PHPStan ou teste que falha se float, floatval ou round( aparecerem em app/Domain/Finance e app/Domain/Quotes. NUMERIC(14,2) substitui o (12,2) de [../FINANCIAL_RULES.md](../FINANCIAL_RULES.md).
- **Requisitos afetados:** FIN-007, DB-006, FIN-012; derivado FIN-D13.

## T-02 — Tenancy e RLS: contexto por transação e papéis do banco

- **Status / data:** DECIDIDO, 2026-11-13 (D-01, D-08).
- **Contexto:** Isolar lojas na aplicação e no banco (SEC-017 a SEC-019).
- **Decisão:**
  - **Aplicação:** store_id NOT NULL em toda tabela de dado de loja; UNIQUE (store_id, id) nas tabelas-pai e chaves estrangeiras compostas (store_id, pai_id); índices começam por store_id. Singleton CurrentStore preenchido pela sessão (nunca por URL, corpo ou propriedade Livewire). Trait BelongsToStore com escopo global que falha fechado sem contexto. Livewire: #[Locked] nos IDs e reautorização por Policy em cada ação. Jobs recebem store_id e IDs, nunca o modelo; middleware de job abre a transação e o contexto e se recusa a rodar sem eles.
  - **RLS:** set_config('app.store_id', id, true) (equivale a SET LOCAL) dentro de uma transação por requisição autenticada e por job. Política com USING e WITH CHECK em store_id = (SELECT NULLIF(current_setting('app.store_id', true), '')::bigint). FORCE ROW LEVEL SECURITY em todas as tabelas de loja. Chamada HTTP externa nunca dentro dessa transação (WhatsApp vai por fila, em duas transações curtas).
  - **Papéis:** tecnocel_owner (migrations, dono das tabelas, sem BYPASSRLS, nunca usado pela aplicação); tecnocel_app (login, não superusuário, sem BYPASSRLS, não dono, só DML, sem UPDATE e DELETE nas tabelas imutáveis); tecnocel_backup (único com acesso total, só para pg_dump).
  - **Exceções controladas (SECURITY DEFINER, search_path fixo, REVOKE de PUBLIC, GRANT só ao app):** find_login_by_email, resolve_store_by_phone_number_id (depois de validar a assinatura) e list_active_store_ids (scheduler). Tabela stores sem RLS e sem dado de cliente.
  - **Views financeiras** com security_invoker = on (exige PostgreSQL 15 ou mais novo, PROVÁVEL).
- **Alternativas descartadas:** set_config de sessão (terceiro argumento false: pode vazar a loja entre requisições com conexão reaproveitada); pacote de tenancy (dependência extra, ver VERSIONS.md); papel com acesso cruzado para o scheduler.
- **Consequências:** Testes e Postgres local precisam rodar como tecnocel_app (como dono, tudo passa sem RLS). RefreshDatabase mistura SET LOCAL: usar DatabaseTruncation ou conexão dedicada nos testes de RLS. Teste de catálogo: tabela com store_id sem RLS ativa e forçada quebra o CI. Backfill em migration precisa do contexto; preferir migrations só de esquema. Mantém só três funções SECURITY DEFINER.
- **Requisitos afetados:** SEC-017 a SEC-019, SEC-M01, DB-M01 a DB-M03, QA-M01, QA-M02.

## T-03 — Ambiente Docker próprio

- **Status / data:** DECIDIDO, 2026-11-13 (D-10, D-18).
- **Decisão:** docker compose próprio, partindo do sail:publish, com serviços app (php-fpm 8.5), web (nginx), db (PostgreSQL, versão a fixar), node (Vite), worker e scheduler. Script de inicialização do banco cria tecnocel_owner, tecnocel_app e o banco de teste. vendor e node_modules em volumes nomeados.
- **Motivo:** O comportamento de conexão e contexto a testar é o do PHP-FPM; o Sail cria o usuário do banco como superusuário, o que anula a RLS nos testes.
- **Alternativas descartadas:** Sail puro (artisan serve; PHP 8.5 com Laravel 13 DESCONHECIDO); instalação nativa (faltam PHP, Composer e psql, ver [../evidence/ENV_CHECK.md](../evidence/ENV_CHECK.md)).
- **Consequências:** Pasta no OneDrive com acento e espaço: risco PROVÁVEL de lentidão e conflito de sincronização (D-18). Nenhum segredo real em imagem ou compose.
- **Requisitos afetados:** REQ-009, REQ-011, REQ-048, SEC-016.

### T-03 — Complemento do lote 1.1 (implementação, 2026-11-13)

- **Arquivos de ambiente separados:** .env (app), .env.db (inicialização do banco) e .env.owner (credenciais do dono). Todos fora do versionamento; só os .example entram.
- **Credenciais do dono invisíveis ao app:** no compose, .env.db e .env.owner são sobrepostos por /dev/null nos serviços da aplicação, que os veem como arquivos vazios e sem DB_OWNER no ambiente (verificado em ev-1.1-ambiente.txt).
- **Conexão pgsql_owner:** existe só para migrations (serviço migrate). A aplicação e os testes usam pgsql como tecnocel_app.
- **Rede:** web publicado só em 127.0.0.1:8080; db sem porta no host (5432 interno).
- **Volumes:** vendor e node_modules em volumes nomeados (D-18).
- **Larastan nível 6** com ignoreErrors restrito por caminho e mensagem: User ausente em config/auth.php (some no lote 1.3) e falsos positivos do Pest em tests/. O nível não foi baixado.
- **gitleaks:** .gitleaks.toml com allowlist só dos .env locais não versionados e de pastas geradas; não cobre código.
- **Limites:** sem git, o gitleaks varre o diretório e não o histórico; setup.sh e subida limpa com down -v não testados.

## T-04 — Fila no PostgreSQL (driver database)

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** Fila `database`, sem Redis. Worker supervisionado (systemd ou supervisor) e schedule:run por cron a cada minuto; em dev, serviços worker e scheduler. Tabela jobs é de plataforma, sem RLS e sem dado pessoal. O scheduler despacha um job por loja e por mensagem; cada job define o próprio contexto. Chave de idempotência da mensagem e wamid únicos; trava condicional com UPDATE ... WHERE status = 'enfileirada'. Gateway fake por padrão fora de produção; o pós-venda (D-09) é uma chave por loja, desligada até confirmar o custo.
- **Motivo:** Menos peças para operar; fila e dados no mesmo banco permitem criar o job na mesma transação da entrega.
- **Alternativas descartadas:** Redis (serviço a mais sem necessidade comprovada).
- **Consequências:** Comportamento de after_commit com driver database no Laravel 13: DESCONHECIDO, verificar. Ver [../WHATSAPP_INTEGRATION.md](../WHATSAPP_INTEGRATION.md).
- **Requisitos afetados:** REQ-038, OS-022, SEC-M05, SEC-M06.

## T-05 — Estrutura de módulos por domínio

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** app/Domain/<Dominio>/{Models,Actions,Policies,Enums,Data,Jobs}, interface em app/Livewire/<Dominio>/ e utilitários em app/Support/{Money,Tenancy,Security}. Domínios: Stores, Identity, Customers, ServiceOrders, Quotes, Finance, Warranty, Attachments, WhatsApp, Reports, Audit. Uma Action por caso de uso que muda estado, dentro de transação (25 a 30 na v1). Service só para o que fala com o mundo externo ou leitura (Reports). Componente Livewire só valida, chama a Action e mostra o resultado (meta de cerca de 150 linhas).
- **Motivo:** Evita God Files e fragmentação (regra do dono de um arquivo por assunto e limite de 300 linhas).
- **Alternativas descartadas:** repositórios genéricos e interfaces antecipadas; eventos do Laravel para efeitos dentro da transação (acoplamento escondido; eventos só para efeitos pós-commit).
- **Consequências:** Teste de arquitetura Pest arch() barra Domain importando Livewire ou Http, e uso de withoutGlobalScopes e DB::raw fora de Reports.
- **Requisitos afetados:** REQ-005 a REQ-008, QA (arquitetura).

## T-06 — Autenticação com Fortify e MFA por permissão efetiva

- **Status / data:** DECIDIDO, 2026-11-13 (D-07, D-13).
- **Decisão:** Laravel Fortify com telas próprias em Blade e Livewire, mais middleware EnsureMfaForAdmins. MFA TOTP com códigos de recuperação obrigatório para quem tem qualquer permissão administrativa, avaliada pela permissão efetiva e não pelo nome do perfil (resolve G-05). Cadastro do TOTP forçado no primeiro acesso; ações sensíveis (usuários, estorno, ajuste) pedem senha recente. Sessão em banco, regenerada no login e invalidada quando o papel muda; limite de tentativas por usuário e IP. Redefinição de MFA por outro administrador da loja, com auditoria. Sem tabela de administrador da plataforma (D-23): a administração é só por comandos artisan, com acesso ao servidor (D-13), cada comando registrado em security_events.
- **Alternativas descartadas:** Breeze (telas de registro desnecessárias, sem MFA); Jetstream (equipes e opinião demais); TOTP próprio (erros de janela, reuso e comparação).
- **Consequências:** Compatibilidade do Fortify com Laravel 13 e PHP 8.5: DESCONHECIDA (verificar no Packagist). Verificar se o reuso do mesmo código TOTP na janela é bloqueado; se não, guardar o último passo em cache.
- **Requisitos afetados:** SEC-001 a SEC-008, SEC-M04.

### T-06 — Complemento do lote 1.4 (implementação, 2026-11-14)

- **Pacote:** laravel/fortify v1.42.0 (compatível com Laravel 13 e PHP 8.5, CONFIRMADO pela suíte). Ele puxou laravel/passkeys como dependência; os recursos de passkey ficam desligados.
- **Recursos ligados:** só login, logout, TOTP e confirmação de senha. Sem cadastro, redefinição por e-mail, verificação de e-mail nem passkeys. As telas do 1.4 são Blade com controllers; Livewire entra no lote 1.5 (T-12 decidido).
- **Limites de tentativa:** 5 por minuto por usuário e 20 por minuto por IP. "Lembrar-me" descartado (sem remember_token em uso).
- **Senha temporária:** força /senha/trocar (RequirePasswordChange); a troca derruba as outras sessões do usuário.
- **Reuso de TOTP:** o cache do Fortify bloqueia o reuso do mesmo código na janela (chave global por código). A pergunta aberta em T-06 está respondida (CONFIRMADO).
- **Defeito corrigido:** Authenticate rodava antes de SetStoreContext e o usuário não era achado sob RLS. Resolvido com prependToPriorityList em bootstrap/app.php; teste com sessão real.
- **Busca de login:** app_private.find_login_by_email (SECURITY DEFINER, search_path fixo, sem EXECUTE público) devolve só user_id e store_id. O papel tecnocel_lookup previsto em 07-papeis-rls-funcoes.md NÃO foi criado: a função roda como tecnocel_owner com a política lookup_read TO tecnocel_owner em users. Desvio documentado; o limite de três funções SECURITY DEFINER se mantém.
- **Auditoria:** security_events ganhou FK composta (store_id, user_id) e hashes HMAC (subject_hash, ip_hash) no lugar de e-mail e IP em claro.
- **Cabeçalhos:** SecurityHeaders com CSP em Report-Only e endpoint /csp-report (T-12).
- **Pendência técnica (a investigar, não corrigida):** a suíte roda com cache.default=database e CSRF ativo porque o ambiente de teste não é "testing". Não invalida os testes, mas foge do esperado.
- **Ainda não feito:** EnsureMfaForAdmins e cadastro forçado do TOTP (lote 1.5, dependem das permissões).

## T-07 — Permissões em matriz de código

- **Status / data:** DECIDIDO, 2026-11-13 (D-19).
- **Decisão:** enum Permission e enum Role com o mapa em um arquivo; user_roles(user_id, role) permite acúmulo. Matriz documentada em PERMISSIONS_MATRIX.md (a criar) e comparada ao código por teste. Negar por padrão, sem Gate::before liberando tudo. Técnico só vê OS atribuídas e não vê valores (G-17). Mudança de papel invalida sessões. Policies só chamam can(Permission).
- **Motivo:** Perfis fixos; o modo teams do Spatie duplica o store_id e tem cache de permissões por equipe, ponto clássico de vazamento em fila.
- **Alternativas descartadas:** spatie/laravel-permission (cinco tabelas e uma dependência a mais).
- **Consequências:** Papéis editáveis exigem trocar a implementação, mas a troca fica localizada. Cada linha da matriz gera um teste positivo e um negativo por papel.
- **Requisitos afetados:** REQ-022, SEC-003 a SEC-006.

## T-08 — Máquina de estados da OS com coluna outcome

- **Status / data:** DECIDIDO, 2026-11-13 (D-02, D-14 a D-16).
- **Decisão:** Mantêm-se os 8 status do §12 e acrescenta-se a coluna outcome (repaired ou not_repaired), nula até Pronto para retirada. Um CHECK exige outcome em pronto_para_retirada e entregue. Tabela de transições é constante PHP (ação, de, para, permissão, motivo, evento), executada por um único motor TransitionServiceOrder: trava, valida permissão e estado, checa pré-condições, grava status e evento. Concorrência com lockForUpdate() mais coluna version (409 amigável). Idempotência por request_key único por (store_id, service_order_id, request_key).
- **Transições:** iniciar diagnóstico; enviar orçamento; aprovar (aguardando_peca ou em_conserto); recusar (D-14); revisar orçamento; peça recebida; peça faltante; novo defeito; concluir serviço (outcome repaired); devolver sem conserto (D-15); voltar para conserto (D-16); registrar entrega (cria a garantia na mesma transação se repaired); cancelar (somente de recebido ou em_diagnostico, com motivo e sem pagamento confirmado).
- **Retorno em garantia (D-03):** nova OS com origin_service_order_id e kind = warranty_return; só se a original está entregue com outcome repaired e dentro do prazo. A cobertura é decisão humana registrada (covered ou not_covered, autor, data, motivo), imutável quando o conserto começa. Coberto pula orçamento e aprovação (transição extra em_diagnostico para em_conserto) e tem valor zero.
- **Alternativas descartadas:** 9º status "Sem conserto" (quebra o §12 e o espelho físico do aparelho); cancelar a partir de Aguardando aprovação (contornaria D-02).
- **Consequências:** Só o motor escreve status (teste de arquitetura); teste compara a constante com o fluxo documentado.
- **Requisitos afetados:** OS-008 a OS-010, OS-014, OS-021; derivados OS-D01 a OS-D12.

## T-09 — Uploads de fotos com reprocessamento por GD

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** Validação image e mimes, conferência de dimensões antes de decodificar (limite de largura × altura contra bomba de descompressão) e limites de tamanho e quantidade por OS. Decodificar e recodificar com GD (JPEG ou WebP), aplicando a orientação EXIF antes de apagá-la, o que remove EXIF e GPS e neutraliza arquivos poliglotas. Disco privado fora da raiz pública, caminho stores/{store_id}/os/{os_id}/{uuid}.jpg, nome original nunca no caminho. Download por rota autenticada e Policy ou URL assinada de 5 minutos, com Cache-Control private, no-store, e registro em security_events.
- **Alternativas descartadas:** ClamAV (fora do escopo; o reprocessamento cobre imagens); aceitar HEIC (GD não lê; accept limitado a JPEG, PNG e WebP, testar em iOS).
- **Consequências:** Retenção por job com prazo pendente (G-16).
- **Requisitos afetados:** OS-007, SEC-011 a SEC-015, SEC-M03.

## T-10 — Ferramentas de qualidade e testes

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** Pest sobre PHPUnit (unitário, funcionalidade e arch()), Livewire::test(), teste de navegador só para fluxos críticos (Pest browser ou Dusk; compatibilidade com PHP 8.5 DESCONHECIDA), Larastan começando no nível 6, Pint com --test, composer audit e npm audit, gitleaks, teste de limite de 300 linhas por arquivo (exceções justificadas: migrations e arquivos gerados) e teste que proíbe o nome antigo da loja no repositório. Trivy e ZAP baseline na Fase 6. CI só quando o dono pedir, com o Postgres usando tecnocel_app.
- **Alternativas descartadas:** SonarQube e SBOM agora (peso); PHPUnit puro.
- **Consequências:** Compatibilidade de Pest, Larastan e Pint com Laravel 13: DESCONHECIDA (verificar antes de fixar versões).
- **Requisitos afetados:** QA-001 a QA-010, REQ-044 a REQ-047.

## T-11 — Lançamentos imutáveis e trilhas de auditoria

- **Status / data:** DECIDIDO, 2026-11-13 (D-04, D-17, D-22).
- **Decisão:** Tabelas somente inserção: service_order_events, payments (pagamento e estorno), financial_adjustments, service_order_costs (anulação por colunas voided_*) e security_events. Imutabilidade por REVOKE UPDATE, DELETE ao papel da aplicação mais gatilho que lança erro (três gatilhos recomendados: eventos, pagamentos e versões de orçamento congeladas). Pagamento exige idempotency_key único e versão aprovada (D-22). Estorno trava o pagamento original e não excede o saldo estornável. Relatórios leem os livros-razão; view service_order_financials com security_invoker = on; nenhuma coluna de saldo mantida à mão.
- **Alternativas descartadas:** pacote de activity log (dependência a mais, sem ganho).
- **Consequências:** Fuso fixo America/Fortaleza na v1 (G-01e), tudo em timestamptz UTC; teste de 23h30 virando o dia. Logs em canal JSON separado, sem senha nem token.
- **Requisitos afetados:** FIN-009, FIN-012, SEC-026; derivados FIN-D01 a FIN-D16.

## T-12 — CSP e Alpine

- **Status / data:** DECIDIDO, 2026-11-14 (spike em docs/research/CSP_SPIKE.md; EV-T12-CSP).
- **Contexto:** O Alpine padrão usa new Function e exige unsafe-eval; o prompt manda não afrouxar a CSP.
- **Decisão:** Livewire 4 com csp_safe=true (build do Alpine compatível com CSP). script-src 'self' 'nonce-X' e style-src 'self' 'nonce-X', sem unsafe-eval e sem unsafe-inline; nonce por requisição. Content-Security-Policy-Report-Only até a Fase 6, quando passa a bloquear (Report-Only mantido em paralelo por um tempo).
- **Regras de escrita das views:** uma instrução por atributo Alpine; lógica maior vai em Alpine.data registrado com nonce ou em PHP (Livewire).
- **Evidência:** G3 PASS (0 violações com csp_safe=true), G4 PASS (8 violações script-src|eval com csp_safe=false), style-src PASS só com nonce ('self' puro gera violações). Chromium via Playwright.
- **Não verificado:** wire:navigate, uploads, plugins do Alpine, Tailwind 4 compilado, style="" inline, outros navegadores; reabrir a decisão se algum falhar nos lotes que os introduzirem.
- **Requisitos afetados:** SEC-010.

## T-13 — Ambiente provisório sem Docker (WSL Ubuntu)

- **Status / data:** DECIDIDO pelo dono, 2026-11-18. Vale até o Docker voltar (previsto para 2026-12-07); não substitui T-03.
- **Contexto:** O Docker fica indisponível até 2026-12-07 e, sem ele, todos os gates ficavam BLOCKED.
- **Decisão:** Rodar PHP 8.5.4, Composer 2.9.5 e PostgreSQL 18.6 dos pacotes oficiais do Ubuntu 26.04 no WSL. Papéis e bancos criados pelo mesmo `docker/db/init/01-roles.sh` (`scripts/wsl/provision.sh`), com senhas sorteadas guardadas só em `~/.config/tecnocel` (permissão 700), fora do repositório. `scripts/wsl/run.sh` copia o projeto para `~/tecnocel` (disco do Linux), instala o `composer.lock` lá e roda o comando com as credenciais do dono só no processo. Banco só em `localhost` do WSL, sem porta exposta para fora.
- **Diferenças em relação ao Docker:** PHP 8.5.4 do Ubuntu (com correções de segurança do próprio Ubuntu) em vez de 8.5.12; sem nginx, worker e scheduler em contêiner; testes de navegador (`tests/Browser`) ficam NOT_RUN.
- **Consequências:** Antes de qualquer gate de fase, a suíte completa e os testes de navegador rodam de novo no Docker. Resultado obtido só no WSL é registrado com o ambiente no TEST_EVIDENCE.md.
- **Requisitos afetados:** QA (ambiente de teste); nenhum requisito funcional.

## T-14 — Podman sem root no WSL no lugar do Docker Desktop

- **Status / data:** DECIDIDO, 2026-11-19. O dono pediu uma ferramenta equivalente ao Docker ("tão boa quanto"); a escolha do Podman foi técnica, registrada aqui. Substitui o T-13 para os gates; o T-03 (ambiente em contêiner) continua valendo.
- **Contexto:** o Docker Desktop fica indisponível até 2026-12-07; pelo T-13 os gates ficavam BLOCKED até lá, porque o WSL puro não tem nginx, worker, scheduler nem navegador.
- **Decisão:** Podman 5.7 sem root (pacote oficial do Ubuntu 26.04), com o socket compatível com a API do Docker, e o docker-compose oficial 5.6.1 (release do GitHub com SHA-256 conferido) lendo o mesmo `compose.yaml` e o mesmo `tests/Browser/compose.yaml`. `scripts/podman/compose.sh` copia o projeto para `~/tecnocel-podman` (disco do Linux, D-18) e roda o compose lá; `scripts/podman/browser.sh` é o equivalente do `tests/Browser/run.ps1`. gitleaks 8.30.1 e Trivy 0.76.2 ficam em `~/.local/bin` do WSL, também com SHA-256 conferido.
- **Igual ao Docker:** mesmas imagens, serviços, volumes nomeados, rede interna sem porta do banco, healthchecks e `depends_on`; PHP 8.5.13 da imagem oficial; worker e scheduler reais; Playwright em contêiner.
- **Diferenças:** contêineres sem root no host (o root do contêiner é o usuário do WSL); o `~/.docker` do WSL aponta para o guardador de credenciais do Docker Desktop, então os scripts usam um `DOCKER_CONFIG` próprio e vazio (imagens públicas sem login); o nginx de teste lê o DNS do contêiner (o Podman não usa o 127.0.0.11 do Docker).
- **Volta ao Docker Desktop:** a imagem do PHP agora roda como www-data; o volume `tecnocel_vendor` criado pela imagem antiga (root) precisa ser recriado uma vez (`docker volume rm tecnocel_vendor` antes do `up`), senão o `composer install` não grava nele.
- **Consequências:** os gates rodam no Podman com a suíte completa no serviço `platform` (com a credencial do dono) e os testes de navegador; o resultado vale como o do Docker. Quando o Docker Desktop voltar, os mesmos arquivos de compose servem aos dois.
- **Requisitos afetados:** QA (ambiente de teste); nenhum requisito funcional.

## T-15 — Backup cifrado com GnuPG por chave pública e limites dos alertas

- **Status / data:** DECIDIDO, 2026-11-19 (lotes 6.3 e 6.4). Sem dependência nova: o GnuPG, o OpenSSL e o tar já vêm na imagem oficial do PostgreSQL.
- **Backup:** `pg_dump` em formato custom e o volume de fotos, com manifesto e SHA-256, num tar cifrado com a chave **pública** do dono (`gpg --recipient-file`); a privada nunca fica no servidor. Serviço `backup` só com a senha do `tecnocel_backup` (BYPASSRLS e leitura de tudo); `restore` manual, com o superusuário do banco e a chave privada montada só na execução. Restauração sempre em banco separado; restauração de uma loja num banco novo, como `tecnocel_owner` com o contexto da loja (a RLS forçada barra outra loja) e os gatilhos de regra desligados na carga, como no `pg_restore --disable-triggers`.
- **Alternativas consideradas:** `age` (pacote Debian, mais simples, mas dependência nova); OpenSSL simétrico (a mesma senha cifraria e decifraria no servidor). Descartadas.
- **Alertas:** janela deslizante de 15 minutos; limites padrão: 10 falhas de login por loja, 5 falhas de MFA por usuário, 3 bloqueios por tentativas por loja, 50 downloads e 10 exportações por usuário, e qualquer mudança de papel ou redefinição de senha e MFA. São valores iniciais para revisar com dados reais; o limite de estorno ou ajuste é do dono (G-29).
- **Consequências:** BACKUP_RECOVERY.md; ensaio em `scripts/backup/drill.sh`; agendamento horário, cópia externa protegida e monitor externo dependem da hospedagem (6.6).
- **Requisitos afetados:** SEC-021, SEC-027, SEC-M07, DB-M06, QA-022, QA-036, QA-M03.

## T-16 — Laravel 13.45.0 pela falha de validação de 2026-12-03

- **Motivo:** o `composer audit` de 2026-12-03 apontou PKSA-nbbk-znnv-3y2b (CVE-2026-142611, "Empty array key validation bypass", média) em `laravel/framework` >=13.0.0 <13.43.0. O projeto estava em 13.42.0.
- **Decisão do dono (2026-12-03):** "Sim, atualize antes" (atualizar antes do commit do leitor de IMEI).
- **O que mudou:** só `laravel/framework`, de 13.42.0 para 13.45.0 (a versão de correção mais nova da linha 13), com `composer update laravel/framework` sem as dependências. Uma primeira tentativa com `--with-dependencies` levava junto o Symfony 8.2 e outras bibliotecas; foi desfeita por ser maior que o pedido. `composer.json` passa a exigir `^13.43`, para o lock não voltar a uma versão afetada.
- **Verificação:** `composer audit` sem avisos; suítes, Pint e Larastan reexecutados (ver `docs/TEST_EVIDENCE.md`, EV-LARAVEL-13.45).
- **Rollback:** voltar `composer.json` e `composer.lock` do commit anterior e rodar `composer install`. Não há migração nem mudança de dados.

## T-17 — Bibliotecas de passkey atualizadas pelos avisos de 2026-12-04 e 05

- **Motivo:** o `composer audit` de 2026-12-07 apontou 15 avisos publicados em 2026-12-04 e 05 em dependências do `laravel/passkeys` 0.2.1 (que vem com o framework): `spomky-labs/pki-framework` 1.6.3 (13 avisos, corrigidos em 1.6.4), `spomky-labs/cbor-php` 3.4.2 (1 aviso, corrigido em 3.4.3) e `web-auth/webauthn-lib` 5.3.17 (1 aviso, x5c em mapa CBOR contorna a validação da cadeia de atestado, corrigido em 5.3.18). As passkeys estão desligadas no Fortify (T-06); o código afetado provavelmente não é alcançável (PROVÁVEL).
- **Decisão do dono (2026-12-07):** "Sim, atualize antes" (antes do commit da D-76).
- **O que mudou:** só o `composer.lock`, com `composer update spomky-labs/pki-framework spomky-labs/cbor-php web-auth/webauthn-lib` sem as dependências: pki-framework 1.6.4, cbor-php 3.5.0 (a versão que o Composer resolveu dentro do `^3.4` pedido pela webauthn-lib) e webauthn-lib 5.3.18. Nenhuma outra biblioteca mudou; `composer.json` sem mudança, porque são dependências indiretas.
- **Verificação:** `composer audit` sem avisos; suítes, Pint, Larastan e navegador reexecutados (ver `docs/TEST_EVIDENCE.md`, EV-DESBLOQUEIO-SEMPRE).
- **Rollback:** voltar o `composer.lock` do commit anterior e rodar `composer install`. Sem migração nem mudança de dados.

## T-18 — `nesbot/carbon` 3.15.2 pelos avisos de 2026-12-10

- **Motivo:** o `composer audit` apontou dois avisos de gravidade média no `nesbot/carbon` até 3.15.1 (CVE-2026-141398 e CVE-2026-140253): lentidão com textos muito longos em `isoFormat`, `translatedFormat` e `CarbonInterval::fromString`. O nosso código não chama essas funções (busca em `app` e `resources/views`).
- **Decisão do dono (2026-12-10):** "Sim e atualize".
- **O que mudou:** só o `composer.lock` (3.15.1 para 3.15.2); nenhuma outra biblioteca.
- **Verificação:** `composer audit` sem avisos; suítes, Pint, Larastan e navegador reexecutados (EV-CARBON).
- **Rollback:** voltar o `composer.lock` do commit anterior e rodar `composer install`.

## T-19 — Laravel 13.46.0, Guzzle 8.6.5 e cabeçalhos do proxy

- **Motivo:** o `composer audit` de 2026-12-10 apontou 11 avisos, de gravidade baixa a média: 6 no `laravel/framework` 13.45.0 e 5 no `guzzlehttp/guzzle` 8.5.0. Um deles foi reproduzido na homologação: o cabeçalho `X-Forwarded-Prefix` enviado de fora mudava os links da página de quem o enviava.
- **Decisão do dono (2026-12-10):** "Sim, grupo 1" (os cinco itens urgentes da auditoria).
- **O que mudou:** só o `composer.lock`, com quatro bibliotecas: `laravel/framework` 13.46.0, `guzzlehttp/guzzle` 8.6.5 e as duas de que o Guzzle depende, `guzzlehttp/promises` 3.2.0 e `guzzlehttp/psr7` 3.6.1. A atualização com todas as dependências mexeria em 25 bibliotecas e foi descartada. Em `bootstrap/app.php`, o proxy confiável passa a valer só para `X-Forwarded-For`, `-Host`, `-Port` e `-Proto`.
- **Verificação:** `composer audit` sem avisos; `TrustedProxiesTest` cobre o prefixo forjado; suítes, Pint, Larastan e navegador reexecutados (EV-AUDITORIA-G1).
- **Rollback:** voltar `composer.lock` e `bootstrap/app.php` do commit anterior e rodar `composer install`. Sem migração.

## T-20 — Papel `tecnocel_platform` e tabelas da ligação com o Master (fase 3)

- **Motivo:** o Master cadastra loja pelo `POST /platform/stores` (D-79 a D-84, `PLATFORM_API.md` 3.1). A rota roda na aplicação web, que não pode ter a credencial do dono (`tecnocel_owner`). Os papéis só nascem no `01-roles.sh`, na criação do volume, e o dono do banco não pode criar papel.
- **Decisão:**
  - **Papel:** `tecnocel_platform`, sem superusuário, BYPASSRLS, CREATEDB, CREATEROLE nem REPLICATION, e não é dono de nada.
  - **Privilégios:** SELECT e INSERT em `stores`, `users` e `user_roles`; UPDATE só em `users(password, password_must_change, updated_at)`; INSERT em `security_events`. Tudo o que é de loja passa pela RLS, com contexto na transação.
  - **Tabelas novas:**
    - `platform_store_links` (loja ↔ cliente do Master, chave cifrada com a APP_KEY);
    - `store_licenses` (último resultado do `sync.mySnapshot`; na fase 5, D-86, também o último resumo da mensalidade do `tecnocel.billingSummary`: `billing_status`, `billing_blocked`, `billing_amount` NUMERIC(14,2), `billing_plan_key`, `billing_plan_name`, `billing_period_end`, `past_due_since`, `grace_ends_at`, `auto_billing`, `billing_fetched_at` e a falha à parte em `billing_failure_at`/`billing_failure_code`; `billing_blocked` nulo = nunca recebido, sem bloqueio);
    - `platform_request_nonces`.
  - **RLS:** as duas primeiras têm a RLS padrão e mais a política `platform_access` só para o papel, pelo mesmo precedente do `lookup_read` em `users`, porque o cadastro acha a loja pelo `client_id` antes de existir contexto. A de nonces é de plataforma (lista P3). O `tecnocel_app` não recebe nada nelas.
  - **Credencial:** a senha fica no `.env.db` (`TECNOCEL_PLATFORM_PASSWORD`) e no `.env` (`DB_PLATFORM_PASSWORD`). `scripts/db/ensure-platform-role.sh` gera a senha que faltar, sem exibi-la, e aplica o `docker/db/init/02-platform-role.sh` como superusuário. É idempotente e roda antes das migrations em `setup.sh`, `setup.ps1` e `homolog-install.sh`. Num volume novo, o `02` roda sozinho.
  - **Ordem:** sem o papel, a migration falha nos GRANT, de propósito.
  - **Testes de superfície (D-79 muda a D-13 e a D-23):** `PlatformSurfaceTest` passa a aceitar uma única rota de plataforma, `POST platform/stores`, servida por `ProvisionStoreController`, com `VerifyPlatformSignature` e fora do grupo web. O resto da plataforma continua só por artisan. A varredura de dados de cliente ganhou `app/Domain/Licensing` e aceita as tabelas `platform_store_links`, `store_licenses` e `platform_request_nonces`. Só `ProvisionStore.php` pode tocar `users` e `user_roles`, por exceção nominal no molde da D-26, com testes negativos: o mesmo código em outro arquivo é reprovado, e tabelas de cliente, OS e dinheiro continuam reprovadas nele.
  - **Cabeçalhos:** os nomes `x-tecnocel-timestamp`, `x-tecnocel-nonce` e `x-tecnocel-signature` ficam em minúsculas no middleware. HTTP não diferencia maiúsculas, o Master manda `X-Tecnocel-*` e funciona. Fazem parte do protocolo, não do nome exibido do produto, que segue só em `config/tecnocel.php` (D-12, `LayoutTest`).
  - **Configurações da loja:** não são criadas no cadastro; nascem na primeira gravação, como no `platform:store-create`.
- **Verificação:** `PlatformRoleTest` (papel, privilégios exatos, RLS por loja, ligação sem contexto, nonce); RLS-03 com o nonce na lista P3; backup local OK; dump restaurado num banco descartável com RLS-11 OK.
- **Rollback:** `migrate:rollback` da migration `2026_12_18_100000` e `DROP ROLE tecnocel_platform` como superusuário.

## T-21 — Modo Suporte: guarda antes da transação, usuário Suporte por loja e cliente no link (fase 4)

- **Status / data:** DECIDIDO, 2026-12-19, com a revisão técnica. Implementado em 2026-12-19 (lotes 4.2 a 4.6, commit local 9d6597f).
- **Loja do link:** todas as lojas usam o mesmo endereço (D-80) e `support.redeem` só responde com a chave da loja. O Master passa a mandar o número do cliente no fragmento (`/suporte/entrar#token=...&cliente=<id>`), só para o Tecnocel; o Tecnocel acha a loja pela `platform_store_links` e resgata com a chave dela. Cliente trocado à mão não abre nada: o Master filtra o token pela loja da chave e devolve o mesmo erro.
- **Chamadas ao Master fora da transação (AGENTS.md §7):** `SetStoreContext` abre a transação da requisição inteira. Por isso `checkSession` (cache de 15 s) e `logWrite` rodam num middleware de suporte que vem antes dele. A escrita em suporte só passa se estiver numa lista fechada (componente Livewire e método, ou rota) que dá o `procedurePath` e o resumo; o que não está na lista é recusado. A mesma lista é o inventário dos testes. O resumo segue o `supportWriteSummarySchema` do Master: objeto estrito com `fields`, `ids`, `codes` e `flags` (os dois vazios vão como objeto), e nomes de campo só com letra, número e `_`, até 41 caracteres; faltar uma chave faz o Master recusar a escrita (EV-FIX-F4-01). Na tela do item, "Dar entrada" e "Arquivar item" não aparecem para o suporte (decisão do dono em 2026-12-19, EV-FIX-F4-02); entrada de mercadoria e arquivar continuam fora da lista.
- **Quem faz:** 25 colunas obrigatórias de "quem fez" apontam para `users`. Cada loja ganha um usuário "Suporte" próprio, sem senha, que não entra pelo login, não aparece na lista de usuários e não conta como "administrador que já entrou". Não é a conta de ninguém da loja (D-81). O e-mail de quem do suporte fez vai junto na Auditoria da loja.
- **Permissões:** calculadas num lugar só para o usuário Suporte, conforme o modo do Master, a D-81, a D-82 com as liberações da sessão e a D-85. As Policies existentes negam sozinhas; as áreas fechadas também negam por rota. Um teste de arquitetura confere que toda ação Livewire pública está na lista ou é negada ao suporte. Sem `Gate::before` que libere.
- **Implementação (2026-12-19):**
  - **Guarda:** `SupportGuard` vem antes de `SetStoreContext`. Sem sessão de suporte, não faz nada. Prazo vencido, sessão encerrada no Master ou Master sem resposta: o suporte sai (falha fechada). A lista fechada (`SupportWrites`) tem três escritas, todas do estoque: cadastrar produto, alterar produto e ajustar quantidade. Cada uma passa por `support.logWrite` e só grava com `accepted === true`. Qualquer outra chamada que muda estado responde 403 e vira `support_write_refused`.
  - **Inventário:** um teste lê, por reflexão, toda ação pública de todo componente Livewire e exige que ela seja escrita da lista, leitura ou recusada. Ação nova sem classificação reprova. Os ganchos `updated*` foram revistos (2026-12-19): só refazem a tela, não gravam. Os `mount()` também, porque GET não passa pela lista: só leem. O único evento (`venda-registrada`) vem depois de uma venda, que o suporte não fecha; o `__dispatch` dele cai em 403 (falha fechada). Não há componente lazy nem poll.
  - **Permissões:** `SupportPermissions` tem a lista `NUNCA` como trava final: usuários, estorno, apagar ou exportar, WhatsApp, Auditoria, abrir ou cancelar OS e `support.release`.
  - **Liberação:** permissão nova `support.release`, só do administrador, com MFA. Liberar pede a senha na hora (cinco tentativas por minuto); desfazer não pede. As duas ações vão para a Auditoria (`support_area_released`, `support_area_revoked`).
  - **Senha recente:** o Suporte não tem senha. A guarda marca `auth.password_confirmed_at` para ele, assim a tela de confirmação de senha não o trava; as telas continuam presas às permissões. Nas ações, `RecentPasswordConfirmation` só aceita, para o Suporte, a escrita registrada no Master nesta requisição.
  - **Máscara (D-82):** `SupportMasking`, no modelo `Customer` (nome, telefone, WhatsApp; endereço e observações somem), em quem retirou a OS (`delivered_to_name`), em quem aprovou o orçamento (`approved_by_name`) e nas duas consultas da camada Reports que leem o nome direto. As mensagens de WhatsApp não aparecem em tela.
  - **Autoria:** `audit_entries.support_session_id` e `stock_movements.support_session_id`. A Auditoria e o livro do estoque mostram "Suporte (e-mail)".
  - **Repetição:** a mesma sessão do Master não entra duas vezes.
- **Riscos que ficam:**
  - Se o Master encerrar a sessão e o suporte não fizer outra requisição, a faixa do administrador some só quando o prazo vencer: a tela da loja não chama o Master de dentro da transação.
  - A busca de OS por telefone continua aberta ao suporte. Com ela, dá para confirmar um número que o suporte já conhece, mas não para ler um que ele não tem.

## T-22 — Mensalidade: bloqueio da loja por lista fechada, leitura pela conexão da plataforma e pagamento fora da transação (fase 5)

- **Status / data:** DECIDIDO, 2026-12-19, com a revisão técnica. Implementado em 2026-12-19 (lotes 5.2 a 5.4, commit local 2bd9ddd; a pausa do WhatsApp no commit local 2e24fc5). Regras do dono na D-86.
- **Resumo:** `SyncLicenses` busca `tecnocel.billingSummary` logo depois de um `sync.mySnapshot` bem-sucedido, fora de transação, e grava as colunas `billing_*` de `store_licenses` (`BillingSummaryWriter`). A falha só marca `billing_failure_*` e mantém o último resumo bom.
- **Leitura do bloqueio:** `BillingStatus`, uma vez por requisição (`scoped`), lê pela conexão `pgsql_platform` no contexto da loja, como o `SupportLinkLookup` da T-21. O `tecnocel_app` continua sem acesso a `store_licenses` (teste da T-20). Bloqueia só com ligação ao Master e `billing_blocked = true`. Sem ligação, sem resumo (nulo) ou com erro nessa leitura, não bloqueia (falha aberta, D-84).
- **Permissões:** `User::permissions()` corta as permissões para `BillingBlock::ALLOWED` (OS em consulta, orçamento, anexos e `billing.view`) quando a loja está bloqueada; vale também para o Suporte. Ninguém ganha o que não tinha. `requiresMfa()` olha os papéis sem o corte: o administrador bloqueado continua obrigado ao TOTP, e a sessão aberta no bloqueio não vira administrador sem MFA quando o pagamento libera a loja.
- **Lista fechada:** `EnforceBillingBlock`, no grupo web depois do MFA. Telas: `mensalidade`, OS (lista, tela, aviso de entrega, termo e anexos). Também ficam abertos, por serem o mínimo para chegar até elas e sair: login, troca de senha obrigatória, `conta/seguranca` e as rotas `user/*` do Fortify (cadastro do TOTP e confirmação de senha), logout, sair do suporte e o relatório da CSP. No Livewire passa só a chamada que não grava (`SupportWrites::classify` devolve lista vazia). Tela fora da lista volta para "Sua mensalidade" (administrador) ou para as OS; escrita e chamada JSON recebem 403 com a mensagem do bloqueio. As Policies continuam sendo o controle principal.
- **Suporte:** no `SupportGuard`, loja bloqueada força "leitura" antes do `support.logWrite`: o Master não registra escrita que não aconteceu. Motivo da recusa na Auditoria: `loja_bloqueada`.
- **Pagamento:** botão em `POST /mensalidade/pagar`, fora de `SetStoreContext`, do `SupportGuard`, do MFA e da lista. O controller confere usuário, `billing.view`, MFA e troca de senha num contexto curto e só depois chama `billing.changePlan` (plano do resumo, e-mail do administrador, volta para `APP_URL/mensalidade`). Segue só para `https` do Mercado Pago (`mercadopago.com` ou `.com.br`, sem porta nem usuário). O `MasterApiGateway::mutation` aceita, além das `support.*`, só `billing.changePlan`.
- **Riscos que ficam:**
  - Cada requisição autenticada abre a conexão da plataforma para ler o resumo (uma consulta, uma vez por requisição).
  - Depois do pagamento, a loja só é liberada na próxima volta da sincronização (até 5 minutos) ou pelo aviso `license-refresh` do Master.
  - Uma mensagem de pós-venda que já estava na fila no momento do bloqueio fica "na fila" e não volta sozinha depois do pagamento (só a tarefa pendente volta). A janela é de segundos entre agendar e enviar.
- **WhatsApp automático (G-35, D-86):** o único envio que sai sozinho é o pós-venda. `DispatchDueFollowUps` não agenda nada para loja bloqueada (as tarefas ficam pendentes) e `SendWhatsAppMessage` não assume a mensagem que já estava na fila. Depois do pagamento tudo volta, passando de novo pela checagem de envio. Os outros avisos dependem de clique e já são recusados pelo bloqueio. Nenhum job nem comando autoriza pelas permissões do usuário, então o corte de permissões não quebra tarefas (busca em `app/Domain/*/Jobs` e `app/Console`).
  - Antes do pagamento de teste real: conferir se a assinatura em modo de teste do Mercado Pago aceita o e-mail real do administrador como pagador (o botão manda esse e-mail).
  - Localmente o Master recusa `backUrl` sem https público, então o pagamento real de teste depende das credenciais de teste do Mercado Pago e de um endereço https (BLOCKED).

## T-23 — Exclusão de loja: função única no banco para o papel da plataforma

- **Status / data:** DECIDIDO, 2026-12-22 (D-95).
- **Decisão:** `app_private.delete_linked_store(cliente, loja)`, `SECURITY DEFINER`, EXECUTE só do `tecnocel_platform`. Confere a ligação com o Master dentro do contexto da loja, desliga os gatilhos de imutabilidade só naquela transação e apaga as linhas da loja em todas as tabelas com `store_id`, sem lista fixa. Qualquer falha desfaz tudo.
- **Alternativa recusada:** dar DELETE ao app ou um parâmetro de sessão que afrouxe os gatilhos; os dois poderiam ser usados por uma falha do app.
- **Arquivos:** saem depois do banco; se algum ficar, a resposta avisa e repetir o pedido com o número da loja refaz a limpeza.

## T-24 — E-mail de login liberado: gatilho no banco e escolha da loja no servidor

- **Status / data:** DECIDIDO, 2026-12-22 (D-96).
- **Decisão:** `login_email_releases` (loja, e-mail) é gravada só pelo `tecnocel_platform`. O gatilho `app_private.check_login_email` (`SECURITY DEFINER`, sem EXECUTE para ninguém) substitui a unicidade global: recusa e-mail que exista em outra loja sem liberação, com trava por e-mail contra dois cadastros ao mesmo tempo. O erro mantém o nome `users_email_unique`.
- **Login:** `find_login_by_email` devolve uma linha por loja ativa; a senha é conferida em cada uma, no contexto dela. As opções ficam na sessão por 5 minutos, valem uma vez e só contêm lojas em que a senha conferiu.
- **Funções `SECURITY DEFINER`:** passam de três para cinco, listadas por nome em `RlsCatalogTest`.

## T-25 — Avisos de segurança de dezembro: 14 bibliotecas, Symfony 8.1.15 e Fortify 1.45.0

- **Motivo:** o `composer audit` de 2026-12-23 reprovou 12 bibliotecas, com vários avisos de nível alto. Pedido do dono no mesmo dia.
- **O que mudou no `composer.lock`:** `guzzlehttp/guzzle` 8.8.1, `guzzlehttp/psr7` 3.6.2, `laravel/fortify` 1.45.0, `laravel/passkeys` 0.3.1, `league/commonmark` 2.11.2, `spomky-labs/pki-framework` 1.6.5, `vlucas/phpdotenv` 5.8.1 e, em 8.1.15, `error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing` e `serializer` do Symfony. `psr7` e `passkeys` subiram só por exigência do Guzzle e do Fortify. Nenhum pacote entrou ou saiu. A linha 8.2 do Symfony foi evitada: a 8.1.15 já corrige.
- **O que atinge o Tecnocel, lendo o uso no código (PROVÁVEL; nenhum ataque foi reproduzido):** envio de arquivo (`FileBag`, CVE-2026-149603), porque o sistema recebe fotos; IP informado pelo proxy (CVE-2026-149602 e 149622), usado nos limites de tentativa; tempo de resposta e limite do login no Fortify, já cobertos em parte pelo hash falso e pelos limites próprios.
- **O que não é usado:** cache HTTP e assinatura de endereço do Symfony, Serializer, sessão em PDO ou Sodium do Symfony, envio de e-mail (`MAIL_MAILER=log`), Markdown e passkeys. O Guzzle só chama o Master e o WhatsApp.
- **Mudanças de comportamento do Fortify:** login recusado leva pelo menos 0,2 s; o código de duas etapas não vale de novo, nem um anterior a ele; confirmar a senha passa a ter limite de 6 tentativas por minuto. Em `config/fortify.php` esse limite ganhou contagem própria, para não ser dividido com outros envios.
- **Rollback:** voltar `composer.lock` e `config/fortify.php` do commit anterior e rodar `composer install`. Sem migração.
- **Na publicação:** conferir a saída inteira do `composer install`. No ambiente local ele parou no meio, porque uma pasta de `vendor` pertencia ao root.

## T-26 — Troca de versão com o preparo separado e o web congelado (2026-12-30)

- **Motivo:** na publicação da 5ced048 o site respondeu 500 por cerca de 8 segundos. O `composer install` rodava dentro do `vendor` em uso, e um arquivo faltou no meio da cópia. Pedido do dono no mesmo dia.
- **Decisão:** preparar `vendor` e `public/build` numa pasta ao lado e trocar tudo com o `web` congelado; os pedidos esperam na fila do sistema em vez de receber erro. O nginx passa a procurar o endereço do `app` a cada 2 segundos.
- **Descartado:** duas pilhas completas lado a lado (mais memória numa VPS dividida e duas versões no mesmo banco) e mexer no Caddy, que atende os outros sites.
- **Limite:** pedido que ainda estiver em andamento no instante da troca tem até 10 segundos para terminar. Mudança na configuração do `web` ainda refaz esse contêiner, com uma pausa curta.
