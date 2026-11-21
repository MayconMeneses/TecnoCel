<?php

namespace App\Domain\Stock\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Imei;
use App\Domain\Stock\Barcode;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Support\Facades\Gate;

/**
 * Identifica o item pelo codigo lido (D-50): digitado ou pelo leitor USB/Bluetooth, que funciona como teclado e termina
 * com Enter. Codigo de barras da peca ou acessorio, ou IMEI do aparelho (o codigo da caixa do celular). Igualdade exata,
 * so na loja do contexto; o codigo e so um identificador, nunca muda preco nem quantidade.
 */
class FindStockItemByCode
{
    public function handle(User $ator, string $lido): ?StockItem
    {
        Gate::forUser($ator)->authorize('viewAny', StockItem::class);
        $codigo = Barcode::normalize($lido);
        if ($codigo === null) {
            return null;
        }
        $item = StockItem::query()->where('barcode', $codigo)->first();
        if ($item !== null) {
            return $item;
        }
        $imei = Imei::normalize($codigo);

        return $imei === null ? null : StockItem::query()->where('device_imei', $imei)->first();
    }
}
