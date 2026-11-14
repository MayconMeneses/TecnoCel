<?php

use App\Http\Controllers\Auth\CspReportController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use Illuminate\Support\Facades\Route;

// Rotas de login, logout, TOTP e senha recente vem do Fortify (config/fortify.php). Aqui ficam as telas proprias.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::view('/painel', 'painel')->name('painel');
    Route::get('/conta/seguranca', [TwoFactorSetupController::class, 'show'])->name('conta.seguranca');
});

Route::middleware('auth')->group(function () {
    Route::get('/senha/trocar', [PasswordChangeController::class, 'create'])->name('senha.trocar');
    Route::post('/senha/trocar', [PasswordChangeController::class, 'store'])->middleware('throttle:6,1');
});

Route::post('/csp-report', CspReportController::class)->middleware('throttle:30,1')->name('csp.report');
