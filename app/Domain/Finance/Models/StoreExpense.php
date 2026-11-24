<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Enums\ExpenseCategory;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Despesa geral da loja (D-42): aluguel, energia, salarios e afins. Somente insercao: correcao por anulacao (voided_*)
 * e nova linha (T-11). A data da despesa e escolhida pelo administrador (nunca no futuro); a anulacao conta na data dela.
 *
 * @property int $id
 * @property int $store_id
 * @property ExpenseCategory $category
 * @property string $description
 * @property Money $amount
 * @property Carbon $spent_at
 * @property int $recorded_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $voided_at
 * @property ?int $voided_by_user_id
 * @property ?string $voided_reason
 * @property ?int $recurring_expense_id despesa fixa que gerou este lancamento (D-51)
 * @property ?Carbon $period_month mes da despesa fixa (dia 1)
 */
final class StoreExpense extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'store_expenses';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount' => MoneyCast::class,
            'spent_at' => 'datetime',
            'period_month' => 'date',
            'created_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
