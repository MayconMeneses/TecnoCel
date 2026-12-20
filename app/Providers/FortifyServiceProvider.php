<?php

namespace App\Providers;

use App\Domain\Identity\Listeners\MarkLoginOpening;
use App\Domain\Identity\Listeners\RecordAuthEvents;
use App\Http\Auth\AuthenticateUser;
use App\Http\Auth\AuthLimits;
use App\Http\Auth\RedirectToPanel;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;

/**
 * Fortify com telas proprias (T-06): sem cadastro publico, sem e-mail, sem redefinicao por e-mail e sem passkeys.
 * Rotas ativas: login, logout, desafio de TOTP, senha recente e as acoes do TOTP.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Depois do login e do MFA, sempre o painel (D-37).
        $this->app->singleton(LoginResponse::class, RedirectToPanel::class);
        $this->app->singleton(TwoFactorLoginResponse::class, RedirectToPanel::class);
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
        Event::listen(Login::class, MarkLoginOpening::class);
    }
}
