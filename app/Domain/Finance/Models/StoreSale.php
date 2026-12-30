<?php

namespace App\Domain\Finance\Models;

use App\Domain\Customers\Models\Customer;
use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\DeviceCondition;
use App\Domain\Stock\Models\StockItem;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Venda no balcao (D-42, D-50), fora de OS: peca, acessorio ou aparelho celular (com marca, modelo, estado e IMEI). Sem
 * nota fiscal: e o registro do dinheiro que entrou e, se informado, do custo do item (para o lucro). Pode ter saido do
 * estoque (stock_item_id). Somente insercao, anulacao com motivo (T-11).
 *
 * @property int $id
 * @property int $store_id
 * @property SaleKind $kind
 * @property string $description
 * @property int $quantity
 * @property Money $unit_price
 * @property Money $discount_amount parte do desconto da venda nesta linha (D-120); amount ja vem com ele
 * @property Money $amount
 * @property ?Money $unit_cost
 * @property ?Money $cost_amount
 * @property ?DeviceType $device_type
 * @property ?string $device_brand
 * @property ?string $device_model
 * @property ?DeviceCondition $device_condition
 * @property ?string $device_imei
 * @property ?string $device_color
 * @property ?string $device_storage
 * @property ?int $stock_item_id
 * @property ?int $checkout_id fechamento do carrinho (D-53)
 * @property string $public_id identificador do link do termo de garantia (D-56)
 * @property ?int $customer_id cliente comprador, do cadastro (D-56)
 * @property ?PaymentMethod $method null quando tudo ficou fiado (D-72)
 * @property Money $credit_amount parte fiada (D-72)
 * @property Carbon $sold_at
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $voided_at
 * @property ?int $voided_by_user_id
 * @property ?string $voided_reason
 * @property ?int $card_machine_id
 * @property ?int $card_installments
 * @property ?string $card_fee_payer
 * @property ?Money $card_surcharge
 * @property ?Money $card_fee
 * @property ?Money $cash_tendered
 */
final class StoreSale extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'store_sales';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => SaleKind::class,
            'quantity' => 'integer',
            'unit_price' => MoneyCast::class,
            'discount_amount' => MoneyCast::class,
            'amount' => MoneyCast::class,
            'unit_cost' => MoneyCast::class,
            'cost_amount' => MoneyCast::class,
            'method' => PaymentMethod::class,
            'device_condition' => DeviceCondition::class,
            'device_type' => DeviceType::class,
            'sold_at' => 'datetime',
            'created_at' => 'datetime',
            'voided_at' => 'datetime',
            'card_installments' => 'integer',
            'card_surcharge' => MoneyCast::class,
            'card_fee' => MoneyCast::class,
            'cash_tendered' => MoneyCast::class,
            'credit_amount' => MoneyCast::class,
        ];
    }

    /** Venda de aparelho com termo de garantia (D-56): so celular e tablet (D-61); venda antiga sem tipo e celular. */
    public function hasWarrantyTerm(): bool
    {
        return $this->kind === SaleKind::Device && $this->device_condition !== null && DeviceType::orPhone($this->device_type?->value)->hasWarrantyTerm();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<StockItem, $this> */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    /** @return BelongsTo<StoreCheckout, $this> fechamento do carrinho: e nele que ficam os detalhes do pagamento (D-67) */
    public function checkout(): BelongsTo
    {
        return $this->belongsTo(StoreCheckout::class, 'checkout_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
