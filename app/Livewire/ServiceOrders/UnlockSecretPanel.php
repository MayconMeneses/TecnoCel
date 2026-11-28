<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\UnlockSecretVault;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Senha de desbloqueio na tela da OS (D-70): so o tecnico atribuido e o administrador veem o quadro. A senha aparece so
 * na resposta do toque em "Ver senha" (nao fica no estado da tela) e cada visualizacao vai para a auditoria.
 */
final class UnlockSecretPanel extends Component
{
    #[Locked]
    public int $orderId;

    private ?string $senha = null;

    private bool $semSenha = false;

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->ordem();
    }

    public function reveal(UnlockSecretVault $cofre): void
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $this->senha = $cofre->reveal($ator, $this->ordem());
        $this->semSenha = $this->senha === null;
    }

    public function render(UnlockSecretVault $cofre): View
    {
        $ator = auth()->user();
        $os = $this->ordem();
        $pode = $ator instanceof User && UnlockSecretVault::canReveal($ator, $os);

        return view('livewire.service-orders.unlock-secret-panel', [
            'show' => $pode && $cofre->exists($os),
            'secret' => $this->senha,
            'missing' => $this->semSenha,
        ]);
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
