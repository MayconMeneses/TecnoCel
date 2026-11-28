<?php

namespace App\Domain\Finance\Card;

use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\MoneyInput;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Detalhes do pagamento gravados ao lado do valor (D-67), sempre recalculados no servidor a partir da escolha da tela e
 * das taxas guardadas: nenhum numero de juros, taxa ou troco vem pronto do navegador. Cartao sem maquininha escolhida
 * grava como antes (sem detalhes); dinheiro sem valor entregue tambem.
 */
final readonly class PaymentDetails
{
    public function __construct(
        public ?int $machineId = null,
        public ?int $installments = null,
        public ?CardFeePayer $payer = null,
        public ?Money $surcharge = null,
        public ?Money $fee = null,
        public ?Money $tendered = null,
    ) {}

    /** Escolha da tela -> detalhes; erros nas chaves cardMachine, installments e cashTendered. Chamar no contexto da loja. */
    public static function resolve(PaymentMethod $metodo, Money $valor, PaymentChoice $escolha): self
    {
        if ($metodo === PaymentMethod::Cash) {
            if (trim($escolha->tendered) === '') {
                return new self;
            }
            $entregue = MoneyParser::tryParse($escolha->tendered);
            if ($entregue === null || $entregue->lessThan($valor) || $entregue->cents() > MoneyInput::MAX_CENTS) {
                throw ValidationException::withMessages(['cashTendered' => 'O valor entregue precisa ser igual ou maior que '.$valor->format().', até R$ 1.000.000,00.']);
            }

            return new self(tendered: $entregue);
        }
        if (! in_array($metodo, [PaymentMethod::CreditCard, PaymentMethod::DebitCard], true) || $escolha->machine === '') {
            return new self;
        }
        $maquina = Str::isUuid($escolha->machine) ? CardMachine::query()->where('public_id', $escolha->machine)->where('active', true)->first() : null;
        if ($maquina === null) {
            throw ValidationException::withMessages(['cardMachine' => 'Escolha uma maquininha em uso.']);
        }
        if ($metodo === PaymentMethod::DebitCard) {
            if ($maquina->debit_rate_bp === null) {
                throw ValidationException::withMessages(['cardMachine' => 'Esta maquininha não está cadastrada para débito.']);
            }
            [$parcelas, $taxa, $quem] = [1, $maquina->debit_rate_bp, CardFeePayer::Store];
        } else {
            $parcelas = $escolha->installments;
            $taxa = $maquina->creditOptions()[$parcelas] ?? null;
            if ($taxa === null) {
                throw ValidationException::withMessages(['installments' => 'Escolha uma das parcelas oferecidas por esta maquininha.']);
            }
            $quem = CardFeePayer::tryFrom($escolha->payer) ?? CardFeePayer::Customer;
        }
        $plano = InstallmentQuote::for($valor, $parcelas, $taxa, $quem);

        return new self($maquina->id, $parcelas, $quem, $plano->surcharge, $plano->fee);
    }

    /** @return array<string, int|string|Money|null> colunas do banco (dinheiro como Money, para o MoneyCast) */
    public function columns(): array
    {
        return [
            'card_machine_id' => $this->machineId,
            'card_installments' => $this->installments,
            'card_fee_payer' => $this->payer?->value,
            'card_surcharge' => $this->surcharge,
            'card_fee' => $this->fee,
            'cash_tendered' => $this->tendered,
        ];
    }
}
