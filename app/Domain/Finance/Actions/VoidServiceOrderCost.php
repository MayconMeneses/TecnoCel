<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Anula um custo lancado errado (T-11, FINANCIAL_RULES secao 5): grava quem, quando e o motivo; a linha continua no
 * livro e o certo e lancado de novo. Exige cost.void e senha recente (REAUTH). Trava a linha: duas anulacoes
 * simultaneas nao passam (o gatilho do banco tambem recusa a segunda).
 */
class VoidServiceOrderCost
{
    public function handle(User $ator, int $costId, string $reason): ServiceOrderCost
    {
        return DB::transaction(function () use ($ator, $costId, $reason): ServiceOrderCost {
            $custo = ServiceOrderCost::query()->lockForUpdate()->findOrFail($costId);
            Gate::forUser($ator)->authorize('void', $custo);
            if (! RecentPasswordConfirmation::isFresh()) {
                throw RecentPasswordRequiredException::make();
            }
            $motivo = trim((string) preg_replace('/\s+/u', ' ', $reason));
            if (mb_strlen($motivo) < 2 || mb_strlen($motivo) > 200) {
                throw ValidationException::withMessages(['voidReason' => 'Informe o motivo da anulação (2 a 200 caracteres).']);
            }
            if ($custo->voided_at !== null) {
                throw ValidationException::withMessages(['voidReason' => 'Este custo já foi anulado.']);
            }
            $custo->forceFill(['voided_at' => Carbon::now(), 'voided_by_user_id' => $ator->id, 'voided_reason' => $motivo])->save();

            return $custo->refresh();
        });
    }
}
