<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Atribui (ou troca) o tecnico responsavel pela OS (OS-009). So aceita usuario ATIVO da MESMA loja com papel tecnico
 * (o escopo da loja esconde usuarios de outra; a FK composta e a segunda barreira). Trava a linha, confere a versao
 * esperada (409) e grava o evento "assigned". Nao muda o status: seguir para o diagnostico e do motor de transicoes.
 */
class AssignTechnician
{
    /** Estados em que trocar o tecnico ja nao faz sentido. */
    private const FECHADOS = [ServiceOrderStatus::ReadyForPickup, ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled];

    public function handle(User $ator, int $orderId, int $technicianId, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        $chave = $this->chaveValida($requestKey);

        return DB::transaction(function () use ($ator, $orderId, $technicianId, $expectedVersion, $chave): ServiceOrder {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('assign', $os);

            if ($chave !== null && ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)->where('action', 'atribuir_tecnico')->exists()) {
                return $os;
            }
            if ($os->version !== $expectedVersion) {
                throw new StaleServiceOrderException;
            }
            if (in_array($os->status, self::FECHADOS, true)) {
                throw ValidationException::withMessages(['technicianId' => "Não é possível trocar o técnico com a ordem em \"{$os->status->label()}\"."]);
            }
            $tecnico = $this->tecnicoValido($technicianId);
            if ($os->assigned_technician_id === $tecnico->id) {
                throw ValidationException::withMessages(['technicianId' => 'Este técnico já é o responsável pela ordem.']);
            }

            $anterior = $os->assigned_technician_id;
            $os->forceFill(['assigned_technician_id' => $tecnico->id])->save();
            (new ServiceOrderEvent)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => ServiceOrderEventType::Assigned,
                'action' => 'atribuir_tecnico',
                'actor_user_id' => $ator->id,
                'occurred_at' => Carbon::now(),
                'payload' => json_encode(['technician_id' => $tecnico->id, 'previous_technician_id' => $anterior], JSON_THROW_ON_ERROR),
                'request_key' => $chave,
            ])->save();

            return $os->refresh();
        });
    }

    private function tecnicoValido(int $id): User
    {
        // O escopo global de loja devolve null para usuario de outra loja: a resposta e igual a de id inexistente.
        $usuario = User::query()->find($id);
        if (! $usuario instanceof User || $usuario->status !== 'active' || array_filter($usuario->roles(), fn (Role $r): bool => in_array($r, Role::repairers(), true)) === []) {
            throw ValidationException::withMessages(['technicianId' => 'Escolha um técnico ativo da sua loja.']);
        }

        return $usuario;
    }

    private function chaveValida(?string $chave): ?string
    {
        if ($chave !== null && preg_match('/^[A-Za-z0-9]{16,64}$/', $chave) !== 1) {
            throw ValidationException::withMessages(['requestKey' => 'Chave da operação inválida. Recarregue a página e tente de novo.']);
        }

        return $chave;
    }
}
