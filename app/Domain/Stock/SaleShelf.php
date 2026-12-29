<?php

namespace App\Domain\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Prateleira da venda rapida (D-117): so itens com saldo, em abas que saem sozinhas da primeira palavra do nome
 * (carregador, fone, cabo), sem pedir categoria no cadastro. "Mais vendidos" conta as vendas nao anuladas de 90 dias.
 */
final class SaleShelf
{
    public const MAIS = 'mais-vendidos';

    public const TODOS = 'todos';

    public const APARELHOS = 'so-aparelhos';

    public const LIMITE = 60;

    private const TOPO = 12;

    private const ABAS = 12;

    private const DIAS = 90;

    /** @return array{tab: string, tabs: array<string, string>, items: Collection<int, StockItem>, more: int} */
    public function handle(string $aba, string $busca): array
    {
        $itens = StockItem::query()->whereNull('archived_at')->withSum('movements', 'quantity_delta')->get()
            ->filter(fn (StockItem $i): bool => $i->balance() > 0)
            ->sortBy(fn (StockItem $i): string => SuggestStockItems::normal($i->name).'|'.$i->id)->values();
        $mais = $this->maisVendidos($itens);
        $abas = [
            ...($mais->isEmpty() ? [] : [self::MAIS => 'Mais vendidos']),
            ...$this->grupos($itens),
            ...($itens->contains(fn (StockItem $i): bool => $i->kind === SaleKind::Device) ? [self::APARELHOS => 'Aparelhos'] : []),
            self::TODOS => 'Todos',
        ];
        $aba = isset($abas[$aba]) ? $aba : (string) array_key_first($abas);
        $busca = SuggestStockItems::normal(mb_substr($busca, 0, 80));
        $lista = match (true) {
            $busca !== '' => $itens->filter(fn (StockItem $i): bool => Str::containsAll(SuggestStockItems::normal($i->name.' '.$i->barcode.' '.$i->device_imei), explode(' ', $busca)))->values(),
            $aba === self::MAIS => $mais,
            $aba === self::TODOS => $itens,
            $aba === self::APARELHOS => $itens->filter(fn (StockItem $i): bool => $i->kind === SaleKind::Device)->values(),
            default => $itens->filter(fn (StockItem $i): bool => $i->kind !== SaleKind::Device && in_array($aba, self::palavras($i->name), true))->values(),
        };

        return ['tab' => $busca === '' ? $aba : '', 'tabs' => $abas, 'items' => $lista->take(self::LIMITE), 'more' => max(0, $lista->count() - self::LIMITE)];
    }

    /**
     * Uma aba para cada primeira palavra repetida em dois itens ou mais; as maiores entram, em ordem alfabetica.
     *
     * @param  Collection<int, StockItem>  $itens
     * @return array<string, string>
     */
    private function grupos(Collection $itens): array
    {
        $grupos = [];
        foreach ($itens as $i) {
            $chave = $i->kind === SaleKind::Device ? '' : (self::palavras($i->name)[0] ?? '');
            if (mb_strlen($chave) >= 2 && ! ctype_digit($chave)) {
                $grupos[$chave]['nome'] ??= Str::ucfirst(Str::lower(explode(' ', Str::squish($i->name))[0]));
                $grupos[$chave]['total'] = ($grupos[$chave]['total'] ?? 0) + 1;
            }
        }
        $grupos = array_filter($grupos, fn (array $g): bool => $g['total'] >= 2);
        uasort($grupos, fn (array $a, array $b): int => $b['total'] <=> $a['total']);
        $grupos = array_slice($grupos, 0, self::ABAS, true);
        ksort($grupos);

        return array_map(fn (array $g): string => $g['nome'], $grupos);
    }

    /**
     * @param  Collection<int, StockItem>  $itens
     * @return Collection<int, StockItem>
     */
    private function maisVendidos(Collection $itens): Collection
    {
        $vendidos = [];
        foreach (StoreSale::query()->whereNull('voided_at')->whereNotNull('stock_item_id')->where('sold_at', '>=', Carbon::now()->subDays(self::DIAS))->get(['stock_item_id', 'quantity']) as $v) {
            $vendidos[$v->stock_item_id] = ($vendidos[$v->stock_item_id] ?? 0) + $v->quantity;
        }

        return $itens->filter(fn (StockItem $i): bool => isset($vendidos[$i->id]))->sortByDesc(fn (StockItem $i): int => $vendidos[$i->id])->take(self::TOPO)->values();
    }

    /** @return list<string> palavras do nome, so letras e numeros, com o plural simples igualado ("fones" e "fone") */
    private static function palavras(string $nome): array
    {
        return array_values(array_filter(array_map(
            fn (string $p): string => (string) preg_replace(['/[^a-z0-9]/', '/(?<=[a-z]{3})s$/'], '', $p),
            explode(' ', SuggestStockItems::normal($nome)),
        ), fn (string $p): bool => $p !== ''));
    }
}
