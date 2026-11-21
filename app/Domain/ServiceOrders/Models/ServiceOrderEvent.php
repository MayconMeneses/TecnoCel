<?php

namespace App\Domain\ServiceOrders\Models;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Historico de negocio da OS (DB-008): somente insercao (o banco recusa UPDATE, DELETE e TRUNCATE ate para o dono).
 * Correcao e um novo evento. Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property ServiceOrderEventType $type
 * @property ?string $action
 * @property ?ServiceOrderStatus $from_status
 * @property ?ServiceOrderStatus $to_status
 * @property ?int $actor_user_id
 * @property Carbon $occurred_at
 * @property ?string $reason
 * @property ?string $request_key
 */
final class ServiceOrderEvent extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_events';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'type' => ServiceOrderEventType::class,
            'from_status' => ServiceOrderStatus::class,
            'to_status' => ServiceOrderStatus::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ServiceOrder, $this> a OS do evento (tela Auditoria, D-55) */
    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
