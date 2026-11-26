<?php

namespace App\Domain\ServiceOrders\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

/**
 * Contador do protocolo por loja: coluna de store_settings (uma linha por loja, DB-M04). So le e grava o contador;
 * os dados cadastrais da loja pertencem ao dominio Settings.
 *
 * @property int $store_id
 * @property int $last_service_order_number
 * @property int $service_order_number_year
 */
final class ServiceOrderCounter extends Model
{
    use BelongsToStore;

    protected $table = 'store_settings';

    protected $primaryKey = 'store_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];
}
