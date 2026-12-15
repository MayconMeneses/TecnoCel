<?php

namespace App\Livewire\Credit;

use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\WriteOffDebt;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Reports\CreditLedger;
use App\Domain\Reports\CreditTimeline;
use App\Livewire\Finance\TakesPayment;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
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
    use ReversesReceipts;
    use TakesPayment;

    public string $search = '';

    /** Historico: situacao (abertos, pagos, todos) e periodo em que o fiado foi aberto (AAAA-MM-DD, opcionais). */
    public string $status = CreditLedger::OPEN;

    public string $from = '';

    public string $to = '';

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
        $this->reset('amount', 'writingOff', 'reversing');
        $this->resetPayment();
        $this->receiving = Str::isUuid($debtId) ? $debtId : '';
    }

    public function startWriteOff(string $debtId): void
    {
        $this->resetErrorBag();
        $this->reset('writeoffAmount', 'writeoffReason', 'receiving', 'reversing');
        $this->writingOff = Str::isUuid($debtId) ? $debtId : '';
    }

    public function cancel(): void
    {
        $this->reset('receiving', 'writingOff', 'amount', 'writeoffAmount', 'writeoffReason', 'reversing', 'reversalReason');
        $this->resetErrorBag();
    }

    public function showAll(): void
    {
        $this->customer = '';
    }

    public function receive(ReceiveDebtPayment $receber): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $r = $receber->handle($this->ator(), $this->receiving, $this->method, $this->amount, $this->requestKey, $this->paymentChoice());
        $this->feedback = 'Recebido '.$r->amount->format().'.';
        $this->requestKey = bin2hex(random_bytes(16));
        $this->cancel();
        $this->resetPayment();
    }

    public function writeOff(WriteOffDebt $abater): void
    {
        $this->feedback = '';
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

    public function render(CreditLedger $livro, CreditTimeline $historico): View
    {
        $data = fn (string $t): ?CarbonImmutable => preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) === 1 ? (CarbonImmutable::createFromFormat('!Y-m-d', $t, 'America/Fortaleza') ?: null) : null;
        $situacao = in_array($this->status, [CreditLedger::OPEN, CreditLedger::PAID, CreditLedger::ALL], true) ? $this->status : CreditLedger::OPEN;
        $itens = $livro->items($this->search, $situacao, $data($this->from), $data($this->to));
        if ($this->customer !== '') {
            $itens = array_values(array_filter($itens, fn (array $i): bool => $i['customerId'] === $this->customer));
        }
        $ator = $this->ator();
        // Historico de cada fiado (o que comprou, valor e data, pagamentos, abatimentos e quitacao).
        $itens = array_map(fn (array $i): array => [...$i, 'timeline' => $historico->for($i)], $itens);

        return view('livewire.credit.index', [
            ...$this->paymentPanel($ator, $this->method, $this->receiving === '' ? null : MoneyParser::tryParse($this->amount), 'credit-pay'),
            'groups' => collect($itens)->groupBy('customerId')->all(),
            'methods' => PaymentMethod::cases(),
            'canRefund' => $ator->hasPermission(Permission::PaymentRefund),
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
