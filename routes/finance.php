<?php

use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Sales;
use Illuminate\Support\Facades\Route;

// D-42: vendas avulsas (sale.record: administrador e atendente) e despesas da loja (expense.record: so administrador,
// com MFA pelo EnsureMfaForAdmins). A loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/vendas', Sales::class)->middleware('can:sale.record')->name('vendas.index');
    Route::livewire('/despesas', Expenses::class)->middleware('can:expense.record')->name('despesas.index');
});
