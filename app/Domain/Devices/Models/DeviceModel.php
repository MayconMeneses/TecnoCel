<?php

namespace App\Domain\Devices\Models;

use App\Domain\Devices\Enums\DeviceType;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Modelo de aparelho acrescentado pela loja ao catalogo (D-61): o que nao esta na lista pronta, ou uma capacidade a
 * mais de um modelo dela. Gravado so pelas Actions de venda, estoque e OS, na mesma transacao. Nao se apaga.
 *
 * @property int $id
 * @property int $store_id
 * @property DeviceType $type
 * @property string $brand
 * @property string $model
 * @property list<string> $storages
 * @property Carbon $created_at
 */
final class DeviceModel extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'device_models';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'storages' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
