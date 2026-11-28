<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pagamento ou estorno da OS (lote 3.2, FIN-008, FIN-009). Somente insercao: correcao por estorno (T-11). Sem mass
 * assignment; data e responsavel gravados pelo servidor.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property PaymentType $type
 * @property Money $amount
 * @property PaymentMethod $method
 * @property Carbon $occurred_at
 * @property int $recorded_by_user_id
 * @property ?int $refund_of_payment_id
 * @property ?string $reason
 * @property string $idempotency_key
 * @property Carbon $created_at
 * @property ?int $card_machine_id
 * @property ?int $card_installments
 * @property ?string $card_fee_payer
 * @property ?Money $card_surcharge
 * @property ?Money $card_fee
 * @property ?Money $cash_tendered
 */
final class Payment extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'payments';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'method' => PaymentMethod::class,
            'amount' => MoneyCast::class,
            'occurred_at' => 'datetime',
            'card_installments' => 'integer',
            'card_surcharge' => MoneyCast::class,
            'card_fee' => MoneyCast::class,
            'cash_tendered' => MoneyCast::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
