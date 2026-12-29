<?php

namespace App\Domain\Stock;

use App\Domain\Stock\Models\StockItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sugestoes da pesquisa na venda (D-115): itens do tipo escolhido, com saldo, que tem todas as palavras digitadas no nome,
 * no codigo ou no IMEI. Sem diferenca de acento nem de maiuscula; quem comeca com o texto vem antes.
 */
final class SuggestStockItems
{
    public const LIMITE = 8;

    /** @return Collection<int, StockItem> */
    public function handle(string $tipo, string $texto): Collection
    {
        $busca = self::normal(mb_substr($texto, 0, 80));
        if ($busca === '') {
            return collect();
        }
        $palavras = explode(' ', $busca);
        $achados = StockItem::query()->where('kind', $tipo)->whereNull('archived_at')->get(['id', 'name', 'barcode', 'device_imei'])
            ->filter(fn (StockItem $i): bool => Str::containsAll(self::normal($i->name.' '.$i->barcode.' '.$i->device_imei), $palavras))
            ->pluck('id')->all();
        if ($achados === []) {
            return collect();
        }

        return StockItem::query()->whereIn('id', $achados)->withSum('movements', 'quantity_delta')->get()
            ->filter(fn (StockItem $i): bool => $i->balance() > 0)
            ->sortBy(fn (StockItem $i): string => (str_starts_with(self::normal($i->name), $busca) ? '0' : '1').self::normal($i->name))
            ->take(self::LIMITE)->values();
    }

    public static function normal(string $texto): string
    {
        return Str::squish(Str::lower(Str::ascii($texto)));
    }
}
