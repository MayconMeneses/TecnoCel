<?php

namespace App\Domain\Warranty\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Termo de garantia contratual vigente no dia da entrega da OS consertada (lote 3.4, art. 50 do CDC, OS-016). Copia o
 * termo da loja de proposito: prova do que foi entregue. A garantia legal nao fica aqui: e calculada pelos parametros
 * juridicos. Somente insercao; sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property int $contractual_extra_days
 * @property int $terms_version
 * @property ?string $terms_text
 * @property int $created_by_user_id
 * @property Carbon $created_at
 */
final class Warranty extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'warranties';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'contractual_extra_days' => 'integer',
            'terms_version' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
