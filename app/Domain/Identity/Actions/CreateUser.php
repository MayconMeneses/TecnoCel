<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Data\NewUserResult;
use App\Domain\Identity\Data\RoleSelection;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\TemporaryPassword;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cria um usuario na loja do ator, com senha temporaria (exibida uma vez) e troca obrigatoria no 1o acesso (D-13).
 * O e-mail e unico no sistema todo: a colisao com outra loja aparece como "ja em uso" (D-07).
 */
class CreateUser
{
    public function __construct(private readonly RecordAuthEvent $events) {}

    /** @param  list<Role>  $papeis */
    public function handle(User $ator, string $nome, string $email, array $papeis): NewUserResult
    {
        UserAdminGuard::authorize($ator);
        $nome = trim((string) preg_replace('/\s+/u', ' ', $nome));
        $email = mb_strtolower(trim($email));
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) {
            throw ValidationException::withMessages(['name' => 'O nome deve ter de 2 a 120 caracteres.']);
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages(['email' => 'Informe um e-mail válido.']);
        }
        if ($papeis === []) {
            throw ValidationException::withMessages(['roles' => 'Escolha ao menos um papel.']);
        }
        $senha = TemporaryPassword::generate();

        try {
            $user = DB::transaction(function () use ($ator, $nome, $email, $papeis, $senha): User {
                $u = new User;
                $u->forceFill(['name' => $nome, 'email' => $email, 'password' => $senha, 'status' => 'active', 'password_must_change' => true])->save();
                foreach ($papeis as $papel) {
                    DB::table('user_roles')->insert([
                        'store_id' => $ator->store_id, 'user_id' => $u->id, 'role' => $papel->value, 'granted_by_user_id' => $ator->id,
                    ]);
                    $this->events->handle(SecurityEventType::RoleGranted, $ator->store_id, $ator->id, ['target_id' => $u->id, 'role' => $papel->value]);
                }
                $this->events->handle(SecurityEventType::UserCreated, $ator->store_id, $ator->id, ['target_id' => $u->id, 'roles' => RoleSelection::csv($papeis)]);

                return $u;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já está em uso.']);
        }

        return new NewUserResult($user, $senha);
    }
}
