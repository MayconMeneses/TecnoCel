<?php

namespace App\Domain\WhatsApp\Models;

use App\Domain\WhatsApp\Enums\AccountStatus;
use App\Domain\WhatsApp\Enums\QualityRating;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Conta WhatsApp (Cloud API) de uma loja (REQ-032, SEC-M02). Escopo global + RLS; sem mass assignment.
 * O token de acesso e cifrado pelo cast encrypted, fica em $hidden (fora de toArray/JSON) e nunca entra em log:
 * __debugInfo e __toString tambem o omitem.
 *
 * @property int $id
 * @property int $store_id
 * @property string $waba_id
 * @property string $phone_number_id
 * @property ?string $display_phone
 * @property string $access_token
 * @property ?Carbon $token_expires_at
 * @property AccountStatus $status
 * @property QualityRating $quality_rating
 * @property ?string $messaging_limit
 * @property bool $real_sending_enabled
 */
final class WhatsAppAccount extends Model
{
    use BelongsToStore;

    protected $table = 'whatsapp_accounts';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @var list<string> */
    protected $hidden = ['access_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'status' => AccountStatus::class,
            'quality_rating' => QualityRating::class,
            'real_sending_enabled' => 'boolean',
        ];
    }

    /** @return HasMany<WhatsAppTemplate, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class, 'whatsapp_account_id');
    }

    /** Conta apta a enviar: conectada e sem qualidade vermelha (docs/WHATSAPP_INTEGRATION.md secao 8). */
    public function canSend(): bool
    {
        return $this->status === AccountStatus::Active && $this->quality_rating !== QualityRating::Red;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'store_id' => $this->store_id, 'phone_number_id' => $this->phone_number_id];
    }

    public function __toString(): string
    {
        return 'WhatsAppAccount#'.$this->id;
    }
}
