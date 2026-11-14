<?php

namespace App\Providers;

use App\Domain\Identity\Listeners\RecordAuthEvents;
use App\Http\Auth\AuthenticateUser;
use App\Http\Auth\AuthLimits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

/**
 * Fortify com telas proprias (T-06): sem cadastro publico, sem e-mail, sem redefinicao por e-mail e sem passkeys.
 * Rotas ativas: login, logout, desafio de TOTP, senha recente e as acoes do TOTP.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::authenticateUsing(fn (Request $request) => app(AuthenticateUser::class)($request));

        RateLimiter::for('login', fn (Request $request) => AuthLimits::login($request));
        RateLimiter::for('two-factor', fn (Request $request) => AuthLimits::twoFactor($request));

        Event::subscribe(RecordAuthEvents::class);
    }
}
