<?php

namespace App\Domain\Stores\Models;

use App\Domain\Stores\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Loja cliente (D-01). Tabela de plataforma (P3, sem RLS, sem dado de cliente). A aplicacao so le;
 * a escrita e feita pelas Actions de plataforma na conexao do dono (D-13).
 */
/**
 * @property string $name
 * @property StoreStatus $status
 * @property ?Carbon $created_at
 * @property ?Carbon $suspended_at
 */
final class Store extends Model
{
    protected $table = 'stores';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'suspended_at' => 'datetime',
        ];
    }
}
