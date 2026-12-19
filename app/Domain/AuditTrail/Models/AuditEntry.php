<?php

namespace App\Domain\AuditTrail\Models;

use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\Models\SupportSessionRecord;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Registro de alteracao de cadastro (D-55), somente leitura no app: grava so o RecordAuditEntry.
 *
 * @property int $id
 * @property int $store_id
 * @property int $user_id
 * @property AuditAction $action
 * @property string $subject_type
 * @property ?int $subject_id
 * @property ?string $subject_public_id
 * @property ?string $subject_label
 * @property array<string, mixed> $changes
 * @property Carbon $occurred_at
 */
final class AuditEntry extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'audit_entries';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<SupportSessionRecord, $this> sessao de suporte de quem fez (D-85) */
    public function supportSession(): BelongsTo
    {
        return $this->belongsTo(SupportSessionRecord::class, 'support_session_id');
    }

    /** Quem fez: o nome do usuario, ou "Suporte (e-mail)" quando foi o suporte do Master. */
    public function authorName(): ?string
    {
        return $this->supportSession?->actorName() ?? $this->user?->name;
    }

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
