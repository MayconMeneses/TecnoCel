<?php

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Licensing\BillingBlock;
use App\Domain\Licensing\BillingStatus;
use App\Domain\SupportMode\SupportAccess;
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
 * @property string $kind
 * @property bool $password_must_change
 * @property ?string $two_factor_secret
 * @property ?string $two_factor_recovery_codes
 * @property ?Carbon $two_factor_confirmed_at
 * @property ?Carbon $last_login_at
 * @property ?Carbon $logo_prompt_seen_at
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
            'logo_prompt_seen_at' => 'datetime',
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
     * Permissoes efetivas: as dos papeis (ou da sessao do Suporte) e, com a loja bloqueada por falta de pagamento
     * (D-86), so as de BillingBlock. Usuario inativo nao tem nenhuma.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        $todas = $this->grantedPermissions();

        return $todas !== [] && app(BillingStatus::class)->blocked($this->store_id) ? BillingBlock::restrict($todas) : $todas;
    }

    /**
     * Uniao das permissoes dos papeis, sem o bloqueio da mensalidade; usuario inativo nao tem nenhuma.
     *
     * @return list<Permission>
     */
    private function grantedPermissions(): array
    {
        if ($this->status !== 'active') {
            return [];
        }
        // Usuario Suporte (T-21): sem papel; as permissoes vem da sessao conferida no Master nesta requisicao.
        if ($this->isSupport()) {
            return app(SupportAccess::class)->permissions();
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

    /** Usuario "Suporte" da loja (D-81, T-21): nao e a conta de ninguem e nunca entra pelo login. */
    public function isSupport(): bool
    {
        return $this->kind === 'support';
    }

    /** MFA obrigatorio para quem tem ao menos uma permissao administrativa efetiva (D-13). O Suporte ja passou pelo
     * segundo passo do Master (D-83) e nao tem MFA proprio. */
    public function requiresMfa(): bool
    {
        if ($this->isSupport()) {
            return false;
        }
        // Pelos papeis, sem o bloqueio da mensalidade (D-86): o administrador da loja bloqueada continua com MFA, e a
        // sessao aberta no bloqueio nao ganha poder de administrador sem MFA quando o pagamento libera a loja.
        foreach ($this->grantedPermissions() as $permissao) {
            if ($permissao->isAdministrative()) {
                return true;
            }
        }

        return false;
    }
}
