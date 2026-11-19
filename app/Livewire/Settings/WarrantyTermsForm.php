<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Actions\ShowStoreSettings;
use App\Domain\Settings\Actions\UpdateWarrantyTerms;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Garantia contratual e termo da loja (lote 3.4), na tela de dados da loja. So quem tem store.settings.manage. */
final class WarrantyTermsForm extends Component
{
    public string $contractualDays = '0';

    public string $termsText = '';

    public int $termsVersion = 1;

    public string $message = '';

    public function mount(ShowStoreSettings $show): void
    {
        $s = $show->handle($this->ator());
        $this->contractualDays = (string) ($s->contractual_warranty_days ?? 0);
        $this->termsText = $s->warranty_terms_text ?? '';
        $this->termsVersion = (int) ($s->warranty_terms_version ?? 1);
    }

    public function save(UpdateWarrantyTerms $update): void
    {
        $this->message = '';
        $this->resetErrorBag();
        try {
            $s = $update->handle($this->ator(), $this->contractualDays, $this->termsText);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('loja.dados'));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->termsVersion = (int) $s->warranty_terms_version;
        $this->message = 'Garantia da loja salva.';
    }

    public function render(): View
    {
        return view('livewire.settings.warranty-terms-form');
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
