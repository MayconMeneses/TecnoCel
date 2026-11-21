<?php

use App\Livewire\Audit\Index;
use Illuminate\Support\Facades\Route;

// D-55: tela Auditoria (quem fez o que e quando), so leitura, para quem tem security_event.view (administrador, com MFA).
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/auditoria', Index::class)->middleware('can:security_event.view')->name('auditoria.index');
});
