# Banco — garantia e WhatsApp

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Garantia: [WARRANTY_RULES.md](../WARRANTY_RULES.md) (PENDENTE DE VALIDAÇÃO JURÍDICA, G-13). WhatsApp: [WHATSAPP_INTEGRATION.md](../WHATSAPP_INTEGRATION.md) (preços, limites e categorias da Meta sem fonte oficial lida: PROVÁVEL).

Mapeamento dos nomes de status do WhatsApp: o documento de integração usa valores em português (`pendente`, `enfileirada`...). No banco usamos inglês, conforme a convenção do índice: pending, queued, sending, sent, delivered, read, failed, cancelled.

## warranty_legal_parameters (P3, sem RLS)

**Finalidade:** prazo da garantia legal e marco inicial, definidos pelo parecer jurídico e não pela loja (OS-017, OS-019). Sem esta tabela preenchida, o sistema mostra "pendente de definição" e não calcula prazo.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| effective_from | date | não | UNIQUE; vigência a partir desta data (fuso America/Fortaleza) |
| legal_days | integer | não | CHECK IN (30, 90) (art. 26 do CDC; qual vale é a pergunta 1 ao advogado) |
| start_basis | text | não | CHECK IN ('completion','availability','pickup') = término do serviço, disponibilização ou retirada (pergunta 2) |
| legal_review_ref | varchar(200) | não | referência do parecer; obrigatório para existir a linha |
| created_at | timestamptz | não | now() |

- **Escrita:** só `tecnocel_owner` (migration ou comando de plataforma). A aplicação tem apenas SELECT; nenhuma tela da loja altera estes valores.
- **Imutável:** correção = nova linha com vigência posterior (`tg_block_mutation`). Consulta: linha de maior `effective_from` ≤ data de retirada da OS.
- **Requisitos:** OS-017, OS-018, OS-019, G-13.

## warranties (P2)

**Finalidade:** registro, na entrega de OS consertada, dos termos contratuais da loja **vigentes naquele dia**. Existe porque `store_settings` muda com o tempo e o cliente tem direito ao termo da época (art. 50, OS-016). A garantia legal **não** é gravada aqui: é calculada de `warranty_legal_parameters` pela data de retirada, evitando linha incompleta enquanto o parecer não sai.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta → service_orders; **UNIQUE (store_id, service_order_id)** |
| contractual_extra_days | integer | não | CHECK ≥ 0 (só estende, OS-019) |
| terms_version | integer | não | cópia de store_settings.warranty_terms_version |
| terms_text | text | sim | cópia do termo; CHECK char_length ≤ 8000. Duplica dado de propósito: prova do que foi entregue |
| created_by_user_id | bigint | não | FK composta |
| created_at | timestamptz | não | now() |

- **Criação:** na mesma transação da entrega, só se outcome='repaired' e a OS não for retorno com cobertura `covered` (garantia sobre garantia gratuita: decisão do dono pendente). Entrega `not_repaired` não gera garantia (D-02).
- **Cobertura por item:** vem de `service_order_quote_items.warranty_extra_days` da versão aprovada (OS-016); prazo do item = legal + max(extra da loja, extra do item) (regra de aplicação; PROVÁVEL).
- **Datas legais** (término, disponibilização, retirada) ficam em `service_orders` (completed_at, made_available_at, delivered_at), sem cópia.
- **Imutabilidade:** P2. **RLS:** P1.
- **Implementado no lote 3.4:** gatilho `tg_warranty_requires_repaired_delivery` (só OS entregue e consertada); UNIQUE por OS; imutabilidade por REVOKE e `tg_block_mutation`. Retorno em garantia não gera garantia até a decisão do dono.

## warranty_claims (P2)

**Finalidade:** decisão de cobertura de um retorno em garantia (D-03) e as datas do art. 26 §2º e §3º. Em tabela própria porque só existe para OS `warranty_return`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | |
| service_order_id | bigint | não | a OS de retorno; FK composta; **UNIQUE (store_id, service_order_id)** |
| original_service_order_id | bigint | não | FK composta; CHECK <> service_order_id |
| claimed_quote_item_id | bigint | sim | item reclamado do orçamento aprovado da original; FK composta → quote_items (exige UNIQUE (store_id,id) nessa tabela) |
| complaint_at | timestamptz | não | reclamação registrada (art. 26 §2º) |
| defect_noticed_at | timestamptz | sim | vício oculto evidenciado (§3º) |
| negative_response_at | timestamptz | sim | resposta negativa inequívoca ao cliente |
| coverage | text | não | CHECK IN ('covered','not_covered'); julgamento humano |
| coverage_reason | varchar(500) | não | CHECK char_length(trim) ≥ 10 |
| term_state | text | não | CHECK IN ('within_term','expired','pending_definition'): resultado do cálculo no momento |
| term_basis / term_days / term_ends_at | text / integer / timestamptz | sim | o que o cálculo usou, para auditoria; nulos se pending_definition |
| decided_by_user_id | bigint | não | ADM ou TEC com permissão própria |
| decided_at | timestamptz | não | now() |

- **Coberto sobre prazo expirado:** permitido como cortesia, com motivo; `term_state` fica registrado. Não é coluna calculada para não mudar depois.
- **Efeitos:** `covered` → OS pula orçamento, valor ao cliente 0, `tg_money_guard` recusa pagamento e ajuste (ver [04](04-orcamentos-financeiro.md)). `not_covered` → OS normal paga; o vínculo permanece só como histórico.
- **Correção:** como a linha é imutável, decisão errada = cancelar a OS de retorno (permitido em `recebido`/`em_diagnostico`) e abrir outra. Aplicação garante que a OS de retorno e a linha de claim nascem juntas na mesma transação (teste).
- **RLS:** P1. **Requisitos:** OS-021, OS-018, D-03, QA-011, QA-012.
- **Implementado no lote 3.5** com diferenças: `coverage`, `coverage_reason`, `decided_by_user_id` e `decided_at` nascem nulos (cobertura pendente) e são gravados uma vez, antes do conserto, por quem tem `warranty.coverage_decide` (INTERPRETAÇÃO que concilia com a PERMISSIONS_MATRIX); `term_ends_at` virou `term_ends_on` (data, dias corridos no fuso da loja); `negative_response_at` ainda não existe; `opened_by_user_id` registra quem abriu. Abertura fora do prazo e garantia sobre garantia: G-25.

## whatsapp_accounts (P1)

**Finalidade:** conexão Meta de cada loja (D-01; G-01c: cada loja com seu número). O token é segredo de loja (SEC-M02).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | **UNIQUE (store_id)**: uma conta por loja na v1 |
| waba_id | varchar(40) | não | |
| phone_number_id | varchar(40) | não | **UNIQUE global**: chave de roteamento do webhook |
| display_phone | varchar(20) | sim | |
| access_token | text | não | **cifrado** pela aplicação (cast `encrypted`, chave de aplicação); nunca em log, view ou resposta |
| token_expires_at | timestamptz | sim | para renovação/alerta |
| status | text | não | `'connecting'`; CHECK IN ('connecting','active','reconnection_required','suspended') |
| quality_rating | text | não | `'unknown'`; CHECK IN ('green','yellow','red','unknown') |
| messaging_limit | varchar(30) | sim | |
| real_sending_enabled | boolean | não | `false`; segunda chave do envio real por loja (D-09): só vale com driver=cloud e cloud_enabled no ambiente (config/whatsapp.php) |
| created_at / updated_at | timestamptz | não | now() |

- **Acesso sem contexto:** só a função `resolve_store_by_phone_number_id` lê `phone_number_id` (ver [07](07-papeis-rls-funcoes.md)). A coluna do token fica fora do GRANT de qualquer papel que não seja a aplicação em contexto de loja.
- **RLS:** P1. **Requisitos:** SEC-030, SEC-M02, SEC-M06.

## whatsapp_templates (P1)

**Finalidade:** estado dos templates aprovados na conta da loja; o envio exige `APPROVED` (§17.1 passo 5). Existe porque templates pertencem à conta da loja.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| whatsapp_account_id | bigint | não | FK composta → whatsapp_accounts |
| purpose | text | não | CHECK IN ('quote_ready','device_ready','after_sales') |
| meta_name | varchar(512) | não | nome na Meta |
| language | varchar(10) | não | `'pt_BR'` |
| category | text | não | CHECK IN ('UTILITY','MARKETING','AUTHENTICATION'); pós-venda pode ser reclassificado pela Meta (custo ~9 vezes maior: PROVÁVEL, D-09) |
| status | text | não | `'PENDING'`; CHECK IN ('PENDING','APPROVED','REJECTED','PAUSED') |
| meta_template_id | varchar(40) | sim | |
| rejected_reason | varchar(300) | sim | |
| created_at / updated_at | timestamptz | não | now() |

- **Índices:** UNIQUE (store_id, whatsapp_account_id, meta_name, language); UNIQUE parcial (store_id, whatsapp_account_id, purpose) WHERE status='APPROVED' — um template aprovado por finalidade.
- **RLS:** P1.

## whatsapp_messages (P1)

**Finalidade:** histórico, status e idempotência dos envios (§17, REQ-033). O pós-venda é ligado por `follow_up_id`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| customer_id | bigint | não | FK composta → customers |
| service_order_id | bigint | sim | FK composta → service_orders |
| follow_up_id | bigint | sim | FK composta → customer_follow_ups; UNIQUE (store_id, follow_up_id) WHERE NOT NULL |
| template_id | bigint | não | FK composta → whatsapp_templates |
| kind | text | não | CHECK IN ('quote_ready','device_ready','after_sales') |
| to_phone | varchar(20) | não | E.164; CHECK ~ '^\+[0-9]{10,15}$' (dado pessoal; retenção G-16) |
| idempotency_key | varchar(120) | não | `{store_id}:{kind}:{service_order_id}:{versão do orçamento ou data do evento}`; UNIQUE (store_id, idempotency_key) |
| status | text | não | `'pending'`; CHECK IN ('pending','queued','sending','sent','delivered','read','failed','cancelled') |
| wamid | varchar(100) | sim | UNIQUE (global) WHERE NOT NULL |
| attempts | smallint | não | 0; CHECK BETWEEN 0 AND 10 |
| next_attempt_at | timestamptz | sim | backoff com jitter |
| error_code / error_message | varchar(40) / varchar(300) | sim | sem token nem corpo de resposta bruto |
| cancel_reason | varchar(120) | sim | obrigatório em 'cancelled' |
| payload_vars | jsonb | não | `'{}'`; CHECK objeto e ≤ 2000 bytes; só variáveis do template |
| sent_at / delivered_at / read_at / failed_at | timestamptz | sim | |
| created_at / updated_at | timestamptz | não | now() |

- **CHECKs:** `status <> 'cancelled' OR cancel_reason IS NOT NULL`; `status NOT IN ('sent','delivered','read') OR wamid IS NOT NULL`; `status <> 'failed' OR failed_at IS NOT NULL`.
- **Índices:** parcial (store_id, next_attempt_at) WHERE status IN ('pending','queued'); (store_id, customer_id, created_at DESC); (store_id, service_order_id).
- **Trava de envio:** `UPDATE ... SET status='sending' WHERE id=? AND status='queued'` (linha afetada = 1 assume a mensagem). Política para mensagem presa em `sending` é pendência P do dono.
- **Lote 4.3:** a tabela nasce aqui (o webhook de status precisa dela) sem `follow_up_id` e sem o UNIQUE (store_id, follow_up_id); o lote 4.4 acrescenta a coluna e a FK junto com `customer_follow_ups`.
- **RLS:** P1. Mudança de status é monotônica na aplicação (não volta de `delivered` para `sent`); webhook fora de ordem não retrocede.

## whatsapp_webhook_events (P4)

**Finalidade:** deduplicar e reprocessar webhooks (idempotência, SEC-M06). Só guarda eventos com **assinatura válida**; assinatura inválida vai para `security_events` sem payload.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | sim | nulo = evento órfão (número desconhecido) |
| dedup_key | varchar(64) | não | hash de wamid + estado + timestamp; **UNIQUE** |
| phone_number_id | varchar(40) | não | |
| event_type | text | não | CHECK IN ('status','message','other') |
| payload | jsonb | não | pode conter telefone do cliente; retenção G-16; CHECK ≤ 65536 bytes |
| received_at | timestamptz | não | now() |
| processed_at | timestamptz | sim | |
| attempts | smallint | não | 0 |
| error | varchar(300) | sim | |

- **Fluxo:** o controller valida a assinatura, resolve a loja pela função, abre a transação com o contexto, grava o evento e despacha o job com (store_id, event_id). Duplicata viola o UNIQUE e responde 200. Evento órfão é inserido **sem** `RETURNING` (PROVÁVEL: com RLS o `INSERT ... RETURNING` exige que a linha passe também na política de leitura, o que falha para `store_id` nulo; o Eloquent usa `RETURNING id` em PostgreSQL, então usar `DB::table()->insert()`).
- **Índice:** parcial (store_id, received_at) WHERE processed_at IS NULL.
- **Imutabilidade:** UPDATE só de `processed_at`, `attempts`, `error` (GRANT por coluna); sem DELETE para o app; remoção por job de retenção (papel owner).
