<?php

namespace App\Domain\Finance\Card\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Maquininha da loja (D-67): taxa do debito e de cada parcela do credito em pontos-base (509 = 5,09%); parcela sem taxa
 * cadastrada (null) nao e oferecida. Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property string $nickname
 * @property string $provider
 * @property ?string $model
 * @property ?int $debit_rate_bp
 * @property list<int|null> $credit_rates
 * @property bool $active
 * @property Carbon $rates_reviewed_at
 * @property int $updated_by_user_id
 */
final class CardMachine extends Model
{
    use BelongsToStore;

    public const REVIEW_DAYS = 30;

    protected $table = 'card_machines';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'debit_rate_bp' => 'integer',
            'credit_rates' => 'array',
            'active' => 'boolean',
            'rates_reviewed_at' => 'datetime',
        ];
    }

    /**
     * Parcelas com taxa cadastrada: [parcelas => taxa em pontos-base].
     *
     * @return array<int, int>
     */
    public function creditOptions(): array
    {
        $opcoes = [];
        foreach ($this->credit_rates as $i => $taxa) {
            if (is_int($taxa)) {
                $opcoes[$i + 1] = $taxa;
            }
        }

        return $opcoes;
    }

    /** Taxas paradas ha mais de 30 dias: a tela pede para conferir no app da maquininha. */
    public function needsReview(?Carbon $agora = null): bool
    {
        return $this->rates_reviewed_at->lt(($agora ?? now())->copy()->subDays(self::REVIEW_DAYS));
    }
}
