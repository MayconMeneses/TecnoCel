<?php

use App\Http\Controllers\Support\SupportEntryController;
use App\Http\Controllers\Support\SupportStatusController;
use App\Http\Middleware\EnsureMfaForAdmins;
use App\Http\Middleware\ReadOnlySession;
use App\Http\Middleware\SupportGuard;
use App\Livewire\SupportMode\Release;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Support\Facades\Route;

// Modo Suporte (D-81, T-21): entrada pelo link do Master e saida. Sem contexto de loja (sem transacao): chamam o Master.
Route::withoutMiddleware([SupportGuard::class, SetStoreContext::class, EnsureMfaForAdmins::class])->group(function (): void {
    Route::get('/suporte/entrar', [SupportEntryController::class, 'show'])->name('suporte.entrar');
    Route::post('/suporte/entrar', [SupportEntryController::class, 'enter'])->middleware('throttle:10,1');
    Route::post('/suporte/sair', [SupportEntryController::class, 'leave'])->middleware('throttle:30,1')->name('suporte.sair');
    Route::get('/suporte/encerrado', fn () => view('support.encerrado'))->name('suporte.encerrado');
});

// Lado da loja (D-85): o administrador ve o suporte conectado (faixa a cada 30 s) e libera ou desfaz cada area.
Route::middleware(['auth', 'password.change', 'can:support.release'])->group(function (): void {
    Route::livewire('/suporte/liberar', Release::class)->name('suporte.liberar');
    Route::get('/suporte/status', SupportStatusController::class)->middleware([ReadOnlySession::class, 'throttle:30,1,suporte-status'])->name('suporte.status');
});
