<?php

namespace App\Domain\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Itens que a loja ja cadastrou e podem ser o que esta sendo digitado no cadastro (D-116), mesmo zerados ou arquivados.
 * Peca e acessorio: pelo nome ou pelo codigo de barras. Aparelho: so pelo IMEI, porque cada um e unico.
 */
final class KnownStockItems
{
    public const LIMITE = 5;

    private const MINIMO = 3;

    /** @return Collection<int, StockItem> */
    public function handle(string $tipo, string $nome, string $codigo, string $imei): Collection
    {
        if ($tipo === SaleKind::Device->value) {
            $imei = (string) preg_replace('/\D+/', '', $imei);

            return $imei === '' ? collect() : $this->comSaldo(StockItem::query()->where('device_imei', $imei)->pluck('id')->all());
        }
        $busca = SuggestStockItems::normal(mb_substr($nome, 0, 200));
        $palavras = explode(' ', $busca);
        $codigo = trim($codigo);
        $ids = StockItem::query()->where('kind', '<>', SaleKind::Device->value)->whereNull('removed_at')->get(['id', 'kind', 'name', 'barcode'])
            ->filter(fn (StockItem $i): bool => ($codigo !== '' && $i->barcode === $codigo)
                || ($i->kind->value === $tipo && mb_strlen($busca) >= self::MINIMO && Str::containsAll(SuggestStockItems::normal($i->name), $palavras)))
            ->sortBy(fn (StockItem $i): string => match (true) {
                $i->barcode === $codigo && $codigo !== '' => '0',
                SuggestStockItems::normal($i->name) === $busca => '1',
                str_starts_with(SuggestStockItems::normal($i->name), $busca) => '2',
                default => '3',
            }.SuggestStockItems::normal($i->name))
            ->take(self::LIMITE)->pluck('id')->all();

        return $this->comSaldo($ids);
    }

    /** Mesmo tipo e mesmo nome, sem contar acento, maiuscula e espaco: antes de gravar outro, a tela pergunta. */
    public function sameName(string $tipo, string $nome): bool
    {
        $busca = SuggestStockItems::normal($nome);

        return $busca !== '' && $tipo !== SaleKind::Device->value
            && StockItem::query()->where('kind', $tipo)->whereNull('removed_at')->get(['id', 'name'])->contains(fn (StockItem $i): bool => SuggestStockItems::normal($i->name) === $busca);
    }

    /**
     * @param  array<array-key, mixed>  $ids
     * @return Collection<int, StockItem>
     */
    private function comSaldo(array $ids): Collection
    {
        return $ids === [] ? collect() : StockItem::query()->whereIn('id', $ids)->withSum('movements', 'quantity_delta')->get()
            ->sortBy(fn (StockItem $i): int|string|false => array_search($i->id, $ids, true))->values();
    }
}
