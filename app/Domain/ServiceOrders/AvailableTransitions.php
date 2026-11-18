<?php

namespace App\Domain\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\TransitionRule;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * Quais acoes mostrar como botao: origem (e desfecho exigido), permissao e, sem view_all, ser o tecnico atribuido. So
 * para exibir; a autoridade continua sendo o motor TransitionServiceOrder, que refaz tudo e ainda confere motivo,
 * tecnico, pagamento confirmado e versao. Um teste compara esta lista com o que o motor aceita.
 */
final class AvailableTransitions
{
    /**
     * @param  list<ServiceOrderTransition>  $acoes
     * @return list<ServiceOrderTransition>
     */
    public static function among(User $ator, ServiceOrder $os, array $acoes): array
    {
        return array_values(array_filter($acoes, fn (ServiceOrderTransition $a): bool => self::permite($ator, $os, ServiceOrderTransitions::for($a))));
    }

    private static function permite(User $ator, ServiceOrder $os, TransitionRule $regra): bool
    {
        if ($ator->store_id !== $os->store_id || ! in_array($os->status, $regra->from, true)) {
            return false;
        }
        if ($regra->requiresOutcome !== null && $os->outcome !== $regra->requiresOutcome) {
            return false;
        }
        $temPermissao = array_filter($regra->permissions, fn (Permission $p): bool => $ator->hasPermission($p)) !== [];

        return $temPermissao && ($ator->hasPermission(Permission::ServiceOrderViewAll) || $os->assigned_technician_id === $ator->id);
    }
}
