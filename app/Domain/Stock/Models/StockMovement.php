<?php

namespace App\Domain\Stock\Models;

use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\SupportMode\Models\SupportSessionRecord;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lancamento do livro de estoque (D-50): somente insercao (o banco recusa UPDATE, DELETE e TRUNCATE ate para o dono).
 * Entrada, baixa por venda, devolucao por venda anulada e ajuste com motivo.
 *
 * @property int $id
 * @property int $store_id
 * @property int $stock_item_id
 * @property MovementType $type
 * @property int $quantity_delta
 * @property ?Money $unit_cost
 * @property ?string $reason
 * @property ?int $store_sale_id
 * @property ?int $service_order_cost_id
 * @property int $recorded_by_user_id
 * @property ?int $support_session_id
 * @property Carbon $occurred_at
 */
final class StockMovement extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'stock_movements';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<StockItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    /** @return BelongsTo<StoreSale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'store_sale_id');
    }

    /** @return BelongsTo<ServiceOrderCost, $this> custo da OS que usou a peca (D-100) */
    public function orderCost(): BelongsTo
    {
        return $this->belongsTo(ServiceOrderCost::class, 'service_order_cost_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** @return BelongsTo<SupportSessionRecord, $this> sessao de suporte de quem fez (D-85) */
    public function supportSession(): BelongsTo
    {
        return $this->belongsTo(SupportSessionRecord::class, 'support_session_id');
    }

    /** Quem fez: o nome do usuario, ou "Suporte (e-mail)" quando foi o suporte do Master. */
    public function authorName(): ?string
    {
        return $this->supportSession?->actorName() ?? $this->recordedBy?->name;
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity_delta' => 'integer',
            'unit_cost' => MoneyCast::class,
            'occurred_at' => 'datetime',
        ];
    }
}
