<?php

namespace App\Domain\ServiceOrders\Enums;

/** Os oito status do fluxo (secao 12). A tabela de transicoes e do lote 2.2; aqui so o vocabulario. */
enum ServiceOrderStatus: string
{
    case Received = 'recebido';
    case InDiagnosis = 'em_diagnostico';
    case AwaitingApproval = 'aguardando_aprovacao';
    case AwaitingPart = 'aguardando_peca';
    case InRepair = 'em_conserto';
    case ReadyForPickup = 'pronto_para_retirada';
    case Delivered = 'entregue';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Recebido',
            self::InDiagnosis => 'Em diagnóstico',
            self::AwaitingApproval => 'Aguardando aprovação',
            self::AwaitingPart => 'Aguardando peça',
            self::InRepair => 'Em conserto',
            self::ReadyForPickup => 'Pronto para retirada',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }
}
