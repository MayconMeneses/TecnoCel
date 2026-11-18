<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Grava o texto do diagnostico e o servico a realizar (OS-009). Vale so com a OS em "em_diagnostico" e tecnico
 * atribuido; o tecnico so grava na OS atribuida a ele (Policy). Versao otimista (409) e evento "diagnosis_saved"
 * sem o texto (o conteudo fica na OS; o historico guarda so quem e quando).
 */
class RecordDiagnosis
{
    public function handle(User $ator, int $orderId, string $diagnosis, string $plannedService, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        $chave = $this->chaveValida($requestKey);
        $diagnostico = trim($diagnosis);
        $servico = trim($plannedService);
        $this->validarTextos($diagnostico, $servico);

        return DB::transaction(function () use ($ator, $orderId, $diagnostico, $servico, $expectedVersion, $chave): ServiceOrder {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            if (! Gate::forUser($ator)->allows('recordDiagnosis', $os)) {
                throw new AuthorizationException('Você não tem permissão para esta ação.');
            }
            if ($chave !== null && ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)->where('action', 'registrar_diagnostico')->exists()) {
                return $os;
            }
            if ($os->version !== $expectedVersion) {
                throw new StaleServiceOrderException;
            }
            if ($os->status !== ServiceOrderStatus::InDiagnosis || $os->assigned_technician_id === null) {
                throw ValidationException::withMessages(['diagnosis' => 'O diagnóstico só pode ser registrado com a ordem em "Em diagnóstico" e com técnico atribuído.']);
            }

            $os->forceFill(['diagnosis' => $diagnostico, 'planned_service' => $servico])->save();
            (new ServiceOrderEvent)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => ServiceOrderEventType::DiagnosisSaved,
                'action' => 'registrar_diagnostico',
                'actor_user_id' => $ator->id,
                'occurred_at' => Carbon::now(),
                'payload' => '{}',
                'request_key' => $chave,
            ])->save();

            return $os->refresh();
        });
    }

    private function validarTextos(string $diagnostico, string $servico): void
    {
        $erros = [];
        if ($diagnostico === '' || mb_strlen($diagnostico) > 2000) {
            $erros['diagnosis'] = 'Informe o diagnóstico (até 2000 caracteres).';
        }
        if ($servico === '' || mb_strlen($servico) > 1000) {
            $erros['plannedService'] = 'Informe o serviço a realizar (até 1000 caracteres).';
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }
    }

    private function chaveValida(?string $chave): ?string
    {
        if ($chave !== null && preg_match('/^[A-Za-z0-9]{16,64}$/', $chave) !== 1) {
            throw ValidationException::withMessages(['requestKey' => 'Chave da operação inválida. Recarregue a página e tente de novo.']);
        }

        return $chave;
    }
}
