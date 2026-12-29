<?php

use App\Http\Controllers\Printing\PrintStationController;
use App\Livewire\Printing\Printers;
use Illuminate\Support\Facades\Route;

// D-114: impressora de cupom e o computador que imprime. A loja vem sempre da sessao.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/loja/impressoras', Printers::class)->middleware('can:printer.configure')->name('impressoras.index');
    Route::post('/impressao/postos/{device}/proximo', [PrintStationController::class, 'claim'])->whereUuid('device')->middleware('can:printer.configure')->name('impressao.proximo');
    Route::post('/impressao/cupons/{job}/resultado', [PrintStationController::class, 'finish'])->whereUuid('job')->middleware('can:printer.configure')->name('impressao.resultado');
});
