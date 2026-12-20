<?php

use App\Http\Controllers\StockPhotoController;
use App\Livewire\Stock\Create;
use App\Livewire\Stock\Index;
use App\Livewire\Stock\Show;
use Illuminate\Support\Facades\Route;

// D-50: estoque de pecas, acessorios e aparelhos, na aba ao lado de Vendas. stock.view: administrador e atendente.
// O item vem pelo public_id, sempre filtrado pela loja da sessao (outra loja responde 404).
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/estoque', Index::class)->middleware('can:stock.view')->name('estoque.index');
    Route::livewire('/estoque/novo', Create::class)->middleware('can:stock.record')->name('estoque.novo');
    Route::livewire('/estoque/{item}', Show::class)->whereUuid('item')->middleware('can:stock.view')->name('estoque.show');
    // D-89: foto do item, so da loja da sessao (outra loja ou sem foto: 404).
    Route::get('/estoque/{item}/foto', StockPhotoController::class)->whereUuid('item')->middleware('can:stock.view')->name('estoque.foto');
});
