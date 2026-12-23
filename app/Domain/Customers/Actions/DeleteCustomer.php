<?php

namespace App\Domain\Customers\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Models\ServiceOrderFinancials;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use App\Domain\WhatsApp\Models\WhatsAppMessage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Exclui um cliente (D-54), so administrador (customers.delete), com senha recente e motivo. Sempre anonimiza primeiro:
 * nome vira "Cliente removido", telefone, WhatsApp e observacoes saem. Sem OS, mensagem nem consentimento ligados, o
 * cliente e apagado de vez (o banco so aceita apagar cliente ja anonimizado); com historico, fica anonimizado e as OS e
 * os lancamentos continuam, sem identificar a pessoa (LGPD art. 16); a assinatura do comprovante de entrada (D-101) sai. Fica na auditoria so com o motivo.
 *
 * @return 'deleted'|'anonymized'
 */
class DeleteCustomer
{
    public const NOME = 'Cliente removido';

    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    /** @return 'deleted'|'anonymized' */
    public function handle(User $ator, int $customerId, string $reason): string
    {
        if (! $ator->hasPermission(Permission::CustomersDelete)) {
            throw new AuthorizationException('Sem permissão para excluir cliente.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $motivo = trim((string) preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($motivo) < 2 || mb_strlen($motivo) > 200) {
            throw ValidationException::withMessages(['deleteReason' => 'Informe o motivo da exclusão (2 a 200 caracteres).']);
        }

        return DB::transaction(function () use ($ator, $customerId, $motivo): string {
            $c = Customer::query()->lockForUpdate()->findOrFail($customerId);
            if ($c->anonymized_at !== null) {
                throw ValidationException::withMessages(['deleteReason' => 'Este cliente já foi excluído.']);
            }
            // D-72: com fiado em aberto a loja perderia a quem cobrar; primeiro receber ou abater.
            if (CustomerDebt::query()->where('customer_id', $c->id)->whereNull('closed_at')->exists()) {
                throw ValidationException::withMessages(['deleteReason' => 'Este cliente tem fiado em aberto: receba ou abata na aba Fiado antes de excluir.']);
            }
            $this->barrarOsPendente($c->id);
            $temHistorico = ServiceOrder::query()->where('customer_id', $c->id)->exists()
                || CommunicationConsent::query()->where('customer_id', $c->id)->exists()
                || CustomerFollowUp::query()->where('customer_id', $c->id)->exists()
                || WhatsAppMessage::query()->where('customer_id', $c->id)->exists()
                || StoreSale::query()->where('customer_id', $c->id)->exists();
            $c->forceFill([
                'name' => self::NOME,
                'phone' => '(00) 0000-0000',
                'phone_digits' => '0000000000',
                'whatsapp_phone' => null,
                'notes' => null,
                'address' => null,
                'anonymized_at' => Carbon::now(),
            ])->save();
            $ordens = ServiceOrder::query()->where('customer_id', $c->id)->select('id');
            ServiceOrderSignature::query()->whereNull('purged_at')->whereIn('service_order_id', $ordens)
                ->update(['signer_name' => null, 'signature_sealed' => null, 'purged_at' => Carbon::now()->format('Y-m-d H:i:sP')]);
            if ($temHistorico) {
                $this->auditoria->handle($ator, AuditAction::CustomerAnonymized, $c->id, $c->public_id, null, [], ['reason' => $motivo]);

                return 'anonymized';
            }
            $this->auditoria->handle($ator, AuditAction::CustomerDeleted, $c->id, null, null, [], ['reason' => $motivo]);
            $c->delete();

            return 'deleted';
        });
    }

    /** OS em andamento ou entregue com saldo: sem nome e telefone a loja nao teria a quem devolver o aparelho nem cobrar. */
    private function barrarOsPendente(int $customerId): void
    {
        $ordens = ServiceOrder::query()->where('customer_id', $customerId);
        if ((clone $ordens)->whereNotIn('status', [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled])->exists()) {
            throw ValidationException::withMessages(['deleteReason' => 'Este cliente tem OS em andamento: entregue ou cancele a OS antes de excluir.']);
        }
        if (ServiceOrderFinancials::query()->whereIn('service_order_id', $ordens->select('id'))->where('receivable_amount', '>', 0)->exists()) {
            throw ValidationException::withMessages(['deleteReason' => 'Este cliente tem OS entregue com saldo a receber: receba ou ajuste o valor antes de excluir.']);
        }
    }
}
