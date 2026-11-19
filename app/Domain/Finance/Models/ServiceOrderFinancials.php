<?php

namespace App\Domain\Finance\Models;

use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Linha da view service_order_financials (lote 3.3): fonte unica das formulas por OS. Somente leitura.
 *
 * @property int $store_id
 * @property int $service_order_id
 * @property ?Money $approved_amount
 * @property Money $adjustments_amount
 * @property Money $received_net
 * @property ?Money $ceiling_amount
 * @property ?Money $charged_amount
 * @property ?Money $receivable_amount
 * @property ?Money $credit_amount
 * @property bool $accepts_money
 * @property Money $direct_cost
 * @property Money $warranty_cost
 */
final class ServiceOrderFinancials extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'service_order_financials';

    protected $primaryKey = 'service_order_id';

    protected $guarded = ['*'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        $dinheiro = ['approved_amount', 'adjustments_amount', 'received_net', 'ceiling_amount', 'charged_amount', 'receivable_amount', 'credit_amount', 'direct_cost', 'warranty_cost'];

        return array_fill_keys($dinheiro, MoneyCast::class) + ['accepts_money' => 'boolean'];
    }

    public function save(array $options = []): bool
    {
        throw new LogicException('service_order_financials e uma view somente leitura.');
    }
}
