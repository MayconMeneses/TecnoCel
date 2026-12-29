<?php

use App\Http\Controllers\WebManifestController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Endereco inicial: quem ja entrou vai ao painel; os demais, ao login.
Route::get('/', fn () => redirect()->route(Auth::check() ? 'painel' : 'login'));
// D-69: manifesto do aplicativo para instalar pelo navegador (publico, sem dado de loja).
Route::get('/manifest.webmanifest', WebManifestController::class)->name('manifesto');

require __DIR__.'/identity.php';
require __DIR__.'/service_orders.php';
require __DIR__.'/reports.php';
require __DIR__.'/finance.php';
require __DIR__.'/stock.php';
require __DIR__.'/audit.php';
require __DIR__.'/support.php';
require __DIR__.'/billing.php';
require __DIR__.'/printing.php';
