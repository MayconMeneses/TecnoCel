<?php

namespace App\Domain\Printing\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Um cupom na fila (e o historico dele). O conteudo e montado na hora de entregar, a partir da ordem ou da venda gravada.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property string $kind receipt, service_order ou test
 * @property ?int $checkout_id
 * @property ?int $service_order_id
 * @property ?int $device_id
 * @property string $status pending, printing, printed, failed ou expired
 * @property bool $reprint
 * @property int $attempts
 * @property ?string $error
 * @property Carbon $expires_at
 * @property ?Carbon $claimed_at
 * @property ?Carbon $finished_at
 * @property ?int $requested_by_user_id
 * @property Carbon $created_at
 */
final class PrintJob extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'print_jobs';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['reprint' => 'boolean', 'attempts' => 'integer', 'expires_at' => 'datetime', 'claimed_at' => 'datetime', 'finished_at' => 'datetime', 'created_at' => 'datetime'];
    }
}
