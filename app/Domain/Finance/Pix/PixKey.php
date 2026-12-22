<?php

namespace App\Domain\Finance\Pix;

use InvalidArgumentException;

/**
 * Chave Pix no formato do diretorio de chaves do Banco Central (DICT), que e o que o banco do cliente consulta ao ler o
 * QR: CPF com 11 digitos, CNPJ com 14 caracteres, celular como +55 DDD numero, e-mail em minusculas e chave aleatoria
 * (UUID) em minusculas. A loja escolhe o tipo, porque 11 digitos tanto podem ser CPF quanto celular com DDD; o celular
 * digitado sem +55 gerava um QR com chave inexistente (achado do dono em 2026-12-20).
 */
final class PixKey
{
    /** @var array<string, string> */
    public const TYPES = ['cpf' => 'CPF', 'cnpj' => 'CNPJ', 'celular' => 'Celular', 'email' => 'E-mail', 'aleatoria' => 'Chave aleatória'];

    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    private const EMAIL = '/^[a-z0-9.!#$&\'*+\/=?^_`{|}~-]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/';

    /** Chave pronta para o QR a partir do que a pessoa digitou; erro com o texto para a tela. */
    public static function normalize(string $tipo, string $digitado): string
    {
        $bruto = trim($digitado);
        $chave = match ($tipo) {
            'cpf' => self::cpf(preg_replace('/\D/', '', $bruto) ?? ''),
            'cnpj' => self::cnpj(strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $bruto) ?? '')),
            'celular' => self::celular(preg_replace('/\D/', '', $bruto) ?? ''),
            'email' => preg_match(self::EMAIL, mb_strtolower($bruto)) === 1 && strlen($bruto) <= 77 ? mb_strtolower($bruto) : null,
            'aleatoria' => preg_match(self::UUID, mb_strtolower($bruto)) === 1 ? mb_strtolower($bruto) : null,
            default => throw new InvalidArgumentException('Escolha o tipo da chave Pix.'),
        };
        if ($chave === null) {
            throw new InvalidArgumentException(match ($tipo) {
                'cpf' => 'CPF inválido: confira os 11 números.',
                'cnpj' => 'CNPJ inválido: confira os 14 caracteres.',
                'celular' => 'Celular inválido: informe o DDD e o número, por exemplo (88) 99999-0000.',
                'email' => 'E-mail inválido.',
                default => 'Chave aleatória inválida: copie do app do banco, no formato 0a1b2c3d-....',
            });
        }

        return $chave;
    }

    /** Tipo de uma chave ja gravada; null quando ela nao esta no formato do Pix (precisa ser salva de novo). */
    public static function typeOf(string $chave): ?string
    {
        return match (true) {
            preg_match('/^\+55[1-9][0-9]9?[0-9]{8}$/', $chave) === 1 => 'celular',
            preg_match(self::UUID, $chave) === 1 => 'aleatoria',
            str_contains($chave, '@') => preg_match(self::EMAIL, $chave) === 1 ? 'email' : null,
            self::cpf($chave) === $chave => 'cpf',
            self::cnpj($chave) === $chave => 'cnpj',
            default => null,
        };
    }

    public static function isValid(string $chave): bool
    {
        return self::typeOf($chave) !== null;
    }

    private static function celular(string $numeros): ?string
    {
        if (strlen($numeros) >= 12 && str_starts_with($numeros, '55')) {
            $numeros = substr($numeros, 2);
        }

        // DDD de 11 a 99 e numero de 8 digitos (fixo) ou 9 comecando por 9 (celular).
        return preg_match('/^[1-9][0-9](9[0-9]{8}|[2-8][0-9]{7})$/', $numeros) === 1 ? '+55'.$numeros : null;
    }

    private static function cpf(string $n): ?string
    {
        if (preg_match('/^[0-9]{11}$/', $n) !== 1 || preg_match('/^(\d)\1{10}$/', $n) === 1) {
            return null;
        }

        return self::digitos($n, 9, 10) === substr($n, 9, 2) ? $n : null;
    }

    /** CNPJ numerico ou alfanumerico (Receita, a partir de 2026): 12 caracteres e 2 digitos verificadores. */
    private static function cnpj(string $n): ?string
    {
        if (preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $n) !== 1 || preg_match('/^(\d)\1{13}$/', $n) === 1) {
            return null;
        }

        return self::digitos($n, 12, 0) === substr($n, 12, 2) ? $n : null;
    }

    /**
     * Dois digitos verificadores do modulo 11. CPF: pesos de 10 (e 11) para baixo. CNPJ: pesos 2 a 9 da direita para a
     * esquerda, com o valor de cada caractere = codigo ASCII - 48 (vale para os numericos e os alfanumericos).
     */
    private static function digitos(string $n, int $tamanho, int $pesoInicial): string
    {
        $base = substr($n, 0, $tamanho);
        for ($k = 0; $k < 2; $k++) {
            $soma = 0;
            $len = strlen($base);
            for ($i = 0; $i < $len; $i++) {
                $valor = ord($base[$i]) - 48;
                $peso = $pesoInicial > 0 ? $pesoInicial + $k - $i : 2 + (($len - 1 - $i) % 8);
                $soma += $valor * $peso;
            }
            $resto = $soma % 11;
            $base .= (string) ($resto < 2 ? 0 : 11 - $resto);
        }

        return substr($base, $tamanho, 2);
    }
}
