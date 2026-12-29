<?php

namespace App\Domain\Stock\Models;

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Item do estoque (D-50): peca, acessorio ou aparelho celular (uma unidade por item, com IMEI). O saldo nao fica
 * guardado: e a soma do livro stock_movements (StockLedger). So precos, minimo, codigo de barras e arquivamento mudam.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property SaleKind $kind
 * @property string $name
 * @property ?string $barcode
 * @property ?DeviceType $device_type
 * @property ?string $device_brand
 * @property ?string $device_model
 * @property ?DeviceCondition $device_condition
 * @property ?string $device_imei
 * @property ?string $device_color
 * @property ?string $device_storage
 * @property ?Money $unit_cost
 * @property ?Money $sale_price
 * @property ?int $min_quantity
 * @property ?Carbon $archived_at
 * @property ?Carbon $removed_at apagado pela loja (D-118): some das telas; as vendas antigas continuam
 * @property ?string $photo_version
 * @property int $created_by_user_id
 * @property Carbon $created_at
 */
final class StockItem extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'stock_items';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Saldo carregado com withSum('movements', 'quantity_delta'), ou somado agora. */
    public function balance(): int
    {
        $carregado = $this->getAttribute('movements_sum_quantity_delta');

        return $carregado !== null ? (int) $carregado : (int) $this->movements()->sum('quantity_delta');
    }

    public function isLow(): bool
    {
        return $this->min_quantity !== null && $this->balance() <= $this->min_quantity;
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'stock_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => SaleKind::class,
            'device_condition' => DeviceCondition::class,
            'device_type' => DeviceType::class,
            'unit_cost' => MoneyCast::class,
            'sale_price' => MoneyCast::class,
            'min_quantity' => 'integer',
            'archived_at' => 'datetime',
            'removed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
