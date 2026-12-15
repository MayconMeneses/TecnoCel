<?php

namespace App\Domain\Credit\Models;

use App\Domain\Identity\Models\User;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Estorno de um recebimento de fiado (D-78): o recebimento inteiro, uma vez so, com motivo. Somente insercao. Conta na
 * data dele; o mes do recebimento nao muda (D-04).
 *
 * @property int $id
 * @property int $store_id
 * @property int $receipt_id
 * @property string $reason
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 * @property CustomerDebtReceipt $receipt
 */
final class CustomerDebtReceiptReversal extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'customer_debt_receipt_reversals';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<CustomerDebtReceipt, $this> */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(CustomerDebtReceipt::class, 'receipt_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
