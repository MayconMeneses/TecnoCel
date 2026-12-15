<?php

namespace App\Domain\Reports;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Support\Money\Money;
use App\Support\Tenancy\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Historico de um fiado (D-72, pedido do dono de 2026-12-01): o que comprou, o valor e a data; cada pagamento com a forma;
 * cada abatimento com o motivo; e a data em que foi quitado. Fiado de OS: a entrega com o valor cobrado e os pagamentos
 * e estornos da OS. Leitura so, store_id explicito (camada Reports).
 *
 * @phpstan-type Evento array{date: CarbonImmutable, kind: string, label: string, amount: ?Money, receiptId?: string}
 */
final class CreditTimeline
{
    public function __construct(private readonly CurrentStore $loja) {}

    /**
     * @param  array{kind: string, key: string, what: string, amount: Money, openedAt: CarbonImmutable, closedAt: ?CarbonImmutable, paid: bool}  $item  da CreditLedger
     * @return list<Evento> do mais antigo ao mais novo
     */
    public function for(array $item): array
    {
        $id = (int) substr($item['key'], strpos($item['key'], ':') + 1);

        return $item['kind'] === 'os' ? $this->daOs($id, $item) : $this->daVenda($id, $item);
    }

    /**
     * @param  array{what: string, amount: Money, openedAt: CarbonImmutable, closedAt: ?CarbonImmutable, paid: bool}  $item
     * @return list<Evento>
     */
    private function daVenda(int $dividaId, array $item): array
    {
        $loja = $this->loja->require();
        $origem = DB::selectOne(<<<'SQL'
            SELECT COALESCE(s.amount, c.total)::numeric(14,2) AS total, d.closed_at, d.closed_reason
            FROM customer_debts d
            LEFT JOIN store_sales s ON s.store_id = d.store_id AND s.id = d.store_sale_id
            LEFT JOIN store_checkouts c ON c.store_id = d.store_id AND c.id = d.checkout_id
            WHERE d.store_id = ? AND d.id = ?
            SQL, [$loja, $dividaId]);
        $total = Money::fromDecimalString((string) ($origem->total ?? $item['amount']->toDecimalString()));
        $naHora = $total->subtract($item['amount']);
        $eventos = [[
            'date' => $item['openedAt'], 'kind' => 'compra', 'amount' => $total,
            'label' => 'Compra: '.$item['what'].' · total '.$total->format().($naHora->isPositive() ? ', pago na hora '.$naHora->format() : '').', no fiado '.$item['amount']->format(),
        ]];
        $recebimentos = DB::select(<<<'SQL'
            SELECT r.public_id, r.occurred_at, r.amount, r.method, v.created_at AS reversed_at, v.reason
            FROM customer_debt_receipts r
            LEFT JOIN customer_debt_receipt_reversals v ON v.store_id = r.store_id AND v.receipt_id = r.id
            WHERE r.store_id = ? AND r.debt_id = ? ORDER BY r.occurred_at, r.id
            SQL, [$loja, $dividaId]);
        foreach ($recebimentos as $r) {
            $forma = PaymentMethod::tryFrom((string) $r->method)?->label() ?? (string) $r->method;
            $valor = Money::fromDecimalString((string) $r->amount);
            $evento = ['date' => $this->data($r->occurred_at), 'kind' => 'pagamento', 'amount' => $valor, 'label' => 'Pagamento ('.$forma.')'];
            if ($r->reversed_at === null) {
                $eventos[] = [...$evento, 'receiptId' => (string) $r->public_id];

                continue;
            }
            $eventos[] = $evento;
            $eventos[] = ['date' => $this->data($r->reversed_at), 'kind' => 'estorno', 'amount' => $valor, 'label' => 'Estorno ('.$forma.'): '.$r->reason];
        }
        foreach (DB::select('SELECT created_at, amount, reason FROM customer_debt_writeoffs WHERE store_id = ? AND debt_id = ? ORDER BY created_at, id', [$loja, $dividaId]) as $w) {
            $eventos[] = ['date' => $this->data($w->created_at), 'kind' => 'abatimento', 'amount' => Money::fromDecimalString((string) $w->amount), 'label' => 'Abatido: '.$w->reason];
        }
        if ($origem !== null && $origem->closed_at !== null && $origem->closed_reason === 'quitado') {
            $eventos[] = ['date' => $this->data($origem->closed_at), 'kind' => 'quitado', 'amount' => null, 'label' => 'Fiado quitado'];
        }

        return $this->ordenar($eventos);
    }

    /**
     * @param  array{what: string, amount: Money, openedAt: CarbonImmutable, closedAt: ?CarbonImmutable, paid: bool}  $item
     * @return list<Evento>
     */
    private function daOs(int $osId, array $item): array
    {
        $loja = $this->loja->require();
        // Abatimento ou acrescimo feito depois da entrega aparece com o motivo, e o valor da entrega e o cobrado sem ele.
        // Ajuste anterior a entrega ja faz parte do valor cobrado. A entrega vem primeiro (empate no mesmo segundo).
        $base = $item['amount'];
        $ajustes = [];
        foreach (DB::select('SELECT created_at, amount, reason FROM financial_adjustments WHERE store_id = ? AND service_order_id = ? ORDER BY created_at, id', [$loja, $osId]) as $a) {
            $quando = $this->data($a->created_at);
            if ($quando->lessThan($item['openedAt'])) {
                continue;
            }
            $valor = Money::fromDecimalString((string) $a->amount);
            $base = $base->subtract($valor);
            $ajustes[] = ['date' => $quando, 'kind' => 'ajuste', 'amount' => $valor,
                'label' => ($valor->isNegative() ? 'Abatimento na OS: ' : 'Acréscimo na OS: ').$a->reason];
        }
        $eventos = [['date' => $item['openedAt'], 'kind' => 'compra', 'amount' => $base, 'label' => 'Entrega: '.$item['what'].' · valor cobrado '.$base->format()], ...$ajustes];
        foreach (DB::select('SELECT occurred_at, amount, method, type FROM payments WHERE store_id = ? AND service_order_id = ? ORDER BY occurred_at, id', [$loja, $osId]) as $p) {
            $forma = PaymentMethod::tryFrom((string) $p->method)?->label() ?? (string) $p->method;
            $eventos[] = ['date' => $this->data($p->occurred_at), 'kind' => $p->type === 'payment' ? 'pagamento' : 'estorno', 'amount' => Money::fromDecimalString((string) $p->amount),
                'label' => ($p->type === 'payment' ? 'Pagamento' : 'Estorno').' ('.$forma.')'];
        }
        if ($item['paid'] && $item['closedAt'] !== null) {
            $eventos[] = ['date' => $item['closedAt'], 'kind' => 'quitado', 'amount' => null, 'label' => 'Fiado quitado'];
        }

        return $this->ordenar($eventos);
    }

    private function data(mixed $valor): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $valor)->setTimezone(Period::TIMEZONE);
    }

    /**
     * @param  list<Evento>  $eventos
     * @return list<Evento>
     */
    private function ordenar(array $eventos): array
    {
        usort($eventos, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $eventos;
    }
}
