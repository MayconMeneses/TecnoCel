<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Actions\ShowStoreSettings;
use App\Domain\Settings\Actions\ToggleAfterSales;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Pos-venda automatico por WhatsApp (lote 4.4, D-09), na tela de dados da loja. So quem tem store.settings.manage. */
final class AfterSalesToggle extends Component
{
    public bool $enabled = false;

    public string $message = '';

    public function mount(ShowStoreSettings $show): void
    {
        $this->enabled = (bool) ($show->handle($this->ator())->whatsapp_after_sales_enabled ?? false);
    }

    public function toggle(ToggleAfterSales $acao): void
    {
        $this->message = '';
        try {
            $s = $acao->handle($this->ator(), ! $this->enabled);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('loja.dados'));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->enabled = (bool) $s->whatsapp_after_sales_enabled;
        $this->message = $this->enabled ? 'Pós-venda automático ligado.' : 'Pós-venda automático desligado.';
    }

    public function render(): View
    {
        return view('livewire.settings.after-sales-toggle');
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
