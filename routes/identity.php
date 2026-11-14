<?php

use App\Http\Controllers\Auth\CspReportController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Livewire\Identity\Users\Form as UserForm;
use App\Livewire\Identity\Users\Index as UserIndex;
use Illuminate\Support\Facades\Route;

// Rotas de login, logout, TOTP e senha recente vem do Fortify (config/fortify.php). Aqui ficam as telas proprias.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::view('/painel', 'painel')->name('painel');
    Route::get('/conta/seguranca', [TwoFactorSetupController::class, 'show'])->name('conta.seguranca');
    Route::livewire('/usuarios', UserIndex::class)->middleware('can:users.view')->name('usuarios.index');
    Route::livewire('/usuarios/novo', UserForm::class)->middleware(['can:users.manage', 'password.confirm'])->name('usuarios.novo');
    Route::livewire('/usuarios/{user}/editar', UserForm::class)->middleware(['can:users.manage', 'password.confirm'])->name('usuarios.editar');
});

Route::middleware('auth')->group(function () {
    Route::get('/senha/trocar', [PasswordChangeController::class, 'create'])->name('senha.trocar');
    Route::post('/senha/trocar', [PasswordChangeController::class, 'store'])->middleware('throttle:6,1');
});

Route::post('/csp-report', CspReportController::class)->middleware('throttle:30,1')->name('csp.report');
