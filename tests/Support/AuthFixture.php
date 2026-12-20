<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

/** Apoio dos testes de autenticacao: usuarios sinteticos por loja, TOTP e leitura de eventos. */
final class AuthFixture
{
    public const SENHA = 'Senha-de-Teste-12345';

    public const SUSPENSA = 303;

    /** Limites de tentativa e cache do TOTP em memoria: nada vaza entre testes nem entre execucoes. */
    public static function isolarCache(): void
    {
        config(['cache.default' => 'array']);
    }

    /** @param  array<string, mixed>  $atributos */
    public static function usuario(int $loja = RlsFixture::LOJA_A, array $atributos = []): User
    {
        return RlsFixture::em($loja, function () use ($atributos): User {
            $user = new User;
            $user->forceFill(array_merge([
                'name' => 'Usuario Teste',
                'email' => 'u'.bin2hex(random_bytes(6)).'@teste.local',
                'password' => self::SENHA,
                'status' => 'active',
                // D-87: usuario de teste ja passou pela tela "Logo da sua loja"; o primeiro acesso e testado com null.
                'logo_prompt_seen_at' => now(),
            ], $atributos))->save();

            return $user;
        });
    }

    public static function recarregar(User $user): User
    {
        return RlsFixture::em($user->store_id, fn () => User::query()->findOrFail($user->id));
    }

    /** Nome da chave de sessao do guard "web" (usuario autenticado). */
    public static function chaveDaSessao(): string
    {
        $guard = auth()->guard();
        assert($guard instanceof SessionGuard);

        return $guard->getName();
    }

    /** @return array<string, mixed> */
    public static function sessaoDe(User $user): array
    {
        return [self::chaveDaSessao() => $user->id, 'tenancy.store_id' => $user->store_id, 'auth.password_confirmed_at' => time()];
    }

    public static function codigoAtual(string $segredo): string
    {
        return (new Google2FA)->getCurrentOtp($segredo);
    }

    /** Ativa e confirma o TOTP direto no banco (sem passar pelas rotas); devolve o segredo em claro. */
    public static function ativarMfa(User $user): string
    {
        $segredo = (new Google2FA)->generateSecretKey();
        $codigos = collect(range(1, 8))->map(fn () => bin2hex(random_bytes(5)).'-'.bin2hex(random_bytes(5)))->all();
        RlsFixture::em($user->store_id, function () use ($user, $segredo, $codigos): void {
            User::query()->findOrFail($user->id)->forceFill([
                'two_factor_secret' => encrypt($segredo),
                'two_factor_recovery_codes' => encrypt(json_encode($codigos)),
                'two_factor_confirmed_at' => now(),
            ])->save();
        });

        return $segredo;
    }

    /** @return list<object> eventos da loja, do mais antigo ao mais novo, filtrados por tipo */
    public static function eventos(int $loja, string $tipo): array
    {
        return array_values(array_filter(
            RlsFixture::em($loja, fn () => DB::table('security_events')->orderBy('id')->get()->all()),
            fn ($e) => $e->type === $tipo,
        ));
    }
}
