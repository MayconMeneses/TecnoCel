<?php

namespace App\Domain\Reports;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\SupportMode\SupportMasking;
use App\Support\Money\Money;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Linhas que formam cada quadro do resumo do mes (D-119). Mesmas regras dos indicadores (OrderIndicators,
 * PeriodResultCalculator, StoreOperationsCalculator e receivableAtEnd): a soma das linhas e o numero do quadro. O estorno
 * e a anulacao aparecem com valor negativo, na data em que foram feitos. Camada Reports: SQL de leitura com store_id
 * explicito; so para quem tem report.view.
 */
final class SummaryEntries
{
    public const POR_PAGINA = 50;

    private const PARAMS = 'WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate), ';

    private const PAGAMENTOS = <<<'SQL'
        SELECT x.occurred_at AS quando, x.id AS ordem, CASE x.type WHEN 'refund' THEN 'Estorno de ordem' ELSE 'Pagamento de ordem' END AS tipo,
               so.number || '/' || so.number_year AS titulo, c.name AS cliente, x.method AS metodo, NULL::text AS pessoa,
               CASE x.type WHEN 'refund' THEN -x.amount ELSE x.amount END AS valor, 'ordem' AS alvo, so.public_id::text AS ref, NULL::text AS mes_ref
        FROM p JOIN payments x ON x.store_id = p.loja AND x.occurred_at >= p.de AND x.occurred_at < p.ate
        JOIN service_orders so ON so.store_id = x.store_id AND so.id = x.service_order_id
        JOIN customers c ON c.store_id = so.store_id AND c.id = so.customer_id
        SQL;

    private const VENDAS = <<<'SQL'
        SELECT l.quando, v.id AS ordem, l.tipo, v.quantity || ' × ' || v.description AS titulo, c.name AS cliente, v.method AS metodo, u.name AS pessoa,
               l.sinal * (v.amount - v.credit_amount) AS valor, 'venda' AS alvo, v.public_id::text AS ref,
               to_char(v.sold_at AT TIME ZONE 'America/Fortaleza', 'YYYY-MM') AS mes_ref
        FROM p JOIN store_sales v ON v.store_id = p.loja
        CROSS JOIN LATERAL (VALUES (v.sold_at, 'Venda no balcão', 1), (v.voided_at, 'Venda anulada', -1)) AS l (quando, tipo, sinal)
        JOIN users u ON u.store_id = v.store_id AND u.id = CASE l.sinal WHEN 1 THEN v.recorded_by_user_id ELSE v.voided_by_user_id END
        LEFT JOIN customers c ON c.store_id = v.store_id AND c.id = v.customer_id
        WHERE l.quando >= p.de AND l.quando < p.ate AND v.amount > v.credit_amount
        SQL;

    private const FIADO = <<<'SQL'
        SELECT l.quando, r.id AS ordem, l.tipo, d.description AS titulo, c.name AS cliente, r.method AS metodo, NULL::text AS pessoa,
               l.sinal * r.amount AS valor, 'fiado' AS alvo, c.public_id::text AS ref, NULL::text AS mes_ref
        FROM p JOIN customer_debt_receipts r ON r.store_id = p.loja
        JOIN customer_debts d ON d.store_id = r.store_id AND d.id = r.debt_id
        JOIN customers c ON c.store_id = d.store_id AND c.id = d.customer_id
        LEFT JOIN customer_debt_receipt_reversals e ON e.store_id = r.store_id AND e.receipt_id = r.id
        CROSS JOIN LATERAL (VALUES (r.occurred_at, 'Fiado recebido', 1), (e.created_at, 'Estorno de fiado', -1)) AS l (quando, tipo, sinal)
        WHERE l.quando >= p.de AND l.quando < p.ate
        SQL;

    private const A_RECEBER = <<<'SQL'
        SELECT so.delivered_at AS quando, so.id AS ordem, 'Entregue, falta receber' AS tipo, so.number || '/' || so.number_year AS titulo,
               c.name AS cliente, NULL::text AS metodo, NULL::text AS pessoa, k.falta AS valor, 'ordem' AS alvo, so.public_id::text AS ref, NULL::text AS mes_ref
        FROM p JOIN service_orders so ON so.store_id = p.loja AND so.delivered_at < p.ate
        JOIN customers c ON c.store_id = so.store_id AND c.id = so.customer_id
        CROSS JOIN LATERAL (SELECT so.charged_base_amount
             + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id AND a.created_at < p.ate), 0)
             - COALESCE((SELECT sum(CASE x.type WHEN 'payment' THEN x.amount ELSE -x.amount END) FROM payments x
                         WHERE x.store_id = so.store_id AND x.service_order_id = so.id AND x.occurred_at < p.ate), 0) AS falta) k
        WHERE k.falta > 0
        SQL;

    public function __construct(private readonly CurrentStore $loja) {}

    /** @return array{count: int, total: Money} quantas linhas ha no periodo e a soma delas */
    public function totals(SummaryTile $quadro, Period $p): array
    {
        $l = DB::selectOne(self::PARAMS.'linhas AS ('.$this->fonte($quadro).') SELECT count(*) AS n, COALESCE(sum(valor), 0)::numeric(14,2) AS total FROM linhas', $this->valores($p));

        return ['count' => (int) $l->n, 'total' => Money::fromDecimalString((string) $l->total)];
    }

    /** @return list<array{when: string, kind: string, title: string, customer: string, method: string, person: string, amount: ?Money, target: string, ref: string, month: string}> */
    public function page(SummaryTile $quadro, Period $p, int $pagina): array
    {
        $pular = (max(1, $pagina) - 1) * self::POR_PAGINA;
        $sql = self::PARAMS.'linhas AS ('.$this->fonte($quadro).') SELECT * FROM linhas ORDER BY quando DESC, ordem DESC, tipo LIMIT '.self::POR_PAGINA.' OFFSET '.$pular;

        return array_map(fn (object $l): array => [
            'when' => (string) $l->quando,
            'kind' => (string) $l->tipo,
            'title' => $l->alvo === 'ordem' ? ServiceOrder::formatProtocol(...array_map(intval(...), explode('/', (string) $l->titulo))) : (string) $l->titulo,
            'customer' => $l->cliente === null ? '' : (string) SupportMasking::name((string) $l->cliente),
            'method' => $l->metodo === null ? '' : (string) PaymentMethod::tryFrom((string) $l->metodo)?->label(),
            'person' => (string) $l->pessoa,
            'amount' => $l->valor === null ? null : Money::fromDecimalString((string) $l->valor),
            'target' => (string) $l->alvo,
            'ref' => (string) $l->ref,
            'month' => (string) $l->mes_ref,
        ], DB::select($sql, $this->valores($p)));
    }

    private function fonte(SummaryTile $quadro): string
    {
        return match ($quadro) {
            SummaryTile::Received => $this->ordens('so.received_at', ''),
            SummaryTile::Delivered => $this->ordens('so.delivered_at', ''),
            SummaryTile::Completed => $this->ordens('k.primeira', "JOIN LATERAL (SELECT min(e.occurred_at) AS primeira FROM service_order_events e
                WHERE e.store_id = so.store_id AND e.service_order_id = so.id AND e.action = 'concluir_servico') k ON true"),
            SummaryTile::Revenue => self::PAGAMENTOS,
            SummaryTile::Sales => self::VENDAS,
            SummaryTile::CreditReceived => self::FIADO,
            SummaryTile::TotalRevenue => self::PAGAMENTOS.' UNION ALL '.self::VENDAS.' UNION ALL '.self::FIADO,
            SummaryTile::Receivable => self::A_RECEBER,
        };
    }

    /** So recebe textos fixos desta classe, nunca entrada do usuario. */
    private function ordens(string $data, string $juncao): string
    {
        return "SELECT {$data} AS quando, so.id AS ordem, trim(so.device_brand || ' ' || so.device_model) AS tipo, so.number || '/' || so.number_year AS titulo,
                   c.name AS cliente, NULL::text AS metodo, NULL::text AS pessoa, NULL::numeric AS valor, 'ordem' AS alvo, so.public_id::text AS ref, NULL::text AS mes_ref
            FROM p JOIN service_orders so ON so.store_id = p.loja
            JOIN customers c ON c.store_id = so.store_id AND c.id = so.customer_id {$juncao}
            WHERE {$data} >= p.de AND {$data} < p.ate";
    }

    /** @return list<mixed> */
    private function valores(Period $p): array
    {
        return [$this->loja->require(), $p->from(), $p->until()];
    }
}
