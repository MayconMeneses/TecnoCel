<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Card\CardFeePayer;
use App\Domain\Finance\Card\InstallmentPlan;
use App\Domain\Finance\Card\InstallmentQuote;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Data\OrderBalance;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\CreditLedger;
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

    /** D-72: fiado (venda e carrinho): valor pago agora (vazio = zero) e data combinada. */
    public bool $payCredit = false;

    public string $payPaidNow = '';

    public string $payDueOn = '';

    public function updatedPayMachine(): void
    {
        $this->payInstallments = '1';
    }

    protected function paymentChoice(): PaymentChoice
    {
        return new PaymentChoice($this->payMachine, (int) $this->payInstallments, $this->payPayer, $this->payTendered, $this->payCredit, $this->payPaidNow, $this->payDueOn);
    }

    protected function resetPayment(): void
    {
        $this->reset('payMachine', 'payInstallments', 'payPayer', 'payTendered', 'payCredit', 'payPaidNow', 'payDueOn');
    }

    /** D-105: o que falta receber, no formato digitado (virgula decimal); vazio quando a OS nao recebe nada. */
    protected function amountDue(OrderBalance $saldo): string
    {
        return $saldo->acceptsMoney && $saldo->limit->isPositive() ? str_replace('.', ',', $saldo->limit->toDecimalString()) : '';
    }

    /** @return array<string, mixed> dados do partial livewire.finance.partials.pagamento */
    protected function paymentPanel(User $ator, string $metodo, ?Money $valor, string $prefixo, bool $aceitaFiado = false, string $comprador = ''): array
    {
        $forma = PaymentMethod::tryFrom($metodo);
        $fiado = $aceitaFiado && $this->payCredit;
        $total = $valor;
        if ($fiado) {
            // D-72: o bloco de pagamento vale so para o valor pago agora; tudo fiado nao mostra forma.
            $valor = trim($this->payPaidNow) === '' ? Money::zero() : MoneyParser::tryParse($this->payPaidNow);
            $forma = $valor !== null && $valor->isPositive() ? $forma : null;
        }
        $valor = $valor !== null && $valor->isPositive() ? $valor : null;
        $dados = ['payPrefix' => $prefixo, 'payMethod' => $forma, 'payAmount' => $valor, 'payMachines' => collect(), 'payPlans' => [],
            'payPlan' => null, 'payPix' => null, 'payChange' => null, 'payShowFee' => $ator->hasPermission(Permission::ReportView),
            'payAllowsCredit' => $aceitaFiado, 'payCreditOwed' => $fiado ? $this->devidoPor($comprador) : null,
            'payCreditRest' => $fiado && $total !== null && $total->isPositive() ? $total->subtract($valor ?? Money::zero()) : null];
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

    /** @return array{total: Money, overdue: bool}|null o que o cliente ja deve no fiado (aviso, sem limite) */
    private function devidoPor(string $comprador): ?array
    {
        if ($comprador === '') {
            return null;
        }
        $itens = array_filter(app(CreditLedger::class)->open(), fn (array $i): bool => $i['customerId'] === $comprador);

        return ['total' => array_reduce($itens, fn (Money $s, array $i): Money => $s->add($i['balance']), Money::zero()),
            'overdue' => array_filter($itens, fn (array $i): bool => $i['overdue']) !== []];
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
