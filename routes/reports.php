<?php

use App\Http\Controllers\ReportExportController;
use App\Livewire\Reports\Index as ReportIndex;
use Illuminate\Support\Facades\Route;

// Relatorios (lote 5.3, REQ-029): so administrador (report.view; MFA pelo EnsureMfaForAdmins). Exportar CSV exige
// report.export e senha recente (password.confirm, repetida no controller); a loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/relatorios', ReportIndex::class)->middleware('can:report.view')->name('relatorios.index');
    Route::get('/relatorios/exportar', ReportExportController::class)
        ->middleware(['can:report.export', 'password.confirm', 'throttle:20,1'])->name('relatorios.exportar');
});
