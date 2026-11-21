<?php

namespace App\Domain\Stock\Data;

use App\Domain\Stock\Barcode;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;

/**
 * Leitura dos campos digitados no estoque (D-50). Cada metodo devolve o valor ou grava a mensagem em $erros com a chave
 * do campo da tela; quem chama lanca a ValidationException com todos os erros juntos.
 */
final class StockInput
{
    public const MAX_UNIT_CENTS = 10000000;   // R$ 100.000,00, mesmo teto da venda

    /** @param  array<string, string>  $erros */
    public static function quantity(string $digitado, string $campo, array &$erros, int $max = 10000): int
    {
        $qtd = preg_match('/^\d{1,5}$/', trim($digitado)) === 1 ? (int) trim($digitado) : 0;
        if ($qtd < 1 || $qtd > $max) {
            $erros[$campo] = "Informe a quantidade de 1 a {$max}.";
        }

        return $qtd;
    }

    /**
     * Ajuste: inteiro com sinal, diferente de zero (ex.: -2 ou 3).
     *
     * @param  array<string, string>  $erros
     */
    public static function delta(string $digitado, string $campo, array &$erros): int
    {
        $limpo = str_replace(' ', '', trim($digitado));
        $delta = preg_match('/^[+-]?\d{1,5}$/', $limpo) === 1 ? (int) $limpo : 0;
        if ($delta === 0 || abs($delta) > 10000) {
            $erros[$campo] = 'Informe quanto entra (ex.: 3) ou sai (ex.: -2), até 10000.';
        }

        return $delta;
    }

    /**
     * Valor opcional em reais; em branco vira null.
     *
     * @param  array<string, string>  $erros
     */
    public static function money(string $digitado, string $campo, array &$erros, bool $aceitaZero): ?Money
    {
        if (trim($digitado) === '') {
            return null;
        }
        $valor = MoneyParser::tryParse($digitado);
        $minimo = $aceitaZero ? 0 : 1;
        if ($valor === null || $valor->cents() < $minimo || $valor->cents() > self::MAX_UNIT_CENTS) {
            $erros[$campo] = $aceitaZero ? 'Informe de R$ 0,00 a R$ 100.000,00, ou deixe em branco.' : 'Informe de R$ 0,01 a R$ 100.000,00, ou deixe em branco.';

            return null;
        }

        return $valor;
    }

    /**
     * Estoque minimo opcional (aviso de estoque baixo).
     *
     * @param  array<string, string>  $erros
     */
    public static function minimum(string $digitado, string $campo, array &$erros): ?int
    {
        $limpo = trim($digitado);
        if ($limpo === '') {
            return null;
        }
        if (preg_match('/^\d{1,5}$/', $limpo) !== 1 || (int) $limpo > 10000) {
            $erros[$campo] = 'Informe o estoque mínimo de 0 a 10000, ou deixe em branco.';

            return null;
        }

        return (int) $limpo;
    }

    /**
     * Codigo de barras opcional.
     *
     * @param  array<string, string>  $erros
     */
    public static function barcode(string $digitado, string $campo, array &$erros): ?string
    {
        if (trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $digitado)) === '') {
            return null;
        }
        $codigo = Barcode::normalize($digitado);
        if ($codigo === null) {
            $erros[$campo] = 'Código de barras inválido: confira os números (EAN e UPC têm dígito verificador) ou use até 48 letras e números.';
        }

        return $codigo;
    }

    /** @param  array<string, string>  $erros */
    public static function reason(string $digitado, string $campo, array &$erros): string
    {
        $motivo = trim((string) preg_replace('/\s+/u', ' ', $digitado));
        if (mb_strlen($motivo) < 2 || mb_strlen($motivo) > 200) {
            $erros[$campo] = 'Informe o motivo (2 a 200 caracteres).';
        }

        return $motivo;
    }
}
