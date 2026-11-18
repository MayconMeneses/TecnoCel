<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;

/**
 * Lista paginada das OS que o ator pode ver: todas da loja (view_all) ou so as atribuidas a ele (view_assigned).
 * Busca por protocolo, cliente (nome ou telefone), IMEI e filtro de status. O filtro de visibilidade e aplicado
 * no servidor, antes de qualquer criterio de busca.
 */
class SearchServiceOrders
{
    /** @return Paginator<int, ServiceOrder> */
    public function handle(User $ator, string $busca = '', ?string $status = null, ?int $customerId = null, int $porPagina = 15, bool $semTecnico = false): Paginator
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $busca = trim($busca);
        $digitos = (string) preg_replace('/\D+/', '', $busca);
        $like = '%'.addcslashes($busca, '\\%_').'%';
        $statusValido = $status === null ? null : ServiceOrderStatus::tryFrom($status);
        // Fila "sem tecnico" (lote 2.4): so para quem atribui; OS encerrada sem tecnico (cancelada em recebido) fica de fora.
        $semTecnico = $semTecnico && $ator->hasPermission(Permission::ServiceOrderAssign);

        return ServiceOrder::query()
            ->with(['customer', 'technician'])
            ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn ($q) => $q->where('assigned_technician_id', $ator->id))
            ->when($semTecnico, fn ($q) => $q->whereNull('assigned_technician_id')->whereNotIn('status', [ServiceOrderStatus::Cancelled->value, ServiceOrderStatus::Delivered->value]))
            ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
            ->when($statusValido !== null, fn ($q) => $q->where('status', $statusValido?->value))
            ->when($busca !== '', function ($q) use ($like, $digitos): void {
                $q->where(function ($w) use ($like, $digitos): void {
                    $w->whereHas('customer', function ($c) use ($like, $digitos): void {
                        $c->where('name', 'ilike', $like);
                        if ($digitos !== '') {
                            $c->orWhere('phone_digits', 'like', '%'.$digitos.'%');
                        }
                    });
                    if ($digitos !== '') {
                        $w->orWhere('device_imei', 'like', '%'.$digitos.'%');
                        if (strlen($digitos) <= 9) {
                            $w->orWhere('number', (int) $digitos);
                        }
                    }
                });
            })
            ->orderByDesc('received_at')->orderByDesc('id')
            ->simplePaginate($porPagina);
    }
}
