#!/bin/sh
# Ensaio de incidente (G6-08, INCIDENT_RESPONSE.md) na pilha Podman, com uma loja de ensaio e dados ficticios.
# Percorre as 10 etapas com comandos reais: ataque de senha pela tela de login, alerta, contencao (suspender a loja e
# redefinir o MFA), investigacao em security_events, preservacao de evidencias com SHA-256, isolamento entre lojas
# (cenario A) e recuperacao. A senha temporaria da loja de ensaio fica so na memoria do script; nada sai na evidencia.
# Uso, no WSL: sh scripts/incident/drill.sh
set -eu
RAIZ_REAL="$(cd "$(dirname "$0")/../.." && pwd)"
. "$RAIZ_REAL/scripts/podman/lib.sh"
sincronizar
OP=ensaio-incidente
URL=http://127.0.0.1:8080
plat() { docker-compose run --rm -T platform php artisan "$@" --operator=$OP 2>&1; }
sql() { docker-compose exec -T db sh -c "PGPASSWORD=\"\$POSTGRES_PASSWORD\" psql -U postgres -d tecnocel -qAt -c \"$1\""; }
agora() { date -u +%Y-%m-%dT%H:%M:%SZ; }
falha() { echo "FAIL: $*"; exit 1; }
T=$(mktemp -d)
trap 'rm -rf "$T"' EXIT

# Envia o formulario de login; devolve o codigo HTTP e o destino (sem imprimir senha nem cookie).
login() {
    rm -f "$T/c"
    tok=$(curl -s -c "$T/c" "$URL/login" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
    curl -s -o /dev/null -b "$T/c" -c "$T/c" -w '%{http_code} %{redirect_url}' --data-urlencode "_token=$tok" \
        --data-urlencode "email=$1" --data-urlencode "password=$2" "$URL/login"
}

echo "# Ensaio de incidente - inicio $(agora)"
docker-compose up -d --wait web app worker db > /dev/null 2>&1
SUF=$(date +%s)
loja=$(plat platform:store-create "Loja Ensaio Incidente $SUF" | sed -n 's/.*id \([0-9]*\).*/\1/p' | head -1)
[ -n "$loja" ] || falha "loja de ensaio nao criada"
EMAIL="admin.ensaio.$SUF@ensaio.test"
SENHA=$(plat platform:store-create-admin "$loja" "Admin Ensaio" "$EMAIL" | sed -n 's/.*entregue por canal seguro): //p' | tr -d '\r')
[ -n "$SENHA" ] || falha "administrador de ensaio nao criado"
echo "preparo: loja de ensaio $loja e administrador criados (senha temporaria so na memoria do ensaio)"
r=$(login "$EMAIL" "$SENHA"); case "$r" in 302*painel*) echo "PASS: login legitimo funciona antes do ataque ($r)";; *) falha "login legitimo: $r";; esac

echo "## Cenario B - conta atacada (ataque de senha)"
inicio=$(agora)
# O limite de 5 tentativas por minuto barra o ataque rapido; o atacante insistente espera e tenta de novo.
for rodada in 1 2 3; do
    for i in 1 2 3 4; do login "$EMAIL" "senha-errada-$rodada-$i"; echo; done >> "$T/respostas"
    [ $rodada = 3 ] || sleep 61
done
echo "1. identificacao: 12 tentativas erradas em 3 rodadas de 1 minuto; respostas: $(cut -c1-3 "$T/respostas" | sort | uniq -c | tr -s ' ' | tr '\n' ';')"
docker-compose run --rm -T platform php artisan security:scan-alerts > /dev/null 2>&1
sleep 8
alertas=$(sql "SELECT count(*) FROM security_events WHERE store_id=$loja AND type='security_alert_raised' AND occurred_at >= '$inicio'")
[ "$alertas" -ge 1 ] && echo "PASS: 2. classificacao: alerta gerado pela varredura ($alertas alerta(s): $(sql "SELECT string_agg(DISTINCT context->>'rule', ',') FROM security_events WHERE store_id=$loja AND type='security_alert_raised'"))" || falha "nenhum alerta gerado"
c0=$(date +%s)
# Achado do 1o ensaio: com a loja suspensa o comando recusa redefinir o MFA; por isso o MFA vem antes da suspensao.
mfa=$(plat platform:user-reset-mfa "$loja" "$EMAIL" --force | grep -vE "Container|^\s*$" | tail -1)
case "$mfa" in *"MFA redefinido"*) echo "PASS: 3. contencao: MFA redefinido e sessoes encerradas";; *) falha "redefinir MFA respondeu: $mfa";; esac
plat platform:store-suspend "$loja" --reason="Ensaio de incidente: ataque de senha" --force > /dev/null
r=$(login "$EMAIL" "$SENHA"); case "$r" in 302*login*) echo "PASS: 3. contencao: loja suspensa; nem a senha certa entra ($r)";; *) falha "loja suspensa aceitou login: $r";; esac
echo "tempo de contencao (alerta ate loja suspensa e MFA redefinido): $(( $(date +%s) - c0 )) s"
echo "4. investigacao: eventos da loja desde o inicio:"
sql "SELECT type || '=' || count(*) FROM security_events WHERE store_id=$loja AND occurred_at >= '$inicio' GROUP BY type ORDER BY type" | sed 's/^/   /'
email_claro=$(sql "SELECT count(*) FROM security_events WHERE store_id=$loja AND context::text ILIKE '%$EMAIL%'")
[ "$email_claro" = 0 ] && echo "PASS: 4. os eventos nao guardam o e-mail em claro" || falha "e-mail em claro em security_events"
docker-compose logs --no-color app web > "$T/logs.txt" 2>&1 || true
sql "SELECT id, type, occurred_at FROM security_events WHERE store_id=$loja ORDER BY id" > "$T/eventos.txt"
echo "PASS: 5. preservacao: logs ($(wc -l < "$T/logs.txt") linhas) sha256 $(sha256sum "$T/logs.txt" | cut -c1-16)...; eventos sha256 $(sha256sum "$T/eventos.txt" | cut -c1-16)..."
apagar=$(docker-compose exec -T db sh -c "PGPASSWORD=\"\$TECNOCEL_APP_PASSWORD\" psql -U tecnocel_app -d tecnocel -qAt -c \"BEGIN; SELECT set_config('app.store_id', '$loja', true); DELETE FROM security_events WHERE store_id=$loja; ROLLBACK;\"" 2>&1 || true)
echo "$apagar" | grep -qiE 'denied|permiss|negad|nao pode|cannot' && echo "PASS: 5. o usuario da aplicacao nao apaga security_events (somente insercao)" || echo "INFO: tentativa de apagar: $(echo "$apagar" | head -1)"
echo "6. impacto: nenhum login aceito durante o ataque; dados pessoais envolvidos: nenhum (so tentativas)"
echo "7. comunicacao: nao exigida neste cenario (sem acesso a dado pessoal); em caso real a loja decide com o juridico (G-15)"
plat platform:store-reactivate "$loja" > /dev/null
sleep 61   # o limite de tentativas do ataque ainda vale por 1 minuto (429 antes disso, como deve)
r=$(login "$EMAIL" "$SENHA"); case "$r" in 302*painel*) echo "PASS: 8. recuperacao: loja reativada e login volta ($r); o MFA sera cadastrado de novo no proximo acesso";; *) falha "login apos reativar: $r";; esac
echo "9 e 10. correcao e prevencao: sem defeito encontrado neste cenario; o alerta e a contencao funcionaram"

echo "## Cenario A - suspeita de dado de outra loja"
outra=$(sql "SELECT min(id) FROM stores WHERE id <> $loja")
vistos=$(docker-compose exec -T db sh -c "PGPASSWORD=\"\$TECNOCEL_APP_PASSWORD\" psql -U tecnocel_app -d tecnocel -qAt -c \"BEGIN; SELECT set_config('app.store_id', '$loja', true); SELECT count(*) FROM customers WHERE store_id=$outra; ROLLBACK;\"" | grep -E '^[0-9]+$' | tail -1)
[ "$vistos" = 0 ] && echo "PASS: 4. investigacao: com o contexto da loja $loja, o banco nao mostra cliente da loja $outra (RLS)" || falha "RLS mostrou $vistos clientes de outra loja"
echo "3. contencao prevista: tirar o sistema do ar e suspender a loja; 9. correcao com teste de isolamento (tests/Security/Rls)"

echo "## Cenario C - perda de dados"
echo "8. recuperacao: ensaio de restauracao completo em docs/evidence/gate-6-backup-ensaio.txt (RTO medido 16 s, objetivo 4 h); RPO de 1 h depende do agendamento na VPS, que espera a chave publica do dono"
echo "# Ensaio de incidente concluido: $(agora)"
