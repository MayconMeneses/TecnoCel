<?php

namespace App\Domain\Warranty\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Models\Warranty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;

/**
 * Aba Garantias (D-66): as OS entregues com garantia que o ator pode ver (todas da loja ou so as atribuidas a ele, como
 * na lista de OS), da entrega mais recente para a mais antiga. Pesquisa pelo protocolo ("123/26" acha a OS 123 de 2026),
 * pelo nome do cliente ou pelo aparelho: cada palavra precisa aparecer no nome, na marca ou no modelo ("maria a15",
 * "samsung a15"). Texto so com numeros procura o numero da OS ou o telefone. Visibilidade aplicada antes da busca.
 */
final class SearchWarranties
{
    /** @return Paginator<int, ServiceOrder> */
    public function handle(User $ator, string $busca = '', int $porPagina = 15): Paginator
    {
        abort_unless($ator->hasPermission(Permission::WarrantyView), 403);
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $busca = trim(mb_substr($busca, 0, 120));
        $protocolo = SearchServiceOrders::protocolo($busca);
        $temLetra = preg_match('/\p{L}/u', $busca) === 1;
        $digitos = $protocolo !== null || $temLetra ? '' : (string) preg_replace('/\D+/', '', $busca);
        $palavras = $protocolo !== null ? [] : array_values(array_filter(preg_split('/\s+/u', $busca) ?: [], fn (string $p): bool => $p !== ''));

        return ServiceOrder::query()
            ->with('customer')
            ->whereIn('id', Warranty::query()->select('service_order_id'))
            ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn (Builder $q) => $q->where('assigned_technician_id', $ator->id))
            ->when($protocolo !== null, fn (Builder $q) => $q->where('number', $protocolo[0] ?? 0)->where('number_year', $protocolo[1] ?? 0))
            ->when($digitos !== '', function (Builder $q) use ($digitos): void {
                $q->where(function (Builder $w) use ($digitos): void {
                    $w->whereHas('customer', fn (Builder $c) => $c->where('phone_digits', 'like', '%'.$digitos.'%'));
                    if (strlen($digitos) <= 9) {
                        $w->orWhere('number', (int) $digitos);
                    }
                });
            })
            ->when($protocolo === null && $digitos === '' && $palavras !== [], function (Builder $q) use ($palavras): void {
                foreach ($palavras as $palavra) {
                    $like = '%'.addcslashes($palavra, '\\%_').'%';
                    $q->where(fn (Builder $w) => $w->where('device_brand', 'ilike', $like)->orWhere('device_model', 'ilike', $like)
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'ilike', $like)));
                }
            })
            ->orderByDesc('delivered_at')->orderByDesc('id')
            ->simplePaginate($porPagina);
    }
}
