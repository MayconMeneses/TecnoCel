<?php

namespace App\Domain\WhatsApp\Models;

use App\Domain\WhatsApp\Enums\TemplateCategory;
use App\Domain\WhatsApp\Enums\TemplatePurpose;
use App\Domain\WhatsApp\Enums\TemplateStatus;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Template de mensagem na conta WhatsApp da loja (REQ-032). O envio exige status Approved.
 *
 * @property int $id
 * @property int $store_id
 * @property int $whatsapp_account_id
 * @property TemplatePurpose $purpose
 * @property string $meta_name
 * @property string $language
 * @property TemplateCategory $category
 * @property TemplateStatus $status
 * @property ?string $meta_template_id
 * @property ?string $rejected_reason
 */
final class WhatsAppTemplate extends Model
{
    use BelongsToStore;

    protected $table = 'whatsapp_templates';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'purpose' => TemplatePurpose::class,
            'category' => TemplateCategory::class,
            'status' => TemplateStatus::class,
        ];
    }

    /** @return BelongsTo<WhatsAppAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsAppAccount::class, 'whatsapp_account_id');
    }

    public function isSendable(): bool
    {
        return $this->status === TemplateStatus::Approved;
    }
}
