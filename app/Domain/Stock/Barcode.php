<?php

namespace App\Domain\Stock;

/**
 * Codigo de barras do item do estoque (D-50): texto, nunca numero (zeros a esquerda ficam). Tira caracteres de controle
 * (o Enter ou Tab que o leitor manda no fim) e espacos das pontas. So digitos com 8, 12, 13 ou 14 posicoes e tratado
 * como EAN-8, UPC-A, EAN-13 ou GTIN-14 e precisa do digito verificador; o resto vale como Code 128 (ASCII visivel, ate
 * 48 caracteres). Consulta sempre por igualdade exata.
 */
final class Barcode
{
    public const MAX = 48;

    /** @return ?string o codigo normalizado, ou null se nao for um codigo valido */
    public static function normalize(string $lido): ?string
    {
        $limpo = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $lido));
        if ($limpo === '' || strlen($limpo) > self::MAX || preg_match('/^[ -~]+$/', $limpo) !== 1) {
            return null;
        }
        if (preg_match('/^[0-9]+$/', $limpo) === 1 && in_array(strlen($limpo), [8, 12, 13, 14], true)) {
            return self::gtinValido($limpo) ? $limpo : null;
        }

        return $limpo;
    }

    /** Digito verificador GS1: pesos 3 e 1 alternados a partir da direita, sem contar o proprio digito. */
    public static function gtinValido(string $digitos): bool
    {
        $soma = 0;
        $corpo = substr($digitos, 0, -1);
        for ($i = strlen($corpo) - 1, $peso = 3; $i >= 0; $i--, $peso = 4 - $peso) {
            $soma += (int) $corpo[$i] * $peso;
        }

        return (10 - $soma % 10) % 10 === (int) substr($digitos, -1);
    }
}
