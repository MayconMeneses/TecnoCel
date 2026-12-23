<?php

namespace App\Domain\ServiceOrders\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Link de acompanhamento da OS para o cliente (D-99). Guarda so se o link vale; o endereco e montado pelo TrackingToken.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property int $created_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $revoked_at
 * @property ?int $revoked_by_user_id
 */
final class ServiceOrderTrackingLink extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_tracking_links';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
