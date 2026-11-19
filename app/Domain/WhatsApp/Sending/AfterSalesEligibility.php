<?php

namespace App\Domain\WhatsApp\Sending;

use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Customers\Models\Customer;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\WhatsApp\Enums\AccountStatus;
use App\Domain\WhatsApp\Enums\QualityRating;
use App\Domain\WhatsApp\Enums\TemplatePurpose;
use App\Domain\WhatsApp\Enums\TemplateStatus;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use App\Domain\WhatsApp\Models\WhatsAppTemplate;

/**
 * Pode mandar o pos-venda AGORA? (lote 4.4, REQ-034, docs/WHATSAPP_INTEGRATION.md secao 11 passo 4). Chamado no
 * agendamento e de novo no envio (G4-01): recurso ligado na loja (D-09), OS ainda entregue e consertada, cliente com
 * WhatsApp, consentimento de pos-venda ativo, conta ativa sem qualidade vermelha e modelo aprovado. Devolve o motivo
 * do cancelamento, ou nulo com a conta e o modelo a usar.
 */
final class AfterSalesEligibility
{
    /** @return array{reason: ?string, account: ?WhatsAppAccount, template: ?WhatsAppTemplate, phone: ?string} */
    public static function check(int $customerId, int $orderId): array
    {
        $nao = fn (string $motivo): array => ['reason' => $motivo, 'account' => null, 'template' => null, 'phone' => null];
        if (StoreSettings::query()->first()?->getAttribute('whatsapp_after_sales_enabled') !== true) {
            return $nao('recurso_desligado');
        }
        $os = ServiceOrder::query()->find($orderId);
        if ($os === null || $os->status !== ServiceOrderStatus::Delivered || $os->outcome !== ServiceOrderOutcome::Repaired) {
            return $nao('os_invalida');
        }
        $cliente = Customer::query()->find($customerId);
        if ($cliente === null || $cliente->anonymized_at !== null || $cliente->whatsapp_phone === null) {
            return $nao('sem_whatsapp');
        }
        if (! ConsentChecker::isGranted($cliente->id, ConsentPurpose::AfterSales)) {
            return $nao('sem_consentimento');
        }
        $conta = WhatsAppAccount::query()->where('status', AccountStatus::Active)->first();
        if ($conta === null || $conta->quality_rating === QualityRating::Red) {
            return $nao('conta_indisponivel');
        }
        $modelo = WhatsAppTemplate::query()->where('whatsapp_account_id', $conta->id)->where('purpose', TemplatePurpose::AfterSales)
            ->where('status', TemplateStatus::Approved)->first();
        if ($modelo === null) {
            return $nao('sem_modelo_aprovado');
        }

        return ['reason' => null, 'account' => $conta, 'template' => $modelo, 'phone' => $cliente->whatsapp_phone];
    }
}
