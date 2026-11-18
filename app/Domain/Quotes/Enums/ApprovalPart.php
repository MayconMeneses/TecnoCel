<?php

namespace App\Domain\Quotes\Enums;

use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;

/** Situacao da peca na aprovacao: define se a OS vai a em_conserto ou a aguardando_peca (motor de estados, lote 2.2). */
enum ApprovalPart: string
{
    case Available = 'available';
    case ToObtain = 'to_obtain';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Peça disponível (vai para o conserto)',
            self::ToObtain => 'Peça a obter (aguarda a peça)',
        };
    }

    public function transition(): ServiceOrderTransition
    {
        return match ($this) {
            self::Available => ServiceOrderTransition::ApprovePartAvailable,
            self::ToObtain => ServiceOrderTransition::ApproveAwaitingPart,
        };
    }
}
