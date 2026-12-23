# Banco — ordens de serviço

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md). Fluxo de estados: decisões D-02, D-03, D-14, D-15, D-16 e parecer do advisor (a tabela de transições mora **em um só lugar**, uma constante PHP conferida por teste contra o documento de fluxos; o banco impõe só as combinações válidas de colunas abaixo, e não o grafo).

## service_orders (P1)

**Finalidade:** uma OS por aparelho (§11, OS-002). Concentra cliente, aparelho, atendimento, execução e entrega. Dinheiro não mora aqui (fica em orçamento, pagamentos e ajustes), exceto o valor-base cobrado fixado na entrega (D-17).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | FK → stores(id) |
| public_id | uuid | não | gen_random_uuid(); UNIQUE |
| number | bigint | não | número do protocolo no ano, por loja, vindo de store_settings; CHECK ≥ 1 (D-58) |
| number_year | smallint | não | ano completo do protocolo (fuso da loja); exibido como 001/26; CHECK 1900 a 9999 (D-58) |
| kind | text | não | `'standard'`; CHECK IN ('standard','warranty_return') |
| origin_service_order_id | bigint | sim | FK composta (store_id, origin_service_order_id) → service_orders(store_id,id) |
| creation_key | varchar(64) | não | idempotência de criação (duplo clique) |
| customer_id | bigint | não | FK composta → customers |
| device_brand | varchar(60) | não | |
| device_model | varchar(80) | não | |
| device_imei | varchar(15) | sim | CHECK ~ '^[0-9]{15}$' (a validação Luhn fica na aplicação) |
| device_color | varchar(40) | sim | |
| device_type | text | sim | D-61: CHECK IN ('phone','tablet','watch','audio'); nulo nas OS anteriores (contam como celular) |
| device_storage | varchar(20) | sim | D-61: armazenamento (texto, ex.: 128 GB) |
| physical_condition | varchar(1000) | sim | condições físicas |
| accessories | varchar(500) | sim | acessórios recebidos |
| lock_access_status | text | não | `'not_informed'`; CHECK IN ('not_informed','unlocked_by_customer','informed_by_customer'). **Só o indicador; nunca a senha** (D-06) |
| reported_defect | varchar(1000) | não | defeito informado |
| diagnosis | varchar(2000) | sim | |
| planned_service | varchar(1000) | sim | serviço a realizar |
| service_performed | varchar(2000) | sim | serviços realizados (OS-005) |
| status | text | não | `'recebido'`; CHECK nos 8 status do §12 |
| outcome | text | sim | CHECK IN ('repaired','not_repaired'); nulo até o status `pronto_para_retirada` |
| assigned_technician_id | bigint | sim | FK composta → users |
| received_by_user_id | bigint | não | FK composta → users |
| received_at | timestamptz | não | now() (data e hora de entrada) |
| expected_at | timestamptz | sim | prazo previsto; CHECK ≥ received_at |
| completed_at | timestamptz | sim | **término da execução** (art. 26 §1º); só quando outcome='repaired' |
| made_available_at | timestamptz | sim | disponibilização ao cliente (pronto para retirada) |
| delivered_at | timestamptz | sim | **retirada efetiva** |
| delivered_to_name | varchar(120) | sim | quem retirou |
| delivered_by_user_id | bigint | sim | funcionário que entregou; FK composta |
| charged_base_amount | numeric(14,2) | sim | fixado na entrega (D-17); CHECK ≥ 0 |
| version | integer | não | 1; incrementa a cada UPDATE; concorrência otimista (409 na tela desatualizada) |
| created_at / updated_at | timestamptz | não | now() |

**CHECKs de consistência (PROVÁVEL; testados na Fase 2):**

1. `ck_status_outcome`: `(status IN ('pronto_para_retirada','entregue')) = (outcome IS NOT NULL)`. Isso materializa D-02/D-15 e faz D-16 (voltar para conserto) zerar o outcome.
2. `ck_repaired_completed`: `outcome IS DISTINCT FROM 'repaired' OR completed_at IS NOT NULL`.
3. `ck_ready`: `status NOT IN ('pronto_para_retirada','entregue') OR made_available_at IS NOT NULL`.
4. `ck_delivered`: `(status = 'entregue') = (delivered_at IS NOT NULL AND delivered_to_name IS NOT NULL AND delivered_by_user_id IS NOT NULL AND charged_base_amount IS NOT NULL)`.
5. `ck_not_repaired_free`: `outcome IS DISTINCT FROM 'not_repaired' OR charged_base_amount IS NULL OR charged_base_amount = 0` (sem taxa de diagnóstico, D-21).
6. `ck_kind_origin`: `(kind = 'warranty_return') = (origin_service_order_id IS NOT NULL) AND origin_service_order_id IS DISTINCT FROM id`.
7. `ck_technician`: `status NOT IN ('em_diagnostico','aguardando_aprovacao','aguardando_peca','em_conserto') OR assigned_technician_id IS NOT NULL`.

**Chaves e índices:**

- UNIQUE (store_id, number_year, number) — protocolo único por loja e ano (OS-M01, DB-M02, D-58); UNIQUE (store_id, creation_key); UNIQUE (public_id).
- (store_id, status, received_at DESC) — fila por status.
- (store_id, customer_id, received_at DESC) — histórico do cliente (§10).
- Parcial (store_id, assigned_technician_id) WHERE status IN ('em_diagnostico','aguardando_peca','em_conserto') — tela do técnico.
- (store_id, delivered_at) WHERE delivered_at IS NOT NULL — relatórios de entregas.
- Parcial (store_id, origin_service_order_id) WHERE origin_service_order_id IS NOT NULL — retornos de uma OS.
- Busca por IMEI: (store_id, device_imei) WHERE device_imei IS NOT NULL (PROVÁVEL; IMEI é dado do aparelho, não de pessoa identificada isoladamente, mas tratar como pessoal por vínculo com o cliente).

**Regras que ficam na aplicação (não no CHECK):** o grafo de transições e seus papéis; a ação `Recusar` (um clique, grava ator e hora, leva a `pronto_para_retirada` com `not_repaired`, D-14); "devolver sem conserto" a partir de `em_diagnostico`, `aguardando_peca` ou `em_conserto` com motivo (D-15); "voltar para conserto" de `pronto_para_retirada` (`repaired`) a `em_conserto` com motivo (D-16); cancelar só em `recebido` ou `em_diagnostico`, por administrador, e barrado se houver pagamento confirmado. O campo `status` não é preenchível em massa; só o motor `TransitionServiceOrder` o escreve (teste de arquitetura).

- **Imutabilidade:** OS `entregue` não é apagada nem reaberta (D-21: desfazer recusa = nova OS; retorno em garantia = nova OS). `REVOKE DELETE`. UPDATE em OS `entregue` só nos campos autorizados por teste (normalmente nenhum), aplicado por gatilho `tg_service_order_delivered_frozen` (PROVÁVEL; avaliar na Fase 2 se o teste de arquitetura basta).
- **Dados de cliente:** nome e telefone ficam em `customers`; a OS os lê por FK (sem cópia, DB-001). Se o cadastro mudar depois, a OS mostra o dado atual; o comprovante impresso na entrega guarda o texto emitido, se o dono pedir (DESCONHECIDO).
- **RLS:** P1. **Requisitos:** OS-001..011, OS-021, OS-M01, DB-001, DB-005, DB-008.

## service_order_events (P2, somente inserção)

**Finalidade:** histórico de negócio da OS (§12, DB-008): status anterior/novo, responsável, data/hora, justificativa. Também registra fatos que não mudam status (atribuição, aprovação, recusa, pagamento, anexo).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| service_order_id | bigint | não | FK composta → service_orders |
| type | text | não | CHECK IN ('created','assigned','status_changed','diagnosis_saved','quote_sent','quote_approved','quote_refused','quote_revised','payment_recorded','refund_recorded','adjustment_recorded','cost_recorded','cost_voided','delivered','attachment_added','attachment_removed','warranty_claim_opened','delivery_scheduled') |
| action | varchar(40) | sim | nome da transição, igual à coluna ação da TRANSITION-MATRIX e à constante PHP (ex.: recusar_orcamento, devolver_sem_conserto, voltar_para_conserto, cancelar); todo evento de transição (status_changed, quote_*, delivered) preenche action, from_status e to_status |
| from_status | text | sim | mesmos valores do status da OS |
| to_status | text | sim | |
| actor_user_id | bigint | sim | FK composta; nulo só para eventos de sistema (ver CHECK) |
| occurred_at | timestamptz | não | now() |
| reason | varchar(500) | sim | justificativa |
| payload | jsonb | não | `'{}'`; CHECK jsonb_typeof = 'object' e octet_length(payload::text) ≤ 4000. Sem dados pessoais, sem token |
| request_key | varchar(64) | sim | idempotência do formulário |

- **CHECKs:** `type <> 'status_changed' OR (from_status IS NOT NULL AND to_status IS NOT NULL AND action IS NOT NULL)`; `actor_user_id IS NOT NULL OR type IN ('warranty_claim_opened') OR payload ? 'system'` (evento de sistema precisa se declarar; PROVÁVEL); `action NOT IN ('cancelar','devolver_sem_conserto','voltar_para_conserto','peca_faltante','novo_defeito') OR reason IS NOT NULL` (motivo obrigatório: D-15, D-16).
- **Índices:** (store_id, service_order_id, occurred_at, id) para a linha do tempo; UNIQUE (store_id, service_order_id, request_key) WHERE request_key IS NOT NULL (duplo clique devolve o resultado já gravado); parcial (store_id, to_status, occurred_at) WHERE to_status IS NOT NULL (lote 2.2: todo evento de transição carrega to_status) para contagens de recebidas/entregues/canceladas por data do evento (§16).
- **Imutabilidade:** P2. Correção = novo evento. **RLS:** P1 (política única).
- **Requisitos:** OS-009, OS-010, OS-015, DB-008, SEC-026 (auditoria §28).

## service_order_attachments (P1, remoção lógica)

**Finalidade:** fotos opcionais do estado do aparelho (§11, OS-007). Só metadados; o arquivo fica em disco privado fora da raiz pública, com nome sorteado (§22).

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| public_id | uuid | não | gen_random_uuid(); UNIQUE |
| service_order_id | bigint | não | FK composta → service_orders |
| kind | text | não | CHECK IN ('intake','execution','delivery') |
| storage_key | varchar(200) | não | `stores/{store_id}/os/{os_id}/{uuid}.jpg`; UNIQUE; nunca contém nome original |
| mime_type | text | não | CHECK IN ('image/jpeg','image/png','image/webp') |
| size_bytes | integer | não | CHECK BETWEEN 1 AND 10485760 (limite PROVÁVEL; configurável por teste) |
| width / height | integer | não | CHECK > 0 e ≤ 12000 (contra bomba de descompressão) |
| sha256 | char(64) | não | CHECK ~ '^[0-9a-f]{64}$' |
| uploaded_by_user_id | bigint | não | FK composta |
| created_at | timestamptz | não | now() |
| deleted_at / deleted_by_user_id / deleted_reason | timestamptz / bigint / varchar(200) | sim | os três juntos (CHECK); remoção lógica; o arquivo físico sai por job de retenção (prazo pendente, G-16) |

- **Índice:** (store_id, service_order_id, created_at) WHERE deleted_at IS NULL.
- **Privilégios:** SELECT, INSERT e `UPDATE (deleted_at, deleted_by_user_id, deleted_reason)`; sem DELETE. Download só por rota autenticada com Policy; cada acesso grava `security_events`.
- **Reprocessamento:** a imagem é recodificada (remove EXIF/GPS); `sha256` é do arquivo já reprocessado.
- **RLS:** P1. **Requisitos:** OS-007, SEC-014, SEC-015, SEC-M03, DB-M01.

## device_models (D-61)

Modelos e capacidades que a loja acrescentou ao catálogo de aparelhos (a lista pronta fica no código). Gravada só pelas Actions de venda, estoque e OS, na mesma transação. `store_sales` e `stock_items` ganharam `device_type` (nulo fora de aparelho, CHECK pelo `kind`).

| Coluna | Tipo | Nulo | Observação |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | FK → stores; RLS ENABLE + FORCE |
| type | text | não | CHECK IN ('phone','tablet','watch','audio') |
| brand | varchar(60) | não | CHECK ≥ 2 caracteres |
| model | varchar(80) | não | CHECK ≥ 1 caractere |
| storages | jsonb | não | lista de textos (`[]`), no máximo 20 |
| created_at | timestamptz | não | `now()` |

- UNIQUE (store_id, id); UNIQUE INDEX (store_id, type, lower(brand), lower(model)).
- `tecnocel_app`: SELECT e INSERT; UPDATE só de `storages`; sem DELETE nem TRUNCATE.

## service_order_tracking_links (D-99)

Link de acompanhamento do cliente. O endereço é assinado com a chave da aplicação e não é guardado; a linha só diz se o link vale.

| Coluna | Tipo | Nulo | Observação |
|---|---|---|---|
| id / store_id | bigint | não | PK; FK → stores; RLS ENABLE + FORCE |
| service_order_id | bigint | não | FK composta |
| created_by_user_id / created_at | bigint / timestamptz | não | quem criou e quando |
| revoked_at / revoked_by_user_id | timestamptz / bigint | sim | os dois juntos (CHECK) |

- UNIQUE INDEX (store_id, service_order_id) WHERE revoked_at IS NULL: um link ativo por OS.
- `tecnocel_app`: SELECT, INSERT e UPDATE só de `revoked_*`; sem DELETE nem TRUNCATE.

## service_order_signatures (D-101)

Assinatura do cliente no comprovante de entrada, uma por OS.

| Coluna | Tipo | Nulo | Observação |
|---|---|---|---|
| id / store_id | bigint | não | PK; FK → stores; RLS ENABLE + FORCE |
| service_order_id | bigint | não | FK composta; UNIQUE por loja |
| signer_name / signature_sealed | varchar(120) / text | sim | imagem criptografada; nulos só depois da retenção |
| signature_sha256 | char(64) | não | resumo da imagem |
| recorded_by_user_id / signed_at | bigint / timestamptz | não | quem colheu e quando |
| purged_at | timestamptz | sim | preenchido pela retenção |

- Gatilho `tg_service_order_signature_immutable`: a única mudança aceita é a retenção apagar nome e imagem.
- `tecnocel_app`: SELECT, INSERT e UPDATE de `signer_name`, `signature_sealed` e `purged_at`; sem DELETE nem TRUNCATE.
