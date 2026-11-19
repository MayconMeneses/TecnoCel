<?php

namespace App\Domain\Communication\Models;

use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Communication\Enums\ConsentSource;
use App\Domain\Identity\Models\User;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Linha do livro de consentimento (lote 4.1, REQ-034, LGPD). Somente insercao: o estado atual e a linha mais recente
 * por cliente, canal e finalidade; revogar e inserir "revoked". Sem mass assignment.
 *
 * @property int $id
 * @property int $store_id
 * @property int $customer_id
 * @property string $channel
 * @property ConsentPurpose $purpose
 * @property string $status
 * @property ConsentSource $source
 * @property ?string $consent_text_version
 * @property ?int $recorded_by_user_id
 * @property Carbon $occurred_at
 */
final class CommunicationConsent extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'communication_consents';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'purpose' => ConsentPurpose::class,
            'source' => ConsentSource::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
