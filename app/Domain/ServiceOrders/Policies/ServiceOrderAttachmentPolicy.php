<?php

namespace App\Domain\ServiceOrders\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;

/**
 * Anexos da OS (PERMISSIONS_MATRIX secao 5): anexar e remover exigem attachment.upload, ver e baixar exigem
 * attachment.view, sempre em OS que o usuario pode ver (tecnico so nas atribuidas a ele). A remocao reaproveita
 * attachment.upload (a matriz nao tem permissao propria de remocao).
 */
final class ServiceOrderAttachmentPolicy
{
    public function create(User $ator, ServiceOrder $os): bool
    {
        return $ator->store_id === $os->store_id
            && $ator->hasPermission(Permission::AttachmentUpload)
            && $ator->can('view', $os);
    }

    public function view(User $ator, ServiceOrderAttachment $anexo): bool
    {
        return $ator->store_id === $anexo->store_id
            && $ator->hasPermission(Permission::AttachmentView)
            && $ator->can('view', $anexo->order);
    }

    public function delete(User $ator, ServiceOrderAttachment $anexo): bool
    {
        return $ator->store_id === $anexo->store_id
            && $ator->hasPermission(Permission::AttachmentUpload)
            && $ator->can('view', $anexo->order);
    }
}
