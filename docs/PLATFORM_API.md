# Contrato entre o Master e o Tecnocel

Status: **PROPOSTO (D-79 a D-84, 2026-12-17)**, não implementado. Base: o contrato que o Master já usa com o Comandiva,
descrito em `SaaS Restaurante\Master\docs\master-arquitetura-multi-sistema.md` (§4), mais o cadastro de loja (seção 3),
que é novo. Mudança neste contrato exige atualizar os dois projetos e os testes dos dois lados.

## 1. Identidade

| Quem | Como prova | Onde fica o segredo |
| --- | --- | --- |
| Uma loja do Tecnocel chamando o Master | `Authorization: Bearer rk_live_<64 hex>`, a chave daquele cliente | Master: só o sha256. Tecnocel: a chave cifrada com a APP_KEY, por loja |
| O Master chamando o Tecnocel para cadastrar loja | Assinatura HMAC-SHA256 (seção 3) | `TECNOCEL_PROVISION_SECRET` no `.env` dos dois lados, nunca no banco nem no Git |
| Sessão de suporte no navegador | Cookie próprio assinado com `SUPPORT_SESSION_SECRET` | `.env` do Tecnocel |

`.env` do Tecnocel: `SAAS_CORE_URL` (https), `TECNOCEL_PROVISION_SECRET`, `SUPPORT_SESSION_SECRET`.

## 2. O Tecnocel chama o Master (tRPC 11, sem transformer e sem batch)

- Query: `GET {SAAS_CORE_URL}/api/trpc/<procedure>?input=<JSON url-encoded>`. Mutation: `POST`, corpo é o JSON do input.
- Sucesso: `{"result":{"data":...}}`. Erro: `{"error":{"message","code","data"}}` com HTTP 400, 401, 403, 404, 409 ou 429.
- Tempo limite de 5 s (20 s só em `billing.changePlan`, que espera o Mercado Pago), sem seguir redirecionamento, e **nunca dentro de transação do banco** (AGENTS.md §7).

| Procedure | Quando | Uso no Tecnocel |
| --- | --- | --- |
| `sync.mySnapshot` | Tarefa a cada 5 min, para cada loja ativa, com a chave dela | Guarda `status`, `features` e `currentPeriodEnd`. Falha de rede: mantém o último resultado; antes do 1º resultado, nada é gravado (fail-open, D-84). Resposta 401 (cliente suspenso no Master): mantém o último resultado e registra alerta |
| `tecnocel.billingSummary` (fase 5, D-86) | Na mesma volta, logo depois de um `sync.mySnapshot` bem-sucedido, com a mesma chave | Só para clientes do sistema `tecnocel` (outro sistema: 403). Devolve `{status, blocked, amountCents, planKey, planName, currentPeriodEnd, pastDueSince, graceEndsAt, autoBilling}`, datas em ms e valor em centavos (o valor desta loja, sem promoção). Conferido campo a campo; o que não bate é `bad_response` e só a falha é anotada. **O bloqueio da loja lê só o `blocked` daqui** (o Master já reconcilia teste de 7 dias e atraso de 5 dias antes de responder); sem resumo recebido, não bloqueia |
| `billing.changePlan {planKey, payerEmail, backUrl}` (fase 5, D-86, T-22) | Botão "Pagar no Mercado Pago" de "Sua mensalidade" (`POST /mensalidade/pagar`, só `billing.view`) | Fora de transação. `planKey` do último resumo, `payerEmail` do administrador e `backUrl` = `APP_URL/mensalidade` (o Master exige https público). `{checkoutUrl}` só é seguido se for https do Mercado Pago; `{applied:true}` avisa que não há nada a pagar; erro ou outro endereço volta para a tela com aviso. A tela em si não chama o Master: lê o resumo gravado. `billing.paymentHistory` não é usado |
| `support.redeem {token}` | Em `/suporte/entrar` | O link do Master traz `#token=...&cliente=<id>` (T-21): o id do cliente leva à loja pela tabela de ligação, e o resgate usa a chave dessa loja. Recebe `{supportSessionId, restaurantName, platformAdminEmail, expiresAt, mode}` |
| `support.checkSession {supportSessionId}` | Em toda requisição em suporte, com 15 s de cache | Devolve `{active, mode}`. `{active:false}` ou Master fora do ar encerra a sessão (falha fechada). **O modo vem só daqui, nunca do cookie**; ausente ou desconhecido vale "leitura". Em "leitura", a escrita é recusada no Tecnocel antes de chamar o `logWrite`. Uma recusa do Master limpa o cache |
| `support.logWrite {supportSessionId, procedurePath, summary}` | **Antes** de cada escrita em suporte | Só grava com `result.data.accepted === true`; sem resposta, erro HTTP ou recusa, nada é alterado (falha fechada). `summary` estrito, sem texto livre (texto livre faz o Master recusar a chamada inteira): `{fields: string[] (até 40), ids: {k: int ou int[]} (até 20), codes: {k: string ^[A-Za-z0-9_-]{1,32}$} (até 20), flags: {k: bool} (até 20)}`. `procedurePath` em `^[A-Za-z][A-Za-z0-9_.]{0,99}$`, ex.: `stock.product.update` |
| `support.end {supportSessionId}` | Botão "Sair do suporte" | Apaga o cookie. Sair não passa pelo bloqueio de escrita (uma sessão em leitura precisa conseguir sair) |

Referência pronta no Comandiva (commit 8b95f92 do monorepo SaaS Restaurante): `server/_core/supportWrite.ts`,
`supportSession.ts` (`getSupportSessionStatus`), `context.ts` e `trpc.ts` (`auditSupportWrite`). O Master exige o
motivo (10 a 200 caracteres) e o modo (`leitura` por padrão ou `alteracao`) ao abrir a sessão.

**Ordem de publicação:** primeiro o Master com a migration `0016_support_mode_reason`, depois as instâncias. Uma
instância nova ligada ao Master antigo recusa todas as escritas em suporte.

## 3. O Master chama o Tecnocel

### 3.1 Cadastro de loja: `POST /platform/stores` (novo)

Cabeçalhos:
- `X-Tecnocel-Timestamp`: segundos Unix; recusado se diferir mais de 60 s do relógio do servidor;
- `X-Tecnocel-Nonce`: 32 hex aleatórios; guardado por 10 min, repetido é recusado;
- `X-Tecnocel-Signature`: hex do HMAC-SHA256 de `timestamp + "\n" + nonce + "\n" + corpo cru`, comparado em tempo
  constante.

Corpo:
```json
{ "clientId": 42, "storeName": "Loja Exemplo", "adminName": "Fulano", "adminEmail": "fulano@exemplo.com",
  "apiKey": "rk_live_<64 hex>", "operator": "master.3" }
```

`operator` identifica a conta do Master que pediu (`master.<id>`, 2 a 40 caracteres `[A-Za-z0-9._-]`). Vai dentro do
corpo assinado e nunca é um e-mail, para não pôr dado pessoal na auditoria da loja.

Respostas:
- `201 {"storeId": 7, "temporaryPassword": "..."}`: loja, administrador (troca de senha obrigatória no primeiro
  acesso) e ligação criados numa transação, com o papel `tecnocel_platform`. A chave `apiKey` fica cifrada com a
  `APP_KEY`. As configurações da loja nascem na primeira gravação, como no cadastro pelo artisan. O evento
  `store_provisioned` vai para `security_events` com `operator`. A senha temporária só existe na resposta; o Tecnocel
  guarda o hash.
- `200 {"storeId": 7, "temporaryPassword": ...}`: reenvio. O mesmo `clientId` já existe: a loja não é duplicada, a
  chave guardada é trocada pela nova e, se o administrador nunca entrou, ele ganha senha temporária nova (senão
  `null` e a senha dele fica igual). Evento `store_provision_resent`.
- `401`: assinatura, data ou nonce inválidos, ou segredo do servidor ausente (sem detalhe do motivo; o motivo vai para
  `security_events` como `platform_request_rejected`).
- `409 {"message","code"}`: `email_taken` (e-mail de login já usado, sem diferença de maiúsculas) ou
  `store_name_taken` (nome de loja já usado).
- `422 {"message","errors"}`: campos inválidos.
- `429`: mais de 10 pedidos por minuto.

O Master grava a chave nova do lado dele só depois de `200` ou `201`, para os dois lados nunca ficarem com chaves
diferentes. Segredo: `TECNOCEL_PROVISION_SECRET` no Tecnocel e no Master, com 32 caracteres ou mais.

Limite de 10 pedidos por minuto. Duas barreiras: a assinatura e, desde 2026-12-22, o servidor web da VPS, que responde
`404` a `/platform/*` (e `/index.php/platform/*`) para quem não vem da rede do Master. Ver `docs/DEPLOYMENT.md`, seção 6a.

Campo opcional `allowSharedEmail: true` (D-96): libera, para a loja nova, um e-mail de login já usado em outra.

Campo opcional `activation: true` (D-109): em vez de senha temporária, a resposta traz `activationToken` (43 caracteres), e
`temporaryPassword` vem `null`. O Master monta `<TECNOCEL_URL>/ativar#token=<código>`, que vale 72 horas e uma vez. No reenvio,
sai um código novo e o anterior deixa de valer; se o administrador já criou a senha pelo link, `activationToken` vem `null` e
nada muda no acesso dele.

Toda resposta `200` ou `201` traz `accessCreatedAt` (milissegundos): a criação real do acesso, igual em qualquer reenvio. O teste
de 168 horas conta daí (D-106). O Master aceita a falta dos dois campos novos.

#### 3.1.1 Exclusão de loja: `POST /platform/stores/delete` (D-95)

Mesmos cabeçalhos. Corpo: `{ "action": "delete-store", "clientId": 42, "operator": "master.3" }`. `action` é obrigatório
porque a assinatura não cobre o endereço.
- `200 {"storeId": 7, "filesRemoved": true}`: loja apagada do banco e do disco. Evento `store_deleted`, sem loja.
- `200 {"storeId": 7, "filesRemoved": false}`: apagada do banco, mas algum arquivo ficou. Repetir com `"storeId": 7` refaz
  só a limpeza, e só se a loja não existir mais.
- `200 {"storeId": null, "filesRemoved": null}`: nenhuma loja ligada a este cliente (já excluída).
- `401`, `422` e `429` como no cadastro. Qualquer outra resposta: nada foi apagado do banco.

#### 3.1.2 Liberar e-mail de outra loja: `POST /platform/stores/release-email` (D-96)

Corpo: `{ "action": "release-email", "clientId": 42, "email": "dono@exemplo.com", "operator": "master.3" }`.
`200 {"released": true}` (repetir não muda nada), `404` se a loja não existe, `401`, `422` e `429` como acima. Evento
`login_email_released`, sem o e-mail.

### 3.2 Rotas públicas que o Master consulta

| Rota | Resposta |
| --- | --- |
| `GET /readyz` | `200 {"ok":true}`; `503 {"ok":false}` se o banco estiver fora |
| `GET /version` | `{"version","commit"}`; `commit` vem de `APP_COMMIT` (7 a 40 hex) ou `null` |
| `POST /api/webhooks/license-refresh` | Sem autenticação, limite de 5 por minuto; só antecipa a tarefa de licença; `202` |
| `GET /suporte/entrar` | Página que lê o token do fragmento `#token=sup_<64 hex>` e chama `support.redeem` por POST ao próprio Tecnocel |
| `GET /mensalidade` | Retorno do Mercado Pago (`planReturnPath` do sistema `tecnocel` no Master) |

Suspender, reativar e refazer MFA também viram rotas assinadas como em 3.1 (`POST /platform/stores/{id}/suspend`,
`/reactivate`, `/reset-mfa`), com o mesmo esquema de cabeçalhos. Ainda não existem: ficam para uma fase seguinte.

### 3.3 Licença (o Tecnocel consulta o Master)

A cada 5 minutos, `platform:license-sync` chama `sync.mySnapshot` em `SAAS_CORE_URL` com a chave de cada loja ligada
(HTTPS obrigatório; `SAAS_CORE_ALLOW_HTTP` só para teste local), sempre fora de transação, com 5 s de limite e sem
seguir redirecionamento. O webhook `license-refresh` só antecipa essa tarefa. Se o Master falhar, a última licença
gravada continua valendo e só a falha é anotada (`last_failure_code`). Loja que nunca recebeu licença continua sem
bloqueio (falha aberta). A licença em si só é guardada; desde a fase 5 (D-86) a mesma volta traz o resumo da
mensalidade (`tecnocel.billingSummary`), gravado nas colunas `billing_*` da mesma linha, com a falha anotada à
parte (`billing_failure_code`) e o último resumo bom mantido. O bloqueio por falta de pagamento usa esse resumo.

## 4. Regras do Tecnocel por cima do Master em suporte (D-81, D-82)

- OS: só leitura. Bloqueados: usuários e permissões, estornos, apagar ou exportar clientes, cobrança e WhatsApp.
- Financeiro, dados dos clientes e configurações: fechados até o administrador da loja liberar com a própria senha;
  liberação só de leitura e só até o fim daquela sessão.
- Nome e telefone de clientes mascarados nas telas abertas ao suporte.
- Tudo também na Auditoria da loja.

## 5. Testes de contrato

- Tecnocel: assinatura errada, vencida e nonce repetido recusados; `logWrite` recusado impede a escrita; Master fora do
  ar derruba a sessão de suporte e mantém a licença; papel `tecnocel_platform` sem acesso a tabelas de clientes.
- Master: cliente `tecnocel` recebe o snapshot do plano "Tecnocel"; o adaptador de cadastro assina e trata 200, 201,
  401, 409 e 422 (`server/tecnocel-provision.test.ts`).
- Ponta a ponta na homologação antes de cada entrega.
