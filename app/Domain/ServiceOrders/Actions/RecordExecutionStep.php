<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Validation\ValidationException;

/**
 * Passos de execucao da OS (lote 2.7, OS-008 a OS-010, D-15, D-16): peca recebida e faltante, novo defeito, concluir,
 * devolver sem conserto, voltar para conserto e cancelar. So aceita essas acoes (a tela nao abre caminho para
 * entrega, orcamento ou garantia); permissao, origem, motivo, tecnico, pagamento, versao e historico sao do motor.
 */
class RecordExecutionStep
{
    /** @var list<T> */
    public const ACOES = [T::PartReceived, T::MissingPart, T::NewDefect, T::CompleteService, T::ReturnUnrepaired, T::BackToRepair, T::Cancel];

    public function __construct(private readonly TransitionServiceOrder $motor) {}

    public function handle(User $ator, int $orderId, T $acao, ?string $motivo, int $expectedVersion, ?string $requestKey = null): ServiceOrder
    {
        if (! in_array($acao, self::ACOES, true)) {
            throw ValidationException::withMessages(['transition' => 'Esta ação não está disponível aqui.']);
        }

        return $this->motor->handle($ator, $orderId, $acao, new TransitionRequest($expectedVersion, $motivo, $requestKey));
    }
}
