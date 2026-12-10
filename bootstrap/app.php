<?php

use App\Http\Controllers\VersionController;
use App\Http\Middleware\EnsureMfaForAdmins;
use App\Http\Middleware\PrepareLoginRequest;
use App\Http\Middleware\ReadOnlySession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Tenancy\NoStoreContextException;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Endpoint de versao (D-24): fora do grupo web, sem sessao; limite de taxa por IP.
            Route::middleware('throttle:'.max(1, (int) config('tecnocel.version_rate_per_minute', 60)).',1')->get('/versao', VersionController::class)->name('versao');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Contexto de loja depois da sessao (grupo web); abre a transacao da requisicao (T-02).
        $middleware->web(append: [PrepareLoginRequest::class, SetStoreContext::class, EnsureMfaForAdmins::class]);
        // Global (lote 6.2, ZAP 10038): respostas de erro (419, 404 sem rota) tambem levam a CSP e os outros cabecalhos.
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['password.change' => RequirePasswordChange::class]);
        // A autenticacao (Authenticate) carrega o usuario: o contexto da loja precisa existir antes dela.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SetStoreContext::class);
        // D-77: a consulta em segundo plano so le a sessao; precisa rodar antes do StartSession.
        $middleware->prependToPriorityList(StartSession::class, ReadOnlySession::class);
        $middleware->prependToPriorityList(SetStoreContext::class, PrepareLoginRequest::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureMfaForAdmins::class);
        $middleware->validateCsrfTokens(except: ['csp-report']);
        // Preferencia de tema (D-35): gravada pelo navegador e so lida como "claro" ou "escuro" (LayoutComposer).
        $middleware->encryptCookies(except: ['tema']);
        // Proxy reverso da hospedagem (D-33, D-34): so com TRUSTED_PROXIES (faixas da rede local do servidor) o
        // Laravel le X-Forwarded-For e X-Forwarded-Proto. Vazio (padrao) nao confia em ninguem.
        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        // So o que o Caddy informa de verdade: X-Forwarded-Prefix vindo de fora mudaria os links da pagina (T-19).
        $middleware->trustProxies(at: $proxies === [] ? null : $proxies, headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sem loja no contexto a sessao nao vale (falha fechado): volta ao login, ou 401 em JSON.
        $exceptions->render(fn (NoStoreContextException $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => 'Não autenticado.'], 401)
            : redirect()->route('login'));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
