<?php

namespace Tests\Support;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/** Apoio dos testes de permissoes: usuarios sinteticos com papeis (user_roles) e MFA quando o papel exige. */
final class RoleFixture
{
    /**
     * @param  list<Role>  $papeis
     * @param  array<string, mixed>  $atributos
     */
    public static function usuario(array $papeis, int $loja = RlsFixture::LOJA_A, bool $mfa = true, array $atributos = []): User
    {
        $user = AuthFixture::usuario($loja, $atributos);
        RlsFixture::em($loja, function () use ($user, $papeis): void {
            foreach ($papeis as $papel) {
                DB::table('user_roles')->insert(['store_id' => $user->store_id, 'user_id' => $user->id, 'role' => $papel->value]);
            }
        });
        $user = AuthFixture::recarregar($user);
        if ($mfa) {
            AuthFixture::ativarMfa($user);
        }

        return AuthFixture::recarregar($user);
    }

    /** Marca a senha como recem-confirmada na sessao atual (REAUTH). */
    public static function senhaRecente(): void
    {
        session(['auth.password_confirmed_at' => time()]);
    }

    public static function senhaVencida(): void
    {
        session(['auth.password_confirmed_at' => time() - 100000]);
    }

    /** Linha de sessao no banco para o usuario (a suite usa sessao em memoria; a revogacao age na tabela). */
    public static function sessaoNoBanco(int $userId): string
    {
        $id = bin2hex(random_bytes(20));
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => 'x', 'last_activity' => time()]);

        return $id;
    }

    public static function sessaoExiste(string $id): bool
    {
        return DB::table('sessions')->where('id', $id)->exists();
    }
}
