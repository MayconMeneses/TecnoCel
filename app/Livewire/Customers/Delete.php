<?php

namespace App\Livewire\Customers;

use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Bloco "Excluir cliente" (D-54) na tela do cliente: so administrador; a Action decide entre apagar e anonimizar. */
final class Delete extends Component
{
    #[Locked]
    public int $customerId;

    #[Locked]
    public string $customerPublicId = '';

    public string $deleteReason = '';

    public function delete(DeleteCustomer $excluir): void
    {
        $this->resetErrorBag();
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        try {
            $resultado = $excluir->handle($ator, $this->customerId, $this->deleteReason);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('clientes.show', ['customer' => $this->customerPublicId]));
            $this->redirectRoute('password.confirm');

            return;
        }
        session()->flash('clientes', $resultado === 'deleted'
            ? 'Cliente excluído.'
            : 'Cliente excluído: os dados pessoais foram apagados e as ordens de serviço ficam guardadas como "Cliente removido".');
        $this->redirectRoute('clientes.index');
    }

    public function render(): View
    {
        return view('livewire.customers.delete');
    }
}
