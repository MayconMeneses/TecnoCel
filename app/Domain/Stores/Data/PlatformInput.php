<?php

namespace App\Domain\Stores\Data;

use InvalidArgumentException;

/** Validacao da entrada dos comandos de plataforma (lista permitida; mensagens em pt-BR sem eco do valor). */
final class PlatformInput
{
    public static function name(string $valor): string
    {
        $nome = trim((string) preg_replace('/\s+/u', ' ', $valor));
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
            throw new InvalidArgumentException('O nome da loja deve ter de 2 a 120 caracteres.');
        }
        if (preg_match("/^[\p{L}\p{N}][\p{L}\p{N} .,&'\-]*$/u", $nome) !== 1) {
            throw new InvalidArgumentException("O nome da loja aceita letras, numeros, espaco e . , & ' - (comecando por letra ou numero).");
        }

        return $nome;
    }

    public static function operator(?string $valor): string
    {
        $op = trim((string) $valor);
        if ($op === '') {
            throw new InvalidArgumentException('Informe quem executa o comando com --operator=<identificador>.');
        }
        if (preg_match('/^[A-Za-z0-9._-]{2,40}$/', $op) !== 1) {
            throw new InvalidArgumentException('--operator deve ter de 2 a 40 caracteres entre letras, numeros, ponto, hifen e sublinhado.');
        }

        return $op;
    }

    public static function reason(?string $valor): string
    {
        $motivo = trim((string) $valor);
        if (mb_strlen($motivo) < 3 || mb_strlen($motivo) > 300 || preg_match('/[\x00-\x1F\x7F]/', $motivo) === 1) {
            throw new InvalidArgumentException('Informe o motivo com --reason=<texto> (3 a 300 caracteres, sem quebra de linha).');
        }

        return $motivo;
    }

    public static function storeId(mixed $valor): int
    {
        if (! is_string($valor) && ! is_int($valor)) {
            throw new InvalidArgumentException('O id da loja deve ser um inteiro positivo.');
        }
        $texto = (string) $valor;
        if (preg_match('/^[1-9][0-9]{0,17}$/', $texto) !== 1) {
            throw new InvalidArgumentException('O id da loja deve ser um inteiro positivo.');
        }

        return (int) $texto;
    }
}
