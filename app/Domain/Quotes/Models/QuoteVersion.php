<?php

namespace App\Domain\Quotes\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\SupportMode\SupportMasking;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Versao do orcamento da OS (secao 13, DB-009). Escopo global + RLS; sem mass assignment. Depois de enviada, o banco
 * recusa qualquer mudanca de valores (gatilho tg_quote_version_frozen). Nova alteracao relevante gera nova versao.
 *
 * @property int $id
 * @property int $store_id
 * @property int $service_order_id
 * @property int $number
 * @property QuoteStatus $status
 * @property Money $subtotal_amount
 * @property Money $discount_amount
 * @property ?int $discount_basis_points
 * @property Money $total_amount
 * @property ?string $notes
 * @property int $created_by_user_id
 * @property Carbon $created_at
 * @property ?Carbon $sent_at
 * @property ?int $sent_by_user_id
 * @property ?string $decision
 * @property ?Carbon $decided_at
 * @property ?int $decided_by_user_id
 * @property ?string $decision_channel
 * @property ?string $approved_by_name
 */
final class QuoteVersion extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_quote_versions';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'subtotal_amount' => MoneyCast::class,
            'discount_amount' => MoneyCast::class,
            'discount_basis_points' => 'integer',
            'total_amount' => MoneyCast::class,
            'created_at' => 'datetime',
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ServiceOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    /** @return HasMany<QuoteItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class, 'quote_version_id')->orderBy('position');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }

    /** @return Attribute<?string, never> quem aprovou, mascarado para o suporte sem "Dados dos clientes" (D-82) */
    protected function approvedByName(): Attribute
    {
        return Attribute::get(fn (?string $v) => SupportMasking::name($v));
    }
}
