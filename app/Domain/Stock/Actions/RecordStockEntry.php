<?php

namespace App\Domain\Stock\Actions;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Data\StockInput;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockMovement;
use App\Domain\Stock\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Entrada de mercadoria num item que ja existe (D-50). O custo informado passa a ser o custo do item. Entrada num item
 * arquivado o reativa (ex.: aparelho vendido que volta para a loja). A compra nao e despesa: o custo entra no lucro
 * quando o item e vendido.
 */
class RecordStockEntry
{
    public function __construct(private readonly StockLedger $livro) {}

    public function handle(User $ator, int $itemId, string $quantity, string $unitCost): StockMovement
    {
        return DB::transaction(function () use ($ator, $itemId, $quantity, $unitCost): StockMovement {
            $item = $this->livro->lock($itemId);
            Gate::forUser($ator)->authorize('record', $item);
            $erros = [];
            $qtd = $item->kind === SaleKind::Device ? 1 : StockInput::quantity($quantity, 'entryQuantity', $erros);
            $custo = StockInput::money($unitCost, 'entryCost', $erros, true);
            if ($erros !== []) {
                throw ValidationException::withMessages($erros);
            }
            $mov = $this->livro->record($item, MovementType::Entry, $qtd, $ator, $custo, campo: 'entryQuantity');
            $mudancas = [];
            if ($custo !== null) {
                $mudancas['unit_cost'] = $custo;
            }
            if ($item->archived_at !== null) {
                $mudancas['archived_at'] = null;
                $mudancas['removed_at'] = null;
            }
            if ($mudancas !== []) {
                $item->forceFill($mudancas)->save();
            }

            return $mov;
        });
    }
}
