<?php

namespace App\Domain\Communication\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Tarefa de pos-venda (lote 4.1, OS-022): criada na entrega para 7 dias depois; o agendador do lote 4.4 a processa e
 * revalida o consentimento no envio. Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $customer_id
 * @property int $service_order_id
 * @property string $kind
 * @property Carbon $due_at
 * @property string $status
 * @property ?string $cancel_reason
 */
final class CustomerFollowUp extends Model
{
    use BelongsToStore;

    protected $table = 'customer_follow_ups';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }
}
