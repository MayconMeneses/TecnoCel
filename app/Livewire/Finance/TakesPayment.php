<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Card\CardFeePayer;
use App\Domain\Finance\Card\InstallmentPlan;
use App\Domain\Finance\Card\InstallmentQuote;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\StorePix;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;

/**
 * Bloco de pagamento das tres telas que recebem dinheiro (D-67): maquininha, parcelas com o juros da tabela cadastrada,
 * quem paga o juros, QR do Pix com o valor e troco do dinheiro. A tela so mostra a conta; a Action refaz tudo no
 * servidor com as taxas guardadas (PaymentDetails). Taxa e liquido da loja so para quem ve relatorios (admin).
 */
trait TakesPayment
{
    /** public_id da maquininha; a Action confere loja e se esta em uso. */
    public string $payMachine = '';

    public string $payInstallments = '1';

    public string $payPayer = 'customer';

    public string $payTendered = '';

    public function updatedPayMachine(): void
    {
        $this->payInstallments = '1';
    }

    protected function paymentChoice(): PaymentChoice
    {
        return new PaymentChoice($this->payMachine, (int) $this->payInstallments, $this->payPayer, $this->payTendered);
    }

    protected function resetPayment(): void
    {
        $this->reset('payMachine', 'payInstallments', 'payPayer', 'payTendered');
    }

    /** @return array<string, mixed> dados do partial livewire.finance.partials.pagamento */
    protected function paymentPanel(User $ator, string $metodo, ?Money $valor, string $prefixo): array
    {
        $forma = PaymentMethod::tryFrom($metodo);
        $valor = $valor !== null && $valor->isPositive() ? $valor : null;
        $dados = ['payPrefix' => $prefixo, 'payMethod' => $forma, 'payAmount' => $valor, 'payMachines' => collect(), 'payPlans' => [],
            'payPlan' => null, 'payPix' => null, 'payChange' => null, 'payShowFee' => $ator->hasPermission(Permission::ReportView)];
        if ($forma === PaymentMethod::Pix && $valor !== null) {
            $dados['payPix'] = StorePix::forPayment($ator->store_id, $valor);
        }
        if ($forma === PaymentMethod::Cash && $valor !== null) {
            $entregue = MoneyParser::tryParse($this->payTendered);
            $dados['payChange'] = $entregue !== null && ! $entregue->lessThan($valor) ? $entregue->subtract($valor) : null;
        }
        if ($forma !== PaymentMethod::CreditCard && $forma !== PaymentMethod::DebitCard) {
            return $dados;
        }
        $maquinas = CardMachine::query()->where('active', true)->orderBy('nickname')->get();
        if ($maquinas->count() === 1 && $this->payMachine === '') {
            $this->payMachine = (string) $maquinas->first()?->public_id;
        }
        $dados['payMachines'] = $maquinas;
        $maquina = $maquinas->firstWhere('public_id', $this->payMachine);
        if (! $maquina instanceof CardMachine || $valor === null) {
            return $dados;
        }
        $dados['payPlans'] = $forma === PaymentMethod::DebitCard ? $this->planoDebito($maquina, $valor) : $this->planosCredito($maquina, $valor);
        $dados['payPlan'] = collect($dados['payPlans'])->firstWhere('installments', $forma === PaymentMethod::DebitCard ? 1 : (int) $this->payInstallments);

        return $dados;
    }

    /** @return list<InstallmentPlan> */
    private function planosCredito(CardMachine $maquina, Money $valor): array
    {
        $quem = CardFeePayer::tryFrom($this->payPayer) ?? CardFeePayer::Customer;
        $planos = [];
        foreach ($maquina->creditOptions() as $parcelas => $taxa) {
            $planos[] = InstallmentQuote::for($valor, $parcelas, $taxa, $quem);
        }

        return $planos;
    }

    /** @return list<InstallmentPlan> */
    private function planoDebito(CardMachine $maquina, Money $valor): array
    {
        return $maquina->debit_rate_bp === null ? [] : [InstallmentQuote::for($valor, 1, $maquina->debit_rate_bp, CardFeePayer::Store)];
    }
}
