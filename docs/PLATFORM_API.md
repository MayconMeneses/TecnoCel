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
- Tempo limite de 5 s, sem seguir redirecionamento, e **nunca dentro de transação do banco** (AGENTS.md §7).

| Procedure | Quando | Uso no Tecnocel |
| --- | --- | --- |
| `sync.mySnapshot` | Tarefa a cada 5 min, para cada loja ativa, com a chave dela | Guarda `status`, `currentPeriodEnd` e o restante do resultado; com `features` vazio ou status `ended`, `canceled` ou `suspended`, a loja fica bloqueada (menos "Sua mensalidade"). Falha de rede: mantém o último resultado; antes do 1º resultado, libera (fail-open, D-84). Resposta 401 (cliente suspenso no Master): mantém o último resultado e registra alerta |
| `billing.paymentHistory` e o link de pagamento | Ao abrir "Sua mensalidade" | Só leitura para o administrador da loja |
| `support.redeem {token}` | Em `/suporte/entrar` | Recebe `{supportSessionId, restaurantName, platformAdminEmail, expiresAt, mode}`; o id do cliente leva à loja pela tabela de ligação |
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
  "apiKey": "rk_live_<64 hex>" }
```

Respostas:
- `201 {"storeId": 7, "temporaryPassword": "..."}`: loja, configurações padrão, administrador e ligação criados numa
  transação, com o papel `tecnocel_platform`; o evento vai para `security_events` com o e-mail do administrador do
  Master (enviado em `X-Tecnocel-Operator`). A senha temporária não é guardada em lugar nenhum além do hash.
- `200 {"storeId": 7, "temporaryPassword": null}`: o mesmo `clientId` já foi cadastrado (repetição não duplica).
- `401`: assinatura, data ou nonce inválidos (sem detalhe do motivo).
- `409`: e-mail de login já usado em outra loja.
- `422`: campos inválidos.

Só aceito pela rede interna do Docker ou pelo IP do Master (configuração do servidor web), com limite de 10 por minuto.

### 3.2 Rotas públicas que o Master consulta

| Rota | Resposta |
| --- | --- |
| `GET /readyz` | `200 {"ok":true}`; `503` se o banco estiver fora |
| `GET /version` | `{"version","commit"}` |
| `POST /api/webhooks/license-refresh` | Sem autenticação, limite de 5 por minuto; só antecipa a tarefa de licença; `202` |
| `GET /suporte/entrar` | Página que lê o token do fragmento `#token=sup_<64 hex>` e chama `support.redeem` por POST ao próprio Tecnocel |
| `GET /mensalidade` | Retorno do Mercado Pago (`planReturnPath` do sistema `tecnocel` no Master) |

Suspender, reativar e refazer MFA também viram rotas assinadas como em 3.1 (`POST /platform/stores/{id}/suspend`,
`/reactivate`, `/reset-mfa`), com o mesmo esquema de cabeçalhos.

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
  401, 409 e 422.
- Ponta a ponta na homologação antes de cada entrega.
