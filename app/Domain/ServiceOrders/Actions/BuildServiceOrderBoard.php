<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

/**
 * Quadro das OS (D-47): Pendentes (recebido, diagnostico, aguardando aprovacao ou peca), Em conserto, Retirada e
 * Entregues dos ultimos 7 dias. Mesma visibilidade da lista (tecnico so as atribuidas a ele). So leitura e sem valores.
 * Cada cartao diz ha quantos dias esta na etapa e se o prazo venceu ou se esta pronto ha mais de 30 dias.
 *
 * @phpstan-type Cartao array{order: ServiceOrder, since: CarbonImmutable, days: int, stalled: bool, overdue: bool, forgotten: bool}
 */
final class BuildServiceOrderBoard
{
    public const COLUNAS = [
        'pendentes' => [S::Received, S::InDiagnosis, S::AwaitingApproval, S::AwaitingPart],
        'conserto' => [S::InRepair],
        'retirada' => [S::ReadyForPickup],
        'entregues' => [S::Delivered],
    ];

    public const DIAS_ENTREGUES = 7;

    public const DIAS_PARADO = 3;

    public const DIAS_ESQUECIDO = 30;

    public const LIMITE_POR_COLUNA = 60;

    /** @return array<string, array{total: int, cards: list<Cartao>}> */
    public function handle(User $ator, CarbonImmutable $agora): array
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $quadro = [];
        foreach (self::COLUNAS as $coluna => $estados) {
            $base = ServiceOrder::query()
                ->whereIn('status', array_map(fn (S $s): string => $s->value, $estados))
                ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn ($q) => $q->where('assigned_technician_id', $ator->id))
                ->when($coluna === 'entregues', fn ($q) => $q->where('delivered_at', '>=', $agora->subDays(self::DIAS_ENTREGUES)->format('Y-m-d H:i:sP')));
            $total = (clone $base)->count();
            $ordens = $base->with(['customer', 'technician'])
                ->orderBy($coluna === 'entregues' ? 'delivered_at' : 'received_at', $coluna === 'entregues' ? 'desc' : 'asc')
                ->orderBy('id')->limit(self::LIMITE_POR_COLUNA)->get();
            $desde = $this->entradaNaEtapa($ordens->pluck('id')->all());
            $quadro[$coluna] = ['total' => $total, 'cards' => $ordens->map(fn (ServiceOrder $o): array => $this->cartao($o, $desde[$o->id] ?? null, $agora))->values()->all()];
        }

        return $quadro;
    }

    /** @return Cartao */
    private function cartao(ServiceOrder $o, ?string $evento, CarbonImmutable $agora): array
    {
        $desde = match ($o->status) {
            S::Delivered => CarbonImmutable::parse($o->delivered_at),
            S::ReadyForPickup => CarbonImmutable::parse($o->getAttribute('made_available_at') ?? $o->received_at),
            default => CarbonImmutable::parse($evento ?? $o->received_at),
        };
        $dias = max(0, (int) $desde->diffInDays($agora));
        $aberta = $o->status !== S::Delivered;
        $prazo = $o->getAttribute('expected_at');

        return [
            'order' => $o,
            'since' => $desde,
            'days' => $dias,
            'stalled' => $aberta && $o->status !== S::ReadyForPickup && $dias > self::DIAS_PARADO,
            'overdue' => $aberta && $prazo !== null && CarbonImmutable::parse($prazo)->lessThan($agora),
            'forgotten' => $o->status === S::ReadyForPickup && $dias > self::DIAS_ESQUECIDO,
        ];
    }

    /**
     * Ultima mudanca de etapa de cada OS (evento com to_status), numa consulta so.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function entradaNaEtapa(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $desde = [];
        $eventos = ServiceOrderEvent::query()->whereIn('service_order_id', $ids)->whereNotNull('to_status')
            ->orderBy('occurred_at')->orderBy('id')->get(['service_order_id', 'occurred_at']);
        foreach ($eventos as $e) {
            $desde[(int) $e->service_order_id] = (string) $e->getRawOriginal('occurred_at');   // fica o mais recente
        }

        return $desde;
    }
}
