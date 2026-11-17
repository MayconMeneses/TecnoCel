<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\ServiceOrders\Models\ServiceOrderCounter;
use App\Support\Tenancy\CurrentStore;

/**
 * Reserva o proximo numero de protocolo da loja (OS-M01). Deve rodar dentro da transacao de abertura da OS:
 * o lock de linha em store_settings serializa as aberturas concorrentes da mesma loja, e o numero so existe se a
 * transacao confirmar (sem buracos por falha). UNIQUE (store_id, number) e a rede de seguranca do banco.
 */
class ReserveProtocolNumber
{
    public function __construct(private readonly CurrentStore $loja) {}

    /** Trava a linha do contador (criando-a se a loja ainda nao tem configuracao). */
    public function lock(): ServiceOrderCounter
    {
        ServiceOrderCounter::query()->insertOrIgnore(['store_id' => $this->loja->require()]);

        return ServiceOrderCounter::query()->lockForUpdate()->firstOrFail();
    }

    /** Avanca o contador travado e devolve o numero reservado. */
    public function advance(ServiceOrderCounter $contador): int
    {
        $proximo = $contador->last_service_order_number + 1;
        $contador->forceFill(['last_service_order_number' => $proximo])->save();

        return $proximo;
    }
}
