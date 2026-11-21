<?php

namespace App\Domain\Stock\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Stock\Data\StockInput;
use App\Domain\Stock\Enums\MovementType;
use App\Domain\Stock\Models\StockMovement;
use App\Domain\Stock\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Ajuste do saldo (D-50): perda, quebra, furto ou contagem. So administrador (stock.adjust), com senha recente e
 * motivo; o saldo nunca fica negativo e aparelho fica entre 0 e 1. O livro guarda quem, quando e por que.
 */
class AdjustStock
{
    public function __construct(private readonly StockLedger $livro) {}

    public function handle(User $ator, int $itemId, string $delta, string $reason): StockMovement
    {
        return DB::transaction(function () use ($ator, $itemId, $delta, $reason): StockMovement {
            $item = $this->livro->lock($itemId);
            Gate::forUser($ator)->authorize('adjust', $item);
            if (! RecentPasswordConfirmation::isFresh()) {
                throw RecentPasswordRequiredException::make();
            }
            $erros = [];
            $quanto = StockInput::delta($delta, 'adjustDelta', $erros);
            $motivo = StockInput::reason($reason, 'adjustReason', $erros);
            if ($erros !== []) {
                throw ValidationException::withMessages($erros);
            }

            return $this->livro->record($item, MovementType::Adjustment, $quanto, $ator, motivo: $motivo, campo: 'adjustDelta');
        });
    }
}
