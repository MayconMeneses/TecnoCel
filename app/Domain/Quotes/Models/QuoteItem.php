<?php

namespace App\Domain\Quotes\Models;

use App\Domain\Quotes\Enums\QuoteItemKind;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

/**
 * Linha (servico ou peca) de uma versao do orcamento. line_total e coluna gerada pelo banco (quantidade x preco).
 * So muda enquanto a versao e rascunho (gatilho tg_quote_item_frozen).
 *
 * @property int $id
 * @property int $store_id
 * @property int $quote_version_id
 * @property int $position
 * @property QuoteItemKind $kind
 * @property string $description
 * @property int $quantity
 * @property Money $unit_price
 * @property Money $line_total
 */
final class QuoteItem extends Model
{
    use BelongsToStore;

    public $timestamps = false;

    protected $table = 'service_order_quote_items';

    protected $guarded = ['*'];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'kind' => QuoteItemKind::class,
            'quantity' => 'integer',
            'position' => 'integer',
            'unit_price' => MoneyCast::class,
            'line_total' => MoneyCast::class,
        ];
    }
}
