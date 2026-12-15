<?php

namespace App\Livewire\Identity\Users;

use App\Domain\Identity\Actions\ChangeUserRoles;
use App\Domain\Identity\Actions\CreateUser;
use App\Domain\Identity\Actions\ResetUserMfa;
use App\Domain\Identity\Actions\ResetUserPassword;
use App\Domain\Identity\Data\NewUserResult;
use App\Domain\Identity\Data\RoleSelection;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Livewire\Identity\Users\Concerns\UsesAdminSession;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Criar usuario (sem id) ou alterar papeis e redefinir senha e MFA (com id). A senha temporaria fica numa
 * propriedade protegida: aparece so na resposta da acao que a gerou e nunca volta ao navegador no estado do componente.
 */
#[Layout('layouts.app')]
#[Title('Usuário')]
final class Form extends Component
{
    use UsesAdminSession;

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    /** @var list<string> */
    public array $roles = [];

    public string $message = '';

    protected ?NewUserResult $revealed = null;

    public function mount(?User $user = null): void
    {
        if ($user === null) {
            Gate::authorize('create', User::class);

            return;
        }
        Gate::authorize('update', $user);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roles = array_map(fn (Role $r) => $r->value, $user->roles());
    }

    public function save(CreateUser $create, ChangeUserRoles $change): void
    {
        $this->message = '';
        $this->resetErrorBag();
        $this->guarded(function () use ($create, $change): void {
            $ator = $this->actor();
            $papeis = RoleSelection::from($this->roles);
            if ($this->userId === null) {
                $this->revealed = $create->handle($ator, $this->name, $this->email, $papeis);
                $this->reset(['name', 'email', 'roles']);
                $this->message = 'Usuário criado. Entregue a senha temporária abaixo: ela não será mostrada de novo.';

                return;
            }
            $change->handle($ator, $this->target(), $papeis);
            $this->message = 'Papéis atualizados. As sessões do usuário foram encerradas.';
        });
    }

    public function resetPassword(ResetUserPassword $action): void
    {
        $this->message = '';
        $this->resetErrorBag();
        $this->guarded(function () use ($action): void {
            $this->revealed = $action->handle($this->actor(), $this->target());
            $this->message = 'Nova senha temporária gerada. Ela não será mostrada de novo.';
        });
    }

    public function resetMfa(ResetUserMfa $action): void
    {
        $this->message = '';
        $this->resetErrorBag();
        $this->guarded(function () use ($action): void {
            $action->handle($this->actor(), $this->target());
            $this->message = 'Verificação em duas etapas redefinida. O usuário cadastra de novo no próximo acesso.';
        });
    }

    public function render(): View
    {
        return view('livewire.identity.users.form', [
            'revealed' => $this->revealed,
            'editing' => $this->userId !== null,
            'allRoles' => Role::cases(),
        ]);
    }

    private function target(): User
    {
        $alvo = User::query()->findOrFail($this->userId);
        Gate::authorize('update', $alvo);

        return $alvo;
    }

    private function guarded(Closure $body): void
    {
        try {
            $body();
        } catch (RecentPasswordRequiredException) {
            $this->askPassword($this->userId === null ? route('usuarios.novo') : route('usuarios.editar', ['user' => $this->userId]));
        }
    }
}
