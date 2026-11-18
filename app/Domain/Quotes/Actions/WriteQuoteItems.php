<?php

namespace App\Domain\Quotes\Actions;

use App\Domain\Quotes\Data\QuoteItemData;
use App\Domain\Quotes\Models\QuoteItem;

/** Passo interno: troca todas as linhas de um rascunho (o gatilho do banco barra versao que nao e rascunho). */
final class WriteQuoteItems
{
    /** @param  list<QuoteItemData>  $itens */
    public function handle(int $versaoId, array $itens): void
    {
        QuoteItem::query()->where('quote_version_id', $versaoId)->delete();
        foreach ($itens as $i => $item) {
            (new QuoteItem)->forceFill([
                'quote_version_id' => $versaoId,
                'position' => $i + 1,
                'kind' => $item->kind,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unitPrice,
            ])->save();
        }
    }
}
