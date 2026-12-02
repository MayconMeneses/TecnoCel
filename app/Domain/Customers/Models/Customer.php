<?php

namespace App\Domain\Customers\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Cliente da loja (REQ-025). Escopo global + RLS; sem mass assignment: as Actions definem os campos.
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property string $name
 * @property string $phone
 * @property string $phone_digits
 * @property ?string $whatsapp_phone
 * @property ?string $notes
 * @property ?string $address
 * @property ?Carbon $anonymized_at
 * @property ?int $created_by_user_id
 * @property Carbon $created_at
 */
final class Customer extends Model
{
    use BelongsToStore;

    protected $table = 'customers';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** URLs usam o identificador publico (uuid), nao o sequencial. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
