<?php

use App\Livewire\Quotes\Editor;
use Illuminate\Support\Facades\Route;

// Orcamento da OS (lote 2.5). Identificador na URL e o public_id da OS; a loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change', 'can:quote.view'])->group(function () {
    Route::livewire('/ordens/{order}/orcamento', Editor::class)->whereUuid('order')->name('ordens.orcamento');
});
