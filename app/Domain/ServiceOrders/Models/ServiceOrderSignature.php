<?php

namespace App\Domain\ServiceOrders\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Assinatura do cliente no comprovante de entrada (D-101), uma por OS. A imagem fica criptografada (AttachmentCipher) e
 * nunca sai em lista nem em JSON; so o PDF do comprovante a mostra.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property ?string $signer_name
 * @property ?string $signature_sealed
 * @property string $signature_sha256
 * @property int $recorded_by_user_id
 * @property Carbon $signed_at
 * @property ?Carbon $purged_at
 */
final class ServiceOrderSignature extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_signatures';

    protected $guarded = ['*'];

    protected $hidden = ['signature_sealed'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['signed_at' => 'datetime', 'purged_at' => 'datetime'];
    }
}
