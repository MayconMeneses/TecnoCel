<?php

namespace App\Domain\Credit\Models;

use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Finance\Models\StoreSale;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Fiado de uma venda ou de um fechamento do carrinho (D-72). O valor e a parte fiada; o saldo e derivado dos
 * recebimentos nao estornados e abatimentos. So closed_at e closed_reason mudam (quitada, venda anulada ou reaberta).
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property int $customer_id
 * @property ?int $store_sale_id
 * @property ?int $checkout_id
 * @property string $description
 * @property Money $amount
 * @property ?Carbon $due_on
 * @property Carbon $opened_at
 * @property int $created_by_user_id
 * @property ?Carbon $closed_at
 * @property ?string $closed_reason
 */
final class CustomerDebt extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'customer_debts';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /** @return BelongsTo<StoreSale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'store_sale_id');
    }

    /** @return BelongsTo<StoreCheckout, $this> */
    public function checkout(): BelongsTo
    {
        return $this->belongsTo(StoreCheckout::class, 'checkout_id');
    }

    /** @return HasMany<CustomerDebtReceipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(CustomerDebtReceipt::class, 'debt_id');
    }

    /** @return HasMany<CustomerDebtWriteoff, $this> */
    public function writeoffs(): HasMany
    {
        return $this->hasMany(CustomerDebtWriteoff::class, 'debt_id');
    }

    /** Saldo devido: valor menos o recebido (sem o estornado, D-78) e o abatido (somas em numeric no banco). */
    public function balance(): Money
    {
        $recebido = $this->receipts()->whereDoesntHave('reversal')->sum('amount');
        $abatido = $this->writeoffs()->sum('amount');

        return $this->amount->subtract(Money::fromDecimalString(is_string($recebido) ? $recebido : '0.00'))
            ->subtract(Money::fromDecimalString(is_string($abatido) ? $abatido : '0.00'));
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['amount' => MoneyCast::class, 'due_on' => 'date', 'opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }
}
