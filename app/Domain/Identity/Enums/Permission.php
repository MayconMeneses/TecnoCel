<?php

namespace App\Domain\Identity\Enums;

/**
 * Permissoes da v1 (D-19). O valor e o da primeira coluna de docs/PERMISSIONS_MATRIX.md; um teste compara os dois.
 * Policies consultam so Permission, nunca o nome do papel.
 */
enum Permission: string
{
    case StoreSettingsManage = 'store.settings.manage';
    case UsersManage = 'users.manage';
    case UsersView = 'users.view';
    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';
    case CustomersDelete = 'customers.delete';
    case ServiceOrderCreate = 'service_order.create';
    case ServiceOrderViewAll = 'service_order.view_all';
    case ServiceOrderViewAssigned = 'service_order.view_assigned';
    case ServiceOrderViewValues = 'service_order.view_values';
    case ServiceOrderAssign = 'service_order.assign';
    case ServiceOrderCancel = 'service_order.cancel';
    case DiagnosisRecord = 'diagnosis.record';
    case RepairRecord = 'repair.record';
    case PartsRecordUsage = 'parts.record_usage';
    case AttachmentUpload = 'attachment.upload';
    case AttachmentView = 'attachment.view';
    case QuoteDraft = 'quote.draft';
    case QuoteView = 'quote.view';
    case QuoteSend = 'quote.send';
    case QuoteRecordDecision = 'quote.record_decision';
    case QuoteRevise = 'quote.revise';
    case PaymentRecord = 'payment.record';
    case PaymentBackdate = 'payment.backdate';
    case PaymentRefund = 'payment.refund';
    case FinancialAdjustmentRecord = 'financial_adjustment.record';
    case CostRecord = 'cost.record';
    case CostVoid = 'cost.void';
    case FinanceView = 'finance.view';
    case ExpenseRecord = 'expense.record';
    case ExpenseVoid = 'expense.void';
    case SaleRecord = 'sale.record';
    case SaleVoid = 'sale.void';
    case StockView = 'stock.view';
    case StockRecord = 'stock.record';
    case StockAdjust = 'stock.adjust';
    case WarrantyView = 'warranty.view';
    case WarrantyReturnOpen = 'warranty.return_open';
    case WarrantyCoverageDecide = 'warranty.coverage_decide';
    case WhatsappSendManual = 'whatsapp.send_manual';
    case WhatsappConfigure = 'whatsapp.configure';
    case ReportView = 'report.view';
    case ReportExport = 'report.export';
    case SecurityEventView = 'security_event.view';
    case SupportRelease = 'support.release';
    case BillingView = 'billing.view';
    case PrinterConfigure = 'printer.configure';

    /** Permissao administrativa (coluna MFA=S): quem a tem de forma efetiva precisa de MFA. */
    public function isAdministrative(): bool
    {
        return in_array($this, [
            self::StoreSettingsManage,
            self::UsersManage,
            self::UsersView,
            self::ServiceOrderCancel,
            self::PaymentBackdate,
            self::PaymentRefund,
            self::FinancialAdjustmentRecord,
            self::CostRecord,
            self::CostVoid,
            self::FinanceView,
            self::ExpenseRecord,
            self::ExpenseVoid,
            self::SaleVoid,
            self::StockAdjust,
            self::CustomersDelete,
            self::WhatsappConfigure,
            self::ReportView,
            self::ReportExport,
            self::SecurityEventView,
            self::SupportRelease,
        ], true);
    }

    /** Coluna REAUTH=S: a acao pede senha confirmada recentemente. */
    public function requiresRecentPassword(): bool
    {
        return in_array($this, [
            self::StoreSettingsManage,
            self::UsersManage,
            self::PaymentBackdate,
            self::PaymentRefund,
            self::FinancialAdjustmentRecord,
            self::CostVoid,
            self::ExpenseVoid,
            self::SaleVoid,
            self::StockAdjust,
            self::CustomersDelete,
            self::WarrantyCoverageDecide,
            self::WhatsappConfigure,
            self::ReportExport,
            self::SupportRelease,
        ], true);
    }
}
