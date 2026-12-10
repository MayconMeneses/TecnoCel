# Integração WhatsApp Business Platform (Cloud API) — Tecnocel

Status: FASE 0 (planejamento), revisado na tarefa E8b. Data de consulta das fontes: 2026-11-13.
Escopo: seções 17, 17.1, 18 e 40 (itens 13-16) da especificação. Sistema único e multiempresa: cada loja (`store_id`) usa o seu próprio número, conta e templates.

Legenda: **CONFIRMADO** = lido em página oficial da Meta em 2026-11-13 (URL na seção 1); **PROVÁVEL** = fonte não oficial ou inferência; **DESCONHECIDO** = sem evidência.

> Todas as páginas oficiais abaixo foram lidas diretamente (em português, redirecionadas para `/documentation/business-messaging/whatsapp/`). A Meta mudou o modelo de contas (WABA dividida em conta do WhatsApp + conta de mensagens, ver seção 3) e o de preços (por mensagem entregue). Itens que dependem de conta Meta real continuam na seção 13.

## 1. Fontes oficiais lidas (2026-11-13)

- Preços: https://developers.facebook.com/docs/whatsapp/pricing (planilha BRL "Cost per message in BRL... effective October 1, 2026", linkada nessa página).
- Códigos de erro: https://developers.facebook.com/docs/whatsapp/cloud-api/support/error-codes
- Webhooks, componentes e exemplos: https://developers.facebook.com/docs/whatsapp/cloud-api/webhooks/components
- Verificação e assinatura: https://developers.facebook.com/docs/graph-api/webhooks/getting-started
- Cadastro Incorporado: https://developers.facebook.com/docs/whatsapp/embedded-signup
- Provedor de Tecnologia: https://developers.facebook.com/docs/whatsapp/solution-providers (e `.../solution-providers/get-started-for-tech-providers/`)
- Limites de mensagens: https://developers.facebook.com/docs/whatsapp/messaging-limits
- Categorização de modelos: https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-categorization/
- Aceitação (opt-in): https://developers.facebook.com/documentation/business-messaging/whatsapp/getting-opt-in/
- Política de mensagens: https://business.whatsapp.com/policy (lida; o detalhe de opt-in está na página acima)
- Tokens e system users: https://developers.facebook.com/docs/business-management-apis/system-users/ (lido em consulta anterior; revalidar).
- Não encontrada sob o nome pedido: `updates-to-pricing/new-pricing-for-template-messages`; a página de preços atual a substitui.

## 2. Pré-requisitos de cadastro

- CONFIRMADO: o cliente empresarial passa pelo Cadastro Incorporado: autentica com credenciais Meta, aceita os termos, escolhe ou cria portfólio empresarial, escolhe ou cria conta do WhatsApp, verifica o número comercial (SMS ou ligação) e define o nome de exibição.
- CONFIRMADO: quem não é parceiro de soluções nem tem parceria com um precisa que o cliente adicione uma forma de pagamento (cartão) na conta de mensagens antes de enviar. Cobrança fica com a loja (resolve P3 para o modelo Tech Provider sem parceiro).
- PROVÁVEL: o número não pode estar ativo no app WhatsApp comum, salvo o fluxo de coexistência com o app WhatsApp Business (existe, ver seção 3; viabilidade para o Tecnocel é DESCONHECIDA).
- PROVÁVEL: nome de exibição sujeito a aprovação da Meta.

## 3. Modelo multiloja: Tech Provider e Cadastro Incorporado

- **Tech Provider** (CONFIRMADO): o Tecnocel presta o serviço às lojas por conta própria, sem Parceiro de Soluções. Requisitos: app Meta com o caso de uso WhatsApp e portfólio empresarial; **verificação do negócio do Tecnocel**; **Análise do App** com vídeos (mensagem enviada e recebida; criação de modelo), política de privacidade e ícone no app; concessão de **Advanced Access** a `whatsapp_business_messaging` e `whatsapp_business_management`. Sem o acesso avançado, chamadas em contas de clientes retornam erro 200. Prazo de aprovação: DESCONHECIDO.
- **Cadastro Incorporado** (CONFIRMADO): ao final retorna `waba_id` (agora identifica a *conta de mensagens*, formato inalterado), `phone_number_id` e um código para trocar por token empresarial no escopo do cliente. O servidor deve então: trocar o código por token; registrar o número para a Cloud API (pular na coexistência); inscrever o app nos webhooks da conta de mensagens do cliente. Versões 2 e 3 ficam obsoletas em **2026-10-15**: implementar a versão 4 ou superior.
- **Novo modelo de conta** (CONFIRMADO): a WABA se divide em conta do WhatsApp (números e identidade) e conta de mensagens (modelos, cobrança, webhooks). IDs existentes seguem válidos. Modelar `whatsapp_accounts` com `waba_id` = id da conta de mensagens.
- **Token** (conforme consulta anterior, revalidar): system user com as duas permissões; token sem expiração ou de 60 dias. Com Cadastro Incorporado, o token é do cliente empresarial trocado pelo código.
- **Assinatura de webhooks por conta**: CONFIRMADO que faz parte dos passos do servidor após o cadastro; endpoint exato a conferir na Fase 4.
- Alternativa de contingência: loja cria o próprio app e informa token (sem revisão de app). Webhook e app secret passam a ser por loja, o que complica roteamento. Recomendação: **Cadastro Incorporado como alvo**, manual como contingência (P2, decisão do dono).

## 4. Token, segurança e armazenamento por loja

- Registro por loja em `whatsapp_accounts` (seção 11): `store_id`, `waba_id`, `phone_number_id` (único), `display_phone`, `access_token` cifrado, `token_expires_at`, `status`, `quality_rating`, `messaging_limit`.
- Cifrar com o cast `encrypted` do Eloquent, campo `hidden`. Nunca registrar token em logs, auditoria nem exceções.
- Rotação de APP_KEY: manter plano de re-cifragem (`APP_PREVIOUS_KEYS` ajuda; verificar).
- Token de 60 dias: job renova ou alerta antes de `token_expires_at`. Erros 0 ou 190 (autenticação) colocam a conta em `reconexao_necessaria`, pausam o envio e avisam o administrador da loja.
- App secret e verify_token do app do Tecnocel ficam em variáveis de ambiente. No modo manual, o secret por loja também é cifrado.
- Tela de conexão restrita a perfil com permissão validada no servidor, com auditoria sem o valor do token.

## 5. Janela de 24h, templates e categorias

- CONFIRMADO: mensagens que não são de modelo só podem ser enviadas numa janela de atendimento ao cliente de 24 h, aberta e reiniciada a cada mensagem do usuário. Modelos são o único tipo de mensagem permitido fora da janela. Mensagens da loja iniciadas sem contato prévio exigem modelo.
- CONFIRMADO: categorias de modelo: MARKETING, UTILITY, AUTHENTICATION. Preço segue a categoria.
- CONFIRMADO: **utilidade** exige ser não promocional **e** específica do usuário/solicitada por ele (pedido, conta, serviço, transação). Conteúdo misto (utilidade com promoção, pesquisa de feedback promocional) ou pouco claro vira MARKETING. Pesquisa de feedback só é utilidade se especificar o pedido ou interação; pesquisa genérica não é aprovada como utilidade.
- CONFIRMADO: **recategorização automática**: modelo aprovado como UTILITY que deveria ser MARKETING muda para MARKETING **sem aviso prévio** (desde 2025-04-16), mantém `APPROVED` e continua enviável; a Meta avisa por webhook (`template_category_update`) e e-mail. Logo o custo pode subir depois da aprovação.
- CONFIRMADO: limite de 250 modelos por conta de mensagens e 100 criações por hora; nome em minúsculas, números e sublinhado.

Classificação das três mensagens do Tecnocel (a decisão final é da Meta; PROVÁVEL a partir das diretrizes CONFIRMADAS acima):

| Mensagem | Categoria esperada | Observação |
|---|---|---|
| Orçamento pronto | UTILITY | Específica da OS solicitada pelo cliente. Sem oferta, upsell ou cupom. |
| Aparelho pronto para retirada | UTILITY | Atualização de serviço contratado. |
| Pós-venda 7 dias | UTILITY só se citar a OS/entrega específica e não promover; senão MARKETING | "Entregamos seu aparelho da OS {{n}}. Se houver problema, fale conosco" se enquadra no exemplo oficial de feedback sobre pedido. Pedido de avaliação genérico, oferta ou fidelização é MARKETING. Planejar o pior caso (marketing). |

Regras de redação: variáveis com exemplos, pt_BR, nada promocional nos utility. Cada loja aprova os templates na sua conta de mensagens; o Tecnocel mantém catálogo-padrão e cria o template por API no onboarding. Estados (`APPROVED`, `PENDING`, `REJECTED`, `PAUSED`) ficam em `whatsapp_templates`; o envio exige `APPROVED`. Alterar categoria por webhook atualiza o registro local.

## 6. Opt-in, consentimento e opt-out

- CONFIRMADO (política de novembro de 2024): a empresa precisa de aceitação do destinatário antes de enviar mensagens; ela pode ser geral (não só para WhatsApp) se cumprir a lei local. Pode contatar quem forneceu (a) o número e (b) a aceitação de mensagens de uma empresa específica. Requisitos: deixar claro que a pessoa aceita receber comunicações, exibir o nome da empresa e cumprir a lei. Métodos aceitos: SMS, site, telefone (URA), presencial ou em papel assinado.
- CONFIRMADO: a Meta recomenda aceitação por categoria de mensagem, informar como recusar e cumprir recusas; qualidade baixa contínua gera limitação de volume.
- Regra do Tecnocel (seção 17.1): sem consentimento ativo para o canal e a finalidade, não enviar. Verificar no envio, não só no agendamento.
- Registro em `communication_consents`: cliente, loja, canal, finalidade (atualização de OS, pós-venda), origem (balcão, assinatura, WhatsApp), texto exibido, data/hora, operador, status (ativo/revogado), histórico sem apagar linhas.
- Opt-out: tratar palavras como "PARAR" ou "SAIR" (lista configurável) como revogação imediata e cancelar follow-ups do cliente na loja; permitir revogação manual. Modelo de utilidade de confirmação de opt-out é exemplo oficial. O texto exato da exigência de opt-out na política: PROVÁVEL (página de política lida, sem trecho citável conferido).
- LGPD: base legal e finalidade por loja; papéis (loja controladora, Tecnocel operador) a validar com o dono e jurídico (P4). Sem afirmar prazos legais.

## 7. Preço no Brasil (CONFIRMADO, fonte oficial)

Fonte: planilha oficial BRL linkada em https://developers.facebook.com/docs/whatsapp/pricing, "Cost per message in BRL on the WhatsApp Business Platform, effective October 1, 2026", linha Brazil, lida em 2026-11-13. Moeda BRL disponível desde 2026-07-01.

| Categoria | Valor por mensagem entregue (BRL) |
|---|---|
| Marketing | 0,3217 |
| Utilidade | 0,0350 |
| Autenticação | 0,0350 |
| Serviço (não modelo, em janela) | 0,0350 |

- Cobrança por mensagem entregue e por categoria do modelo no momento do envio. Tarifas de utilidade e autenticação têm níveis de volume (planilha separada; valores para o Brasil: não lidos, DESCONHECIDO).
- Gratuidade (CONFIRMADO, só dois casos): (1) janela de ponto de entrada gratuito (anúncio de clique para WhatsApp, até 7 dias); (2) **1.000 mensagens de serviço gratuitas por mês por número**, sem acumular, cobrança a partir da 1.001ª, em vigor desde 2026-10-01. **Não há gratuidade de utilidade dentro da janela de 24 h**: o texto anterior deste documento estava desatualizado.
- Reajustes só no 1º dia de cada trimestre (1/1, 1/4, 1/7, 1/10), com aviso mínimo de 1 mês para alteração de tarifas. Usar tabela versionada com data de vigência, nunca valor fixo em código.
- Valores são da Meta; impostos e taxas de BSP podem incidir. Como o Tecnocel não é BSP, a Meta cobra a loja diretamente (ver seção 2).
- Exemplo: 1 aviso de OS pronta (utilidade) = R$ 0,035; se recategorizado para marketing = R$ 0,3217 (9,2 vezes mais).

## 8. Limites de envio e qualidade

- CONFIRMADO: limite é de **usuários únicos por 24 h móveis, fora de janela de atendimento**, calculado por **portfólio empresarial** e compartilhado entre todos os números dele. Portfólio novo: **250**. Sobe para 2.000 (verificar a empresa, pedir ao parceiro que verifique, ou enviar 2.000 mensagens entregues em 30 dias com modelos de alta qualidade) e depois, por ajuste automático, 10.000, 100.000 e ilimitado.
- CONFIRMADO: campo `messaging_limit_tier` está obsoleto; ler `whatsapp_business_manager_messaging_limit` (ex.: `TIER_250`). O webhook `business_capability_update` avisa mudanças.
- CONFIRMADO: limites de taxa de envio (throughput) existem (erros 130429 e 80007).
- Classificação de qualidade (verde/amarela/vermelha) e pausa de modelos por baixa qualidade: erros 132015 e 132016 confirmam pausa e desativação permanente de modelos.

Consequência: lojas pequenas ficam longe do teto de 250, mas o limite é do portfólio de cada loja, então a verificação do negócio de cada loja importa. O Tecnocel lê `quality_rating` e `messaging_limit` por loja, mostra no painel e pausa envios automáticos com qualidade vermelha.

## 9. Webhooks

- **Verificação (GET)** — CONFIRMADO: `hub.mode=subscribe`, `hub.verify_token`, `hub.challenge`. Conferir o token configurado e responder 200 com o `hub.challenge`; senão, 403. O verify_token não é o app secret.
- **Assinatura (POST)** — CONFIRMADO: cabeçalho `X-Hub-Signature-256: sha256=...` é o HMAC-SHA256 do payload com o App Secret. Comparar em tempo constante (`hash_equals`), sobre `$request->getContent()` bruto. Inválida ou ausente: 401/403 sem processar.
- **Resposta e reentrega** — CONFIRMADO: responder 200. Eventos vêm em lote de até 1000. Se falhar, a Meta retenta imediatamente e depois com frequência decrescente por **36 horas**; sem confirmação o evento é descartado. Tratar cada update individualmente e deduplicar.
- **Formato do status** — CONFIRMADO (exemplo oficial): `entry[].changes[].value` com `messaging_product`, `metadata.{display_phone_number,phone_number_id}`, `statuses[]`; cada status tem `id` (wamid), `status` (`sent`, `delivered`, `read`, `failed`), `timestamp` (epoch em string), `recipient_id`, `recipient_user_id`, `conversation.{id,origin.type}` e `pricing.{billable,pricing_model:"CBP",category}`. Até três webhooks por mensagem (sent, delivered, read). O webhook de status não traz o conteúdo da mensagem.
- **Falha** — CONFIRMADO: o status `failed` omite a matriz `contacts`; correlacionar por `statuses.id`. Erros chegam em `entry.changes.value.errors` ou `...messages.errors`, com `code`, `title`, `error_data.details`. Montar a lógica de erro sobre `code`, não sobre HTTP nem `error_subcode` (obsoleto). Formato exato do array de erros dentro de `statuses[]` falhos: PROVÁVEL, validar com webhook real.
- **Identificadores de usuário (BSUID)** — CONFIRMADO: status de saída e mensagens recebidas identificam o usuário por BSUID (`user_id`). Quem tem nome de usuário pode não ter telefone visível. Guardar também o BSUID do cliente quando vier; não depender só do telefone para casar respostas e opt-out.
- **Cobrança por mensagem** — CONFIRMADO: `pricing.category` e `billable` no status permitem registrar a categoria efetivamente cobrada (detecta recategorização) e conciliar custo.
- **Identificação da loja**: `metadata.phone_number_id` busca `whatsapp_accounts` (índice único). Sem correspondência: evento órfão, 200, sem processar. Nunca confiar em id de loja vindo na URL ou no corpo.
- App único, app secret único (modo Tech Provider): um endpoint `/webhooks/whatsapp` para todas as lojas.

## 10. Erros e retentativas

Códigos lidos na página oficial de erros (CONFIRMADO o significado; a classificação em retentável ou definitivo é decisão de projeto):

| Código | Significado oficial | Tratamento |
|---|---|---|
| 0, 190 | Autenticação falhou ou token expirado | Pausar a conta (reconexão), reprocessar após reconectar |
| 3, 10, 200-299 | Permissão ausente ou removida | Pausar a conta, alertar; não retentar |
| 130429 | Throughput da Cloud API atingido | Retentar com backoff e jitter |
| 80007 | Limite de taxa da conta | Retentar com backoff |
| 131000 | Erro desconhecido, "tente novamente" | Retentar poucas vezes; persistindo, definitivo e abrir suporte |
| 131016 | Serviço temporariamente indisponível | Retentar (checar status da API) |
| 131047 | Mais de 24 h desde a última resposta do usuário | Definitivo; usar modelo |
| 131026 | Não entregável (sem WhatsApp, termos não aceitos, versão antiga) | Definitivo; marcar telefone sem WhatsApp |
| 131048 | Limite por spam ou mensagens bloqueadas | Definitivo; alertar e checar qualidade |
| 131049 | Não entregue para manter engajamento saudável | Adiar: Meta orienta esperar 24 h antes de reenviar |
| 131056 | Muitas mensagens do remetente ao mesmo destinatário em curto período | Adiar e retentar depois; outros destinatários seguem |
| 131042 | Problema na forma de pagamento | Pausar a conta, alertar a loja |
| 131008, 131009, 135000 | Parâmetro ausente, inválido, erro de parâmetros | Definitivo; corrigir código |
| 132000, 132001, 132012 | Parâmetros do modelo incorretos; modelo inexistente ou não aprovado | Definitivo; corrigir modelo |
| 132015, 132016 | Modelo pausado ou desativado por qualidade | Definitivo; trocar o modelo |
| 132007 | Conteúdo viola política | Definitivo |
| 368, 131031, 130497 | Conta restringida ou desativada | Pausar a conta, alertar |

Regra: rede, 5xx, 130429, 80007, 131016 e 131000 são transitórios. Erros 4xx de validação, destinatário e modelo são definitivos. 131049 e 131056 pedem adiamento, não repetição imediata. Códigos novos desconhecidos: tratar como definitivo após N tentativas e registrar para revisão.

## 11. Desenho técnico em Laravel

Tabelas novas (avaliar antes de criar, seção 19): `whatsapp_accounts`, `whatsapp_templates`, `whatsapp_messages`, `whatsapp_webhook_events`. Já previstas: `communication_consents`, `customer_follow_ups`. Toda tabela com `store_id` e escopo global de loja.

**`whatsapp_messages`**: `id`, `store_id`, `customer_id`, `service_order_id` (nulo), `follow_up_id` (nulo), `template_id`, `kind` (orcamento_pronto, aparelho_pronto, pos_venda), `to_phone` (E.164), `recipient_bsuid` (nulo), `idempotency_key` (único), `status` (pendente, enfileirada, enviada, entregue, lida, falhou, cancelada), `wamid` (único quando não nulo), `attempts`, `next_attempt_at`, `error_code`, `error_message`, `billed_category`, `billable`, `payload_vars`, `sent_at`, `delivered_at`, `read_at`, `failed_at`, timestamps.

**`whatsapp_webhook_events`**: `id`, `dedup_key` (único), `phone_number_id`, `store_id` (nulo), `signature_valid`, `payload` (jsonb), `processed_at`, `error`. Payload tem telefone do cliente: retenção a definir (P5).

### Fluxo de envio (seção 17.1)

1. Evento de negócio (OS pronta, entrega) cria a mensagem em transação. Pós-venda cria `customer_follow_ups` com `scheduled_for = entrega + 7 dias`.
2. Scheduler (`schedule:run` por cron a cada minuto) seleciona vencidos e despacha `SendWhatsappMessageJob`. O estado fica no banco e sobrevive a reinício.
3. Idempotência: `{store_id}:{kind}:{service_order_id}:{versão do orçamento ou data do evento}`, índice único.
4. O job revalida no envio: loja ativa, conta conectada, consentimento ativo, sem opt-out, OS ainda válida, template APPROVED, qualidade da conta. Falha cancela com motivo.
5. Trava com `UPDATE ... WHERE status = 'enfileirada'` condicional (ou `lockForUpdate` curto) para um só worker assumir; marcar `enviando` antes do HTTP.
6. HTTP com timeout curto; gravar `wamid` e `enviada`. Risco: queda entre a resposta da Meta e a gravação. Mensagem presa em `enviando` além de N minutos vira `verificar`, aceitando pequeno risco de duplicata em vez de perda silenciosa (P6). Implementado em 2026-12-10: erro inesperado no envio, ou mais de 15 minutos em `sending`, encerra a mensagem como `failed` com o código `conferir` e a tarefa com `envio_sem_confirmacao`. O sistema não repete sozinho, para não mandar duas vezes.
7. Webhook avança estados só em ordem sent, delivered, read (ignora retrocesso) e trata `failed` a qualquer momento.

### Retentativas e falha definitiva

- Fila `database` do Laravel em PostgreSQL (seção 18; sem Redis desnecessário). Worker supervisionado.
- `attempts` próprio, `backoff` exponencial com jitter (ex.: 1, 5, 15, 60 min, 4 h), limite de tentativas e janela máxima (ex.: aviso de retirada perde utilidade após 24 h; P7).
- `failed()` grava `falhou`, código e motivo e alerta o painel da loja. Reprocessamento manual por perfil com permissão, na mesma mensagem e mesma chave.
- `ShouldBeUnique`/`WithoutOverlapping` por `message_id` como segunda barreira; `RateLimited` por `phone_number_id` para respeitar throughput.

### Processamento de webhook

- Controller fino: valida assinatura sobre o corpo bruto, resolve a loja por `phone_number_id`, grava em `whatsapp_webhook_events` com `dedup_key` (hash de `wamid` + status + timestamp) e responde 200; duplicata também 200.
- `ProcessWhatsappWebhookJob` aplica as mudanças de forma idempotente. Rota sem CSRF, com throttle e sem sessão.

### Organização do código (sem God Files)

`app/Services/WhatsApp/`: `CloudApiClient`, `WhatsappGateway` (interface), `SignatureVerifier`, `WebhookRouter`, `ConsentChecker`, `TemplateCatalog`, `OnboardingService`, `PriceTable`. Jobs em `app/Jobs/Whatsapp/`. Uma responsabilidade por classe, abaixo de ~300 linhas.

## 12. Desenvolvimento sem credenciais reais

- Interface `WhatsappGateway` com `CloudApiGateway` (produção) e `FakeGateway` (local e testes), por `WHATSAPP_DRIVER=fake|cloud`; padrão fora de produção é `fake`.
- `FakeGateway` devolve `wamid` fictício e simula falhas (transitória, definitiva, token expirado, 131049, 131056).
- Comando artisan (só fora de produção) gera webhooks assinados com app secret fictício e dispara no endpoint local: sent, delivered, read, failed, duplicata, fora de ordem, assinatura inválida, `phone_number_id` desconhecido, recategorização.
- Testes (itens 13-16 da seção 40): sem consentimento não envia; revogação cancela follow-ups; assinatura inválida rejeitada; webhook duplicado sem efeito duplo; mesma chave não cria duas mensagens; dois workers enviam uma vez; loja A não acessa dados da loja B; token nunca em log; retentativa x falha definitiva.
- Dados e segredos sintéticos; nada real versionado.

## 13. Só pode ser testado com conta Meta real

- Aprovação de templates e a categoria final atribuída.
- Cadastro Incorporado real, troca de código por token, assinatura de webhooks por conta.
- Análise do App e Advanced Access do Tecnocel; verificação do negócio.
- Verificação de número, nome de exibição, limites reais e qualidade.
- Formato exato de erros em status falhos e reentrega real.
- Cobrança efetiva por categoria e níveis de volume.
- Entrega real no aparelho, janela de 24 h e opt-out.
- Expiração e renovação reais do token.

## 14. Perguntas e pendências para decisão do dono

- P1 (RESOLVIDA): tabela oficial lida; Brasil vigente em 2026-10-01 (seção 7). Pendente só: níveis de volume de utilidade para o Brasil.
- P2: confirmar Tech Provider com Cadastro Incorporado como alvo, aceitando verificação do negócio e Análise do App do Tecnocel, e manter ou não o cadastro manual de token.
- P3 (RESOLVIDA para Tech Provider sem parceiro): cada loja paga a Meta direto, com cartão na conta de mensagens. Repasse pelo Tecnocel exigiria ser parceiro de soluções; decidir se interessa.
- P4: papéis LGPD e texto de consentimento padrão, com validação jurídica.
- P5: retenção de payloads de webhook e mensagens.
- P6: política para mensagem presa em `enviando`.
- P7: janelas máximas e tentativas por tipo.
- P8: pós-venda: redigir como utility (citando a OS) e aceitar o risco de recategorização para marketing (R$ 0,3217)? Ou aceitar marketing de início?
- P9: assumido que não há atendimento por chat, só notificações. Se o cliente responder, abre-se janela de 24 h e mensagens de serviço contam na franquia de 1.000/mês; confirmar escopo.
- P10: duração do token (60 dias ou sem expiração) e política de alerta.
- P11: o limite inicial de 250 usuários únicos por 24 h é por portfólio: orientar cada loja a verificar o negócio.
- P12: tratar BSUID (usuário com nome de usuário sem telefone): campo e regra de casamento de respostas.
