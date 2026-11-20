<?php

namespace App\Domain\ServiceOrders;

use App\Domain\Identity\Enums\Permission as P;
use App\Domain\ServiceOrders\Data\TransitionRule;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType as E;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome as O;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;

/**
 * Tabela unica de transicoes da OS (PERMISSIONS_MATRIX secao 6, bloco TRANSITION-MATRIX). Nasce completa no lote 2.2:
 * os lotes 2.4 a 2.8 so ligam as Actions a ela. Um teste compara esta constante com o documento (acao, de, para,
 * desfecho, papeis e motivo). So o motor TransitionServiceOrder a le para gravar status.
 *
 * Papeis: cada regra lista permissoes (qualquer uma basta). Quem nao tem service_order.view_all (o tecnico) so age
 * na OS atribuida a si; o motor impoe isso (a marca TEC* da matriz).
 */
final class ServiceOrderTransitions
{
    /** Permissao que representa o balcao (ADM e ATD) onde nao ha permissao propria: entrega e devolucao. */
    private const BALCAO = P::ServiceOrderAssign;

    public static function for(T $acao): TransitionRule
    {
        return match ($acao) {
            // D-39: quem monta orcamento (balcao) tambem inicia o diagnostico, para orcar ja na abertura da OS.
            T::StartDiagnosis => new TransitionRule([S::Received], S::InDiagnosis, [P::DiagnosisRecord, P::QuoteDraft], false, E::StatusChanged),
            T::SendQuote => new TransitionRule([S::InDiagnosis], S::AwaitingApproval, [P::QuoteSend], false, E::QuoteSent),
            T::ApproveAwaitingPart => new TransitionRule([S::AwaitingApproval], S::AwaitingPart, [P::QuoteRecordDecision], false, E::QuoteApproved),
            T::ApprovePartAvailable => new TransitionRule([S::AwaitingApproval], S::InRepair, [P::QuoteRecordDecision], false, E::QuoteApproved),
            T::RefuseQuote => new TransitionRule([S::AwaitingApproval], S::ReadyForPickup, [P::QuoteRecordDecision], false, E::QuoteRefused, O::NotRepaired),
            T::ReviseQuote => new TransitionRule([S::AwaitingApproval], S::InDiagnosis, [P::QuoteRevise], false, E::QuoteRevised),
            T::PartReceived => new TransitionRule([S::AwaitingPart], S::InRepair, [P::RepairRecord, self::BALCAO], false, E::StatusChanged),
            T::MissingPart => new TransitionRule([S::InRepair], S::AwaitingPart, [P::RepairRecord], true, E::StatusChanged),
            T::NewDefect => new TransitionRule([S::InRepair], S::InDiagnosis, [P::RepairRecord], true, E::StatusChanged),
            T::CompleteService => new TransitionRule([S::InRepair], S::ReadyForPickup, [P::RepairRecord], false, E::StatusChanged, O::Repaired),
            T::RegisterDelivery => new TransitionRule([S::ReadyForPickup], S::Delivered, [P::ServiceOrderCreate], false, E::Delivered),
            T::Cancel => new TransitionRule([S::Received, S::InDiagnosis], S::Cancelled, [P::ServiceOrderCancel], true, E::StatusChanged),
            T::ReturnUnrepaired => new TransitionRule([S::InDiagnosis, S::AwaitingPart, S::InRepair], S::ReadyForPickup, [P::RepairRecord, self::BALCAO], true, E::StatusChanged, O::NotRepaired),
            T::BackToRepair => new TransitionRule([S::ReadyForPickup], S::InRepair, [P::RepairRecord], true, E::StatusChanged, null, O::Repaired),
            T::WarrantyCoveredStartRepair => new TransitionRule([S::InDiagnosis], S::InRepair, [P::WarrantyCoverageDecide], false, E::StatusChanged),
        };
    }

    /** @return list<T> */
    public static function all(): array
    {
        return T::cases();
    }
}
