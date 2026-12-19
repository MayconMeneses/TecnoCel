<?php

namespace App\Domain\SupportMode\Actions;

use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Usuario "Suporte" da loja do contexto (T-21): um por loja, criado na primeira entrada de suporte. Senha
 * aleatoria que ninguem conhece, e o login nem o acha (kind = 'support'). Chamar dentro de StoreContext::run.
 */
final class EnsureSupportUser
{
    public function handle(int $storeId): User
    {
        $existente = User::query()->where('kind', 'support')->first();
        if ($existente !== null) {
            return $existente;
        }
        $user = new User;
        $user->forceFill([
            'store_id' => $storeId,
            'name' => 'Suporte',
            'email' => 'suporte-loja-'.$storeId.'@suporte.invalid',
            'password' => Hash::make(bin2hex(random_bytes(32))),
            'status' => 'active',
            'kind' => 'support',
        ])->save();

        return $user;
    }
}
