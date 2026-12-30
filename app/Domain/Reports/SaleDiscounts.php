<?php

namespace App\Domain\Reports;

use App\Support\Money\Money;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;

/**
 * Descontos das vendas do periodo, por vendedor (D-120). A venda anulada devolve o desconto na data da anulacao, como
 * nos outros numeros das vendas (D-42). Camada Reports: SQL de leitura com store_id explicito.
 */
final class SaleDiscounts
{
    public function __construct(private readonly CurrentStore $loja) {}

    /** @return array{total: Money, sellers: list<array{name: string, amount: Money}>} */
    public function inPeriod(Period $p): array
    {
        $linhas = DB::select(<<<'SQL'
            WITH p AS (SELECT CAST(? AS bigint) AS loja, CAST(? AS timestamptz) AS de, CAST(? AS timestamptz) AS ate)
            SELECT u.name AS nome, sum(l.sinal * v.discount_amount)::numeric(14,2) AS valor
            FROM p JOIN store_sales v ON v.store_id = p.loja AND v.discount_amount > 0
            CROSS JOIN LATERAL (VALUES (v.sold_at, 1), (v.voided_at, -1)) AS l (quando, sinal)
            JOIN users u ON u.store_id = v.store_id AND u.id = v.recorded_by_user_id
            WHERE l.quando >= p.de AND l.quando < p.ate
            GROUP BY u.id, u.name
            HAVING sum(l.sinal * v.discount_amount) <> 0
            ORDER BY valor DESC, u.name
            SQL, [$this->loja->require(), $p->from(), $p->until()]);
        $vendedores = array_map(fn (object $l): array => ['name' => (string) $l->nome, 'amount' => Money::fromDecimalString((string) $l->valor)], $linhas);

        return ['total' => array_reduce($vendedores, fn (Money $s, array $v): Money => $s->add($v['amount']), Money::zero()), 'sellers' => $vendedores];
    }
}
