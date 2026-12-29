# Linha de base de segurança do Tecnocel

Status: PROPOSTA para a v1. Base: PROMPT_MESTRE §20, §22, §23, §26, §27, §28 e as decisões D-01 a D-22.
Nada foi implementado ou testado. Cada controle tem um estado: NOT_RUN até existir evidência. Fatos de Laravel, PostgreSQL, Fortify, Livewire e Alpine vêm de conhecimento prévio e estão marcados PROVÁVEL ou DESCONHECIDO. Valores numéricos marcados "proposto" são sugestões a validar.
Documentos ligados: PERMISSIONS_MATRIX.md, THREAT_MODEL.md, research/VERSIONS.md.

## 1. Regras gerais

- Segurança é revisada em **cada mudança**, na proporção do risco (§20). Não existe revisão só no fim.
- Ninguém declara a aplicação "livre de vulnerabilidades" porque os testes passaram (§20.3).
- Não publicar com vulnerabilidade crítica ou alta conhecida sem correção ou avaliação formal de risco.
- Falha de teste se corrige pela causa. Não se enfraquece nem se pula teste para passar.

## 2. Autenticação e sessão

| Controle | Valor adotado | Estado |
| --- | --- | --- |
| Biblioteca | Laravel Fortify com telas próprias (Blade e Livewire); compatibilidade com Laravel 13 e PHP 8.5 DESCONHECIDA | NOT_RUN |
| Cadastro livre | Não existe. Usuários são criados por admin da loja; lojas por comando artisan (D-13) | NOT_RUN |
| Senha | Hash Argon2id (`HASH_DRIVER=argon2id`, PROVÁVEL disponível); mínimo de 12 caracteres (proposto); sem composição forçada; verificar senhas vazadas é opcional e DESCONHECIDO | NOT_RUN |
| Primeiro admin | Senha temporária exibida uma única vez; troca e cadastro de MFA obrigatórios no primeiro acesso | NOT_RUN |
| MFA | TOTP obrigatório por permissão administrativa efetiva (PERMISSIONS_MATRIX §3); códigos de recuperação; reuso do mesmo código na janela deve ser bloqueado (DESCONHECIDO no Fortify, complemento pequeno se faltar) | NOT_RUN |
| Senha recente | Exigida nas ações com REAUTH=S; janela proposta de 10 minutos | NOT_RUN |
| Limite de tentativas | Por usuário e por IP, no login e no TOTP; 429 com evento; proposto 5 por minuto | NOT_RUN |
| Mensagens de erro | Idênticas para usuário inexistente e senha errada | NOT_RUN |
| Sessão | Driver `database`; ID regenerado no login e após o MFA; expiração por inatividade (proposto 120 minutos); invalidada na troca de senha, de papel e na desativação | NOT_RUN |
| Redefinição de senha | Token de uso único e curta validade, guardado como hash; o escopo de e-mail transacional ainda não está decidido (parecer) | NOT_RUN |
| Admin da plataforma | Tabela, guard e cookie separados, MFA sem exceção; na v1 só por artisan | NOT_RUN |

## 3. Autorização e isolamento de lojas

- Policy por modelo, consultando o mapa de permissões; negar por padrão; sem `Gate::before` liberador (PERMISSIONS_MATRIX).
- `store_id` da sessão em um singleton `CurrentStore`; nunca de URL, corpo ou propriedade Livewire. Sem contexto, o escopo global lança exceção (falha fechada).
- Livewire: IDs em propriedades públicas com `#[Locked]`; nova autorização dentro de cada ação; resposta 404 para recurso de outra loja.
- Mass assignment: `$fillable` explícito; `status`, `store_id`, valores congelados e campos de auditoria fora do preenchimento em massa.
- Teste de arquitetura (Pest `arch()`): `Domain` não importa `Livewire` nem `Http`; `withoutGlobalScopes` e SQL cru só em classes auditadas; nenhum `float` em Finance e Quotes.
- Download, exportação, job e integração passam pela mesma checagem de permissão e de loja.

## 4. Banco de dados (§23)

| Controle | Valor adotado | Estado |
| --- | --- | --- |
| Rede | PostgreSQL só em rede privada; porta nunca exposta à internet nem ao navegador | NOT_RUN |
| Autenticação | SCRAM-SHA-256 (PROVÁVEL padrão nas versões atuais; conferir `password_encryption` e `pg_hba.conf`) | NOT_RUN |
| TLS | Exigir quando o banco estiver em host separado; em contêiner na mesma rede privada, decidir e registrar | NOT_RUN |
| Papéis | `tecnocel_owner` (migrações, não usado pela aplicação), `tecnocel_app` (só DML, sem superusuário, sem `BYPASSRLS`, não dono), `tecnocel_backup` (só o backup) | NOT_RUN |
| Menor privilégio | `REVOKE UPDATE, DELETE` nas tabelas imutáveis (eventos, pagamentos, versões enviadas, `security_events`) mais gatilho que lança erro | NOT_RUN |
| RLS | `ENABLE` e `FORCE ROW LEVEL SECURITY` em toda tabela com `store_id`; política com `USING` e `WITH CHECK`; contexto por `set_config('app.store_id', id, true)` dentro de transação | NOT_RUN |
| Exceções controladas | Só cinco funções `SECURITY DEFINER`, listadas por nome no teste: login, resolução do webhook, lista de lojas, exclusão de loja pelo Master (D-95, só para o `tecnocel_platform`) e gatilho do e-mail de login (D-96, sem EXECUTE para ninguém), com `search_path` fixo e `GRANT` só ao app | NOT_RUN |
| Views | `security_invoker = on` nas views financeiras (PostgreSQL 15 ou mais novo: PROVÁVEL) | NOT_RUN |
| Papel nos testes | A suíte e o banco de teste usam `tecnocel_app`. Rodar como dono ou superusuário esconde falhas de RLS | NOT_RUN |
| RLS e testes em transação | `RefreshDatabase` mistura contextos de `SET LOCAL`; usar `DatabaseTruncation` ou conexão dedicada nos testes de RLS | NOT_RUN |
| Conexão | PDO não persistente; PgBouncer só em modo transação, se um dia for usado | NOT_RUN |
| Backup | Independente, cifrado, com restauração testada (Fase 6) | NOT_RUN |

A RLS não substitui as Policies (§23).
O contexto é definido por um middleware que abre `DB::transaction` em torno da requisição autenticada. Chamada HTTP externa nunca roda dentro dessa transação. Em jobs, o middleware exige contexto vazio antes de definir o novo e se recusa a rodar sem `store_id`.

## 5. Arquivos e anexos (§22)

- **Validação real de conteúdo.** `image` e `mimes` do Laravel, mais `getimagesize` com limite de largura e altura antes de decodificar. Não confiar em extensão nem em MIME enviado pelo navegador.
- **Formatos:** JPEG, PNG e WebP. Sem SVG. HEIC só depois de teste em iOS.
- **Limites:** tamanho por arquivo, quantidade por OS e dimensões máximas (valores a definir na Fase 2).
- **Reprocessamento:** decodificar e recodificar com GD; aplicar a orientação e depois remover EXIF e GPS.
- **Nomes e caminho:** UUID aleatório; caminho `stores/{store_id}/os/{os_id}/{uuid}.jpg`; nome original nunca entra no caminho.
- **Armazenamento privado,** fora da raiz pública. Sem antivírus na v1: o reprocessamento cobre imagens (parecer, item 8). O risco de arquivos não imagem é eliminado por não aceitá-los.
- **Autorização por recurso:** rota autenticada que transmite o arquivo depois da Policy da OS; link assinado com TTL curto (5 minutos propostos); `Cache-Control: private, no-store`.
- **Registro:** cada download vai para `security_events`.
- **Retenção:** job de exclusão; prazo pendente (G-16).

## 6. Criptografia e segredos (§26)

- HTTPS em tudo, com redirecionamento e HSTS. Certificado e renovação automáticos (ferramenta a definir com a hospedagem, DESCONHECIDO).
- Senhas só com hash. Nada reversível.
- Dado cifrado pela aplicação (cast `encrypted`, baseado na `APP_KEY`): tokens do WhatsApp por loja, segredo do TOTP, senha de desbloqueio do aparelho (D-70, guardada até o fim da garantia pela D-71) e, desde a D-71, o arquivo de cada foto das OS no disco (`AttachmentCipher`, cabeçalho `TCENC1`). Ao rotacionar a `APP_KEY`, o procedimento de recifrar precisa existir e ser testado (DESCONHECIDO).
- Criptografia em repouso do disco: quando o provedor suportar. Os backups do provedor não são cifrados em repouso (HOSTING_EVALUATION), então o backup tem cifra independente, com chave guardada fora do servidor.
- Segredos fora do código e do repositório. `.env` no `.gitignore` e fora da imagem Docker. Em produção, variáveis do ambiente ou arquivo com permissão restrita, nunca no Git.
- gitleaks no hook de commit e no CI. Segredo exposto é tratado como comprometido e rotacionado.
- Rotação: `APP_KEY`, senhas dos papéis do banco, tokens da Meta e `verify_token` têm procedimento e responsável.
- Nenhum segredo em log, tela, API, mensagem de erro ou backup sem cifra.
- Em desenvolvimento e teste: segredos fictícios e dados sintéticos.

## 7. Headers HTTP, cookies e CSP (§27)

### Headers

| Header | Valor proposto |
| --- | --- |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (sem `preload` na v1) |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `X-Frame-Options` | `DENY` (e `frame-ancestors 'none'` na CSP) |
| `Permissions-Policy` | `camera=(self), microphone=(), geolocation=(), payment=(), usb=()` (câmera liberada para tirar foto do aparelho; ajustar se não for usada) |
| `Cross-Origin-Opener-Policy` | `same-origin` (PROVÁVEL sem efeitos colaterais; testar) |
| `Cache-Control` | `no-store` em páginas autenticadas e em anexos |

### Cookies

- Cookie de sessão: `Secure`, `HttpOnly`, `SameSite=Lax` (proposto; `Strict` quebra o retorno de links externos e deve ser avaliado) e caminho `/`.
- Cookie do token CSRF segue os mesmos atributos, exceto `HttpOnly` quando o framework exigir leitura pelo script. Conferir o comportamento do Laravel e do Livewire (PROVÁVEL).
- Prefixo `__Host-` no nome do cookie de sessão: avaliar (DESCONHECIDO se o Laravel permite sem ajuste).
- `APP_DEBUG=false` e `APP_ENV=production` em produção, com teste que confere isso no deploy.

### PDF (D-56)

O termo de garantia é gerado no servidor com dompdf 3.1.6: sem acesso à rede (`isRemoteEnabled` desligado), sem PHP nem JavaScript no documento, chroot na pasta própria e todo texto do cadastro escapado pelo Blade. A resposta sai com `Content-Type: application/pdf`, `Cache-Control: private, no-store` e `nosniff`; outra loja, venda que não é de aparelho e venda anulada recebem 404.

### CSP

**D-53 (2026-11-21):** a CSP em vigor (bloqueio) acrescenta `'wasm-unsafe-eval'` em `script-src`, só para o leitor de código de barras pela câmera (zxing-wasm). Ele permite compilar WebAssembly e **não** libera `eval` de JavaScript nem script de outra origem; o `.wasm` é servido pelo próprio sistema (`connect-src 'self'`) e só carrega quando a câmera é aberta. A `Permissions-Policy` passou de `camera=()` para `camera=(self)`; microfone, localização e pagamento continuam bloqueados. A imagem da câmera é lida no aparelho e não vai ao servidor. SecurityHeadersTest confere os dois cabeçalhos.

Diretivas propostas, a começar em **Report-Only**:

```
default-src 'self';
script-src 'self' 'nonce-{random}';
style-src 'self' 'nonce-{random}';
img-src 'self' data: blob:;
font-src 'self';
connect-src 'self';
form-action 'self';
base-uri 'self';
object-src 'none';
frame-ancestors 'none';
report-uri /csp-report   (ou report-to)
```

- **Livewire e Alpine:** o Alpine padrão usa `new Function`, que exige `unsafe-eval`. O prompt manda não afrouxar a CSP (§27), então a Fase 1 decide cedo se o build do Alpine compatível com CSP funciona com Livewire 4 (DESCONHECIDO). Se não funcionar, registrar a exceção em DECISIONS.md com o risco, e não escrever centenas de expressões inline que quebrem depois.
- **Etapas:** (1) Report-Only desde a Fase 1, com endpoint de relatório que registra sem dados pessoais; (2) corrigir violações nos fluxos críticos (login, OS, upload, pagamento, relatório, tela de 375 px); (3) só então passar a bloquear, na Fase 6; (4) manter o Report-Only em paralelo por algum tempo.
- Não remover proteção para resolver incompatibilidade (§27). Cada exceção é pontual, com nonce ou hash, e documentada.
- Sem CDN externo para script ou fonte na v1. Todo recurso é servido pelo próprio domínio.

### 7a. Endpoint de versão (D-24)

Endpoint público (sem sessão) que devolve apenas o número da versão: sem dados de loja, usuário, ambiente, commit interno nem lista de dependências. Cache curto (alguns segundos a poucos minutos), limite de taxa por IP, só método GET, `Cache-Control` explícito e `X-Content-Type-Options: nosniff`. A versão nunca vem de entrada do usuário. O script do aviso não pode exigir `unsafe-eval` nem afrouxar a CSP. Revisão §20.2: baixo risco; o vazamento se limita ao número da versão.

## 8. Logs, auditoria e monitoramento (§28)



### O que se registra

Login e tentativas, MFA, mudança de senha e de papel, alterações de OS, aprovações e recusas, entregas, pagamentos, estornos, ajustes, cancelamentos, alterações de garantia, ações administrativas, downloads e exportações relevantes, webhooks inválidos e ciclo de vida da loja.

### Onde cada registro fica (catálogo, lote 6.3)

Conferido por `tests/Unit/Audit/AuditCatalogTest.php`: todo tipo abaixo existe no código e todo tipo do código está aqui. `security_events` e `service_order_events` são somente inserção. O conteúdo financeiro também fica nos próprios livros (pagamentos, ajustes, custos), também somente inserção.

| Categoria (SEC-026) | Tabela | Tipos |
| --- | --- | --- |
| Login e tentativas | security_events | `login_succeeded`, `login_failed`, `login_throttled`, `logout`, `suspended_store_blocked` |
| MFA e senha | security_events | `mfa_challenged`, `mfa_failed`, `mfa_enabled`, `mfa_confirmed`, `mfa_disabled`, `mfa_recovery_code_used`, `mfa_recovery_codes_generated`, `password_changed` |
| Permissões e usuários | security_events | `role_granted`, `role_revoked`, `user_created`, `user_deactivated`, `user_deleted`, `user_mfa_reset`, `user_mfa_reset_by_operator`, `user_password_reset`, `store_admin_created` |
| Ciclo de vida da loja e plataforma | security_events | `store_created`, `store_suspended`, `store_reactivated`, `store_listed`, `store_deleted`, `login_activated`, `login_email_released`, `store_warranty_terms_changed`, `store_after_sales_toggled`, `store_order_labels_changed`, `store_provisioned`, `store_provision_resent`, `platform_request_rejected`, `support_session_started`, `support_session_ended`, `support_entry_rejected`, `support_write_refused` (Modo Suporte, D-81) |
| Downloads e exportações | security_events | `attachment_downloaded`, `export_generated` |
| Webhooks inválidos e CSP | security_events | `webhook_invalid`, `csp_violation` |
| Alertas | security_events | `security_alert_raised` |
| Eliminação automática (D-46) | security_events | `retention_purged` |
| Senha de desbloqueio vista (D-70) | security_events | `unlock_secret_viewed` |
| Alterações de OS, cancelamentos e entregas | service_order_events | `created`, `assigned`, `status_changed`, `diagnosis_saved`, `delivered`, `attachment_added`, `attachment_removed`, `delivery_scheduled` |
| Aprovações e recusas | service_order_events | `quote_sent`, `quote_approved`, `quote_refused`, `quote_revised` |
| Pagamentos, estornos, ajustes e custos | service_order_events | `payment_recorded`, `refund_recorded`, `adjustment_recorded`, `cost_recorded`, `cost_voided` |
| Garantia | service_order_events | `warranty_claim_opened` (a decisão de cobertura fica em `warranty_claims`, imutável) |
| Alterações de cadastro (D-55) | audit_entries | `customer_created`, `customer_updated`, `customer_deleted`, `customer_anonymized`, `stock_item_updated`, `stock_item_archived`, `stock_item_removed`, `stock_photo_changed`, `store_settings_updated`, `store_logo_changed`, `recurring_expense_created`, `recurring_expense_adjusted`, `recurring_expense_ended`, `card_machine_saved`, `pix_settings_changed`, `support_started`, `support_ended`, `support_area_released`, `support_area_revoked` (de cliente e de dados pessoais da loja, só o nome do campo; preço, custo, mínimo, código e nome fantasia com o valor de antes e depois; foto do item só com a versão da imagem, D-89) |

### Separação e proteção

- **Logs operacionais** (erros, desempenho) em canal separado dos **logs de segurança** (`security_events` mais canal JSON próprio).
- `service_order_events` e `security_events` são somente inserção: `REVOKE UPDATE, DELETE` e gatilho. Em `security_events`, `store_id` pode ser nulo no `INSERT` (login falho de usuário desconhecido), e a leitura é restrita à loja.
- Centralização externa dos registros críticos: DESCONHECIDA e com custo; decidir com a hospedagem (Fase 6).

### O que nunca entra em log

- Senha, token, código TOTP, `APP_KEY`, cookie, cabeçalho `Authorization` e segredos de webhook.
- Corpo de requisição inteiro, e dados pessoais além do necessário.
- Documento, telefone completo e endereço. Quando for preciso referenciar, usar o ID interno ou máscara (por exemplo, últimos 4 dígitos).
- Conteúdo de mensagens do WhatsApp e fotos.

### Campos mínimos de um evento de segurança

`occurred_at` (UTC), `store_id` (se houver), `actor_user_id` (se houver), `type`, `ip` (política de retenção a definir, LGPD), `user_agent` resumido, `resource_type`, `resource_id`, `result`, `request_id`. Sem corpo.

### Alertas (mínimos da v1)

Rajada de falhas de login, falha de MFA repetida, webhook com assinatura inválida, tentativa de acesso a recurso de outra loja (404 repetido), estorno ou ajuste acima de um limite a definir, download em massa, mudança de papel, queda de fila ou de scheduler. O canal de alerta depende da hospedagem (DESCONHECIDO).

**Implementado no lote 6.3** (`security:scan-alerts` a cada 5 minutos, um job por loja, limites em `config/security_alerts.php` e T-15): rajada de falhas de login, de bloqueio por tentativas e de falhas de MFA por usuário, download e exportação em massa por usuário e mudança de papel ou redefinição de senha e MFA. Cada alerta vira um `security_alert_raised` (uma vez por regra e alvo na janela) e vai para o canal de log `security`. **Fica de fora, com o motivo:** webhook inválido e login de e-mail desconhecido não têm loja e a RLS os esconde da varredura por loja; 404 repetido não é registrado; estorno ou ajuste a partir de R$ 500,00 alerta por usuário (D-32, `RaiseMoneyAlerts`); queda de fila, de scheduler ou do próprio servidor precisa de monitor externo, que depende da hospedagem (lote 6.6).

## 9. Dependências e pipeline

- `composer audit` e `npm audit` em cada alteração de dependência e no CI; falha com severidade alta ou crítica.
- Lockfiles versionados; instalação a partir deles.
- Cada pacote novo é justificado em DECISIONS.md (necessidade, licença, manutenção, vulnerabilidades).
- Versões mínimas: laravel/framework 13.41.0 ou mais nova por conta de oito GHSA (PROVÁVEL, fonte em VERSIONS.md); Livewire e demais: conferir advisories (DESCONHECIDO).
- Ferramentas: Pint (`--test`), Larastan (começar no nível 6), Pest com `arch()`, gitleaks, teste de limite de 300 linhas por arquivo, Trivy e ZAP baseline na Fase 6.
- CI só quando o dono pedir. Sem commit, push ou deploy sem pedido explícito.

## 10. Checklist de revisão de segurança por mudança (§20.2)

Preencher no registro da mudança (campo "Segurança"). Cada item: OK, N/A (com motivo), FALHOU ou NOT_RUN.

**Antes (§20.1)**
- [ ] Funcionalidade, dados envolvidos e permissões necessárias identificados.
- [ ] Ameaças e componentes afetados listados (consulta a THREAT_MODEL.md).
- [ ] Mudança em PERMISSIONS_MATRIX.md, se criou rota, ação, download ou integração.

**Durante**
- [ ] Entradas validadas no servidor; saídas escapadas.
- [ ] Autorização por Policy em cada ação; `store_id` da sessão; 404 para recurso alheio.
- [ ] Exceções tratadas sem vazar detalhe.

**Depois**
- [ ] SQL Injection: bindings, sem SQL cru fora de Reports.
- [ ] XSS: sem `{!! !!}` com dado do usuário; CSP sem novas violações.
- [ ] CSRF: token presente; nenhum `GET` altera estado.
- [ ] IDOR e BOLA: teste "loja X contra ID da loja Y" e, se couber, "técnico contra OS alheia".
- [ ] Mass assignment: `$fillable` revisado; `status` e `store_id` fora.
- [ ] SSRF: nenhuma chamada de saída para destino controlável.
- [ ] Path traversal: caminhos de arquivo sem texto do usuário.
- [ ] Autenticação: limite de tentativas, sessão e MFA preservados.
- [ ] Autorização e escalação de privilégios: matriz atualizada e testes positivo e negativo por papel.
- [ ] Segredos: nada em código, log, tela ou resposta; gitleaks limpo.
- [ ] Lógica financeira: sem float, totais no servidor, idempotência, só inserção, regras D-04, D-17, D-22.
- [ ] Manipulação de identificadores: IDs de rota e de Livewire não aceitos sem verificar a loja.
- [ ] Concorrência: `lockForUpdate`, `expectedVersion` e teste de duas ações simultâneas, se alterar estado ou dinheiro.
- [ ] Duplicidade: `request_key` ou `idempotency_key` nas operações repetíveis.
- [ ] Tratamento de exceções: sem pilha em produção, falha fechada.
- [ ] Dados pessoais: só os necessários; fora dos logs; omitidos por permissão.
- [ ] Complexidade e responsabilidades: nenhum arquivo acima de 300 linhas; lógica de negócio em Action, não em componente Livewire.
- [ ] Dependências: `composer audit` e `npm audit`; pacote novo justificado.
- [ ] Testes executados e regressão criada para cada falha encontrada.

**Registro da conclusão (§20.3)**
- O que foi verificado.
- O que foi encontrado.
- O que foi corrigido.
- Quais testes rodaram, com comando e resultado (PASS, FAIL, BLOCKED ou NOT_RUN).
- Riscos que continuam.
- O que não pôde ser verificado.

## 11. Condições de aceite desta linha de base

- Os controles de §2 a §9 aparecem com estado PASS e evidência (comando, saída ou arquivo) antes da produção. Estado NOT_RUN ou BLOCKED não conta como aprovado.
- Um cenário crítico reprovado do THREAT_MODEL.md (TM-03, TM-10, TM-11, TM-12, TM-14, TM-18) bloqueia "pronto", mesmo com o resto aprovado.
- Depois de qualquer correção: repetir o cenário, as regressões afetadas e os gates críticos relacionados.
