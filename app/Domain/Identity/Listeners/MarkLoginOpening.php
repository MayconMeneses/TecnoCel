<?php

namespace App\Domain\Identity\Listeners;

use App\Domain\Identity\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * D-90: a primeira pagina depois de entrar (pela senha ou pelo codigo de 2 fatores) mostra a abertura da marca. Fica na
 * sessao ate uma pagina com o layout a consumir (LayoutComposer), porque o primeiro pedido pode ser so um redirecionamento.
 * O usuario Suporte entra pelo link do Master e nao ve a abertura.
 */
final class MarkLoginOpening
{
    public const SESSION_KEY = 'abertura_da_entrada';

    public function handle(Login $evento): void
    {
        if ($evento->user instanceof User && ! $evento->user->isSupport() && request()->hasSession()) {
            request()->session()->put(self::SESSION_KEY, true);
        }
    }
}
