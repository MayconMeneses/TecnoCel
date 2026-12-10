<?php

namespace App\Domain\ServiceOrders\Enums;

/** Tipos do historico (service_order_events.type). O CHECK do banco aceita exatamente estes valores. */
enum ServiceOrderEventType: string
{
    case Created = 'created';
    case Assigned = 'assigned';
    case StatusChanged = 'status_changed';
    case DiagnosisSaved = 'diagnosis_saved';
    case QuoteSent = 'quote_sent';
    case QuoteApproved = 'quote_approved';
    case QuoteRefused = 'quote_refused';
    case QuoteRevised = 'quote_revised';
    case PaymentRecorded = 'payment_recorded';
    case RefundRecorded = 'refund_recorded';
    case AdjustmentRecorded = 'adjustment_recorded';
    case CostRecorded = 'cost_recorded';
    case CostVoided = 'cost_voided';
    case Delivered = 'delivered';
    case AttachmentAdded = 'attachment_added';
    case AttachmentRemoved = 'attachment_removed';
    case WarrantyClaimOpened = 'warranty_claim_opened';
    case DeliveryScheduled = 'delivery_scheduled';
}
