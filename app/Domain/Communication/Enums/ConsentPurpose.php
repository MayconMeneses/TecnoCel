<?php

namespace App\Domain\Communication\Enums;

/** Finalidade do consentimento de comunicacao (docs/database/02): atualizacao da OS e pos-venda. */
enum ConsentPurpose: string
{
    case OsUpdates = 'os_updates';
    case AfterSales = 'after_sales';

    public function label(): string
    {
        return match ($this) {
            self::OsUpdates => 'Atualizações da ordem de serviço',
            self::AfterSales => 'Pós-venda (mensagem 7 dias depois da entrega)',
        };
    }
}
