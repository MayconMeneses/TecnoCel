# Plano — Master único com a área "Lojas de celular" (Tecnocel)

Status: **PLANO CONFIRMADO pelo dono (2026-12-17)**, ajustado ao Master real (documento da sessão do Comandiva:
`SaaS Restaurante\Master\docs\master-arquitetura-multi-sistema.md`). Nada foi implementado. Confirmado na seção 4:
cada loja é um cliente do Master; permissões da equipe por sistema; segundo passo obrigatório para quem acessa o
Tecnocel; as alterações sem commit do Master são revisadas, testadas e mostradas ao dono antes do commit (fase 1).

## 1. O pedido

Um **Master só** (o que já existe, `SaaS Restaurante\Master`). Depois do login, o dono escolhe o sistema,
**Comandiva (restaurantes)** ou **Tecnocel (lojas de celular)**, e futuros, e vê os clientes daquele sistema para
cadastro, cobrança, saúde e suporte. Na área do Tecnocel:

1. cadastrar um cliente novo e ter a loja pronta, separada das outras;
2. ver as lojas e entrar no sistema de uma delas para ajudar o cliente (Modo Suporte);
3. definir e cobrar a mensalidade de cada loja, com valor próprio por loja;
4. suspender, reativar e resolver acesso (MFA perdido).

## 2. As duas partes hoje (CONFIRMADO no código e no documento do Master)

| | Master | Tecnocel |
| --- | --- | --- |
| Tecnologia | Node 22, Express, tRPC 11, Drizzle, MySQL 8.4, React/Vite; na VPS em `127.0.0.1:4000` atrás do Caddy | Laravel 13, Livewire 4, PostgreSQL 18 |
| Cliente | Uma linha em `restaurants` por cliente, com chave de API própria (`rk_live_…`); cada cliente é uma instalação separada | Uma linha em `stores`; todas as lojas numa instalação, isoladas por `store_id` e RLS forçada (D-01, D-08) |
| Sistema | Só um: sem coluna de sistema; planos em enum fixo; catálogo de recursos global; marca e regras de restaurante no código | — |
| Contrato | A instância busca a licença (`sync.mySnapshot`, a cada 5 min, com fail-open), expõe `/readyz`, `/version` e `/api/webhooks/license-refresh`, e segue o protocolo do Modo Suporte (`redeem`, `checkSession`, `logWrite` antes de cada escrita, `end`) | Não fala com o Master; administração só por artisan (D-13, D-23) |
| Cobrança | Assinatura por cliente no Mercado Pago, webhook idempotente, estados (trial, ativa, em atraso, suspensa…) | Fora do escopo até agora |
| Pendências | Tela Saúde não montada; botão do Modo Suporte não manda `reason`; menu do Dashboard e permissão não batem; **alterações sem commit do dono** em suporte, saúde e guarda de host | — |

## 3. Escolhas do dono (2026-12-17)

| # | Assunto | Escolha |
| --- | --- | --- |
| A | Dados das lojas | **Um banco com isolamento por loja (RLS)**, como hoje. |
| B | Entrada do suporte | **O dono entra pelo Master sem pedir permissão antes.** |
| C | O que o suporte faz | **Ver e corrigir cadastros**, **sem alterar OS** (na OS o dono orienta e o cliente faz). Usuários e permissões, estornos, apagar ou exportar clientes, cobrança e WhatsApp: bloqueados. |
| D | Áreas fechadas | **Financeiro, dados dos clientes e configurações da loja** só abrem quando o administrador da loja libera, com a senha dele, e acompanha; mesmo liberadas, o suporte só **vê**. |
| E | Segundo fator no Master | **O atual** (pergunta e código de 4 dígitos). |
| F | Mensalidade | **Definir e cobrar**: valor próprio por loja, Mercado Pago do Master, situação e suspensão de quem não paga; a loja vê a mensalidade no Tecnocel. |

## 4. Como encaixar o Tecnocel no contrato do Master (confirmado)

**Cada loja do Tecnocel é um cliente do Master** (`systemKey = tecnocel`), com chave de API própria. Assim o Master
trata uma loja como trata um restaurante, e quase todo o contrato serve sem mudança:

- o endereço (`deploymentUrl`) é o mesmo para todas as lojas: o do Tecnocel;
- o Tecnocel guarda a chave de cada loja **cifrada** (APP_KEY), numa tabela de plataforma ligada a `stores`, e a
  licença de cada loja vem pela chave dela;
- no Modo Suporte, `support.redeem` devolve o id do cliente e o Tecnocel acha a loja por ele.

**Única peça nova no contrato:** criar a loja. Hoje o Master não chama a instância com autenticação (o cadastro de
restaurante gera um comando para colar na VPS). Para o Tecnocel, o Master chama `POST /platform/stores` no Tecnocel
com assinatura HMAC-SHA256 (data, número único, até 60 s, segredo só nos dois `.env`), mandando id do cliente, nome da
loja, administrador e a chave de API. O Tecnocel cria loja, configurações e administrador numa transação, com um papel
de banco novo (`tecnocel_platform`) que não lê OS, clientes nem dinheiro, e devolve a senha temporária, que o Master
mostra uma vez só. Reenviar não duplica.

**Mudanças no Master** (seguindo a §8 do documento, migrations só aditivas, Comandiva funcionando igual):

1. tabela `systems` (`comandiva`, `tecnocel`) com nome, logo e caminhos da instância;
2. `systemKey` em `restaurants`, `plans` e `features` (os existentes ficam `comandiva`); plano deixa de ser enum fixo;
3. **valor da mensalidade por cliente** (substitui o preço do plano quando preenchido), usado na assinatura do
   Mercado Pago;
4. tela de escolha do sistema depois do login e seletor no menu; lista, painel, planos, auditoria, saúde e suporte
   filtrados pelo sistema; textos neutros ("cliente");
5. permissões por sistema (um membro da equipe pode ver só o Tecnocel, por exemplo);
6. adaptador por sistema: o cadastro do Tecnocel chama `POST /platform/stores`; o do Comandiva segue com o comando
   pelo Telegram;
7. para o Tecnocel, um plano só ("Tecnocel") com todos os recursos e o valor ajustado por loja; planos com recursos
   diferentes ficam para quando o dono quiser.

## 5. Lado do Tecnocel

1. `.env`: `SAAS_CORE_URL`, `SUPPORT_SESSION_SECRET` e o segredo do cadastro; chaves das lojas cifradas no banco.
2. Cliente tRPC (GET com `?input=`, POST com JSON, Bearer), com tempo limite, e sem chamada HTTP dentro de transação.
3. Licença: tarefa a cada 5 min que busca `sync.mySnapshot` de cada loja e guarda o último resultado; fail-open se o
   Master cair. Loja com assinatura encerrada, cancelada ou suspensa vê a tela de bloqueio (menos "Sua mensalidade").
4. Rotas `/readyz`, `/version` e `POST /api/webhooks/license-refresh` (com limite de chamadas).
5. **Modo Suporte**, seguindo a versão do Master:
   - `/suporte/entrar` lê o token do fragmento, chama `support.redeem` e cria uma sessão de suporte própria (não usa a
     conta de ninguém da loja), com faixa "Suporte Tecnocel ativo" em todas as telas e "Sair" (`support.end`);
   - `support.checkSession` em toda requisição, com 15 s de cache; Master fora do ar derruba a sessão;
   - **antes de cada escrita**, `support.logWrite`; só grava com `accepted: true`; o modo leitura do Master é respeitado;
   - regras do dono por cima do Master, nas Policies do servidor: OS só leitura; bloqueios da escolha C; nome e
     telefone de clientes mascarados; financeiro, dados dos clientes e configurações fechados até a liberação;
   - **liberação:** o administrador da loja, no aparelho dele, vê "O suporte está conectado" e libera cada área com a
     própria senha, só até o fim daquela sessão, podendo desfazer a qualquer momento; o suporte só vê;
   - tudo também na Auditoria da loja, com o e-mail de quem do suporte fez.
6. "Sua mensalidade" para o administrador da loja: valor, vencimento, situação e o link de pagamento do Mercado Pago.

## 6. Fases e critérios de aceite

Cada fase termina com testes, evidência, resultado PASS, FAIL, BLOCKED ou NOT_RUN e instalação na homologação (dos
dois projetos, com backup antes, só com pedido do dono). Uma fase só começa com a anterior aprovada.

| Fase | Entrega | Onde | Aceite |
| --- | --- | --- | --- |
| 0 | Decisões D-79 em diante; ameaças; matriz de permissões; contrato `docs/PLATFORM_API.md` | Tecnocel `docs/` | Revisado pelo dono |
| 1 | Pendências da §7 do Master (Saúde, `reason` do suporte, menu do Dashboard, modo leitura no Comandiva). **Feita pela sessão do Comandiva em 2026-12-17:** commit 8b95f92 no branch `site-comercial-futurista` do monorepo SaaS Restaurante, sem push e sem publicar; Master 461/461 testes, Comandiva 545 (21 pulados); telas no navegador NOT_RUN | Master | Testes do Master verdes; Comandiva igual; conferência das telas pendente |
| 2 | `systems`, `systemKey`, planos sem enum, permissões por sistema, tela de escolha e seletor | Master | Testes do Master; regressão do Comandiva (sync, suporte, cobrança); um membro só do Tecnocel não vê restaurantes |
| 3 | Papel `tecnocel_platform`, `POST /platform/stores` com HMAC, chaves cifradas, licença com fail-open, `/readyz`, `/version`, webhook; no Master, o cadastro de loja e o "Reenviar cadastro" (troca chave e, se o administrador nunca entrou, a senha) | Tecnocel e Master | Assinatura errada, vencida ou repetida recusada; papel sem acesso a dados de clientes; criação repetida não duplica; ponta a ponta Master → Tecnocel na homologação |
| 4 | Modo Suporte completo com as regras do dono (D-85, T-21). Lotes: 4.1 Master libera o suporte do Tecnocel e manda o cliente no link; 4.2 tabelas e usuário Suporte; 4.3 entrada e saída; 4.4 guarda antes da transação (`checkSession`, `logWrite`); 4.5 permissões, áreas fechadas e máscara; 4.6 faixa e liberação na loja; 4.7 navegador e ponta a ponta. Começou em 2026-12-19 a pedido do dono, com o ponta a ponta da fase 3 na homologação ainda NOT_RUN. **Lotes 4.1 a 4.7 feitos em 2026-12-19 (EV-MASTER-F4), sem commit:** testes automatizados PASS; navegador e ponta a ponta local PASS depois de corrigir o resumo do `logWrite` (EV-FIX-F4-01); "Dar entrada" e "Arquivar" escondidos do suporte por decisão do dono (EV-FIX-F4-02); homologação NOT_RUN | Tecnocel e Master | Token repetido ou vencido recusado; Master fora derruba a sessão; escrita sem `accepted` não grava; cada área fechada nega por URL direta e por ação Livewire; liberação só com senha e só na sessão; testes de navegador |
| 5 | Mensalidade: valor por loja (movido da fase 2 pelo dono em 2026-12-18), assinatura no Mercado Pago (modo de teste), situação nos dois lados, bloqueio e "Sua mensalidade". Regras na D-86 (G-34 fechada). Lotes: 5.1 Master: teste de 7 dias no cadastro da loja do Tecnocel, valor por loja sem a promoção de lançamento, pagamento abandonado no teste não bloqueia, e o resumo da mensalidade só para o Tecnocel (situação, bloqueio, prazo do atraso, valor e vencimento); 5.2 Tecnocel guarda o resumo junto com a licença (falha aberta); 5.3 bloqueio: só "Sua mensalidade" e OS só leitura, inclusive para o suporte, negando por padrão; 5.4 tela "Sua mensalidade" com o link de pagamento, fora da transação da loja; 5.5 navegador e ponta a ponta local com o Mercado Pago simulado. Pagamento de teste real fica BLOCKED até o dono pôr as credenciais de teste (a credencial do `.env` local do Master é de produção e fica em branco) e precisa de endereço https público. **Andamento em 2026-12-19 (sem commit, EV-MASTER-F5, T-22):** 5.1 a 5.4 feitos e testados (Master 532/532; Tecnocel 1222 passed, 0 failed); 5.5 BLOCKED: o cenário de navegador está escrito, mas o WSL ficou sem internet e o Playwright não instala | Master e Tecnocel | Pagamento de teste aprovado; atraso aparece nos dois lados; loja bloqueada não opera, a tela da mensalidade abre |
| 6 | Endurecimento: limite de tentativas, troca de segredos, revisão de segurança, termos e política de privacidade | Os dois | Revisão de segurança, suíte de navegador completa, smoke na homologação |

Estimativa grosseira (PROVÁVEL): 3 a 4 semanas no total.

## 7. Riscos e cuidados

- **Conta do Master roubada** abre lojas sem permissão prévia, e o segundo fator escolhido é fraco (e hoje opcional
  por conta). Compensações: segundo fator obrigatório para quem acessa o Tecnocel, subdomínio privado, limite de
  tentativas, áreas sensíveis fechadas, OS só leitura, alerta no Telegram e tudo na Auditoria da loja.
- **LGPD:** o contrato com a loja e a política de privacidade precisam dizer que o Tecnocel acessa o sistema para
  suporte, com as áreas sensíveis só com liberação. O texto jurídico fica com o dono.
- **Fail-open da licença:** se o Master cair, as lojas seguem funcionando com o último resultado (bom para a loja; a
  cobrança só volta a valer quando o Master volta).
- **Alterações sem commit no Master** são do dono: nada é mexido nesses arquivos sem combinar.
- **Fora deste plano:** site comercial, nota fiscal, portal do cliente, e-mail transacional.
