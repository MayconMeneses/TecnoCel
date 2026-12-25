<?php

use App\Http\Controllers\Auth\CspReportController;
use App\Http\Controllers\Auth\LoginActivationController;
use App\Http\Controllers\Auth\LoginStoreChoiceController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\DismissCreditReminderController;
use App\Http\Controllers\DismissMonthCloseReminderController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\StoreLogoImageController;
use App\Http\Middleware\EnsureMfaForAdmins;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Customers\Show as CustomerShow;
use App\Livewire\Identity\Users\Form as UserForm;
use App\Livewire\Identity\Users\Index as UserIndex;
use App\Livewire\Settings\LogoOnboarding;
use App\Livewire\Settings\Payments;
use App\Livewire\Settings\StoreSettingsForm;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Support\Facades\Route;

// D-96: escolha da loja, so com a senha ja conferida em mais de uma (a pendencia fica na sessao).
Route::middleware('guest')->group(function () {
    Route::get('/entrar/loja', [LoginStoreChoiceController::class, 'create'])->name('login.store-choice');
    Route::post('/entrar/loja', [LoginStoreChoiceController::class, 'store'])->middleware('throttle:10,1');
});

// D-109: o administrador da loja nova cria a senha pelo link que recebeu. Sem contexto de loja: a loja vem do codigo.
Route::withoutMiddleware([SetStoreContext::class, EnsureMfaForAdmins::class])->group(function (): void {
    Route::get('/ativar', [LoginActivationController::class, 'create'])->name('login.activate');
    Route::post('/ativar', [LoginActivationController::class, 'store'])->middleware('throttle:10,1,ativar-senha');
});

// Rotas de login, logout, TOTP e senha recente vem do Fortify (config/fortify.php). Aqui ficam as telas proprias.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::get('/painel', PanelController::class)->name('painel');
    // D-68: o "x" do lembrete de fechamento do mes.
    Route::post('/painel/lembrete-fechamento', DismissMonthCloseReminderController::class)->middleware('throttle:30,1')->name('painel.fechamento.fechar');
    // D-72: o "x" do aviso de fiado com 30 dias (volta a cada 15 dias).
    Route::post('/painel/lembrete-fiado', DismissCreditReminderController::class)->middleware('throttle:60,1')->name('painel.fiado.fechar');
    Route::get('/conta/seguranca', [TwoFactorSetupController::class, 'show'])->name('conta.seguranca');
    Route::livewire('/usuarios', UserIndex::class)->middleware('can:users.view')->name('usuarios.index');
    Route::livewire('/usuarios/novo', UserForm::class)->middleware(['can:users.manage', 'password.confirm'])->name('usuarios.novo');
    Route::livewire('/usuarios/{user}/editar', UserForm::class)->middleware(['can:users.manage', 'password.confirm'])->name('usuarios.editar');
    Route::livewire('/clientes', CustomerIndex::class)->middleware('can:customers.view')->name('clientes.index');
    Route::livewire('/clientes/novo', CustomerForm::class)->middleware('can:customers.manage')->name('clientes.novo');
    Route::livewire('/clientes/{customer}/editar', CustomerForm::class)->whereUuid('customer')->middleware('can:customers.manage')->name('clientes.editar');
    Route::livewire('/clientes/{customer}', CustomerShow::class)->whereUuid('customer')->middleware('can:customers.view')->name('clientes.show');
    Route::livewire('/loja/dados', StoreSettingsForm::class)->middleware(['can:store.settings.manage', 'password.confirm'])->name('loja.dados');
    // D-87: "Logo da sua loja", aberta uma vez pelo painel no primeiro acesso do administrador.
    Route::livewire('/loja/primeira-logo', LogoOnboarding::class)->middleware(['can:store.settings.manage', 'password.confirm'])->name('loja.primeira-logo');
    // D-67: Pix e maquininhas da loja.
    Route::livewire('/loja/pagamentos', Payments::class)->middleware(['can:store.settings.manage', 'password.confirm'])->name('loja.pagamentos');
});

Route::middleware('auth')->group(function () {
    Route::get('/senha/trocar', [PasswordChangeController::class, 'create'])->name('senha.trocar');
    Route::post('/senha/trocar', [PasswordChangeController::class, 'store'])->middleware('throttle:6,1');
    // D-87: logotipo da loja da sessao para a barra do topo (fora do password.change: a barra aparece na troca de senha).
    Route::get('/loja/logo', StoreLogoImageController::class)->name('loja.logo');
});

Route::post('/csp-report', CspReportController::class)->middleware('throttle:30,1')->name('csp.report');
