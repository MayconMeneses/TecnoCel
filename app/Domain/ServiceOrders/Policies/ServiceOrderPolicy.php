<?php

namespace App\Domain\ServiceOrders\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/**
 * OS da propria loja (PERMISSIONS_MATRIX secao 5). Ver tudo vale para quem tem view_all; so quem tem view_assigned
 * ve apenas as OS atribuidas a si (a atribuicao chega no lote 2.4: ate la o tecnico nao ve OS sem tecnico).
 * Consulta so Permission, nunca o nome do papel.
 */
final class ServiceOrderPolicy
{
    public function viewAny(User $ator): bool
    {
        return $ator->hasPermission(Permission::ServiceOrderViewAll) || $ator->hasPermission(Permission::ServiceOrderViewAssigned);
    }

    public function view(User $ator, ServiceOrder $alvo): bool
    {
        if ($ator->store_id !== $alvo->store_id) {
            return false;
        }
        if ($ator->hasPermission(Permission::ServiceOrderViewAll)) {
            return true;
        }

        return $ator->hasPermission(Permission::ServiceOrderViewAssigned)
            && $alvo->assigned_technician_id !== null
            && $alvo->assigned_technician_id === $ator->id;
    }

    public function create(User $ator): bool
    {
        return $ator->hasPermission(Permission::ServiceOrderCreate);
    }

    /** Atribuir ou trocar o tecnico responsavel (service_order.assign); so OS da propria loja. */
    public function assign(User $ator, ServiceOrder $alvo): bool
    {
        return $ator->store_id === $alvo->store_id && $ator->hasPermission(Permission::ServiceOrderAssign);
    }

    /** Marcar ou remarcar a entrega (D-77): quem abre OS no balcao (service_order.create) e ve esta OS. */
    public function scheduleDelivery(User $ator, ServiceOrder $alvo): bool
    {
        return $this->view($ator, $alvo) && $ator->hasPermission(Permission::ServiceOrderCreate);
    }

    /** Criar ou cancelar o link do cliente (D-99): quem atende no balcao e ve esta OS e o telefone do cliente. */
    public function shareTracking(User $ator, ServiceOrder $alvo): bool
    {
        return $this->view($ator, $alvo) && $ator->hasPermission(Permission::ServiceOrderCreate) && $ator->hasPermission(Permission::ServiceOrderViewAll);
    }

    /** Imprimir o comprovante de entrada e colher a assinatura (D-101): mesma regra do link, traz nome e telefone. */
    public function intakeReceipt(User $ator, ServiceOrder $alvo): bool
    {
        return $this->shareTracking($ator, $alvo);
    }

    /** Registrar diagnostico: diagnosis.record e, sem view_all, ser o tecnico atribuido a esta OS (TEC*). */
    public function recordDiagnosis(User $ator, ServiceOrder $alvo): bool
    {
        return $ator->store_id === $alvo->store_id
            && $ator->hasPermission(Permission::DiagnosisRecord)
            && ($ator->hasPermission(Permission::ServiceOrderViewAll) || $alvo->assigned_technician_id === $ator->id);
    }
}
