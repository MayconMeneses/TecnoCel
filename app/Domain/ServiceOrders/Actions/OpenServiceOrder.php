<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Customers\Models\Customer;
use App\Domain\Devices\Actions\RememberDeviceModel;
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
 * nao consome numero de protocolo. Nao ha transicao de status aqui (lote 2.2). Tambem abre a OS de retorno em
 * garantia (lote 3.5), chamada pela Action de Warranty, que autoriza e valida a original.
 */
class OpenServiceOrder
{
    public function __construct(private readonly ReserveProtocolNumber $protocolo) {}

    public function handle(User $ator, int $customerId, IntakeData $dados, string $creationKey): ServiceOrder
    {
        Gate::forUser($ator)->authorize('create', ServiceOrder::class);
        $this->chave($creationKey);

        return DB::transaction(function () use ($ator, $customerId, $dados, $creationKey): ServiceOrder {
            $cliente = Customer::query()->findOrFail($customerId);
            if ($cliente->anonymized_at !== null) {
                throw ValidationException::withMessages(['customer' => 'Este cliente foi anonimizado e não pode receber novas ordens de serviço.']);
            }

            return $this->gravar($ator, $cliente->id, $dados, $creationKey, 'standard', null);
        });
    }

    /**
     * Nova OS do tipo retorno em garantia, vinculada a original e com o mesmo cliente. A chave repetida devolve a OS
     * ja aberta somente se for o retorno desta mesma original. Chamar dentro da transacao da Action de Warranty.
     */
    public function openWarrantyReturn(User $ator, ServiceOrder $original, IntakeData $dados, string $creationKey): ServiceOrder
    {
        $this->chave($creationKey);
        $os = $this->gravar($ator, $original->customer_id, $dados, $creationKey, 'warranty_return', $original->id);
        if ($os->kind !== 'warranty_return' || $os->origin_service_order_id !== $original->id) {
            throw ValidationException::withMessages(['creationKey' => 'Esta chave de criação já foi usada para outra ordem. Recarregue a página.']);
        }

        return $os;
    }

    private function chave(string $creationKey): void
    {
        if (preg_match('/^[A-Za-z0-9]{16,64}$/', $creationKey) !== 1) {
            throw ValidationException::withMessages(['creationKey' => 'Chave de criação inválida. Recarregue a página e tente de novo.']);
        }
    }

    private function gravar(User $ator, int $clienteId, IntakeData $dados, string $creationKey, string $tipo, ?int $origemId): ServiceOrder
    {
        $contador = $this->protocolo->lock();
        $existente = ServiceOrder::query()->where('creation_key', $creationKey)->first();
        if ($existente !== null) {
            return $existente;
        }
        $ano = ReserveProtocolNumber::currentYear();
        $os = new ServiceOrder;
        $os->forceFill([
            'public_id' => (string) Str::uuid(),
            'number' => $this->protocolo->advance($contador, $ano),
            'number_year' => $ano,
            'kind' => $tipo,
            'origin_service_order_id' => $origemId,
            'creation_key' => $creationKey,
            'customer_id' => $clienteId,
            'device_type' => $dados->type->value,
            'device_brand' => $dados->brand,
            'device_model' => $dados->model,
            'device_imei' => $dados->imei,
            'device_color' => $dados->color,
            'device_storage' => $dados->storage,
            'physical_condition' => $dados->physicalCondition,
            'accessories' => $dados->accessories,
            'lock_access_status' => $dados->lockAccessStatus,
            'reported_defect' => $dados->reportedDefect,
            'status' => ServiceOrderStatus::Received,
            'received_by_user_id' => $ator->id,
            'received_at' => Carbon::now(),
            'expected_at' => $dados->expectedAt,
        ])->save();
        app(RememberDeviceModel::class)->handle($dados->type, $dados->brand, $dados->model, $dados->storage);

        return $os;
    }
}
