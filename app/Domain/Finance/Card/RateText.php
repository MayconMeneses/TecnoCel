<?php

namespace App\Domain\Finance\Card;

/** Taxa escrita na tela ("5,09" ou "5.09") para pontos-base (509) e de volta, sem ponto flutuante (D-67). */
final class RateText
{
    /** "" vira null (parcela nao oferecida); fora do formato ou de 0 a 49,99%: false. */
    public static function toBasisPoints(string $texto): int|false|null
    {
        $texto = trim(str_replace([' ', '%'], '', $texto));
        if ($texto === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2})(?:[.,](\d{1,2}))?$/', $texto, $m) !== 1) {
            return false;
        }
        $bp = ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '0', 2, '0');

        return $bp <= 4999 ? $bp : false;
    }

    public static function format(?int $bp): string
    {
        return $bp === null ? '' : intdiv($bp, 100).','.str_pad((string) ($bp % 100), 2, '0', STR_PAD_LEFT);
    }
}
