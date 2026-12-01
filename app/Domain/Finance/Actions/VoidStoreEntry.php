<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Credit\Actions\CloseDebtOnSaleVoid;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\StockLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Anula uma despesa ou venda lancada errado (D-42, T-11): grava quem, quando e o motivo; a linha continua no livro e a
 * anulacao conta na data dela (mes fechado nao muda). Exige expense.void ou sale.void e senha recente. Trava a linha:
 * duas anulacoes simultaneas nao passam (o gatilho do banco tambem recusa a segunda). Outra loja responde 404. Venda que
 * saiu do estoque devolve a quantidade na mesma transacao (D-50; o banco aceita uma devolucao por venda).
 */
class VoidStoreEntry
{
    public function __construct(private readonly StockLedger $livro) {}

    /** @param  class-string<StoreExpense|StoreSale>  $modelo */
    public function handle(User $ator, string $modelo, int $id, string $reason): StoreExpense|StoreSale
    {
        return DB::transaction(function () use ($ator, $modelo, $id, $reason): StoreExpense|StoreSale {
            $linha = $modelo::query()->lockForUpdate()->findOrFail($id);
            Gate::forUser($ator)->authorize('void', $linha);
            if (! RecentPasswordConfirmation::isFresh()) {
                throw RecentPasswordRequiredException::make();
            }
            $motivo = trim((string) preg_replace('/\s+/u', ' ', $reason));
            if (mb_strlen($motivo) < 2 || mb_strlen($motivo) > 200) {
                throw ValidationException::withMessages(['voidReason' => 'Informe o motivo da anulação (2 a 200 caracteres).']);
            }
            if ($linha->voided_at !== null) {
                throw ValidationException::withMessages(['voidReason' => 'Este lançamento já foi anulado.']);
            }
            if ($linha instanceof StoreSale) {
                app(CloseDebtOnSaleVoid::class)->handle($linha);   // D-72: fiado recebido ou de carrinho barra a anulacao
            }
            $linha->forceFill(['voided_at' => Carbon::now(), 'voided_by_user_id' => $ator->id, 'voided_reason' => $motivo])->save();
            if ($linha instanceof StoreSale && $linha->stock_item_id !== null) {
                $item = $this->livro->lock($linha->stock_item_id);
                $this->livro->record($item, MovementType::SaleVoid, $linha->quantity, $ator, vendaId: $linha->id, campo: 'voidReason');
            }

            return $linha->refresh();
        });
    }
}
