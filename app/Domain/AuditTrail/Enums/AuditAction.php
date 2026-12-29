<?php

namespace App\Domain\AuditTrail\Enums;

/**
 * Catalogo das alteracoes registradas em audit_entries (D-55). Cada acao diz o tipo do registro e o que pode ser
 * guardado: campos com valor de antes e depois (sem dado pessoal) e campos so pelo nome (dado pessoal: guarda que
 * mudou, nunca o valor). O gravador ignora qualquer outro campo.
 */
enum AuditAction: string
{
    case CustomerCreated = 'customer_created';
    case CustomerUpdated = 'customer_updated';
    case CustomerDeleted = 'customer_deleted';
    case CustomerAnonymized = 'customer_anonymized';
    case StockItemUpdated = 'stock_item_updated';
    case StockItemArchived = 'stock_item_archived';
    case StockItemRemoved = 'stock_item_removed';
    case StockPhotoChanged = 'stock_photo_changed';
    case StoreSettingsUpdated = 'store_settings_updated';
    case StoreLogoChanged = 'store_logo_changed';
    case RecurringExpenseCreated = 'recurring_expense_created';
    case RecurringExpenseAdjusted = 'recurring_expense_adjusted';
    case RecurringExpenseEnded = 'recurring_expense_ended';
    case CardMachineSaved = 'card_machine_saved';
    case PixSettingsChanged = 'pix_settings_changed';
    case SupportStarted = 'support_started';
    case SupportEnded = 'support_ended';
    case SupportAreaReleased = 'support_area_released';
    case SupportAreaRevoked = 'support_area_revoked';

    public function subjectType(): string
    {
        return match ($this) {
            self::CustomerCreated, self::CustomerUpdated, self::CustomerDeleted, self::CustomerAnonymized => 'customer',
            self::StockItemUpdated, self::StockItemArchived, self::StockItemRemoved, self::StockPhotoChanged => 'stock_item',
            self::StoreSettingsUpdated, self::StoreLogoChanged, self::CardMachineSaved, self::PixSettingsChanged => 'store_settings',
            self::RecurringExpenseCreated, self::RecurringExpenseAdjusted, self::RecurringExpenseEnded => 'recurring_expense',
            self::SupportStarted, self::SupportEnded, self::SupportAreaReleased, self::SupportAreaRevoked => 'support_session',
        };
    }

    /** @return list<string> campos guardados com o valor de antes e depois */
    public function valueFields(): array
    {
        return match ($this) {
            self::StockItemUpdated => ['name', 'unit_cost', 'sale_price', 'min_quantity', 'barcode'],
            self::StockItemArchived => ['archived_at'],
            self::StockItemRemoved => ['balance'],
            self::StockPhotoChanged => ['photo'],
            self::StoreSettingsUpdated => ['trade_name'],
            self::StoreLogoChanged => ['logo'],
            self::CustomerDeleted, self::CustomerAnonymized => ['reason'],
            self::RecurringExpenseCreated, self::RecurringExpenseAdjusted => ['amount', 'due_day', 'adjustment_month'],
            self::RecurringExpenseEnded => ['ended_at'],
            self::CardMachineSaved => ['nickname', 'provider', 'model', 'debit', 'credit', 'active'],
            self::PixSettingsChanged => ['pix_qr'],
            self::SupportEnded => ['motivo'],
            self::SupportAreaReleased, self::SupportAreaRevoked => ['area'],
            default => [],
        };
    }

    /** @return list<string> campos guardados so pelo nome (dado pessoal) */
    public function nameOnlyFields(): array
    {
        return match ($this) {
            self::CustomerCreated, self::CustomerUpdated => ['name', 'phone', 'whatsapp_phone', 'notes', 'address'],
            self::StoreSettingsUpdated => ['legal_name', 'tax_id', 'phone', 'address'],
            self::PixSettingsChanged => ['pix_key', 'pix_merchant_name', 'pix_merchant_city'],
            default => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::CustomerCreated => 'Cliente cadastrado',
            self::CustomerUpdated => 'Cliente alterado',
            self::CustomerDeleted => 'Cliente excluído (sem histórico)',
            self::CustomerAnonymized => 'Cliente excluído e anonimizado (OS guardadas)',
            self::StockItemUpdated => 'Item do estoque alterado',
            self::StockItemRemoved => 'Item do estoque apagado',
            self::StockItemArchived => 'Item do estoque arquivado',
            self::StockPhotoChanged => 'Foto do item do estoque alterada',
            self::StoreSettingsUpdated => 'Dados da loja alterados',
            self::StoreLogoChanged => 'Logotipo da loja alterado',
            self::RecurringExpenseCreated => 'Despesa fixa cadastrada',
            self::RecurringExpenseAdjusted => 'Despesa fixa reajustada',
            self::RecurringExpenseEnded => 'Despesa fixa encerrada',
            self::CardMachineSaved => 'Maquininha cadastrada ou alterada',
            self::PixSettingsChanged => 'Pix da loja alterado',
            self::SupportStarted => 'Suporte entrou na loja',
            self::SupportEnded => 'Suporte saiu da loja',
            self::SupportAreaReleased => 'Área liberada para o suporte',
            self::SupportAreaRevoked => 'Liberação do suporte desfeita',
        };
    }

    public static function fieldLabel(string $campo): string
    {
        return match ($campo) {
            'name' => 'nome', 'phone' => 'telefone', 'whatsapp_phone' => 'WhatsApp', 'notes' => 'observações',
            'unit_cost' => 'custo', 'sale_price' => 'preço de venda', 'min_quantity' => 'estoque mínimo', 'barcode' => 'código de barras',
            'archived_at' => 'arquivado em', 'trade_name' => 'nome fantasia', 'legal_name' => 'razão social', 'tax_id' => 'CNPJ ou CPF',
            'address' => 'endereço', 'reason' => 'motivo', 'amount' => 'valor', 'due_day' => 'dia do vencimento', 'adjustment_month' => 'mês do reajuste',
            'ended_at' => 'encerrada em', 'logo' => 'logotipo', 'photo' => 'foto', 'balance' => 'quantidade que restava', 'area' => 'área',
            default => $campo,
        };
    }
}
