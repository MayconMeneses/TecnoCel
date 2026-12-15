<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Entregas com hora marcada para o aviso no topo das telas (D-77): as atrasadas ainda abertas e as das proximas 24
 * horas. Mesma visibilidade da lista de OS (tecnico so as atribuidas a ele). So leitura, sem valores nem telefone.
 */
final class ListUpcomingDeliveries
{
    private const LIMITE = 50;

    /** @return list<array{id: string, protocolo: string, aparelho: string, cliente: string, etapa: string, pronto: bool, em: string, url: string}> */
    public function handle(User $ator, CarbonImmutable $agora): array
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);

        $proximas = $this->buscar($ator, $agora, $agora->addDay(), 'asc');
        $atrasadas = $this->buscar($ator, $agora->subYears(2), $agora, 'desc');

        return array_values($proximas->concat($atrasadas)->unique('id')
            ->sortBy(fn (ServiceOrder $o): int => (int) $o->expected_at?->getTimestamp())
            ->map(fn (ServiceOrder $o): array => [
                'id' => $o->public_id,
                'protocolo' => $o->protocol(),
                'aparelho' => $o->device_brand.' '.$o->device_model,
                'cliente' => $o->customer->name,
                'etapa' => $o->status->label(),
                'pronto' => $o->status === S::ReadyForPickup,
                'em' => (string) $o->expected_at?->toIso8601String(),
                'url' => route('ordens.show', ['order' => $o->public_id]),
            ])->all());
    }

    /**
     * O limite vale depois de separar as que tem hora: as de so o dia nao podem ocupar o lugar delas.
     *
     * @return Collection<int, ServiceOrder>
     */
    private function buscar(User $ator, CarbonImmutable $de, CarbonImmutable $ate, string $ordem): Collection
    {
        return ServiceOrder::query()->with('customer')
            ->whereNotIn('status', [S::Delivered->value, S::Cancelled->value])
            ->whereBetween('expected_at', [$de->format('Y-m-d H:i:sP'), $ate->format('Y-m-d H:i:sP')])
            ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn ($q) => $q->where('assigned_technician_id', $ator->id))
            ->orderBy('expected_at', $ordem)->orderBy('id')->lazy(200)
            ->filter(fn (ServiceOrder $o): bool => $o->expected_at !== null && DeliverySlot::hasTime($o->expected_at))
            ->take(self::LIMITE)->collect();
    }
}
