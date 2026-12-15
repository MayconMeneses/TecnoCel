<?php

namespace App\Livewire\Settings;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Actions\ShowStoreSettings;
use App\Domain\Settings\Actions\UpdateStoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Nome fantasia e contato da loja. Somente quem tem store.settings.manage (administrador). */
#[Layout('layouts.app')]
#[Title('Dados da loja')]
final class StoreSettingsForm extends Component
{
    public string $tradeName = '';

    public string $legalName = '';

    public string $taxId = '';

    public string $phone = '';

    public string $address = '';

    public string $message = '';

    public function mount(ShowStoreSettings $show): void
    {
        $s = $show->handle($this->actor());
        $this->tradeName = $s->trade_name ?? '';
        $this->legalName = $s->legal_name ?? '';
        $this->taxId = $s->tax_id ?? '';
        $this->phone = $s->phone ?? '';
        $this->address = $s->address ?? '';
    }

    public function save(UpdateStoreSettings $update): void
    {
        $this->message = '';
        $this->resetErrorBag();
        try {
            $update->handle($this->actor(), $this->tradeName, $this->legalName, $this->taxId, $this->phone, $this->address);
            $this->message = 'Dados da loja salvos.';
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('loja.dados'));
            $this->redirectRoute('password.confirm');
        } catch (ValidationException $e) {
            $nomes = ['trade_name' => 'tradeName', 'legal_name' => 'legalName', 'tax_id' => 'taxId', 'phone' => 'phone', 'address' => 'address'];
            foreach ($e->errors() as $campo => $mensagens) {
                $this->addError($nomes[$campo] ?? $campo, $mensagens[0]);
            }
        }
    }

    public function render(): View
    {
        return view('livewire.settings.store-settings-form');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
