<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Enums\CostKind;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Custo direto da OS (lote 3.1, FIN-003). Somente insercao: correcao por anulacao (voided_*) e nova linha (T-11).
 * Sem mass assignment; datas gravadas pelo servidor.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property CostKind $kind
 * @property string $description
 * @property int $quantity
 * @property ?int $stock_item_id item do estoque usado no conserto (D-100)
 * @property Money $amount
 * @property Carbon $incurred_at
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $voided_at
 * @property ?int $voided_by_user_id
 * @property ?string $voided_reason
 */
final class ServiceOrderCost extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_costs';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => CostKind::class,
            'quantity' => 'integer',
            'amount' => MoneyCast::class,
            'incurred_at' => 'datetime',
            'created_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ServiceOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by_user_id');
    }
}
