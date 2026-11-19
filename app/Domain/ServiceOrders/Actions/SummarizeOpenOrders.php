<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\Gate;

/**
 * Resumo do fluxo para o painel (D-35): quantas OS abertas estao em cada etapa, do recebimento a retirada, com a
 * mesma visibilidade da lista (tecnico so as atribuidas a ele) e, para quem atribui, quantas estao sem tecnico.
 * So leitura; a loja vem do contexto da sessao (BelongsToStore).
 */
final class SummarizeOpenOrders
{
    /** Etapas abertas na ordem do fluxo. */
    public const ETAPAS = [S::Received, S::InDiagnosis, S::AwaitingApproval, S::AwaitingPart, S::InRepair, S::ReadyForPickup];

    /** @return array{etapas: list<array{etapa: S, total: int}>, sem_tecnico: ?int} */
    public function handle(User $ator): array
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $abertas = ServiceOrder::query()
            ->whereIn('status', array_map(fn (S $s): string => $s->value, self::ETAPAS))
            ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn ($q) => $q->where('assigned_technician_id', $ator->id))
            ->get(['status', 'assigned_technician_id']);
        $porStatus = $abertas->countBy(fn (ServiceOrder $o): string => $o->status->value);

        return [
            'etapas' => array_map(fn (S $s): array => ['etapa' => $s, 'total' => (int) ($porStatus[$s->value] ?? 0)], self::ETAPAS),
            'sem_tecnico' => $ator->hasPermission(Permission::ServiceOrderAssign)
                ? $abertas->filter(fn (ServiceOrder $o): bool => $o->assigned_technician_id === null)->count()
                : null,
        ];
    }
}
