<?php

namespace App\Domain\Printing\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Impressora de cupom de 58 mm da loja (D-114). O pareamento fica no navegador do posto; aqui ficam so as preferencias.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property string $name
 * @property string $connection serial (cabo ou Bluetooth comum) ou ble
 * @property string $charset cp860, cp858 ou plain (sem acentos)
 * @property bool $native_qr
 * @property bool $opens_drawer
 * @property bool $auto_orders imprime o cupom ao abrir a OS (D-114)
 * @property bool $auto_sales imprime o comprovante da venda sem nota
 * @property ?Carbon $last_seen_at
 * @property ?Carbon $archived_at
 */
final class PrintDevice extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'print_devices';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['native_qr' => 'boolean', 'opens_drawer' => 'boolean', 'auto_orders' => 'boolean', 'auto_sales' => 'boolean', 'last_seen_at' => 'datetime', 'archived_at' => 'datetime'];
    }
}
