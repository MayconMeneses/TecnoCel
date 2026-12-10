<?php

namespace App\Domain\ServiceOrders;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Entrega combinada (D-77): dia e, se houver, hora, no fuso America/Fortaleza. So o dia vira 23:59:59 (como sempre foi
 * gravado); com hora, os segundos sao 00. E isso que diz se a entrega tem hora marcada e dispara o aviso.
 */
final class DeliverySlot
{
    public const FUSO = 'America/Fortaleza';

    /** Null se o dia ou a hora forem invalidos, ja tiverem passado ou estiverem a mais de dois anos. */
    public static function parse(string $data, string $hora = ''): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) !== 1 || ($hora !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) !== 1)) {
            return null;
        }
        try {
            $dia = CarbonImmutable::createFromFormat('!Y-m-d', $data, self::FUSO);
        } catch (InvalidFormatException) {
            return null;
        }
        if ($dia->format('Y-m-d') !== $data) {
            return null;
        }
        $agora = CarbonImmutable::now(self::FUSO);
        $momento = $hora === '' ? $dia->endOfDay()->setMicroseconds(0) : $dia->setTimeFromTimeString($hora.':00');

        return $momento <= $agora || $dia > $agora->startOfDay()->addYears(2) ? null : $momento;
    }

    public static function hasTime(CarbonInterface $momento): bool
    {
        return $momento->second === 0;
    }

    /** Ex.: 10/12/2026 às 15:00, ou só 10/12/2026 quando não há hora marcada. */
    public static function label(CarbonInterface $momento): string
    {
        $local = CarbonImmutable::instance($momento)->setTimezone(self::FUSO);

        return $local->format(self::hasTime($local) ? 'd/m/Y \à\s H:i' : 'd/m/Y');
    }
}
