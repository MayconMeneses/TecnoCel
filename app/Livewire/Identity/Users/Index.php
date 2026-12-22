<?php

namespace App\Livewire\Identity\Users;

use App\Domain\Identity\Actions\DeactivateUser;
use App\Domain\Identity\Actions\DeleteUser;
use App\Domain\Identity\Actions\ListUsers;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Livewire\Identity\Users\Concerns\UsesAdminSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Usuários')]
final class Index extends Component
{
    use UsesAdminSession;

    public string $message = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function deactivate(int $id, DeactivateUser $action): void
    {
        $this->message = '';
        $this->resetErrorBag();
        $alvo = User::query()->findOrFail($id);
        Gate::authorize('update', $alvo);
        try {
            $action->handle($this->actor(), $alvo);
            $this->message = 'Usuário desativado. As sessões dele foram encerradas.';
        } catch (RecentPasswordRequiredException) {
            $this->askPassword(route('usuarios.index'));
        }
    }

    public function delete(int $id, DeleteUser $action): void
    {
        $this->message = '';
        $this->resetErrorBag();
        $alvo = User::query()->findOrFail($id);
        Gate::authorize('update', $alvo);
        try {
            $action->handle($this->actor(), $alvo);
            $this->message = 'Usuário excluído. O nome dele continua só no histórico do que já fez.';
        } catch (RecentPasswordRequiredException) {
            $this->askPassword(route('usuarios.index'));
        }
    }

    public function render(ListUsers $users): View
    {
        $ator = $this->actor();

        return view('livewire.identity.users.index', [
            'users' => $users->handle($ator),
            'canManage' => $ator->hasPermission(Permission::UsersManage),
        ]);
    }
}
