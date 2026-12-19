<?php

namespace App\Domain\Reports;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\SupportMode\SupportMasking;
use App\Support\Money\Money;
use App\Support\Tenancy\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Leitura da aba Fiado (D-72): quem deve, quanto, o que comprou ou fez e desde quando, e o historico do que ja foi pago.
 * Duas fontes sem copiar valor: o fiado das vendas e do carrinho (customer_debts menos recebidos e abatidos; venda
 * anulada fica de fora) e a OS entregue com saldo a receber (D-17) ou marcada como fiado. Periodo pela data em que o
 * fiado foi aberto (venda ou entrega), no fuso da loja. Soma em numeric no banco, store_id explicito (camada Reports).
 *
 * @phpstan-type Item array{kind: string, key: string, debtId: ?string, orderId: ?string, customerId: string, customer: string, address: ?string, what: string, amount: Money, balance: Money, openedAt: CarbonImmutable, dueOn: ?CarbonImmutable, closedAt: ?CarbonImmutable, paid: bool, overdue: bool, days: int}
 */
final class CreditLedger
{
    public const OPEN = 'abertos';

    public const PAID = 'pagos';

    public const ALL = 'todos';

    public function __construct(private readonly CurrentStore $loja) {}

    /** @return list<Item> itens em aberto, do mais antigo ao mais novo; $busca filtra pelo nome do cliente */
    public function open(string $busca = ''): array
    {
        return $this->items($busca);
    }

    /**
     * Itens do fiado pela situacao (abertos, pagos ou todos) e pelo periodo em que foram abertos [de, ate], dias inteiros.
     *
     * @return list<Item>
     */
    public function items(string $busca = '', string $situacao = self::OPEN, ?CarbonImmutable $de = null, ?CarbonImmutable $ate = null): array
    {
        $termo = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($busca))).'%';
        $inicio = ($de ?? CarbonImmutable::create(2000, 1, 1, 0, 0, 0, Period::TIMEZONE))->startOfDay()->utc()->format('Y-m-d H:i:sP');
        $fim = ($ate ?? CarbonImmutable::now(Period::TIMEZONE)->addYears(5))->startOfDay()->addDay()->utc()->format('Y-m-d H:i:sP');
        $parametros = [$this->loja->require(), $termo, $inicio, $fim];
        $vendas = DB::select(<<<'SQL'
            SELECT 'debt' AS kind, d.id, d.public_id AS debt_public_id, NULL AS order_public_id, c.public_id AS customer_public_id, c.name AS customer, c.address AS customer_address,
                   d.description AS what, d.opened_at, d.due_on, d.closed_at, d.amount,
                   (d.amount
                    - COALESCE((SELECT sum(r.amount) FROM customer_debt_receipts r WHERE r.store_id = d.store_id AND r.debt_id = d.id AND NOT EXISTS (SELECT 1 FROM customer_debt_receipt_reversals v WHERE v.store_id = r.store_id AND v.receipt_id = r.id)), 0)
                    - COALESCE((SELECT sum(w.amount) FROM customer_debt_writeoffs w WHERE w.store_id = d.store_id AND w.debt_id = d.id), 0))::numeric(14,2) AS balance
            FROM customer_debts d JOIN customers c ON c.store_id = d.store_id AND c.id = d.customer_id
            WHERE d.store_id = ? AND lower(c.name) LIKE ? AND d.closed_reason IS DISTINCT FROM 'venda_anulada'
              AND d.opened_at >= CAST(? AS timestamptz) AND d.opened_at < CAST(? AS timestamptz)
            SQL, $parametros);
        $ordens = DB::select(<<<'SQL'
            SELECT * FROM (
              SELECT 'os' AS kind, so.id, NULL AS debt_public_id, so.public_id AS order_public_id, c.public_id AS customer_public_id, c.name AS customer, c.address AS customer_address,
                     so.number, so.number_year, so.device_brand, so.device_model, so.delivered_at AS opened_at, t.due_on, t.id AS term_id,
                     GREATEST((SELECT max(x.occurred_at) FROM payments x WHERE x.store_id = so.store_id AND x.service_order_id = so.id AND x.type = 'payment'),
                              (SELECT max(a.created_at) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id)) AS closed_at,
                     (so.charged_base_amount
                      + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id), 0))::numeric(14,2) AS amount,
                     (so.charged_base_amount
                      + COALESCE((SELECT sum(a.amount) FROM financial_adjustments a WHERE a.store_id = so.store_id AND a.service_order_id = so.id), 0)
                      - COALESCE((SELECT sum(CASE x.type WHEN 'payment' THEN x.amount ELSE -x.amount END) FROM payments x WHERE x.store_id = so.store_id AND x.service_order_id = so.id), 0))::numeric(14,2) AS balance
              FROM service_orders so JOIN customers c ON c.store_id = so.store_id AND c.id = so.customer_id
              LEFT JOIN service_order_credit_terms t ON t.store_id = so.store_id AND t.service_order_id = so.id
              WHERE so.store_id = ? AND so.delivered_at IS NOT NULL AND so.charged_base_amount IS NOT NULL AND lower(c.name) LIKE ?
                AND so.delivered_at >= CAST(? AS timestamptz) AND so.delivered_at < CAST(? AS timestamptz)
            ) o WHERE o.balance > 0 OR o.term_id IS NOT NULL
            SQL, $parametros);

        $hoje = CarbonImmutable::now(Period::TIMEZONE)->startOfDay();
        $itens = array_map(fn (object $l): array => $this->item($l, $hoje), [...$vendas, ...$ordens]);
        $itens = array_filter($itens, fn (array $i): bool => match ($situacao) {
            self::PAID => $i['paid'],
            self::ALL => true,
            default => ! $i['paid'],
        });
        usort($itens, fn (array $a, array $b): int => $a['openedAt'] <=> $b['openedAt']);

        return $itens;
    }

    /** @return Item */
    private function item(object $l, CarbonImmutable $hoje): array
    {
        $aberto = CarbonImmutable::parse((string) $l->opened_at)->setTimezone(Period::TIMEZONE);
        $vence = $l->due_on === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', (string) $l->due_on, Period::TIMEZONE);
        $saldo = Money::fromDecimalString((string) $l->balance);
        $pago = ! $saldo->isPositive();
        $oQue = $l->kind === 'os'
            ? 'OS '.ServiceOrder::formatProtocol((int) $l->number, (int) $l->number_year).' · '.$l->device_brand.' '.$l->device_model
            : (string) $l->what;

        return [
            'kind' => (string) $l->kind,
            'key' => $l->kind.':'.$l->id,
            'debtId' => $l->debt_public_id === null ? null : (string) $l->debt_public_id,
            'orderId' => $l->order_public_id === null ? null : (string) $l->order_public_id,
            'customerId' => (string) $l->customer_public_id,
            'customer' => (string) SupportMasking::name((string) $l->customer),
            'address' => $l->customer_address === null ? null : SupportMasking::hidden((string) $l->customer_address),
            'what' => $oQue,
            'amount' => Money::fromDecimalString((string) $l->amount),
            'balance' => $pago ? Money::zero() : $saldo,
            'openedAt' => $aberto,
            'dueOn' => $vence ?: null,
            'closedAt' => $pago && $l->closed_at !== null ? CarbonImmutable::parse((string) $l->closed_at)->setTimezone(Period::TIMEZONE) : null,
            'paid' => $pago,
            'overdue' => ! $pago && $vence instanceof CarbonImmutable && $vence->lessThan($hoje),
            'days' => (int) $aberto->startOfDay()->diffInDays($hoje),
        ];
    }
}
