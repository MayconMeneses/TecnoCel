<?php

namespace App\Domain\WhatsApp\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Mensagem de WhatsApp da loja (lotes 4.3 e 4.4): historico, situacao e idempotencia. A situacao so avanca; a mudanca
 * de queued para sending e condicional (um worker so). Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $customer_id
 * @property ?int $service_order_id
 * @property ?int $follow_up_id
 * @property int $template_id
 * @property string $kind
 * @property string $to_phone
 * @property string $idempotency_key
 * @property string $status
 * @property ?string $wamid
 * @property int $attempts
 * @property ?Carbon $next_attempt_at
 * @property ?string $error_code
 * @property ?string $error_message
 * @property ?string $cancel_reason
 */
final class WhatsAppMessage extends Model
{
    use BelongsToStore;

    protected $table = 'whatsapp_messages';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}
