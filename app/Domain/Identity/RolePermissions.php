<?php

namespace App\Domain\Identity;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;

/** Mapa papel para permissoes em codigo (D-19, T-07). Fonte documental: docs/PERMISSIONS_MATRIX.md. */
final class RolePermissions
{
    /** @return list<Permission> */
    public static function for(Role $role): array
    {
        return match ($role) {
            Role::Administrator => [
                Permission::StoreSettingsManage,
                Permission::UsersManage,
                Permission::UsersView,
                Permission::CustomersView,
                Permission::CustomersManage,
                Permission::CustomersDelete,
                Permission::ServiceOrderCreate,
                Permission::ServiceOrderViewAll,
                Permission::ServiceOrderViewAssigned,
                Permission::ServiceOrderViewValues,
                Permission::ServiceOrderAssign,
                Permission::ServiceOrderCancel,
                Permission::DiagnosisRecord,
                Permission::RepairRecord,
                Permission::PartsRecordUsage,
                Permission::AttachmentUpload,
                Permission::AttachmentView,
                Permission::QuoteDraft,
                Permission::QuoteView,
                Permission::QuoteSend,
                Permission::QuoteRecordDecision,
                Permission::QuoteRevise,
                Permission::PaymentRecord,
                Permission::PaymentBackdate,
                Permission::PaymentRefund,
                Permission::FinancialAdjustmentRecord,
                Permission::CostRecord,
                Permission::CostVoid,
                Permission::FinanceView,
                Permission::ExpenseRecord,
                Permission::ExpenseVoid,
                Permission::SaleRecord,
                Permission::SaleVoid,
                Permission::StockView,
                Permission::StockRecord,
                Permission::StockAdjust,
                Permission::WarrantyView,
                Permission::WarrantyReturnOpen,
                Permission::WarrantyCoverageDecide,
                Permission::WhatsappSendManual,
                Permission::WhatsappConfigure,
                Permission::ReportView,
                Permission::ReportExport,
                Permission::SecurityEventView,
                Permission::SupportRelease,
                Permission::BillingView,
                Permission::PrinterConfigure,
            ],
            Role::Attendant => [
                Permission::CustomersView,
                Permission::CustomersManage,
                Permission::ServiceOrderCreate,
                Permission::ServiceOrderViewAll,
                Permission::ServiceOrderViewAssigned,
                Permission::ServiceOrderViewValues,
                Permission::ServiceOrderAssign,
                Permission::AttachmentUpload,
                Permission::AttachmentView,
                Permission::QuoteDraft,
                Permission::QuoteView,
                Permission::QuoteSend,
                Permission::QuoteRecordDecision,
                Permission::QuoteRevise,
                Permission::PaymentRecord,
                Permission::SaleRecord,
                Permission::StockView,
                Permission::StockRecord,
                Permission::WarrantyView,
                Permission::WarrantyReturnOpen,
                Permission::WhatsappSendManual,
                Permission::PrinterConfigure,
            ],
            Role::Technician => [
                Permission::ServiceOrderViewAssigned,
                Permission::DiagnosisRecord,
                Permission::RepairRecord,
                Permission::PartsRecordUsage,
                Permission::AttachmentUpload,
                Permission::AttachmentView,
                Permission::WarrantyView,
                Permission::WarrantyCoverageDecide,
            ],
        };
    }
}
