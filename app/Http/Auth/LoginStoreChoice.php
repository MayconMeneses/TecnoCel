<?php

namespace App\Http\Auth;

use App\Domain\Identity\Models\User;
use App\Domain\Stores\Models\Store;
use App\Support\Tenancy\LoginLookup;
use App\Support\Tenancy\StoreContext;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

/**
 * Escolha da loja no login (D-96): so existe depois que a senha conferiu em mais de uma loja do mesmo dono. As opcoes
 * ficam na sessao, no servidor, por 5 minutos; o navegador so manda qual delas quer. O MFA vem depois, o da loja escolhida.
 */
class LoginStoreChoice
{
    private const KEY = 'login.store_choice';

    private const VALID_SECONDS = 300;

    public function __construct(private readonly LoginLookup $lookup, private readonly StoreContext $context) {}

    /** @param  list<User>  $usuarios usuarios cuja senha acabou de conferir */
    public function ask(Request $request, array $usuarios): never
    {
        $request->session()->regenerate();
        $request->session()->put(self::KEY, [
            'at' => time(),
            'email' => $usuarios[0]->email,
            'stores' => array_reduce($usuarios, fn (array $m, User $u): array => $m + [$u->store_id => ['id' => $u->id, 'mark' => self::mark($u)]], []),
        ]);

        throw new HttpResponseException(redirect()->route('login.store-choice'));
    }

    /** @return array<int, string> nome por id de loja, vazio se nao ha escolha pendente */
    public function options(Request $request): array
    {
        $pendente = $this->pending($request);

        return $pendente === null ? [] : Store::query()->whereIn('id', array_keys($pendente['stores']))->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Usa a escolha uma unica vez. Nulo se venceu, se a loja nao era opcao ou se o usuario mudou desde a senha. */
    public function take(Request $request, int $loja): ?User
    {
        $pendente = $this->pending($request);
        $request->session()->forget(self::KEY);
        $opcao = $pendente['stores'][$loja] ?? null;
        if ($pendente === null || $opcao === null || ! in_array(['user_id' => $opcao['id'], 'store_id' => $loja], $this->lookup->find($pendente['email']), true)) {
            return null;
        }
        $usuario = $this->context->run($loja, fn (): ?User => User::query()->find($opcao['id']));
        if ($usuario === null || ! hash_equals($opcao['mark'], self::mark($usuario))) {
            return null;
        }
        // Sem "lembrar-me", como no login: o que vier do navegador e descartado.
        $request->merge(['email' => $usuario->email, 'remember' => false]);

        return $usuario;
    }

    /** @return array{at: int, email: string, stores: array<int, array{id: int, mark: string}>}|null */
    private function pending(Request $request): ?array
    {
        $dados = $request->session()->get(self::KEY);

        return is_array($dados) && time() - $dados['at'] <= self::VALID_SECONDS ? $dados : null;
    }

    /** Muda se a senha for trocada entre a senha digitada e a escolha. */
    private static function mark(User $usuario): string
    {
        return hash('sha256', $usuario->password);
    }
}
