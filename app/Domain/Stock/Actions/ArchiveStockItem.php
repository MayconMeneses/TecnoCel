<?php

namespace App\Domain\Stock\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\StockLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Arquiva o item que a loja nao trabalha mais (D-50). So com saldo zero; nada e apagado e o historico fica (auditoria, D-55). */
class ArchiveStockItem
{
    public function __construct(private readonly StockLedger $livro, private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $itemId): StockItem
    {
        return DB::transaction(function () use ($ator, $itemId): StockItem {
            $item = $this->livro->lock($itemId);
            Gate::forUser($ator)->authorize('record', $item);
            if ($this->livro->balance($item) !== 0) {
                throw ValidationException::withMessages(['archive' => 'Só dá para arquivar com o estoque zerado. Venda ou ajuste o saldo antes.']);
            }
            if ($item->archived_at === null) {
                $item->forceFill(['archived_at' => Carbon::now()])->save();
                $this->auditoria->handle($ator, AuditAction::StockItemArchived, $item->id, $item->public_id, $item->name, [], ['archived_at' => $item->archived_at]);
            }

            return $item->refresh();
        });
    }
}
