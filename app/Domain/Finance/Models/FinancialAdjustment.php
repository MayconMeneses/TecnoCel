<?php

namespace App\Domain\Finance\Models;

use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ajuste de cobranca da OS (lote 3.2, FINANCIAL_RULES secao 2): valor assinado, positivo acrescenta e negativo abate.
 * Somente insercao: corrige-se com novo ajuste. Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property Money $amount
 * @property string $reason
 * @property int $created_by_user_id
 * @property Carbon $created_at
 */
final class FinancialAdjustment extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'financial_adjustments';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
