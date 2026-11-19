<?php

namespace App\Domain\Reports;

use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Contagens de OS do catalogo (D-29, indicadores 1 a 5 e R-1, R-2, R-4). Camada Reports: SQL de leitura com store_id
 * explicito no WHERE (alem da RLS); os parametros entram uma vez so, na CTE "p". Cada OS conta uma vez; as datas lidas
 * nao sao reescritas depois (datas gravadas uma vez na OS e historico imutavel de eventos): um mes fechado nao muda.
 */
final class OrderIndicators
{
    private const PARAMS = 'WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate)';

    public function __construct(private readonly CurrentStore $loja) {}

    /** @return array{received: int, received_returns: int, delivered: int, delivered_not_repaired: int, completed: int, finished_not_repaired: int, cancelled: int} */
    public function counts(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT
              (SELECT count(*) FROM service_orders so WHERE so.store_id = p.loja AND so.received_at >= p.de AND so.received_at < p.ate) AS received,
              (SELECT count(*) FROM service_orders so WHERE so.store_id = p.loja AND so.kind = 'warranty_return' AND so.received_at >= p.de AND so.received_at < p.ate) AS received_returns,
              (SELECT count(*) FROM service_orders so WHERE so.store_id = p.loja AND so.delivered_at >= p.de AND so.delivered_at < p.ate) AS delivered,
              (SELECT count(*) FROM service_orders so WHERE so.store_id = p.loja AND so.outcome = 'not_repaired' AND so.delivered_at >= p.de AND so.delivered_at < p.ate) AS delivered_not_repaired,
              (SELECT count(*) FROM (SELECT min(e.occurred_at) AS primeira FROM service_order_events e
                  WHERE e.store_id = p.loja AND e.action = 'concluir_servico' GROUP BY e.service_order_id) c
                WHERE c.primeira >= p.de AND c.primeira < p.ate) AS completed,
              (SELECT count(*) FROM (SELECT min(e.occurred_at) AS primeira FROM service_order_events e
                  WHERE e.store_id = p.loja AND e.action IN ('recusar_orcamento', 'devolver_sem_conserto') GROUP BY e.service_order_id) n
                WHERE n.primeira >= p.de AND n.primeira < p.ate) AS finished_not_repaired,
              (SELECT count(DISTINCT e.service_order_id) FROM service_order_events e
                WHERE e.store_id = p.loja AND e.action = 'cancelar' AND e.occurred_at >= p.de AND e.occurred_at < p.ate) AS cancelled
            FROM p
            SQL;
        $linha = DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()]);

        return array_map(fn ($v): int => (int) $v, (array) $linha);
    }

    /**
     * Posicao no ultimo instante do periodo (R-1 e R-4): OS em andamento (recebidas e ainda nao entregues nem canceladas)
     * e, entre elas, as paradas aguardando aprovacao ou peca, pelo ultimo evento de status ate o fim do periodo.
     *
     * @return array{in_progress: int, awaiting_approval: int, awaiting_part: int}
     */
    public function positionAtEnd(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            , abertas AS (
              SELECT so.id, so.store_id FROM service_orders so, p
              WHERE so.store_id = p.loja AND so.received_at < p.ate
                AND (so.delivered_at IS NULL OR so.delivered_at >= p.ate)
                AND NOT EXISTS (SELECT 1 FROM service_order_events e WHERE e.store_id = so.store_id AND e.service_order_id = so.id
                                AND e.action = 'cancelar' AND e.occurred_at < p.ate)
            ), situacao AS (
              SELECT a.id, (SELECT e.to_status FROM service_order_events e, p WHERE e.store_id = a.store_id AND e.service_order_id = a.id
                              AND e.to_status IS NOT NULL AND e.occurred_at < p.ate ORDER BY e.occurred_at DESC, e.id DESC LIMIT 1) AS status
              FROM abertas a
            )
            SELECT count(*) AS in_progress,
                   count(*) FILTER (WHERE status = 'aguardando_aprovacao') AS awaiting_approval,
                   count(*) FILTER (WHERE status = 'aguardando_peca') AS awaiting_part
            FROM situacao
            SQL;
        $linha = DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()]);

        return array_map(fn ($v): int => (int) $v, (array) $linha);
    }
}
