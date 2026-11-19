<?php

namespace App\Domain\Communication\Actions;

use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Communication\Enums\ConsentSource;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra o consentimento ou a revogacao no balcao (lote 4.1, REQ-034): customers.manage, finalidade, origem (balcao
 * ou formulario assinado), versao do texto exibido (config whatsapp.consent) e responsavel. Revogar pelo balcao tambem
 * cancela o pos-venda pendente do cliente. So insere; o mesmo estado repetido nao cria linha.
 */
class RecordConsent
{
    public function __construct(private readonly CancelPendingFollowUps $cancelar) {}

    public function handle(User $ator, int $customerId, string $purpose, string $status, string $source): ?CommunicationConsent
    {
        if (! $ator->hasPermission(Permission::CustomersManage)) {
            throw new AuthorizationException('Você não tem permissão para alterar as preferências do cliente.');
        }
        $finalidade = ConsentPurpose::tryFrom($purpose);
        $origem = ConsentSource::tryFrom($source);
        if ($finalidade === null || ! in_array($status, ['granted', 'revoked'], true) || ! in_array($origem, [ConsentSource::Counter, ConsentSource::SignedForm], true)) {
            throw ValidationException::withMessages(['consent' => 'Escolha a finalidade, a origem e se o cliente autoriza ou revoga.']);
        }

        return DB::transaction(function () use ($ator, $customerId, $finalidade, $status, $origem): ?CommunicationConsent {
            $cliente = Customer::query()->lockForUpdate()->findOrFail($customerId);
            if ($status === 'granted' && $cliente->whatsapp_phone === null) {
                throw ValidationException::withMessages(['consent' => 'Cadastre o WhatsApp do cliente antes de registrar a autorização.']);
            }
            if (ConsentChecker::current($cliente->id, $finalidade)?->status === $status) {
                return null;
            }
            $linha = (new CommunicationConsent)->forceFill([
                'store_id' => $cliente->store_id,
                'customer_id' => $cliente->id,
                'channel' => 'whatsapp',
                'purpose' => $finalidade,
                'status' => $status,
                'source' => $origem,
                'consent_text_version' => $status === 'granted' ? (string) config('whatsapp.consent.text_version') : null,
                'recorded_by_user_id' => $ator->id,
                'occurred_at' => Carbon::now(),
            ]);
            $linha->save();
            if ($status === 'revoked' && $finalidade === ConsentPurpose::AfterSales) {
                $this->cancelar->handle($cliente->id, 'sem_consentimento');
            }

            return $linha;
        });
    }
}
