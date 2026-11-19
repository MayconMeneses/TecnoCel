<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Data\TransitionRule;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use App\Domain\ServiceOrders\Payments\ConfirmedPaymentCheck;
use App\Domain\ServiceOrders\ServiceOrderTransitions;
use App\Domain\Warranty\WarrantyCoverageCheck;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Motor de estados da OS (T-09, OS-008): unico lugar que escreve service_orders.status. Fluxo dentro de uma transacao:
 * trava a linha (lockForUpdate), valida permissao, repete de request_key, confere a versao (409), valida o estado de
 * origem, o motivo e as pre-condicoes, grava o novo estado e insere o evento. As Actions de negocio (lotes 2.4 a 2.8)
 * chamam este motor; nenhuma outra classe toca no status.
 */
class TransitionServiceOrder
{
    public function __construct(private readonly ConfirmedPaymentCheck $pagamentos, private readonly WarrantyCoverageCheck $cobertura) {}

    public function handle(User $ator, int $orderId, ServiceOrderTransition $acao, TransitionRequest $req): ServiceOrder
    {
        $regra = ServiceOrderTransitions::for($acao);
        $chave = $this->chaveValida($req->requestKey);

        return DB::transaction(function () use ($ator, $orderId, $acao, $regra, $req, $chave): ServiceOrder {
            // 404 para OS de outra loja: escopo global e RLS escondem a linha.
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            $this->autorizar($ator, $os, $regra);

            if ($chave !== null) {
                $anterior = ServiceOrderEvent::query()->where('service_order_id', $os->id)->where('request_key', $chave)->first();
                if ($anterior !== null) {
                    return $this->repetir($os, $anterior, $acao);
                }
            }
            if ($os->version !== $req->expectedVersion) {
                throw new StaleServiceOrderException;
            }
            $de = $os->status;
            $this->validarEstado($os, $acao, $regra);
            $motivo = $this->validarMotivo($acao, $regra, $req);
            $this->validarPreCondicoes($os, $acao, $regra, $req);

            $this->gravar($os, $ator, $regra, $req);
            $this->registrar($os, $ator, $acao, $regra, $de, $motivo, $chave);

            return $os->refresh();
        });
    }

    private function chaveValida(?string $chave): ?string
    {
        if ($chave === null) {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9]{16,64}$/', $chave) !== 1) {
            throw ValidationException::withMessages(['requestKey' => 'Chave da operação inválida. Recarregue a página e tente de novo.']);
        }

        return $chave;
    }

    /** Permissao (qualquer uma da regra) e, para quem nao ve todas as OS, ser o tecnico atribuido (TEC*). */
    private function autorizar(User $ator, ServiceOrder $os, TransitionRule $regra): void
    {
        if ($ator->store_id !== $os->store_id) {
            throw new AuthorizationException('Você não tem permissão para esta ação.');
        }
        $permitido = array_filter($regra->permissions, fn (Permission $p): bool => $ator->hasPermission($p)) !== [];
        $veTudo = $ator->hasPermission(Permission::ServiceOrderViewAll);
        if (! $permitido || (! $veTudo && $os->assigned_technician_id !== $ator->id)) {
            throw new AuthorizationException('Você não tem permissão para esta ação.');
        }
    }

    /** Mesma chave e mesma acao devolvem o resultado ja gravado; a mesma chave com outra acao e erro de uso. */
    private function repetir(ServiceOrder $os, ServiceOrderEvent $anterior, ServiceOrderTransition $acao): ServiceOrder
    {
        if ($anterior->action !== $acao->value) {
            throw ValidationException::withMessages(['requestKey' => 'Esta chave de operação já foi usada para outra ação.']);
        }

        return $os;
    }

    private function validarEstado(ServiceOrder $os, ServiceOrderTransition $acao, TransitionRule $regra): void
    {
        $origemOk = in_array($os->status, $regra->from, true)
            && ($regra->requiresOutcome === null || $os->outcome === $regra->requiresOutcome);
        if (! $origemOk) {
            throw ValidationException::withMessages(['transition' => "A ação \"{$acao->label()}\" não é possível com a ordem em \"{$os->status->label()}\"."]);
        }
    }

    private function validarMotivo(ServiceOrderTransition $acao, TransitionRule $regra, TransitionRequest $req): ?string
    {
        // Recusar registra so ator e hora (D-14): qualquer texto enviado e descartado.
        if ($acao === ServiceOrderTransition::RefuseQuote) {
            return null;
        }
        $motivo = $req->reason === null ? null : trim($req->reason);
        if ($motivo === '') {
            $motivo = null;
        }
        if ($regra->reasonRequired && $motivo === null) {
            throw ValidationException::withMessages(['reason' => 'Informe o motivo.']);
        }
        if ($motivo !== null && mb_strlen($motivo) > 500) {
            throw ValidationException::withMessages(['reason' => 'O motivo pode ter no máximo 500 caracteres.']);
        }

        return $motivo;
    }

    private function validarPreCondicoes(ServiceOrder $os, ServiceOrderTransition $acao, TransitionRule $regra, TransitionRequest $req): void
    {
        $exigeTecnico = [ServiceOrderStatus::InDiagnosis, ServiceOrderStatus::AwaitingApproval, ServiceOrderStatus::AwaitingPart, ServiceOrderStatus::InRepair];
        if (in_array($regra->to, $exigeTecnico, true) && $os->assigned_technician_id === null) {
            throw ValidationException::withMessages(['transition' => 'Atribua um técnico à ordem antes de seguir.']);
        }
        if ($acao === ServiceOrderTransition::Cancel && $this->pagamentos->exists($os)) {
            throw ValidationException::withMessages(['transition' => 'Esta ordem tem pagamento confirmado e não pode ser cancelada. Registre o estorno antes.']);
        }
        if ($acao === ServiceOrderTransition::WarrantyCoveredStartRepair && $os->kind !== 'warranty_return') {
            throw ValidationException::withMessages(['transition' => 'Esta ação vale só para retorno em garantia.']);
        }
        // Lote 3.5 (D-03, PERMISSIONS_MATRIX transicao 15): so retorno com cobertura decidida como coberta pula o orcamento.
        if ($acao === ServiceOrderTransition::WarrantyCoveredStartRepair && ! $this->cobertura->isCovered($os)) {
            throw ValidationException::withMessages(['transition' => 'Registre a decisão de cobertura (coberto) antes de iniciar o conserto em garantia.']);
        }
        if ($acao === ServiceOrderTransition::RegisterDelivery) {
            $this->validarEntrega($os, $req);
        }
    }

    private function validarEntrega(ServiceOrder $os, TransitionRequest $req): void
    {
        $nome = $req->deliveredToName === null ? '' : trim($req->deliveredToName);
        if ($nome === '' || mb_strlen($nome) > 120) {
            throw ValidationException::withMessages(['deliveredToName' => 'Informe quem retirou o aparelho (até 120 caracteres).']);
        }
        $valor = $req->chargedBaseAmount;
        if ($valor === null || $valor->isNegative()) {
            throw ValidationException::withMessages(['chargedBaseAmount' => 'Informe o valor cobrado.']);
        }
        if ($os->outcome === ServiceOrderOutcome::NotRepaired && ! $valor->isZero()) {
            throw ValidationException::withMessages(['chargedBaseAmount' => 'Aparelho devolvido sem conserto não tem valor cobrado.']);
        }
    }

    private function gravar(ServiceOrder $os, User $ator, TransitionRule $regra, TransitionRequest $req): void
    {
        $agora = Carbon::now();
        $pronto = $regra->to === ServiceOrderStatus::ReadyForPickup;
        $os->forceFill(['status' => $regra->to]);
        if ($regra->to === ServiceOrderStatus::ReadyForPickup || $regra->to === ServiceOrderStatus::Delivered) {
            $os->forceFill(['outcome' => $regra->outcome ?? $os->outcome]);
        } else {
            $os->forceFill(['outcome' => null]);
        }
        if ($pronto) {
            $os->forceFill(['made_available_at' => $agora]);
            if ($regra->outcome === ServiceOrderOutcome::Repaired) {
                $os->forceFill(['completed_at' => $agora]);
            }
        }
        if ($regra->to === ServiceOrderStatus::InRepair && $regra->requiresOutcome !== null) {
            // D-16: voltar para conserto desfaz a disponibilizacao e o termino registrado.
            $os->forceFill(['made_available_at' => null, 'completed_at' => null]);
        }
        if ($regra->to === ServiceOrderStatus::Delivered) {
            $os->forceFill([
                'delivered_at' => $agora,
                'delivered_to_name' => trim((string) $req->deliveredToName),
                'delivered_by_user_id' => $ator->id,
                'charged_base_amount' => $req->chargedBaseAmount?->toDecimalString(),
            ]);
        }
        $os->save();
    }

    private function registrar(ServiceOrder $os, User $ator, ServiceOrderTransition $acao, TransitionRule $regra, ServiceOrderStatus $de, ?string $motivo, ?string $chave): void
    {
        (new ServiceOrderEvent)->forceFill([
            'store_id' => $os->store_id,
            'service_order_id' => $os->id,
            'type' => $regra->eventType,
            'action' => $acao->value,
            'from_status' => $de,
            'to_status' => $regra->to,
            'actor_user_id' => $ator->id,
            'occurred_at' => Carbon::now(),
            'reason' => $motivo,
            'payload' => '{}',
            'request_key' => $chave,
        ])->save();
    }
}
