<?php

namespace App\Domain\ServiceOrders\Enums;

/** Indicador de desbloqueio informado no recebimento. So o indicador: senha ou padrao nunca sao guardados (D-06). */
enum LockAccessStatus: string
{
    case NotInformed = 'not_informed';
    case UnlockedByCustomer = 'unlocked_by_customer';
    case InformedByCustomer = 'informed_by_customer';

    public function label(): string
    {
        return match ($this) {
            self::NotInformed => 'Não informado',
            self::UnlockedByCustomer => 'Aparelho entregue desbloqueado',
            self::InformedByCustomer => 'Cliente informou o desbloqueio',
        };
    }
}
