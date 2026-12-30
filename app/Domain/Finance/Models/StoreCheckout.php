<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Fechamento do carrinho (D-53): os itens sao linhas de store_sales com checkout_id. Somente insercao; a chave do
 * carrinho (request_key) e unica na loja, para o mesmo envio repetido nao virar duas vendas.
 *
 * @property int $id
 * @property int $store_id
 * @property string $request_key
 * @property int $items
 * @property Money $total
 * @property ?PaymentMethod $method null quando tudo ficou fiado (D-72)
 * @property Money $credit_amount parte fiada (D-72)
 * @property Money $discount_amount desconto da venda (D-120); total ja vem com ele
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 * @property ?int $card_machine_id
 * @property ?int $card_installments
 * @property ?string $card_fee_payer
 * @property ?Money $card_surcharge
 * @property ?Money $card_fee
 * @property ?Money $cash_tendered
 */
final class StoreCheckout extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'store_checkouts';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return HasMany<StoreSale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(StoreSale::class, 'checkout_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['total' => MoneyCast::class, 'discount_amount' => MoneyCast::class, 'method' => PaymentMethod::class, 'items' => 'integer', 'created_at' => 'datetime',
            'card_installments' => 'integer', 'card_surcharge' => MoneyCast::class, 'card_fee' => MoneyCast::class, 'cash_tendered' => MoneyCast::class, 'credit_amount' => MoneyCast::class];
    }
}
