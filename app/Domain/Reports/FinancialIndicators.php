<?php

namespace App\Domain\Reports;

use App\Domain\Finance\Data\PeriodResult;
use App\Domain\Finance\Data\StoreOperations;
use App\Domain\Finance\PeriodResultCalculator;
use App\Domain\Finance\StoreOperationsCalculator;
use App\Support\Money\Money;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores financeiros do catalogo (D-29, indicadores 8 a 12 e 14). Faturamento, custos e resultado bruto vem do
 * PeriodResultCalculator (Fase 3), a mesma fonte das formulas do periodo; aqui ficam so os que precisam de SQL proprio:
 * recebimentos por metodo, a receber no fim do periodo e cobrado no periodo (realizacao, FIN-006). Soma em numeric no
 * banco; store_id explicito.
 */
final class FinancialIndicators
{
    private const PARAMS = 'WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate)';

    public function __construct(private readonly CurrentStore $loja) {}

    public function result(Period $p): PeriodResult
    {
        return PeriodResultCalculator::between($p->start, $p->end);
    }

    /** D-42: vendas avulsas, custo das vendas, despesas, receita total e lucro liquido do periodo. */
    public function operations(Period $p, ?PeriodResult $os = null): StoreOperations
    {
        return StoreOperationsCalculator::between($p->start, $p->end, $os ?? $this->result($p));
    }

    /** @return array<string, Money> pagamentos do periodo por metodo (cash, pix, debit_card, credit_card) e "refunds" */
    public function receiptsByMethod(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT CASE WHEN x.type = 'refund' THEN 'refunds' ELSE x.method END AS chave, sum(x.amount)::numeric(14,2) AS total
            FROM payments x, p
            WHERE x.store_id = p.loja AND x.occurred_at >= p.de AND x.occurred_at < p.ate
            GROUP BY 1
            SQL;
        $saida = array_fill_keys(['cash', 'pix', 'debit_card', 'credit_card', 'refunds'], Money::zero());
        foreach (DB::select($sql, [$this->loja->require(), $p->from(), $p->until()]) as $l) {
            $saida[(string) $l->chave] = Money::fromDecimalString((string) $l->total);
        }

        return $saida;
    }

    /**
     * D-72: fiado de vendas e carrinho em aberto no ultimo instante do periodo: valor fiado menos o recebido e o abatido
     * ate o fim, sem as dividas de vendas anuladas ate o fim. Fora do faturamento (o fiado da OS e o "a receber").
     */
    public function creditOpenAtEnd(Period $p): Money
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT COALESCE(sum(d.amount
                     - COALESCE((SELECT sum(r.amount) FROM customer_debt_receipts r WHERE r.store_id = d.store_id AND r.debt_id = d.id AND r.occurred_at < p.ate
                         AND NOT EXISTS (SELECT 1 FROM customer_debt_receipt_reversals v WHERE v.store_id = r.store_id AND v.receipt_id = r.id AND v.created_at < p.ate)), 0)
                     - COALESCE((SELECT sum(w.amount) FROM customer_debt_writeoffs w WHERE w.store_id = d.store_id AND w.debt_id = d.id AND w.created_at < p.ate), 0)), 0)::numeric(14,2) AS total
            FROM customer_debts d, p
            WHERE d.store_id = p.loja AND d.opened_at < p.ate AND NOT (d.closed_reason IS NOT DISTINCT FROM 'venda_anulada' AND d.closed_at < p.ate)
            SQL;

        return Money::fromDecimalString((string) DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()])->total);
    }

    /**
     * D-67: acrescimo pago pelos clientes no cartao e taxa estimada das maquininhas no periodo, ao lado do faturamento
     * (nao entram nele). Somam pagamentos da OS, vendas avulsas nao anuladas e fechamentos do carrinho com alguma linha
     * nao anulada, mais o fiado recebido no cartao. Estorno nao desconta o acrescimo (a maquininha estorna a parte).
     *
     * @return array{surcharge: Money, fee: Money}
     */
    public function cardTotals(Period $p): array
    {
        $sql = self::PARAMS.<<<'SQL'
            , t AS (
              SELECT x.card_surcharge AS s, x.card_fee AS f FROM payments x, p
               WHERE x.store_id = p.loja AND x.type = 'payment' AND x.occurred_at >= p.de AND x.occurred_at < p.ate AND x.card_machine_id IS NOT NULL
              UNION ALL
              SELECT v.card_surcharge, v.card_fee FROM store_sales v, p
               WHERE v.store_id = p.loja AND v.voided_at IS NULL AND v.sold_at >= p.de AND v.sold_at < p.ate AND v.card_machine_id IS NOT NULL
              UNION ALL
              SELECT c.card_surcharge, c.card_fee FROM store_checkouts c, p
               WHERE c.store_id = p.loja AND c.created_at >= p.de AND c.created_at < p.ate AND c.card_machine_id IS NOT NULL
                 AND EXISTS (SELECT 1 FROM store_sales v WHERE v.store_id = c.store_id AND v.checkout_id = c.id AND v.voided_at IS NULL)
              UNION ALL
              SELECT r.card_surcharge, r.card_fee FROM customer_debt_receipts r, p
               WHERE r.store_id = p.loja AND r.occurred_at >= p.de AND r.occurred_at < p.ate AND r.card_machine_id IS NOT NULL
            )
            SELECT COALESCE(sum(s), 0)::numeric(14,2) AS surcharge, COALESCE(sum(f), 0)::numeric(14,2) AS fee FROM t
            SQL;
        $l = DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()]);

        return ['surcharge' => Money::fromDecimalString((string) $l->surcharge), 'fee' => Money::fromDecimalString((string) $l->fee)];
    }

    /**
     * A receber no ultimo instante do periodo (indicador 11, D-17): OS entregues ate o fim, cobrado com os ajustes ate
     * o fim, menos o recebido ate o fim, nunca negativo por OS.
     */
    public function receivableAtEnd(Period $p): Money
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT COALESCE(sum(GREATEST(0, so.charged_base_amount
                     + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id AND a.created_at < p.ate), 0)
                     - COALESCE((SELECT sum(CASE x.type WHEN 'payment' THEN x.amount ELSE -x.amount END) FROM payments x
                                 WHERE x.store_id = so.store_id AND x.service_order_id = so.id AND x.occurred_at < p.ate), 0))), 0)::numeric(14,2) AS total
            FROM service_orders so, p
            WHERE so.store_id = p.loja AND so.delivered_at < p.ate
            SQL;

        return Money::fromDecimalString((string) DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()])->total);
    }

    /**
     * Cobrado no periodo (indicador 14, realizacao, FIN-006): cobrado das OS entregues no periodo (base mais ajustes ate a
     * entrega) mais os ajustes feitos no periodo em OS ja entregues. Rotulado "Cobrado", nunca faturamento.
     */
    public function chargedInPeriod(Period $p): Money
    {
        $sql = self::PARAMS.<<<'SQL'
            SELECT (
              COALESCE((SELECT sum(so.charged_base_amount
                          + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id AND a.created_at <= so.delivered_at), 0))
                        FROM service_orders so WHERE so.store_id = p.loja AND so.delivered_at >= p.de AND so.delivered_at < p.ate), 0)
              + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a JOIN service_orders so ON so.store_id = a.store_id AND so.id = a.service_order_id
                        WHERE a.store_id = p.loja AND a.created_at >= p.de AND a.created_at < p.ate AND so.delivered_at IS NOT NULL AND a.created_at > so.delivered_at), 0)
            )::numeric(14,2) AS total
            FROM p
            SQL;

        return Money::fromDecimalString((string) DB::selectOne($sql, [$this->loja->require(), $p->from(), $p->until()])->total);
    }
}
