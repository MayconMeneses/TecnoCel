<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Abre uma OS (recebimento) na loja do ator, com status inicial "recebido". Cliente de outra loja e tratado como
 * inexistente (404). A chave de criacao torna o duplo clique idempotente: a segunda chamada devolve a mesma OS e
 * nao consome numero de protocolo. Nao ha transicao de status aqui (lote 2.2).
 */
class OpenServiceOrder
{
    public function __construct(private readonly ReserveProtocolNumber $protocolo) {}

    public function handle(User $ator, int $customerId, IntakeData $dados, string $creationKey): ServiceOrder
    {
        Gate::forUser($ator)->authorize('create', ServiceOrder::class);
        if (preg_match('/^[A-Za-z0-9]{16,64}$/', $creationKey) !== 1) {
            throw ValidationException::withMessages(['creationKey' => 'Chave de criação inválida. Recarregue a página e tente de novo.']);
        }

        return DB::transaction(function () use ($ator, $customerId, $dados, $creationKey): ServiceOrder {
            $cliente = Customer::query()->findOrFail($customerId);
            if ($cliente->anonymized_at !== null) {
                throw ValidationException::withMessages(['customer' => 'Este cliente foi anonimizado e não pode receber novas ordens de serviço.']);
            }
            $contador = $this->protocolo->lock();
            $existente = ServiceOrder::query()->where('creation_key', $creationKey)->first();
            if ($existente !== null) {
                return $existente;
            }
            $os = new ServiceOrder;
            $os->forceFill([
                'public_id' => (string) Str::uuid(),
                'number' => $this->protocolo->advance($contador),
                'kind' => 'standard',
                'creation_key' => $creationKey,
                'customer_id' => $cliente->id,
                'device_brand' => $dados->brand,
                'device_model' => $dados->model,
                'device_imei' => $dados->imei,
                'device_color' => $dados->color,
                'physical_condition' => $dados->physicalCondition,
                'accessories' => $dados->accessories,
                'lock_access_status' => $dados->lockAccessStatus,
                'reported_defect' => $dados->reportedDefect,
                'status' => ServiceOrderStatus::Received,
                'received_by_user_id' => $ator->id,
                'received_at' => Carbon::now(),
                'expected_at' => $dados->expectedAt,
            ])->save();

            return $os;
        });
    }
}
