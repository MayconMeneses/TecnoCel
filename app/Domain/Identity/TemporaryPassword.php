<?php

namespace App\Domain\Identity;

/** Senha temporaria (D-13): aleatoria, sem caracteres ambiguos, exibida uma unica vez e trocada no 1o acesso. */
final class TemporaryPassword
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

    public static function generate(int $length = 16): string
    {
        $senha = '';
        for ($i = 0; $i < $length; $i++) {
            $senha .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $senha;
    }
}
