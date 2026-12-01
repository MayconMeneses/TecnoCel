<?php

use App\Http\Controllers\WarrantyTermController;
use App\Livewire\Credit\Index as CreditIndex;
use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Sales;
use Illuminate\Support\Facades\Route;

// D-42: vendas avulsas (sale.record: administrador e atendente) e despesas da loja (expense.record: so administrador,
// com MFA pelo EnsureMfaForAdmins). A loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/vendas', Sales::class)->middleware('can:sale.record')->name('vendas.index');
    // D-72: aba Fiado (payment.record: administrador e atendente).
    Route::livewire('/fiado', CreditIndex::class)->middleware('can:payment.record')->name('fiado.index');
    Route::livewire('/despesas', Expenses::class)->middleware('can:expense.record')->name('despesas.index');
    // D-56: termo de garantia (PDF) da venda de aparelho.
    Route::get('/vendas/{sale}/termo-garantia', WarrantyTermController::class)->whereUuid('sale')->middleware('can:sale.record')->name('vendas.termo');
});
