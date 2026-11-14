<?php

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Funcionario de uma loja (D-07: um usuario, uma loja). Dado de loja: escopo global + RLS.
 * Sem mass assignment: Actions definem os campos explicitamente (SEC-006).
 *
 * @property int $id
 * @property int $store_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $status
 * @property bool $password_must_change
 * @property ?string $two_factor_secret
 * @property ?string $two_factor_recovery_codes
 * @property ?Carbon $two_factor_confirmed_at
 * @property ?Carbon $last_login_at
 */
final class User extends Authenticatable
{
    use BelongsToStore;
    use TwoFactorAuthenticatable;

    protected $table = 'users';

    protected $guarded = ['*'];

    /** @var list<Role>|null */
    private ?array $rolesCache = null;

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @var list<string> */
    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_must_change' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** @return list<Role> */
    public function roles(): array
    {
        if ($this->rolesCache === null) {
            $papeis = [];
            foreach (DB::table('user_roles')->where('user_id', $this->id)->orderBy('role')->pluck('role') as $valor) {
                $papel = Role::tryFrom((string) $valor);
                if ($papel !== null) {
                    $papeis[] = $papel;
                }
            }
            $this->rolesCache = $papeis;
        }

        return $this->rolesCache;
    }

    public function forgetRoles(): void
    {
        $this->rolesCache = null;
    }

    /**
     * Uniao das permissoes dos papeis; usuario inativo nao tem nenhuma.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        if ($this->status !== 'active') {
            return [];
        }
        $todas = [];
        foreach ($this->roles() as $papel) {
            foreach ($papel->permissions() as $permissao) {
                $todas[$permissao->value] = $permissao;
            }
        }

        return array_values($todas);
    }

    public function hasPermission(Permission $permissao): bool
    {
        return in_array($permissao, $this->permissions(), true);
    }

    /** MFA obrigatorio para quem tem ao menos uma permissao administrativa efetiva (D-13). */
    public function requiresMfa(): bool
    {
        foreach ($this->permissions() as $permissao) {
            if ($permissao->isAdministrative()) {
                return true;
            }
        }

        return false;
    }
}
