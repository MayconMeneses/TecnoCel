<?php

namespace App\Domain\Customers;

/** Normaliza telefone brasileiro: so digitos com DDI 55 (phone_digits) e E.164 para o WhatsApp. */
final class PhoneNumber
{
    /** @return ?string digitos com DDI 55 (12 ou 13 digitos) ou null se invalido */
    public static function digits(string $entrada): ?string
    {
        $d = (string) preg_replace('/\D+/', '', $entrada);
        if (strlen($d) === 10 || strlen($d) === 11) {
            $d = '55'.$d;
        }
        if (! in_array(strlen($d), [12, 13], true) || ! str_starts_with($d, '55') || $d[2] === '0') {
            return null;
        }

        return $d;
    }

    public static function e164(string $digitos): string
    {
        return '+'.$digitos;
    }
}
