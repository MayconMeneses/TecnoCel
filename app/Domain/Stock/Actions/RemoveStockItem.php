<?php

namespace App\Domain\Stock\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Apagar um produto do estoque (D-118): so administrador, com a senha recente. O que restava sai por ajuste, o codigo de
 * barras fica livre e o item some das telas. A linha continua no banco porque vendas, ordens e o livro apontam para ela.
 */
final class RemoveStockItem
{
    public function __construct(private readonly StockLedger $livro, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $itemId): StockItem
    {
        return DB::transaction(function () use ($ator, $itemId): StockItem {
            $item = $this->livro->lock($itemId);
            Gate::forUser($ator)->authorize('remove', $item);
            if (! RecentPasswordConfirmation::isFresh()) {
                throw RecentPasswordRequiredException::make();
            }
            if ($item->removed_at !== null) {
                return $item;
            }
            $saldo = $this->livro->balance($item);
            if ($saldo > 0) {
                $this->livro->record($item, MovementType::Adjustment, -$saldo, $ator, motivo: 'Produto apagado do estoque');
            }
            $agora = Carbon::now();
            $item->forceFill(['archived_at' => $item->archived_at ?? $agora, 'removed_at' => $agora, 'barcode' => null])->save();
            $this->auditoria->handle($ator, AuditAction::StockItemRemoved, $item->id, $item->public_id, $item->name, [], ['balance' => $saldo]);

            return $item->refresh();
        });
    }
}
