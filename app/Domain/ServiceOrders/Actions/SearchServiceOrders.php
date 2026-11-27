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
 * Busca por protocolo ("12/26" acha a OS 12 de 2026; so o numero acha esse numero em qualquer ano), cliente (nome ou telefone), IMEI e filtro de status. O filtro de visibilidade e aplicado
 * no servidor, antes de qualquer criterio de busca.
 */
class SearchServiceOrders
{
    /** @return Paginator<int, ServiceOrder> */
    public function handle(User $ator, string $busca = '', ?string $status = null, ?int $customerId = null, int $porPagina = 15, bool $semTecnico = false): Paginator
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $busca = trim($busca);
        // Telefone, IMEI e numero so quando o texto nao tem letras: "Maria 2" procura o nome, nao a OS 2 nem telefones com 2.
        $protocolo = self::protocolo($busca);
        // Protocolo ("12/26") procura so a OS daquele numero e ano: os digitos nao viram busca de telefone.
        $digitos = $protocolo !== null || preg_match('/\p{L}/u', $busca) === 1 ? '' : (string) preg_replace('/\D+/', '', $busca);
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
            ->when($busca !== '', function ($q) use ($like, $digitos, $protocolo): void {
                $q->where(function ($w) use ($like, $digitos, $protocolo): void {
                    $w->whereHas('customer', function ($c) use ($like, $digitos): void {
                        $c->where('name', 'ilike', $like);
                        if ($digitos !== '') {
                            $c->orWhere('phone_digits', 'like', '%'.$digitos.'%');
                        }
                    });
                    if ($protocolo !== null) {
                        $w->orWhere(fn ($o) => $o->where('number', $protocolo[0])->where('number_year', $protocolo[1]));
                    } elseif ($digitos !== '') {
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

    /**
     * "12/26" ou "012/2026" vira [12, 2026]; qualquer outro texto, null.
     *
     * @return array{0: int, 1: int}|null
     */
    private static function protocolo(string $busca): ?array
    {
        if (preg_match('#^0*(\d{1,9})\s*/\s*(\d{2}|\d{4})$#', $busca, $m) !== 1) {
            return null;
        }
        $ano = (int) $m[2];

        return [(int) $m[1], $ano < 100 ? 2000 + $ano : $ano];
    }
}
