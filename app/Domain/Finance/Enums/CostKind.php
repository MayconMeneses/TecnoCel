<?php

namespace App\Domain\Finance\Enums;

/** Categoria do custo direto da OS (FIN-003, FINANCIAL_RULES secao 2): peca, servico terceirizado ou outros. */
enum CostKind: string
{
    case Part = 'part';
    case ThirdPartyService = 'third_party_service';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Part => 'Peça',
            self::ThirdPartyService => 'Serviço terceirizado',
            self::Other => 'Outro custo',
        };
    }
}
