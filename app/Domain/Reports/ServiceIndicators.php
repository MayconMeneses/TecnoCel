<?php

namespace App\Domain\Reports;

use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Servicos realizados, clientes atendidos e retornos em garantia (D-29, indicadores 6, 7 e 13; R-3, R-5). Camada
 * Reports: SQL de leitura com store_id explicito. Servicos realizados: itens (servicos e pecas, D-48) da versao aprovada
 * vigente das OS com a primeira conclusao no periodo, agrupados por tipo e descricao, ignorando maiusculas e espacos.
 * Antes so contava itens de tipo "service": OS com orcamento so de pecas sumia do relatorio.
 */
final class ServiceIndicators
{
    private const PARAMS = 'WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate)';

    public function __construct(private readonly CurrentStore $loja) {}

    /** @return list<array{service: string, kind: string, items: int, quantity: int}> do mais frequente para o menos */
    public function services(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            , concluidas AS (
              SELECT e.service_order_id, min(e.occurred_at) AS primeira FROM service_order_events e, p
              WHERE e.store_id = p.loja AND e.action = 'concluir_servico' GROUP BY e.service_order_id
            ), versao AS (
              SELECT DISTINCT ON (v.service_order_id) v.id, v.service_order_id FROM service_order_quote_versions v, p
              WHERE v.store_id = p.loja AND v.status = 'approved' ORDER BY v.service_order_id, v.number DESC
            )
            SELECT lower(regexp_replace(trim(i.description), '\s+', ' ', 'g')) AS service, i.kind, count(*) AS items, sum(i.quantity) AS quantity
            FROM concluidas c
            JOIN versao v ON v.service_order_id = c.service_order_id
            JOIN service_order_quote_items i ON i.quote_version_id = v.id, p
            WHERE i.store_id = p.loja AND c.primeira >= p.de AND c.primeira < p.ate
            GROUP BY 1, 2 ORDER BY count(*) DESC, 2 DESC, 1
            SQL;

        return array_map(fn (object $l): array => ['service' => (string) $l->service, 'kind' => (string) $l->kind, 'items' => (int) $l->items, 'quantity' => (int) $l->quantity],
            DB::select($sql, [$this->loja->require(), $p->from(), $p->until()]));
    }

    /** Clientes distintos que trouxeram aparelho no periodo (R-3). */
    public function customersServed(Period $p): int
    {
        $sql = self::PARAMS.' SELECT count(DISTINCT so.customer_id) AS n FROM service_orders so, p WHERE so.store_id = p.loja AND so.received_at >= p.de AND so.received_at < p.ate';

        return (int) DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()])->n;
    }

    /** @return array{total: int, covered: int, not_covered: int, pending: int} retornos abertos no periodo por decisao */
    public function warrantyReturns(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT count(*) AS total,
                   count(*) FILTER (WHERE wc.coverage = 'covered') AS covered,
                   count(*) FILTER (WHERE wc.coverage = 'not_covered') AS not_covered,
                   count(*) FILTER (WHERE wc.coverage IS NULL) AS pending
            FROM service_orders so
            JOIN p ON true
            LEFT JOIN warranty_claims wc ON wc.store_id = so.store_id AND wc.service_order_id = so.id
            WHERE so.store_id = p.loja AND so.kind = 'warranty_return' AND so.received_at >= p.de AND so.received_at < p.ate
            SQL;

        return array_map(fn ($v): int => (int) $v, (array) DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()]));
    }
}
