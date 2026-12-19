#!/bin/sh
# Fase 5 (D-86): liga a loja $LOJA ao Master (chave falsa: o navegador nunca chama o Master) e grava o resumo da
# mensalidade com a situacao $SITUACAO (atraso = em atraso, dentro do prazo; bloqueada = bloqueada). So no banco
# descartavel tecnocel_browser; roda dentro do servico db.
set -e
export PGPASSWORD="$POSTGRES_PASSWORD"
case "$SITUACAO" in
    atraso) status=past_due; bloqueada=false ;;
    bloqueada) status=ended; bloqueada=true ;;
    *) echo "situacao invalida: $SITUACAO"; exit 1 ;;
esac
psql -v ON_ERROR_STOP=1 -U postgres -d tecnocel_browser -v loja="$LOJA" -v status="$status" -v bloqueada="$bloqueada" <<'SQL'
INSERT INTO platform_store_links (store_id, client_id, api_key_encrypted) VALUES (:loja, 900000000 + :loja, 'sem-chave-no-navegador');
INSERT INTO store_licenses (store_id, status, features, fetched_at, billing_status, billing_blocked, billing_amount, billing_plan_key,
    billing_plan_name, billing_period_end, past_due_since, grace_ends_at, auto_billing, billing_fetched_at)
VALUES (:loja, 'active', '[]', now(), :'status', :bloqueada, 159.90, 'tecnocel_mensal', 'Tecnocel', now() - interval '3 days',
    now() - interval '3 days', now() + interval '2 days', false, now());
SQL
exit 0
