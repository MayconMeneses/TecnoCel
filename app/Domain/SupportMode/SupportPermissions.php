<?php

namespace App\Domain\SupportMode;

use App\Domain\Identity\Enums\Permission;

/**
 * Permissoes do usuario Suporte (D-81, D-82, D-85), num lugar so. Base: ver OS, orcamento, fotos, estoque e garantia
 * (OS so leitura). Cada area liberada pelo administrador soma o que abre a tela dela; a gravacao continua barrada pela
 * lista fechada (SupportWrites). Escrita so quando a requisicao passou pelo logWrite: cadastro e ajuste do estoque.
 * Usuarios, estorno, apagar ou exportar clientes, cobranca e WhatsApp nunca entram.
 */
final class SupportPermissions
{
    public const AREAS = ['finance', 'customers', 'settings'];

    /** Nome de cada area na tela de liberacao e na Auditoria. */
    public const AREA_LABELS = ['finance' => 'Financeiro', 'customers' => 'Dados dos clientes', 'settings' => 'Configurações'];

    private const BASE = [Permission::ServiceOrderViewAll, Permission::ServiceOrderViewValues, Permission::QuoteView,
        Permission::AttachmentView, Permission::StockView, Permission::WarrantyView];

    private const POR_AREA = [
        'finance' => [Permission::FinanceView, Permission::ReportView, Permission::SaleRecord, Permission::ExpenseRecord, Permission::PaymentRecord],
        'customers' => [Permission::CustomersView],
        'settings' => [Permission::StoreSettingsManage],
    ];

    private const ESCRITA = [Permission::StockRecord, Permission::StockAdjust];

    public const NUNCA = [Permission::UsersView, Permission::UsersManage, Permission::PaymentRefund, Permission::CustomersDelete,
        Permission::CustomersManage, Permission::ReportExport, Permission::WhatsappSendManual, Permission::WhatsappConfigure,
        Permission::SecurityEventView, Permission::ServiceOrderCreate, Permission::ServiceOrderCancel, Permission::QuoteSend,
        Permission::SupportRelease, Permission::BillingView, Permission::PrinterConfigure,
    ];

    /**
     * @param  list<string>  $areas  areas liberadas nesta sessao de suporte
     * @return list<Permission>
     */
    public static function for(bool $escrita, array $areas): array
    {
        $lista = self::BASE;
        foreach (self::POR_AREA as $area => $permissoes) {
            if (in_array($area, $areas, true)) {
                $lista = array_merge($lista, $permissoes);
            }
        }
        if ($escrita) {
            $lista = array_merge($lista, self::ESCRITA);
        }

        // NUNCA e a trava final: mesmo que alguem ponha uma dessas acima por engano, ela sai aqui (o teste confere).
        $valores = fn (array $ps): array => array_map(fn (Permission $p): string => $p->value, $ps);
        $permitidas = array_diff(array_unique($valores($lista)), $valores(self::NUNCA));

        return array_values(array_map(fn (string $v): Permission => Permission::from($v), $permitidas));
    }
}
