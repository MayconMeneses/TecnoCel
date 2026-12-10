<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

/**
 * Quadro das OS (D-47): Pendentes (recebido, diagnostico, aguardando aprovacao ou peca), Em conserto e Retirada. As
 * entregues ficam so nos relatorios (D-48). Mesma visibilidade da lista (tecnico so as atribuidas a ele). So leitura e sem valores.
 * Cada cartao diz ha quantos dias esta na etapa e se o prazo venceu ou se esta pronto ha mais de 30 dias.
 *
 * @phpstan-type Cartao array{order: ServiceOrder, since: CarbonImmutable, days: int, stalled: bool, overdue: bool, forgotten: bool, delivery: ?CarbonImmutable, soon: bool}
 */
final class BuildServiceOrderBoard
{
    public const COLUNAS = [
        'pendentes' => [S::Received, S::InDiagnosis, S::AwaitingApproval, S::AwaitingPart],
        'conserto' => [S::InRepair],
        'retirada' => [S::ReadyForPickup],
    ];

    public const DIAS_PARADO = 3;

    public const DIAS_ESQUECIDO = 30;

    public const LIMITE_POR_COLUNA = 60;

    /** D-77: entrega com hora marcada a menos disto (ou atrasada) sobe para o topo da coluna. */
    public const MINUTOS_AVISO = 60;

    /** @return array<string, array{total: int, cards: list<Cartao>}> */
    public function handle(User $ator, CarbonImmutable $agora): array
    {
        Gate::forUser($ator)->authorize('viewAny', ServiceOrder::class);
        $quadro = [];
        foreach (self::COLUNAS as $coluna => $estados) {
            $base = ServiceOrder::query()
                ->whereIn('status', array_map(fn (S $s): string => $s->value, $estados))
                ->when(! $ator->hasPermission(Permission::ServiceOrderViewAll), fn ($q) => $q->where('assigned_technician_id', $ator->id));
            $total = (clone $base)->count();
            $ordens = $base->with(['customer', 'technician'])
                ->orderBy('received_at')
                ->orderBy('id')->limit(self::LIMITE_POR_COLUNA)->get();
            $desde = $this->entradaNaEtapa($ordens->pluck('id')->all());
            $cartoes = $ordens->toBase()->map(fn (ServiceOrder $o): array => $this->cartao($o, $desde[$o->id] ?? null, $agora))
                ->sortBy(fn (array $c): int => $c['soon'] ? (int) $c['delivery']?->getTimestamp() : PHP_INT_MAX)->values()->all();
            $quadro[$coluna] = ['total' => $total, 'cards' => $cartoes];
        }

        return $quadro;
    }

    /** @return Cartao */
    private function cartao(ServiceOrder $o, ?string $evento, CarbonImmutable $agora): array
    {
        $desde = match ($o->status) {
            S::ReadyForPickup => CarbonImmutable::parse($o->getAttribute('made_available_at') ?? $o->received_at),
            default => CarbonImmutable::parse($evento ?? $o->received_at),
        };
        $dias = max(0, (int) $desde->diffInDays($agora));
        $prazo = $o->expected_at;
        $entrega = $prazo !== null && DeliverySlot::hasTime($prazo) ? CarbonImmutable::instance($prazo) : null;

        return [
            'order' => $o,
            'since' => $desde,
            'days' => $dias,
            'stalled' => $o->status !== S::ReadyForPickup && $dias > self::DIAS_PARADO,
            'overdue' => $prazo !== null && CarbonImmutable::parse($prazo)->lessThan($agora),
            'delivery' => $entrega,
            'soon' => $entrega !== null && $entrega->lessThanOrEqualTo($agora->addMinutes(self::MINUTOS_AVISO)),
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
