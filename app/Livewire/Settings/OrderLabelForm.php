<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Labels\LabelSize;
use App\Domain\Settings\Actions\ShowStoreSettings;
use App\Domain\Settings\Actions\UpdateOrderLabels;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Etiqueta com QR Code (D-104), na tela de dados da loja: desligada ou o tamanho. So quem tem store.settings.manage. */
final class OrderLabelForm extends Component
{
    public string $size = '';

    public string $message = '';

    public function mount(ShowStoreSettings $show): void
    {
        $this->size = $show->handle($this->ator())?->order_label_size->value ?? '';
    }

    public function save(UpdateOrderLabels $acao): void
    {
        $this->message = '';
        $this->validate(['size' => ['present', 'string', Rule::in(['', ...array_column(LabelSize::cases(), 'value')])]], ['size.in' => 'Escolha um tamanho da lista.']);
        try {
            $s = $acao->handle($this->ator(), LabelSize::tryFrom($this->size));
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('loja.dados'));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->message = $s->order_label_size === null ? 'Etiqueta desligada.' : 'Etiqueta ligada: '.$s->order_label_size->label().'.';
    }

    public function render(): View
    {
        return view('livewire.settings.order-label-form', ['sizes' => LabelSize::cases()]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
