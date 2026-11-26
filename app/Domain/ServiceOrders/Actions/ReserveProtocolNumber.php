<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderCounter;
use App\Support\Tenancy\CurrentStore;
use Carbon\CarbonImmutable;

/**
 * Reserva o proximo numero de protocolo da loja (OS-M01). Deve rodar dentro da transacao de abertura da OS:
 * o lock de linha em store_settings serializa as aberturas concorrentes da mesma loja, e o numero so existe se a
 * transacao confirmar (sem buracos por falha). D-58: a contagem recomeca em 1 no primeiro protocolo de cada ano (fuso
 * da loja); UNIQUE (store_id, number_year, number) e a rede de seguranca do banco.
 */
class ReserveProtocolNumber
{
    public const TIMEZONE = 'America/Fortaleza';

    public function __construct(private readonly CurrentStore $loja) {}

    /** Trava a linha do contador (criando-a se a loja ainda nao tem configuracao). */
    public function lock(): ServiceOrderCounter
    {
        ServiceOrderCounter::query()->insertOrIgnore(['store_id' => $this->loja->require()]);

        return ServiceOrderCounter::query()->lockForUpdate()->firstOrFail();
    }

    /** Ano do protocolo que for reservado agora (ano civil no fuso da loja). */
    public static function currentYear(): int
    {
        return CarbonImmutable::now(self::TIMEZONE)->year;
    }

    /**
     * Avanca o contador travado no ano dado e devolve o numero reservado (1 no primeiro protocolo do ano). Se o ano do
     * contador for outro (virada do ano, ou relogio que voltou), segue do maior numero ja usado nesse ano na loja.
     */
    public function advance(ServiceOrderCounter $contador, int $ano): int
    {
        $proximo = (int) $contador->service_order_number_year === $ano
            ? (int) $contador->last_service_order_number + 1
            : (int) ServiceOrder::query()->where('number_year', $ano)->max('number') + 1;
        $contador->forceFill(['last_service_order_number' => $proximo, 'service_order_number_year' => $ano])->save();

        return $proximo;
    }
}
