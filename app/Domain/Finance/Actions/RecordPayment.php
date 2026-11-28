<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentDetails;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\MoneyInput;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Registra um pagamento recebido (lote 3.2, FIN-008, D-21, D-22). Trava a OS, repete o resultado da mesma chave de
 * idempotencia (duplo clique nao cobra duas vezes, EX-07), exige orcamento aprovado e nao passa do teto (aprovado ou
 * cobrado, mais ajustes, menos o recebido). Data e responsavel vem do servidor; data retroativa fica fora da v1.
 */
class RecordPayment
{
    public function handle(User $ator, int $orderId, string $method, string $amount, string $idempotencyKey, PaymentChoice $escolha = new PaymentChoice): Payment
    {
        $chave = MoneyInput::key($idempotencyKey);

        return DB::transaction(function () use ($ator, $orderId, $method, $amount, $chave, $escolha): Payment {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('create', [Payment::class, $os]);
            $anterior = Payment::query()->where('idempotency_key', $chave)->first();
            if ($anterior !== null) {
                return MoneyInput::repeated($anterior, $os, PaymentType::Payment);
            }

            $metodo = PaymentMethod::tryFrom($method);
            $erros = $metodo === null ? ['method' => 'Escolha a forma de pagamento.'] : [];
            try {
                $valor = MoneyInput::positive($amount, 'amount');
            } catch (ValidationException $e) {
                throw ValidationException::withMessages($erros + array_map(fn (array $m): string => $m[0], $e->errors()));
            }
            if ($metodo === null) {
                throw ValidationException::withMessages($erros);
            }
            $saldo = OrderBalanceCalculator::for($os);
            if (! $saldo->acceptsMoney) {
                throw ValidationException::withMessages(['amount' => 'Esta ordem não recebe pagamento: é preciso orçamento aprovado e a ordem não pode estar sem conserto nem ser retorno coberto pela garantia.']);
            }
            if ($valor->greaterThan($saldo->limit)) {
                throw ValidationException::withMessages(['amount' => "O pagamento passa do saldo da ordem ({$saldo->limit->format()})."]);
            }
            // D-67: o valor continua o que a OS recebe; acrescimo, taxa e valor entregue ficam ao lado, calculados aqui.
            $detalhes = PaymentDetails::resolve($metodo, $valor, $escolha);

            $pagamento = (new Payment)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => PaymentType::Payment,
                'amount' => $valor,
                'method' => $metodo,
                'occurred_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
                'idempotency_key' => $chave,
                ...$detalhes->columns(),
            ]);
            $pagamento->save();

            return $pagamento->refresh();
        });
    }
}
