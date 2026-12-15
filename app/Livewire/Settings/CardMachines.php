<?php

namespace App\Livewire\Settings;

use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Card\RateText;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Maquininhas em "Pagamentos" (D-67): lista com o aviso de revisao das taxas e o formulario com o debito e as 12
 * parcelas. So interface: valida e grava em SaveCardMachine. A taxa nao se atualiza sozinha: a loja copia do app.
 */
final class CardMachines extends Component
{
    #[Locked]
    public ?string $editing = null;

    public bool $formOpen = false;

    public string $nickname = '';

    public string $provider = '';

    public string $model = '';

    public string $debit = '';

    /** @var array<int, string> */
    public array $credit = [];

    public bool $active = true;

    public string $machineMessage = '';

    public function create(): void
    {
        $this->fill(['editing' => null, 'nickname' => '', 'provider' => '', 'model' => '', 'debit' => '', 'active' => true, 'formOpen' => true]);
        $this->credit = array_fill(1, 12, '');
        $this->resetErrorBag();
    }

    public function edit(string $publicId): void
    {
        if (! Str::isUuid($publicId)) {
            return;
        }
        $m = CardMachine::query()->where('public_id', $publicId)->firstOrFail();
        $this->fill(['editing' => $m->public_id, 'nickname' => $m->nickname, 'provider' => $m->provider, 'model' => (string) $m->model,
            'debit' => RateText::format($m->debit_rate_bp), 'active' => $m->active, 'formOpen' => true]);
        $this->credit = [];
        foreach ($m->credit_rates as $i => $taxa) {
            $this->credit[$i + 1] = RateText::format(is_int($taxa) ? $taxa : null);
        }
        $this->resetErrorBag();
    }

    public function save(SaveCardMachine $gravar): void
    {
        $this->machineMessage = '';
        $this->resetErrorBag();
        try {
            $m = $gravar->handle($this->ator(), $this->editing, $this->nickname, $this->provider, $this->model, $this->debit, $this->credit, $this->active);
            $this->machineMessage = 'Maquininha '.$m->nickname.' salva. As taxas valem a partir de agora.';
            $this->formOpen = false;
            $this->editing = null;
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('loja.pagamentos'));
            $this->redirectRoute('password.confirm');
        }
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $this->ator();

        return view('livewire.settings.card-machines', ['machines' => CardMachine::query()->orderByDesc('active')->orderBy('nickname')->get()]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
