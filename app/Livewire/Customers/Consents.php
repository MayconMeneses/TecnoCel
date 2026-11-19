<?php

namespace App\Livewire\Customers;

use App\Domain\Communication\Actions\RecordConsent;
use App\Domain\Communication\ConsentChecker;
use App\Domain\Communication\Enums\ConsentPurpose;
use App\Domain\Communication\Models\CommunicationConsent;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Preferencias de comunicacao do cliente (lote 4.1, REQ-034): estado atual por finalidade, historico e registro no
 * balcao (autoriza ou revoga). O texto mostrado vem de config whatsapp.consent (rascunho pendente de validacao juridica).
 */
final class Consents extends Component
{
    #[Locked]
    public int $customerId;

    public string $source = 'counter';

    public string $feedback = '';

    public function mount(int $customerId): void
    {
        $this->customerId = $customerId;
        $this->cliente();
    }

    public function record(string $purpose, string $status, RecordConsent $registrar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $linha = $registrar->handle($this->ator(), $this->cliente()->id, $purpose, $status, $this->source);
        $this->feedback = $linha === null ? 'Nada mudou: o cliente já estava nessa situação.' : 'Preferência registrada.';
    }

    public function render(): View
    {
        $cliente = $this->cliente();

        return view('livewire.customers.consents', [
            'customer' => $cliente,
            'purposes' => array_map(fn (ConsentPurpose $p): array => ['purpose' => $p, 'current' => ConsentChecker::current($cliente->id, $p)], ConsentPurpose::cases()),
            'history' => CommunicationConsent::query()->with('recordedBy')->where('customer_id', $cliente->id)->orderByDesc('occurred_at')->orderByDesc('id')->limit(20)->get(),
            'canManage' => $this->ator()->hasPermission(Permission::CustomersManage),
            'consentText' => (string) config('whatsapp.consent.text'),
            'consentVersion' => (string) config('whatsapp.consent.text_version'),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function cliente(): Customer
    {
        $c = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('view', $c);

        return $c;
    }
}
