<?php

namespace App\Domain\Credit\Models;

use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Abatimento de fiado (D-72): o administrador perdoa parte ou todo o saldo, com motivo. Nao e dinheiro recebido.
 *
 * @property int $id
 * @property int $store_id
 * @property int $debt_id
 * @property Money $amount
 * @property string $reason
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 */
final class CustomerDebtWriteoff extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'customer_debt_writeoffs';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['amount' => MoneyCast::class, 'created_at' => 'datetime'];
    }
}
