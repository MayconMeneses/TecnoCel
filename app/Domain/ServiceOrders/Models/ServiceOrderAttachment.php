<?php

namespace App\Domain\ServiceOrders\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Metadados da foto da OS (OS-007). O arquivo fica em disco privado com nome sorteado; remocao logica (sem DELETE).
 * Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property int $service_order_id
 * @property string $kind
 * @property string $storage_key
 * @property string $mime_type
 * @property int $size_bytes
 * @property int $width
 * @property int $height
 * @property string $sha256
 * @property int $uploaded_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $deleted_at
 */
final class ServiceOrderAttachment extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_attachments';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'deleted_at' => 'datetime',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** @return BelongsTo<ServiceOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }
}
