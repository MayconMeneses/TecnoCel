<?php

namespace App\Domain\Finance;

use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Validation\ValidationException;

/** Validacoes de entrada comuns aos lancamentos de dinheiro: valor pt-BR, motivo, chave de idempotencia e REAUTH. */
final class MoneyInput
{
    /** Teto por lancamento, igual ao CHECK do banco (R$ 1.000.000,00). */
    public const MAX_CENTS = 100000000;

    public static function positive(string $texto, string $campo): Money
    {
        $valor = MoneyParser::tryParse($texto);
        if ($valor === null || ! $valor->isPositive() || $valor->cents() > self::MAX_CENTS) {
            throw ValidationException::withMessages([$campo => 'Informe um valor maior que zero, até R$ 1.000.000,00 (ex.: 150,00).']);
        }

        return $valor;
    }

    public static function reason(string $texto, string $campo): string
    {
        $motivo = trim((string) preg_replace('/\s+/u', ' ', $texto));
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 300) {
            throw ValidationException::withMessages([$campo => 'Informe o motivo (5 a 300 caracteres).']);
        }

        return $motivo;
    }

    public static function key(string $chave): string
    {
        if (preg_match('/^[A-Za-z0-9]{16,64}$/', $chave) !== 1) {
            throw ValidationException::withMessages(['requestKey' => 'Chave da operação inválida. Recarregue a página e tente de novo.']);
        }

        return $chave;
    }

    public static function requireRecentPassword(): void
    {
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
    }

    /** Mesma chave devolve o lancamento ja gravado; usada em outra OS ou para outro tipo e erro de uso. */
    public static function repeated(Payment $anterior, ServiceOrder $os, PaymentType $tipo): Payment
    {
        if ($anterior->service_order_id !== $os->id || $anterior->type !== $tipo) {
            throw ValidationException::withMessages(['requestKey' => 'Esta chave de operação já foi usada para outro lançamento.']);
        }

        return $anterior;
    }
}
