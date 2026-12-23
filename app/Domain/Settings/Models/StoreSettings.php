<?php

namespace App\Domain\Settings\Models;

use App\Domain\ServiceOrders\Labels\LabelSize;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Configuracao da loja (DB-M04): uma linha por loja, chave primaria store_id. Escopo global + RLS.
 *
 * @property int $store_id
 * @property ?string $trade_name
 * @property ?string $legal_name
 * @property ?string $tax_id
 * @property ?string $phone
 * @property ?string $address
 * @property int $contractual_warranty_days
 * @property ?string $warranty_terms_text
 * @property int $warranty_terms_version
 * @property bool $whatsapp_after_sales_enabled
 * @property ?LabelSize $order_label_size
 * @property ?string $pix_key
 * @property ?string $pix_merchant_name
 * @property ?string $pix_merchant_city
 * @property ?Carbon $updated_at
 */
final class StoreSettings extends Model
{
    use BelongsToStore;

    protected $table = 'store_settings';

    protected $primaryKey = 'store_id';

    public $incrementing = false;

    public const CREATED_AT = null;

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['whatsapp_after_sales_enabled' => 'boolean', 'order_label_size' => LabelSize::class];
    }
}
