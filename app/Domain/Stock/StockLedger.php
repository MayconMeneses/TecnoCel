<?php

namespace App\Domain\Stock;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\Models\StockMovement;
use App\Domain\SupportMode\SupportAccess;
use App\Support\Money\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Unico lugar que grava no livro de estoque (D-50). Chamado dentro da transacao da Action: trava a linha do item
 * (FOR UPDATE), soma o saldo e so grava se o resultado ficar entre 0 e o teto (1 para aparelho). Duas vendas da ultima
 * unidade ao mesmo tempo esperam uma pela outra, e a segunda ve o saldo zerado.
 */
final class StockLedger
{
    public function lock(int $itemId): StockItem
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('StockLedger precisa de transacao.');
        }

        return StockItem::query()->lockForUpdate()->findOrFail($itemId);
    }

    public function balance(StockItem $item): int
    {
        return (int) StockMovement::query()->where('stock_item_id', $item->id)->sum('quantity_delta');
    }

    /** Recusa a saida maior que o saldo (item ja travado por lock()). */
    public function assertAvailable(StockItem $item, int $quantidade, string $campo = 'quantity'): void
    {
        $saldo = $this->balance($item);
        if ($saldo < $quantidade) {
            throw ValidationException::withMessages([$campo => $this->falta($item, $saldo)]);
        }
    }

    /** Grava o movimento no item ja travado por lock(). */
    public function record(StockItem $item, MovementType $tipo, int $delta, User $ator, ?Money $custo = null, ?string $motivo = null, ?int $vendaId = null, string $campo = 'quantity', ?int $custoDaOsId = null): StockMovement
    {
        if ($delta < 0) {
            $this->assertAvailable($item, -$delta, $campo);
        }
        if ($item->kind === SaleKind::Device && $this->balance($item) + $delta > 1) {
            throw ValidationException::withMessages([$campo => 'Este aparelho já está no estoque: cada aparelho é uma unidade.']);
        }
        $mov = (new StockMovement)->forceFill([
            'store_id' => $item->store_id,
            'stock_item_id' => $item->id,
            'type' => $tipo,
            'quantity_delta' => $delta,
            'unit_cost' => $custo,
            'reason' => $motivo,
            'store_sale_id' => $vendaId,
            'service_order_cost_id' => $custoDaOsId,
            'recorded_by_user_id' => $ator->id,
            // Modo Suporte (D-85): o livro mostra o e-mail de quem do suporte fez o movimento.
            'support_session_id' => $ator->isSupport() ? app(SupportAccess::class)->sessionId() : null,
            'occurred_at' => Carbon::now(),
        ]);
        $mov->save();
        // D-118: unidade que volta (venda ou custo da OS anulado, nova entrada) traz de volta o produto apagado.
        if ($delta > 0 && $item->removed_at !== null) {
            $item->forceFill(['archived_at' => null, 'removed_at' => null])->save();
        }

        return $mov;
    }

    private function falta(StockItem $item, int $saldo): string
    {
        return $saldo === 0
            ? "Sem estoque de {$item->name}."
            : "Estoque insuficiente de {$item->name}: há {$saldo}.";
    }
}
