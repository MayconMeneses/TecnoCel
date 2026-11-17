<?php

namespace App\Domain\ServiceOrders\Enums;

/** As 15 acoes de transicao da PERMISSIONS_MATRIX (secao 6). Regras de cada uma: ServiceOrderTransitions. */
enum ServiceOrderTransition: string
{
    case StartDiagnosis = 'iniciar_diagnostico';
    case SendQuote = 'enviar_orcamento';
    case ApproveAwaitingPart = 'aprovar_peca_a_obter';
    case ApprovePartAvailable = 'aprovar_peca_disponivel';
    case RefuseQuote = 'recusar_orcamento';
    case ReviseQuote = 'revisar_orcamento';
    case PartReceived = 'peca_recebida';
    case MissingPart = 'peca_faltante';
    case NewDefect = 'novo_defeito';
    case CompleteService = 'concluir_servico';
    case RegisterDelivery = 'registrar_entrega';
    case Cancel = 'cancelar';
    case ReturnUnrepaired = 'devolver_sem_conserto';
    case BackToRepair = 'voltar_para_conserto';
    case WarrantyCoveredStartRepair = 'garantia_coberta_iniciar_conserto';

    public function label(): string
    {
        return match ($this) {
            self::StartDiagnosis => 'Iniciar diagnóstico',
            self::SendQuote => 'Enviar orçamento',
            self::ApproveAwaitingPart => 'Aprovar (peça a obter)',
            self::ApprovePartAvailable => 'Aprovar (peça disponível)',
            self::RefuseQuote => 'Recusar orçamento',
            self::ReviseQuote => 'Revisar orçamento',
            self::PartReceived => 'Peça recebida',
            self::MissingPart => 'Peça faltante',
            self::NewDefect => 'Novo defeito encontrado',
            self::CompleteService => 'Concluir serviço',
            self::RegisterDelivery => 'Registrar entrega',
            self::Cancel => 'Cancelar',
            self::ReturnUnrepaired => 'Devolver sem conserto',
            self::BackToRepair => 'Voltar para conserto',
            self::WarrantyCoveredStartRepair => 'Garantia coberta: iniciar conserto',
        };
    }
}
