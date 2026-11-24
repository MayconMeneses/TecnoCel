<?php

namespace App\Domain\Finance\Models;

use App\Domain\Finance\Enums\ExpenseCategory;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Despesa fixa da loja (D-51): aluguel, internet e afins, com valor, dia do vencimento e mes do reajuste anual. O
 * sistema lanca a despesa do mes no dia do vencimento (PostRecurringExpenses). Nao se apaga: encerra-se.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property ExpenseCategory $category
 * @property string $description
 * @property Money $amount
 * @property int $due_day
 * @property int $adjustment_month
 * @property Carbon $first_month
 * @property ?int $last_adjusted_year
 * @property ?Carbon $ended_at
 * @property int $created_by_user_id
 * @property Carbon $created_at
 */
final class StoreRecurringExpense extends Model
{
    use BelongsToStore;

    public const TIMEZONE = 'America/Fortaleza';

    public $timestamps = false;

    protected $table = 'store_recurring_expenses';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** Primeiro mes de lancamento, no fuso da loja (dia 1). */
    public function firstMonth(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->first_month->format('Y-m-d'), self::TIMEZONE) ?: CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
    }

    /** Dia do vencimento no mes (31 vira o ultimo dia de meses mais curtos), no fuso da loja. */
    public function dueDateIn(CarbonImmutable $mes): CarbonImmutable
    {
        $inicio = $mes->setTimezone(self::TIMEZONE)->startOfMonth();

        return $inicio->setDay(min($this->due_day, $inicio->daysInMonth))->setTime(12, 0);
    }

    /** Pede reajuste: estamos no mes do reajuste e ainda nao foi reajustada (ou confirmada) neste ano. */
    public function needsAdjustment(CarbonImmutable $agora): bool
    {
        $local = $agora->setTimezone(self::TIMEZONE);

        return $this->ended_at === null && $local->month === $this->adjustment_month && ($this->last_adjusted_year ?? 0) < $local->year;
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount' => MoneyCast::class,
            'due_day' => 'integer',
            'adjustment_month' => 'integer',
            'first_month' => 'date',
            'last_adjusted_year' => 'integer',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
