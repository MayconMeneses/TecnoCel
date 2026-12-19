<?php

namespace App\Livewire\SupportMode;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\Actions\ReleaseSupportArea;
use App\Domain\SupportMode\Actions\RevokeSupportArea;
use App\Domain\SupportMode\Queries\OpenSupportSession;
use App\Domain\SupportMode\SupportPermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Tela "Suporte conectado" (D-85): o administrador ve quem entrou e libera ou desfaz cada area, com a senha dele. */
#[Layout('layouts.app')]
#[Title('Suporte conectado')]
final class Release extends Component
{
    public string $area = '';

    public string $password = '';

    public string $feedback = '';

    public function mount(): void
    {
        Gate::authorize(Permission::SupportRelease->value);
    }

    public function release(ReleaseSupportArea $acao): void
    {
        $this->feedback = '';
        $acao->handle($this->ator(), $this->area, $this->password);
        $this->feedback = (SupportPermissions::AREA_LABELS[$this->area] ?? '').' liberado para o suporte.';
        $this->reset('area', 'password');
    }

    public function revoke(string $area, RevokeSupportArea $acao): void
    {
        $acao->handle($this->ator(), $area);
        $this->feedback = (SupportPermissions::AREA_LABELS[$area] ?? 'Área').': liberação desfeita.';
    }

    public function render(OpenSupportSession $sessoes): View
    {
        return view('livewire.support-mode.release', ['sessao' => $sessoes->find(), 'nomes' => SupportPermissions::AREA_LABELS, 'produto' => (string) config('tecnocel.name')]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
