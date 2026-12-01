<?php

namespace App\Livewire\Credit;

use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\WriteOffDebt;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Reports\CreditLedger;
use App\Livewire\Finance\TakesPayment;
use App\Support\Money\MoneyParser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Aba Fiado (D-72): quem deve, quanto e o que comprou ou fez, com pesquisa pelo nome (o termo nao vai para o endereco).
 * Receber parte ou tudo do fiado de venda (atendente e administrador); abater so o administrador, com senha e motivo.
 * Fiado de OS e recebido pelo pagamento da propria OS. As Actions reautorizam e conferem a loja.
 */
#[Layout('layouts.app')]
#[Title('Fiado')]
final class Index extends Component
{
    use TakesPayment;

    public string $search = '';

    /** Filtro vindo do aviso do painel: public_id do cliente (nunca nome ou telefone no endereco). */
    #[Locked]
    public string $customer = '';

    #[Locked]
    public string $receiving = '';

    #[Locked]
    public string $writingOff = '';

    #[Locked]
    public string $requestKey = '';

    public string $method = 'pix';

    public string $amount = '';

    public string $writeoffAmount = '';

    public string $writeoffReason = '';

    public string $feedback = '';

    public function mount(): void
    {
        abort_unless($this->ator()->hasPermission(Permission::PaymentRecord), 403);
        $cliente = (string) request()->query('cliente', '');
        $this->customer = Str::isUuid($cliente) ? $cliente : '';
        $this->requestKey = bin2hex(random_bytes(16));
    }

    public function startReceive(string $debtId): void
    {
        $this->resetErrorBag();
        $this->reset('amount', 'writingOff');
        $this->resetPayment();
        $this->receiving = Str::isUuid($debtId) ? $debtId : '';
    }

    public function startWriteOff(string $debtId): void
    {
        $this->resetErrorBag();
        $this->reset('writeoffAmount', 'writeoffReason', 'receiving');
        $this->writingOff = Str::isUuid($debtId) ? $debtId : '';
    }

    public function cancel(): void
    {
        $this->reset('receiving', 'writingOff', 'amount', 'writeoffAmount', 'writeoffReason');
        $this->resetErrorBag();
    }

    public function showAll(): void
    {
        $this->customer = '';
    }

    public function receive(ReceiveDebtPayment $receber): void
    {
        $this->resetErrorBag();
        $r = $receber->handle($this->ator(), $this->receiving, $this->method, $this->amount, $this->requestKey, $this->paymentChoice());
        $this->feedback = 'Recebido '.$r->amount->format().'.';
        $this->requestKey = bin2hex(random_bytes(16));
        $this->cancel();
        $this->resetPayment();
    }

    public function writeOff(WriteOffDebt $abater): void
    {
        $this->resetErrorBag();
        try {
            $a = $abater->handle($this->ator(), $this->writingOff, $this->writeoffAmount, $this->writeoffReason);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('fiado.index'));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->feedback = 'Abatido '.$a->amount->format().'.';
        $this->cancel();
    }

    public function render(CreditLedger $livro): View
    {
        $itens = $livro->open($this->search);
        if ($this->customer !== '') {
            $itens = array_values(array_filter($itens, fn (array $i): bool => $i['customerId'] === $this->customer));
        }
        $ator = $this->ator();

        return view('livewire.credit.index', [
            ...$this->paymentPanel($ator, $this->method, $this->receiving === '' ? null : MoneyParser::tryParse($this->amount), 'credit-pay'),
            'groups' => collect($itens)->groupBy('customerId')->all(),
            'methods' => PaymentMethod::cases(),
            'canWriteOff' => $ator->hasPermission(Permission::FinancialAdjustmentRecord),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
