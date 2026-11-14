<?php

namespace App\Domain\Identity\Models;

use App\Support\Tenancy\BelongsToStore;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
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
}
