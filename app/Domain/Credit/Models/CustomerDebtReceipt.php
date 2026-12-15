<?php

namespace App\Domain\Credit\Models;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Recebimento de fiado (D-72): dinheiro que entrou, conta no faturamento no dia em que foi recebido (D-04). Somente
 * insercao; a chave de idempotencia evita receber duas vezes no duplo clique.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property int $debt_id
 * @property Money $amount
 * @property PaymentMethod $method
 * @property ?int $card_installments
 * @property ?Money $card_surcharge
 * @property ?Money $card_fee
 * @property ?Money $cash_tendered
 * @property Carbon $occurred_at
 * @property int $recorded_by_user_id
 */
final class CustomerDebtReceipt extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'customer_debt_receipts';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** @return HasOne<CustomerDebtReceiptReversal, $this> */
    public function reversal(): HasOne
    {
        return $this->hasOne(CustomerDebtReceiptReversal::class, 'receipt_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['amount' => MoneyCast::class, 'method' => PaymentMethod::class, 'card_installments' => 'integer', 'card_surcharge' => MoneyCast::class,
            'card_fee' => MoneyCast::class, 'cash_tendered' => MoneyCast::class, 'occurred_at' => 'datetime'];
    }
}
