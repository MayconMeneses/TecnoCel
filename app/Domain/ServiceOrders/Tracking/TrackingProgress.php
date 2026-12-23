<?php

namespace App\Domain\ServiceOrders\Tracking;

use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;

/** Etapas e frase simples do acompanhamento para o cliente (D-99). */
final class TrackingProgress
{
    /** @return list<array{label: string, state: 'done'|'current'|'next'}> vazio na OS cancelada */
    public static function steps(S $status, ?ServiceOrderOutcome $desfecho): array
    {
        $atual = match ($status) {
            S::Received => 0,
            S::InDiagnosis => 1,
            S::AwaitingApproval => 2,
            S::AwaitingPart, S::InRepair => 3,
            S::ReadyForPickup => 4,
            S::Delivered => 5,
            S::Cancelled => null,
        };
        if ($atual === null) {
            return [];
        }
        $etapas = ['Aparelho recebido', 'Em diagnóstico', 'Aprovação do orçamento', 'Conserto', 'Pronto para retirada', 'Entregue'];
        if ($desfecho === ServiceOrderOutcome::NotRepaired) {
            // Devolvido sem conserto: estas duas etapas podem nao ter acontecido.
            unset($etapas[2], $etapas[3]);
        }
        $lista = [];
        foreach ($etapas as $i => $rotulo) {
            $lista[] = ['label' => $rotulo, 'state' => match (true) {
                $i < $atual || $status === S::Delivered => 'done',
                $i === $atual => 'current',
                default => 'next',
            }];
        }

        return $lista;
    }

    public static function message(S $status, ?ServiceOrderOutcome $desfecho): string
    {
        $semConserto = $desfecho === ServiceOrderOutcome::NotRepaired;

        return match ($status) {
            S::Received => 'Seu aparelho está na loja e logo será avaliado.',
            S::InDiagnosis => 'O técnico está avaliando o aparelho.',
            S::AwaitingApproval => 'O orçamento está pronto. Confira abaixo e fale com a loja para aprovar ou recusar.',
            S::AwaitingPart => 'O conserto foi aprovado e a loja aguarda a chegada da peça.',
            S::InRepair => 'Seu aparelho está sendo consertado.',
            S::ReadyForPickup => $semConserto ? 'O aparelho está pronto para retirada, sem conserto.' : 'O conserto terminou. Você já pode retirar o aparelho.',
            S::Delivered => $semConserto ? 'O aparelho foi devolvido sem conserto.' : 'O aparelho foi entregue. Obrigado pela confiança!',
            S::Cancelled => 'Esta ordem de serviço foi cancelada. Em caso de dúvida, fale com a loja.',
        };
    }
}
