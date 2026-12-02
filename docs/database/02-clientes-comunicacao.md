# Banco — clientes e comunicação

Parte do [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md).

## customers (P1)

**Finalidade:** cadastro do §10: nome, telefone, WhatsApp, observações e data de cadastro. Sem CPF, sem endereço, sem senha de aparelho.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | FK → stores(id); UNIQUE (store_id, id) |
| public_id | uuid | não | gen_random_uuid(); UNIQUE |
| name | varchar(120) | não | CHECK char_length(trim(name)) ≥ 2 |
| phone | varchar(20) | não | como digitado/formatado (exibição) |
| phone_digits | varchar(15) | não | só dígitos, com DDI 55; CHECK ~ '^[0-9]{10,15}$'; preenchido pela aplicação |
| whatsapp_phone | varchar(20) | sim | E.164 (`+55...`); CHECK ~ '^\+[0-9]{10,15}$'. Se nulo, não há envio por WhatsApp |
| address | varchar(300) | sim | D-73: endereço opcional em texto livre; CHECK de pelo menos 3 caracteres; apagado na exclusão do cliente |
| notes | varchar(1000) | sim | observações pertinentes (§10); sem dados de saúde, documentos ou senhas |
| created_by_user_id | bigint | sim | FK composta users |
| created_at / updated_at | timestamptz | não | now() |
| anonymized_at | timestamptz | sim | preenchido pela rotina de eliminação LGPD: nome vira 'Cliente anonimizado', telefones e notas zerados (G-16, política pendente) |

- **Índices:**
  - UNIQUE (store_id, phone_digits) WHERE anonymized_at IS NULL — evita duplicidade (§10, DB-M02). **PROVÁVEL / decisão de produto:** duas pessoas com o mesmo telefone (família) passam a ser um só cadastro; se o dono recusar, trocar por índice comum e alerta na tela.
  - UNIQUE (public_id).
  - INDEX (store_id, lower(name) varchar_pattern_ops) para busca por prefixo. Busca por trecho no meio do nome (pg_trgm) fica fora da v1 (proporcionalidade; reavaliar com volume real).
- **Implementado no lote 1.6b:** o índice de telefone é comum (`customers_store_phone_idx`), não único: a aplicação avisa "possível cliente repetido" e não bloqueia. A regra "telefone único por loja" segue pendente de decisão do dono. `communication_consents` não foi criada neste lote (entra com o WhatsApp). O app não tem DELETE em `customers`.
- **Sem exclusão física** enquanto houver OS (FK RESTRICT). Eliminação = anonimização.
- **RLS:** P1.
- **Requisitos:** OS-003, REQ-014, DB-M02, LGPD (minimização).

## communication_consents (P2, somente inserção)

**Finalidade:** livro do consentimento de comunicação por canal e finalidade (§10 "preferências de comunicação", §17). O estado atual é a **linha mais recente** por (cliente, canal, finalidade). Nunca se edita nem se apaga: revogar é inserir `revoked`.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK |
| store_id | bigint | não | UNIQUE (store_id, id) |
| customer_id | bigint | não | FK composta (store_id, customer_id) → customers |
| channel | text | não | CHECK IN ('whatsapp') |
| purpose | text | não | CHECK IN ('os_updates','after_sales') |
| status | text | não | CHECK IN ('granted','revoked') |
| source | text | não | CHECK IN ('counter','signed_form','customer_message','system') |
| consent_text_version | varchar(40) | sim | versão do texto exibido; obrigatório se status='granted' (CHECK) |
| recorded_by_user_id | bigint | sim | nulo quando o opt-out vem do webhook (`source='customer_message'`) |
| occurred_at | timestamptz | não | now() |

- **Índice:** (store_id, customer_id, channel, purpose, occurred_at DESC, id DESC) para achar a linha atual.
- **Imutabilidade:** P2 (REVOKE UPDATE/DELETE + `tg_block_mutation`).
- **Regra de envio:** o job revalida o último registro no momento do envio (§17.1 passo 4). Sem registro = sem consentimento = não envia.
- **Texto do consentimento:** o conteúdo integral por versão fica no código/documento jurídico (P4 em [WHATSAPP_INTEGRATION.md](../WHATSAPP_INTEGRATION.md)), aqui só a versão.
- **Requisitos:** REQ-034, SEC-030, LGPD.

## customer_follow_ups (P1)

**Finalidade:** tarefa de pós-venda criada na entrega (§17.1 passo 3). Existe separada de `whatsapp_messages` porque a tarefa existe mesmo sem mensagem (cancelada por falta de consentimento) e o agendador varre tarefas, não mensagens.

| Coluna | Tipo | Null | Default / regra |
|---|---|---|---|
| id | bigint identity | não | PK; UNIQUE (store_id, id) |
| store_id | bigint | não | |
| customer_id | bigint | não | FK composta → customers |
| service_order_id | bigint | não | FK composta → service_orders |
| kind | text | não | CHECK IN ('after_sales_7d') |
| due_at | timestamptz | não | entrega + 7 dias |
| status | text | não | `'pending'`; CHECK IN ('pending','processing','sent','cancelled') |
| cancel_reason | varchar(120) | sim | obrigatório se 'cancelled' (CHECK); ex.: sem_consentimento, os_reaberta, recurso_desligado |
| created_at / updated_at | timestamptz | não | now() |

- **Chaves:** UNIQUE (store_id, service_order_id, kind) — uma tarefa por OS e tipo; reentrega não duplica.
- **Índices:** parcial (due_at) WHERE status='pending' para o agendador por loja (`WHERE store_id = ctx` dentro do job).
- **Criação:** na mesma transação da entrega (OS `entregue` com outcome='repaired'; sem tarefa para `not_repaired`, PROVÁVEL — confirmar com o dono se recusas também recebem pós-venda). Nasce `pending` mesmo com `whatsapp_after_sales_enabled=false`; o job a cancela com o motivo `recurso_desligado`.
- **Ligação com a mensagem:** fica só em `whatsapp_messages.follow_up_id`. Esta tabela não tem coluna de mensagem, o que evita FK circular e dado duplicado (DB-001).
- **RLS:** P1.
- **Requisitos:** OS-022, REQ-033.
- **Implementado no lote 4.1:** as duas tabelas como descritas; motivo de cancelamento `opt_out_cliente` quando o cliente responde SAIR/PARAR; a situação inicial vem do DEFAULT. `whatsapp_after_sales_enabled` entra no lote 4.4, com o agendador. Pós-venda para OS sem conserto: G-26.
