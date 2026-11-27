<?php

namespace App\Domain\Devices;

/**
 * Escrita unica do armazenamento (D-61): "128gb", "128 G" e "128 GB" viram "128 GB"; "1tb" vira "1 TB". O que nao for
 * numero com GB ou TB fica como foi digitado (espacos colapsados). Assim a mesma capacidade nao aparece duas vezes no
 * catalogo da loja nem em escritas diferentes nas vendas.
 */
final class StorageText
{
    public static function normalize(string $valor): string
    {
        $texto = trim((string) preg_replace('/\s+/u', ' ', $valor));
        if (preg_match('/^(\d{1,5})\s*(g|gb|t|tb)$/i', $texto, $m) !== 1) {
            return $texto;
        }

        return ((int) $m[1]).' '.(strtolower($m[2][0]) === 't' ? 'TB' : 'GB');
    }
}
