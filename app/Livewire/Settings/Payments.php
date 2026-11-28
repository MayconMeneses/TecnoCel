<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Enums\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Tela "Pagamentos" (D-67): o Pix da loja e as maquininhas com as taxas, para as vendas e os pagamentos da OS. */
#[Layout('layouts.app')]
#[Title('Pagamentos')]
final class Payments extends Component
{
    public function mount(): void
    {
        Gate::authorize(Permission::StoreSettingsManage->value);
    }

    public function render(): View
    {
        return view('livewire.settings.payments');
    }
}
