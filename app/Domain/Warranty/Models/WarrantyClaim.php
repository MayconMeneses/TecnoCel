<?php

namespace App\Domain\Warranty\Models;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Enums\WarrantyCoverage;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Reclamacao de garantia de uma OS de retorno (lote 3.5, D-03, OS-D05). Nasce com a OS de retorno e a cobertura
 * pendente; a decisao (coberto ou nao, motivo, quem e quando) e gravada uma vez, antes do conserto. Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property int $original_service_order_id
 * @property ?int $claimed_quote_item_id
 * @property Carbon $complaint_at
 * @property ?Carbon $defect_noticed_at
 * @property string $term_state
 * @property ?string $term_basis
 * @property ?int $term_days
 * @property ?Carbon $term_ends_on
 * @property int $opened_by_user_id
 * @property ?WarrantyCoverage $coverage
 * @property ?string $coverage_reason
 * @property ?int $decided_by_user_id
 * @property ?Carbon $decided_at
 */
final class WarrantyClaim extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'warranty_claims';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'complaint_at' => 'datetime',
            'defect_noticed_at' => 'datetime',
            'term_ends_on' => 'date',
            'term_days' => 'integer',
            'coverage' => WarrantyCoverage::class,
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ServiceOrder, $this> */
    public function original(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'original_service_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }
}
