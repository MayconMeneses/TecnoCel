<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Enums\WarrantyCoverage;
use App\Domain\Warranty\Models\WarrantyClaim;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Decisao de cobertura do retorno em garantia (lote 3.5, OS-D05, D-03): coberto ou nao coberto, com motivo de 10 a 500
 * caracteres, autor e hora. Exige warranty.coverage_decide e senha recente (REAUTH); sem view_all, so o tecnico
 * atribuido. Uma vez so e antes do conserto (recebido ou em diagnostico); o gatilho do banco garante o mesmo.
 */
class DecideWarrantyCoverage
{
    public function handle(User $ator, int $returnOrderId, string $coverage, string $reason): WarrantyClaim
    {
        return DB::transaction(function () use ($ator, $returnOrderId, $coverage, $reason): WarrantyClaim {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($returnOrderId);
            $veTudo = $ator->hasPermission(Permission::ServiceOrderViewAll);
            if ($os->store_id !== $ator->store_id || ! $ator->hasPermission(Permission::WarrantyCoverageDecide) || (! $veTudo && $os->assigned_technician_id !== $ator->id)) {
                throw new AuthorizationException('Você não tem permissão para decidir a cobertura.');
            }
            if (! RecentPasswordConfirmation::isFresh()) {
                throw RecentPasswordRequiredException::make();
            }
            $claim = WarrantyClaim::query()->where('service_order_id', $os->id)->firstOrFail();
            if ($claim->coverage !== null) {
                throw ValidationException::withMessages(['coverage' => 'A cobertura já foi decidida e não muda.']);
            }
            if (! in_array($os->status, [ServiceOrderStatus::Received, ServiceOrderStatus::InDiagnosis], true)) {
                throw ValidationException::withMessages(['coverage' => 'A cobertura só pode ser decidida antes do conserto.']);
            }
            $decisao = WarrantyCoverage::tryFrom($coverage);
            $motivo = trim((string) preg_replace('/\s+/u', ' ', $reason));
            $erros = [];
            if ($decisao === null) {
                $erros['coverage'] = 'Escolha coberto ou não coberto.';
            }
            if (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 500) {
                $erros['coverageReason'] = 'Explique a decisão (10 a 500 caracteres).';
            }
            if ($erros !== []) {
                throw ValidationException::withMessages($erros);
            }
            $claim->forceFill(['coverage' => $decisao, 'coverage_reason' => $motivo, 'decided_by_user_id' => $ator->id, 'decided_at' => Carbon::now()])->save();

            return $claim->refresh();
        });
    }
}
