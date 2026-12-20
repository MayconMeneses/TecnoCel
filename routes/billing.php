<?php

use App\Http\Controllers\Billing\BillingCheckoutController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Middleware\EnforceBillingBlock;
use App\Http\Middleware\EnsureMfaForAdmins;
use App\Http\Middleware\SupportGuard;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Support\Facades\Route;

// Fase 5 (D-86): "Sua mensalidade" so para quem tem billing.view (administrador); aberta tambem na loja bloqueada.
Route::middleware(['auth', 'password.change', 'can:billing.view'])->group(function (): void {
    Route::get('/mensalidade', BillingController::class)->name('mensalidade');
});

// O botao de pagar chama o Master: fora da transacao da loja. Usuario, permissao, MFA e troca de senha sao conferidos
// no controller, num contexto curto antes da chamada (sem o contexto, o usuario nem carrega). Por isso o limite conta
// por IP, e o prefixo proprio impede que outra rota contada por IP (ex.: /csp-report) gaste as tentativas de pagar.
Route::withoutMiddleware([SupportGuard::class, SetStoreContext::class, EnsureMfaForAdmins::class, EnforceBillingBlock::class])
    ->post('/mensalidade/pagar', BillingCheckoutController::class)->middleware('throttle:6,1,mensalidade-pagar')->name('mensalidade.pagar');
