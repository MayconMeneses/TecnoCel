# Arquitetura do Tecnocel

Documento de arquitetura (seções 7, 18 e 20 a 28 do PROMPT_MESTRE e decisões D-01 a D-23). Escrito na Fase 0, antes de existir código.

Legenda: CONFIRMADO = decisão do dono ou texto do prompt. PROVÁVEL = conhecimento prévio sobre PostgreSQL, Laravel e pacotes, sem fonte consultada hoje. DESCONHECIDO = precisa de verificação antes de fixar.

## 1. Visão geral

- Monólito modular em Laravel (PHP 8.5, Laravel 13, Livewire 4; versões em `docs/research/VERSIONS.md`, Livewire 4 é PROVÁVEL). CONFIRMADO: sem microsserviços.
- Um sistema único para várias lojas (D-01). Cada loja é uma linha em `stores`, e todo dado de loja leva `store_id` (nome padrão; `company_id` não é usado).
- PostgreSQL com isolamento em duas camadas: escopo global e Policies no Laravel, e RLS no banco já na v1 (D-08). A RLS complementa as Policies e não as substitui (prompt, seção 23).
- Regras críticas, cálculos financeiros e segurança ficam no backend. A interface só valida a entrada, chama uma Action e exibe o resultado.
- Fila no próprio PostgreSQL (driver `database`), sem Redis. WhatsApp por fila, nunca dentro de requisição.
- O nome do produto vive em um único arquivo de configuração (D-12). O nome da loja é dado cadastrado em `stores`.

## 2. Estrutura de pastas por domínio

```
app/
  Domain/<Dominio>/{Models,Actions,Policies,Enums,Data,Jobs}
  Livewire/<Dominio>/        só interface
  Http/                      middlewares, controllers de download, webhook
  Support/{Money,Tenancy,Security}
database/{migrations,seeders,factories}
resources/{views,css,js}
routes/
tests/{Unit,Feature,Browser,Security}
docs/{architecture,security,database,requirements,decisions,deployment,evidence}
```

Domínios: `Stores`, `Identity`, `Customers`, `ServiceOrders`, `Quotes`, `Finance`, `Warranty`, `Attachments`, `WhatsApp`, `Reports`, `Audit`.

Desvio em relação à estrutura conceitual do prompt (seção 7): Models, Policies e Jobs ficam dentro de cada domínio em vez de pastas globais. Motivo: um arquivo por assunto e fronteiras visíveis, o que ajuda contra God Files. Registrar em `docs/decisions/` (DECISIONS.md). Pastas `Events`, `Listeners` e `Notifications` só nascem se houver uso real.

## 3. Responsabilidades

| Peça | Faz | Não faz |
| --- | --- | --- |
| **Action** | Um caso de uso que muda estado (`OpenServiceOrder`, `SendQuote`, `ApproveQuote`, `RefuseQuote`, `DeliverServiceOrder`, `RecordPayment`, `RefundPayment`, `OpenWarrantyReturn`). Um método `execute`, dentro de transação. | Uma Action por campo. Receber objetos de requisição ou de Livewire. |
| **Service** | Fala com o mundo externo (cliente da Cloud API do WhatsApp, `ImageSanitizer`) ou faz consulta de leitura (`Reports`). | Guardar regra de negócio. |
| **Policy** | Uma por modelo. Consulta o mapa de permissões (D-19) e a loja. Negar por padrão. | Usar `Gate::before` que libere tudo. Existir superusuário. |
| **Livewire** | Valida entrada, chama a Action, mostra o resultado. Meta de cerca de 150 linhas por componente. | Regra de negócio, cálculo de dinheiro, acesso direto a SQL. |
| **Job** | Recebe `store_id` e IDs, abre contexto e transação, executa. | Receber modelo completo com dados pessoais. |

Regras de composição:

- Efeitos dentro da transação são chamados explicitamente (a entrega chama `CreateWarranty`). Eventos do Laravel só para efeitos depois do commit, como agendar o pós-venda.
- Sem repositórios genéricos nem interfaces antecipadas (seção 4 do prompt).
- Teste de arquitetura (Pest `arch()`): `Domain` não importa `Livewire` nem `Http`; só o motor de transições escreve `status`; `DB::raw`, `DB::select`, `DB::statement` e `withoutGlobalScopes` só em classes autorizadas.
- Limite de cerca de 300 linhas por arquivo, verificado por teste. Exceções (migrations, arquivos gerados) em lista justificada.

## 4. Diagrama dos módulos

```mermaid
flowchart TD
  UI[Livewire / Blade] --> ACT[Actions]
  HTTP[Webhook WhatsApp / Downloads] --> ACT
  ACT --> POL[Policies + Permission]
  ACT --> SO[ServiceOrders<br/>motor de transições]
  SO --> QT[Quotes<br/>versões imutáveis]
  SO --> ATT[Attachments]
  SO --> WAR[Warranty]
  SO --> FIN[Finance<br/>pagamentos, estornos, custos]
  FIN --> MON[Support/Money]
  QT --> MON
  ACT --> CUS[Customers]
  ACT --> AUD[Audit<br/>events + security_events]
  SO --> WA[WhatsApp<br/>fila + gateway]
  WA --> JOB[Jobs / Scheduler]
  REP[Reports<br/>leitura SQL] --> FIN
  REP --> SO
  ID[Identity<br/>Fortify + MFA] --> ST[Stores / CurrentStore]
  ACT --> ST
  ST --> DB[(PostgreSQL<br/>RLS por store_id)]
  PLAT[Comandos artisan<br/>plataforma] --> ST
```

## 5. Multiempresa na aplicação

- **Coluna e chaves.** `store_id NOT NULL` em toda tabela de dado de loja. Tabelas-pai têm `UNIQUE (store_id, id)` e as chaves estrangeiras são compostas `(store_id, pai_id)`, para que o banco recuse vínculo entre lojas. Índices começam por `store_id`. Protocolo da OS único por `(store_id, numero)`.
- **CurrentStore.** Singleton preenchido a partir da sessão do usuário autenticado. Nunca vem de URL, corpo da requisição ou propriedade Livewire.
- **Escopo global.** Trait `BelongsToStore` aplica o filtro e preenche `store_id` na criação. **Falha fechada**: sem contexto, o escopo lança exceção em vez de devolver tudo.
- **Livewire.** Propriedades públicas com ID são adulteráveis. Usar `#[Locked]` e reautorizar pela Policy em cada ação. Route model binding de outra loja responde 404.
- **Validação.** Regras `unique` e `exists` sempre com escopo de loja. Caminhos de arquivo e chaves de cache levam o prefixo da loja.
- **Jobs.** Middleware de job abre a transação e o contexto, falha se o contexto já estava preenchido, e se recusa a rodar sem `store_id`. A tabela `jobs` é da plataforma e não guarda dado pessoal.
- **Consultas raw.** Só na camada `Reports`, com `store_id` explícito no `WHERE`. Verificado por teste de arquitetura. A RLS segura qualquer escorregão.
- **Tabela `stores`.** Sem RLS e sem dado de cliente (nome, status). Sem contexto, as demais tabelas devolvem zero linhas, então o administrador da plataforma não alcança dados de cliente por construção (D-07).

## 6. RLS e papéis do banco (resumo)

O detalhe (políticas por tabela, DDL, funções) vai para `docs/database/`. Tudo abaixo é PROVÁVEL até conferir na documentação do PostgreSQL.

| Papel | Uso | Propriedades |
| --- | --- | --- |
| `tecnocel_owner` | Migrations e deploy; dono das tabelas | A aplicação nunca o usa. Sem `BYPASSRLS`. |
| `tecnocel_app` | PHP-FPM, worker e scheduler | `LOGIN`, não superusuário, sem `BYPASSRLS`, não dono. Só DML. `REVOKE UPDATE, DELETE` nas tabelas imutáveis. |
| `tecnocel_backup` | `pg_dump` | Único com leitura total, usado só pelo backup, fora da aplicação. |

- **Contexto:** `set_config('app.store_id', :id, true)` (equivale a `SET LOCAL`) dentro de transação. O valor some no commit ou rollback, o que é seguro com conexão reaproveitada, worker longo e PgBouncer em modo transação. O `set_config` de sessão (terceiro argumento `false`) é rejeitado: pode vazar a loja A para o usuário seguinte.
- **Requisição web:** middleware abre `DB::transaction` e define o contexto no início. Chamada HTTP externa nunca roda dentro dela.
- **Job com chamada externa:** duas transações curtas, uma para ler e marcar `enviando`, outra para gravar o resultado. A chamada fica entre as duas, fora de transação.
- **Política:** `USING` e `WITH CHECK` com `store_id = (SELECT NULLIF(current_setting('app.store_id', true), '')::bigint)`, em todas as tabelas de loja, com `ENABLE` e `FORCE ROW LEVEL SECURITY`.
- **Exceções controladas** (funções `SECURITY DEFINER` com `search_path` fixo e EXECUTE mínimo; cinco, listadas por nome em `RlsCatalogTest`): `delete_linked_store` (só o papel da plataforma, T-23), o gatilho `check_login_email` (T-24), `find_login_by_email`, `resolve_store_by_phone_number_id` (só depois de validar a assinatura do webhook) e `list_active_store_ids` (scheduler despacha um job por loja).
- **Views financeiras** com `security_invoker = on` (exige PostgreSQL 15 ou mais novo, PROVÁVEL).
- **Armadilha de teste:** a suíte e o banco de teste precisam usar `tecnocel_app`. Como dono ou superusuário, tudo passa sem a RLS valer. `RefreshDatabase` mistura contextos de `SET LOCAL`; nos testes de RLS usar `DatabaseTruncation` ou conexão dedicada.
- **Testes obrigatórios:** sem contexto zero linhas; sem leitura cruzada e `WITH CHECK` recusa `store_id` alheio; catálogo exige RLS forçada em toda tabela com `store_id`; `tecnocel_app` sem superusuário, `BYPASSRLS` ou posse; sem vazamento de contexto entre requisições; jobs sem contexto falham; `SECURITY DEFINER` com `search_path` e `GRANT` corretos; FKs compostas; consulta raw sem filtro só vê a loja atual; IDOR por Livewire, rota, download, relatório e fila; restauração de backup com RLS ativa.

## 7. Autenticação, MFA e sessão

- **Fortify** (PROVÁVEL a melhor escolha; compatibilidade com Laravel 13 e PHP 8.5 é DESCONHECIDA, verificar no Packagist) com telas próprias em Blade e Livewire. Sem Breeze (traz cadastro e verificação de e-mail desnecessários) e sem Jetstream (equipes e opinião demais). TOTP próprio é descartado por risco de erro (janela, reuso de código, comparação em tempo constante). Verificar se o Fortify bloqueia reuso do mesmo código TOTP na janela; se não, guardar o último passo usado.
- **MFA obrigatório** para quem tem qualquer permissão administrativa, decidido pela permissão efetiva e não pelo nome do perfil (middleware `EnsureMfaForAdmins`). Cadastro do TOTP forçado no primeiro acesso, com códigos de recuperação.
- **Ações sensíveis** (gerir usuários, estorno, ajuste) pedem confirmação de senha recente.
- **Sessão** em banco, regenerada no login, invalidada quando o papel muda. Cookies seguros e `SameSite`. Limite de tentativas por usuário e por IP. Senha com hash seguro, nunca reversível.
- **Perda de dispositivo:** outro administrador da loja redefine o MFA, com auditoria. Para loja com um só administrador, procedimento documentado com o operador da plataforma (risco de tomada de conta, mitigado por registro e aviso).
- **Papéis (D-19):** `enum Role` e `enum Permission`, mapa papel→permissões em um arquivo, tabela `user_roles(user_id, role)` para acúmulo de funções (permissões efetivas são a união). Sem tabelas `roles` e `permissions`: desvio do §19 do prompt, a registrar em DECISIONS.md. A matriz fica em `docs/PERMISSIONS_MATRIX.md` e um teste compara código e documento. As Policies só chamam `can(Permission)`, então migrar para Spatie depois é localizado.
- O técnico só vê OS atribuídas e não vê valores.

## 8. Plataforma por artisan (D-13)

Sem painel web na v1. Comandos: criar, suspender e reativar loja; criar o primeiro administrador da loja.

- A senha temporária é exibida uma única vez. Troca de senha e cadastro de MFA são obrigatórios no primeiro login.
- Não existe tabela `platform_admins` na v1 (D-23): quem administra a plataforma é quem tem acesso ao servidor e roda os comandos artisan, sem acesso a dado de cliente (D-07). Cada comando é registrado em `security_events`. Painel web da plataforma fica fora do escopo até pedido do dono.
- Não há e-mail transacional no escopo.
- Se um dia houver painel, será mínimo, com guard e cookie separados e MFA sem exceção (o Fortify atende um guard só; PROVÁVEL).

## 9. Filas e scheduler

- Driver `database` no PostgreSQL. Worker supervisionado (systemd ou supervisor em produção) e `schedule:run` por cron a cada minuto. Em dev, serviços `worker` e `scheduler`.
- Tentativas, backoff com jitter, registro de falhas (`failed_jobs`) e reprocessamento controlado. Locks só onde necessário.
- Idempotência: chave única da mensagem e `wamid` único. Trava condicional `UPDATE ... WHERE status = 'enfileirada'`. Mensagem não duplica após reinício.
- Fluxo do pós-venda: a entrega grava `customer_follow_ups` (+7 dias) na mesma transação. O scheduler varre os vencidos e despacha um job por mensagem, que revalida consentimento, estado da OS, template e qualidade da conta.
- Como fila e dados estão no mesmo banco, o job pode nascer na transação da entrega. O comportamento de `after_commit` com driver `database` no Laravel 13 é DESCONHECIDO.
- Gateway `fake` por padrão fora de produção. O envio real é uma chave por loja, desligada até confirmar o custo (D-09). Detalhes em `docs/WHATSAPP_INTEGRATION.md`.

## 10. Uploads

- Validação de conteúdo real: `image` e `mimes` do Laravel, mais `getimagesize` com limite de largura × altura antes de decodificar (bomba de descompressão). Limites de tamanho e de quantidade por OS.
- Reprocessamento com GD (JPEG ou WebP): remove EXIF e GPS e neutraliza arquivo poliglota. Aplicar a orientação do EXIF antes de apagá-lo. GD não lê HEIC (PROVÁVEL); aceitar `image/jpeg,image/png,image/webp` e testar em iOS.
- Armazenamento em disco privado fora da raiz pública, caminho `stores/{store_id}/os/{os_id}/{uuid}.jpg`. O nome original nunca entra no caminho. A tabela guarda `store_id`, hash, tamanho e tipo.
- Acesso por rota autenticada que passa pela Policy, mais URL assinada com TTL curto (5 minutos). `Cache-Control: private, no-store`. Cada download vai para `security_events`.
- Sem ClamAV na v1: o reprocessamento cobre imagens. Retenção definida por job de exclusão, prazo pendente (G-16).

## 11. Auditoria e logs

- Duas tabelas somente inserção, sem pacote de activity log: `service_order_events` (histórico de negócio) e `security_events` (login, falhas, MFA, mudança de papel, download, ciclo de vida da loja, webhook inválido). `REVOKE UPDATE, DELETE` mais gatilho que lança erro nas tabelas imutáveis (eventos, pagamentos, versões de orçamento).
- `security_events` aceita `store_id` nulo no `INSERT` (login falho de usuário desconhecido). A leitura é restrita à loja.
- Logs de segurança em canal separado, em JSON, distintos dos logs operacionais. Sem senha, token ou dado pessoal excessivo nos logs.
- Centralização externa dos registros críticos: DESCONHECIDA e com custo; avaliar na Fase 6. Alertas de comportamento suspeito (falhas de login em série, webhook inválido) entram com a monitoração.
- Edição de cliente sem histórico de campos: lacuna a decidir.

## 12. Headers HTTP e CSP

- HSTS, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, proteção contra framing (`frame-ancestors`), cookies `Secure`, `HttpOnly` e `SameSite`. Debug desligado em produção. Segredos fora do código e do `.env` versionado.
- **Risco do Alpine com CSP (PROVÁVEL):** o build padrão do Alpine avalia expressões com `new Function`, o que exige `unsafe-eval`. O prompt proíbe afrouxar a CSP para resolver compatibilidade. Existe um build compatível com CSP do Alpine, com limitações de sintaxe nas expressões inline; a compatibilidade com Livewire 4 é DESCONHECIDA. Decidir na Fase 1, antes de escrever centenas de expressões inline que depois não funcionem.
- **Estratégia Report-Only:** subir a CSP em `Content-Security-Policy-Report-Only` com endpoint de relatório, percorrer todos os fluxos (incluindo Livewire e uploads), corrigir violações, e só então ativar o bloqueio. Nonce por requisição para scripts, se o build escolhido permitir. Nenhuma proteção é removida para contornar incompatibilidade.

## 12a. Aviso de nova versão (D-24)

A versão publicada vem de configuração central (APP_VERSION ou tag de release, gerada na implantação, lida em `config/tecnocel.php`). O layout embute a versão carregada em uma meta tag e um endpoint público e leve devolve só o número da versão atual. Um script pequeno, compatível com a CSP escolhida em T-12 (sem `unsafe-eval`, nonce se o build permitir), compara as duas ao abrir, ao voltar o foco e periodicamente; se diferirem, mostra o aviso com o botão "Atualizar agora", que recarrega a página e pede confirmação se houver formulário com alteração não salva. A integração com a detecção de mudança de assets do Livewire/Vite é PROVÁVEL e fica por verificar; se não servir, vale o mecanismo próprio acima.

## 13. Ambiente Docker de desenvolvimento

Compose próprio, partindo de `sail:publish` (o Sail puro serve com `artisan serve`, cria usuário de banco superusuário e tem suporte a PHP 8.5 DESCONHECIDO).

| Serviço | Função |
| --- | --- |
| `app` | php-fpm 8.5 |
| `web` | nginx |
| `db` | PostgreSQL (versão a fixar, ver VERSIONS.md) |
| `node` | Vite |
| `worker` | `queue:work` |
| `scheduler` | `schedule:work` |

- **Volumes nomeados (D-18):** `vendor` e `node_modules` ficam em volumes do Docker, fora do bind mount. O repositório permanece na pasta atual, que está no OneDrive e tem acento e espaço no caminho. Reavaliar (mover para C:\dev ou WSL2) se houver lentidão ou corrupção por sincronismo.
- **Banco:** script de inicialização cria `tecnocel_owner`, `tecnocel_app` e o banco de teste. A suíte usa `tecnocel_app`.
- **Estado local (ENV_CHECK):** Docker CLI presente e daemon parado; PHP, Composer e psql ausentes. Tudo roda nos containers. O dono liga o Docker.
- Banco só na rede interna do compose, com SCRAM-SHA-256. O web é publicado só em 127.0.0.1:8080.
- **Arquivos de ambiente (lote 1.1):** três, todos fora do versionamento: .env (aplicação), .env.db (inicialização do banco) e .env.owner (credenciais do dono). Nos serviços da aplicação os dois últimos são sobrepostos por /dev/null, então o app não enxerga credenciais do dono.
- **Conexões Laravel:** pgsql usa tecnocel_app (aplicação e testes); pgsql_owner usa tecnocel_owner e serve só às migrations, executadas pelo serviço migrate. Detalhes no complemento da T-03 em [decisions/TECHNICAL.md](decisions/TECHNICAL.md).

## 14. Ferramentas de qualidade

| Ferramenta | Finalidade |
| --- | --- |
| Pest (sobre PHPUnit) | Testes unitários, de funcionalidade e de arquitetura (`arch()`: escopo de loja, proibição de float, dependências entre camadas) |
| `Livewire::test()` | Componentes sem navegador |
| Pest browser ou Dusk | Só fluxos críticos: login com MFA, OS até a entrega, tela em 375 px. Compatibilidade com PHP 8.5 DESCONHECIDA; Dusk é o recuo |
| Larastan | Tipos e regra contra `float`; começar no nível 6 e subir. Compatibilidade com Laravel 13 DESCONHECIDA |
| Pint | Estilo, com `--test` no CI |
| `composer audit`, `npm audit` | Vulnerabilidades conhecidas nas dependências |
| gitleaks | Segredos em commit e CI |
| Teste de tamanho de arquivo | Falha acima de 300 linhas |
| Trivy e ZAP baseline | Fase 6 (imagem e DAST) |

CI (GitHub Actions) só quando o dono pedir; o Postgres do CI usa `tecnocel_app`.

## 15. Decisões de domínio que moldam a arquitetura

- **Dinheiro (D-20):** `NUMERIC(14,2)` no banco; classe `Money` própria em centavos inteiros (cerca de 60 a 80 linhas, sem dependência). O cast do Eloquent lê a string do banco e nunca passa por float. Larastan ou teste proíbe `float`, `floatval` e `round(` em `Finance` e `Quotes`. `brick/money` e BCMath descartados por ora (PROVÁVEL; reavaliar se surgirem frações ou impostos).
- **Máquina de estados:** tabela de transições como constante PHP e um motor único `TransitionServiceOrder` (travar, validar permissão e estado, checar pré-condições, gravar status e evento). Cobre D-14 (recusa em um clique, só ator e hora), D-15 (devolver sem conserto, motivo obrigatório) e D-16 (voltar para conserto, motivo obrigatório). Coluna `outcome` (`repaired` | `not_repaired`) com CHECK no banco.
- **Concorrência:** `lockForUpdate()` na OS, depois no orçamento, depois nos pagamentos, mais `version` otimista com resposta 409 amigável. Idempotência por `request_key` único.
- **Financeiro:** faturamento é o valor recebido (D-04); "a receber" nasce na entrega e o valor cobrado se fixa nela (D-17); pagamento só depois de orçamento aprovado (D-22); relatórios leem os livros `payments` e `service_order_costs` por uma fonte única de fórmula. Fuso `America/Fortaleza` fixo na v1, com `timestamptz` em UTC.
- **Garantia (D-03):** o retorno abre nova OS com `origin_service_order_id` e `kind = warranty_return`; o julgamento de cobertura é humano e fica registrado. Prazos legais dependem de validação jurídica (G-13).

## 16. Riscos

1. **Transação por requisição com RLS:** o `SET LOCAL` só vale dentro dela. Chamada externa dentro dela é proibida.
2. **Teste rodando como dono ou superusuário** gera falsa segurança. Mitigação: suíte com `tecnocel_app` e teste de catálogo.
3. **Funções `SECURITY DEFINER` mal escritas** furam o isolamento. Só as cinco listadas em `RlsCatalogTest`, com `search_path` fixo; outra exige decisão.
4. **Views sem `security_invoker`** ignoram a RLS.
5. **Compatibilidade com Laravel 13 e PHP 8.5** de Fortify, Pest, Larastan, Livewire 4 e do build de Alpine com CSP é DESCONHECIDA. Verificar no Packagist e nas páginas de release antes de fixar versões.
6. **Caminho do projeto no OneDrive** pode degradar o Docker, e o sincronismo pode corromper arquivos. Mitigação: volumes nomeados (D-18).
7. **Cobertura da garantia** é julgamento humano e precisa de auditoria; o prazo legal depende de validação jurídica (G-13).
8. **Administrador da plataforma** ainda pode redefinir credenciais, o que é risco de tomada de conta. Mitigação: auditoria e aviso.
9. **Fatos sem fonte consultada hoje** (RLS, `SET LOCAL`, `security_invoker`, `SECURITY DEFINER`, `after_commit` com fila em banco, GD e HEIC) são PROVÁVEIS e devem ser conferidos na documentação oficial antes de serem tratados como verdade.
