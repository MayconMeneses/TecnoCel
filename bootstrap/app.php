<?php

use App\Domain\ServiceOrders\Tracking\TrackingToken;
use App\Http\Controllers\Platform\DeleteStoreController;
use App\Http\Controllers\Platform\PlatformStatusController;
use App\Http\Controllers\Platform\ProvisionStoreController;
use App\Http\Controllers\Platform\ReleaseLoginEmailController;
use App\Http\Controllers\TrackingPageController;
use App\Http\Controllers\VersionController;
use App\Http\Middleware\EnforceBillingBlock;
use App\Http\Middleware\EnsureMfaForAdmins;
use App\Http\Middleware\PrepareLoginRequest;
use App\Http\Middleware\ReadOnlySession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SupportGuard;
use App\Http\Middleware\VerifyPlatformSignature;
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
            // D-99: o cliente acompanha a OS pelo link assinado; fora do grupo web (sem sessao nem cookie), so leitura.
            Route::get('/acompanhar/{token}', TrackingPageController::class)->where('token', TrackingToken::PATTERN)->middleware('throttle:60,1,acompanhar')->name('acompanhar');
            // Cadastro de lojas pelo Master (fase 3, PLATFORM_API.md 3.1): fora do grupo web, limite antes da assinatura.
            Route::middleware(['throttle:'.max(1, (int) config('tecnocel.provision.rate_per_minute', 10)).',1', VerifyPlatformSignature::class])->group(function (): void {
                Route::post('/platform/stores', ProvisionStoreController::class)->name('platform.stores');
                // D-95: exclusao definitiva da loja, com o corpo assinado dizendo a acao.
                Route::post('/platform/stores/delete', DeleteStoreController::class)->name('platform.stores.delete');
                // D-96: libera, para uma loja, um e-mail de login ja usado em outra.
                Route::post('/platform/stores/release-email', ReleaseLoginEmailController::class)->name('platform.stores.release-email');
            });
            // Rotas que o Master consulta (PLATFORM_API.md 3.2), mesmo limite da versao; o aviso de licenca, 5 por minuto.
            Route::middleware('throttle:'.max(1, (int) config('tecnocel.version_rate_per_minute', 60)).',1')->group(function (): void {
                Route::get('/readyz', [PlatformStatusController::class, 'ready'])->name('platform.ready');
                Route::get('/version', [PlatformStatusController::class, 'version'])->name('platform.version');
            });
            Route::middleware('throttle:'.max(1, (int) config('tecnocel.master.refresh_rate_per_minute', 5)).',1')
                ->post('/api/webhooks/license-refresh', [PlatformStatusController::class, 'refreshLicense'])->name('platform.license-refresh');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Contexto de loja depois da sessao (grupo web); abre a transacao da requisicao (T-02).
        // Guarda do Modo Suporte antes do contexto (fala com o Master fora da transacao, T-21).
        $middleware->web(append: [PrepareLoginRequest::class, SupportGuard::class, SetStoreContext::class, EnsureMfaForAdmins::class, EnforceBillingBlock::class]);
        // Global (lote 6.2, ZAP 10038): respostas de erro (419, 404 sem rota) tambem levam a CSP e os outros cabecalhos.
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['password.change' => RequirePasswordChange::class]);
        // A autenticacao (Authenticate) carrega o usuario: o contexto da loja precisa existir antes dela.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SetStoreContext::class);
        // D-77: a consulta em segundo plano so le a sessao; precisa rodar antes do StartSession.
        $middleware->prependToPriorityList(StartSession::class, ReadOnlySession::class);
        $middleware->prependToPriorityList(SetStoreContext::class, PrepareLoginRequest::class);
        $middleware->prependToPriorityList(SetStoreContext::class, SupportGuard::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureMfaForAdmins::class);
        // D-86: a lista fechada da loja bloqueada roda depois do MFA (o cadastro do TOTP esta na lista).
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnforceBillingBlock::class);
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
