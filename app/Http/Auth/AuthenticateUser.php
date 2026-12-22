<?php

namespace App\Http\Auth;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Actions\RecordAuthEvent;
use App\Domain\Identity\Models\User;
use App\Support\Security\Fingerprint;
use App\Support\Tenancy\LoginLookup;
use App\Support\Tenancy\SetStoreContext;
use App\Support\Tenancy\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Credenciais do login (Fortify::authenticateUsing). Fluxo de T-02: a funcao de login acha user_id e store_id
 * sem contexto; so entao o contexto da loja e aberto, o usuario carregado e a senha conferida. Toda falha
 * (usuario inexistente, inativo, loja suspensa, senha errada) tem a mesma resposta; o tempo e igualado com um
 * hash falso. O resultado fica na requisicao porque o Fortify chama o callback mais de uma vez no mesmo login.
 */
class AuthenticateUser
{
    /** Usuario ja conferido nesta requisicao; a escolha da loja (D-96) tambem o entrega por aqui. */
    public const ATTRIBUTE = 'tecnocel.auth_user';

    private static ?string $hashFalso = null;

    public function __construct(
        private readonly LoginLookup $lookup,
        private readonly RecordAuthEvent $events,
        private readonly StoreContext $context,
        private readonly LoginStoreChoice $choice,
    ) {}

    public function __invoke(Request $request): ?User
    {
        if ($request->attributes->has(self::ATTRIBUTE)) {
            $anterior = $request->attributes->get(self::ATTRIBUTE);

            return $anterior instanceof User ? $anterior : null;
        }
        $usuario = $this->tentar($request);
        $request->attributes->set(self::ATTRIBUTE, $usuario ?? false);

        return $usuario;
    }

    private function tentar(Request $request): ?User
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        $senha = (string) $request->input('password');
        $achados = ($email === '' || $senha === '' || strlen($email) > 254 || strlen($senha) > 1024)
            ? []
            : $this->lookup->find($email);

        if ($achados === []) {
            Hash::check($senha === '' ? 'x' : substr($senha, 0, 1024), self::$hashFalso ??= Hash::make(Str::random(32)));
            $this->events->handle(SecurityEventType::LoginFailed, null, null, [
                'reason' => 'unknown_or_unavailable',
                'subject_hash' => Fingerprint::of($email),
            ], SecurityEventSeverity::Warning);

            return null;
        }

        // D-96: o dono de mais de uma loja tem um usuario por loja; a senha e conferida em cada um, no contexto da loja.
        $certos = array_values(array_filter(array_map(fn (array $a): ?User => $this->context->run(
            $a['store_id'],
            fn (): ?User => $this->conferir($a['user_id'], $senha),
        ), $achados)));
        if ($certos === []) {
            $this->registrarSenhaErrada($achados, $email);
        }
        if (count($certos) > 1) {
            $this->choice->ask($request, $certos);
        }
        $usuario = $certos[0] ?? null;

        if ($usuario !== null) {
            // A loja fica na sessao (lida por SetStoreContext nas proximas requisicoes). Se houver MFA, o desafio
            // precisa dela para carregar o usuario; sem autenticacao completa nada de negocio e acessivel.
            $request->session()->put(SetStoreContext::SESSION_KEY, $usuario->store_id);
        }

        return $usuario;
    }

    private function conferir(int $id, string $senha): ?User
    {
        $u = User::query()->find($id);

        return $u !== null && $u->status === 'active' && Hash::check($senha, $u->password) ? $u : null;
    }

    /** @param  list<array{user_id: int, store_id: int}>  $achados */
    private function registrarSenhaErrada(array $achados, string $email): void
    {
        foreach ($achados as $a) {
            $this->context->run($a['store_id'], fn () => $this->events->handle(SecurityEventType::LoginFailed, $a['store_id'], $a['user_id'], [
                'reason' => 'bad_password',
                'subject_hash' => Fingerprint::of($email),
            ], SecurityEventSeverity::Warning));
        }
    }
}
