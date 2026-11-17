<?php

namespace App\Domain\ServiceOrders;

/** IMEI de 15 digitos com digito verificador (Luhn). Aceita espacos e hifens ao digitar. */
final class Imei
{
    /** @return ?string os 15 digitos, ou null se o texto nao for um IMEI valido */
    public static function normalize(string $informado): ?string
    {
        $limpo = (string) preg_replace('/[\s-]+/', '', $informado);
        if (preg_match('/^[0-9]{15}$/', $limpo) !== 1) {
            return null;
        }

        return self::passesLuhn($limpo) ? $limpo : null;
    }

    public static function passesLuhn(string $digitos): bool
    {
        $soma = 0;
        $dobrar = false;
        for ($i = strlen($digitos) - 1; $i >= 0; $i--) {
            $d = (int) $digitos[$i];
            if ($dobrar) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $soma += $d;
            $dobrar = ! $dobrar;
        }

        return $soma % 10 === 0;
    }
}
