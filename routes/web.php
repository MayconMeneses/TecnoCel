<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('inicio'));

require __DIR__.'/identity.php';
require __DIR__.'/service_orders.php';
require __DIR__.'/reports.php';
require __DIR__.'/finance.php';
require __DIR__.'/stock.php';
require __DIR__.'/audit.php';
