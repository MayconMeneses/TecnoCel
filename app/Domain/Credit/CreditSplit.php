<?php

namespace App\Domain\Credit;

use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Card\PaymentChoice;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Divide o total em pago agora e fiado (D-72), no servidor. Sem fiado: tudo pago. Com fiado: cliente obrigatorio, pago
 * agora de zero ate menos que o total e data combinada opcional (de hoje ate um ano). Erros nas chaves customer,
 * paidNow e dueOn.
 */
final readonly class CreditSplit
{
    private function __construct(public Money $paid, public Money $credit, public ?CarbonImmutable $dueOn) {}

    public static function resolve(Money $total, PaymentChoice $escolha, ?Customer $cliente): self
    {
        if (! $escolha->credit) {
            return new self($total, Money::zero(), null);
        }
        $erros = [];
        if ($cliente === null) {
            $erros['customer'] = 'Escolha o cliente: o fiado fica no nome dele.';
        }
        $pago = trim($escolha->paidNow) === '' ? Money::zero() : MoneyParser::tryParse($escolha->paidNow);
        if ($pago === null || $pago->isNegative() || ! $pago->lessThan($total)) {
            $erros['paidNow'] = 'O valor pago agora vai de zero até menos que o total ('.$total->format().'); o resto fica fiado.';
        }
        try {
            $data = self::dueDate($escolha->dueOn);
        } catch (ValidationException $e) {
            $erros += array_map(fn (array $m): string => $m[0], $e->errors());
            $data = null;
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        /** @var Money $pago */
        return new self($pago, $total->subtract($pago), $data);
    }

    /** Data combinada (AAAA-MM-DD) de hoje ate um ano; vazio = sem data. Erro na chave dueOn. */
    public static function dueDate(string $texto): ?CarbonImmutable
    {
        if (trim($texto) === '') {
            return null;
        }
        $hoje = CarbonImmutable::now('America/Fortaleza')->startOfDay();
        $data = preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $texto, 'America/Fortaleza') : null;
        if (! $data instanceof CarbonImmutable || $data->lessThan($hoje) || $data->greaterThan($hoje->addYear())) {
            throw ValidationException::withMessages(['dueOn' => 'A data combinada vai de hoje até um ano.']);
        }

        return $data;
    }

    public function hasCredit(): bool
    {
        return $this->credit->isPositive();
    }
}
