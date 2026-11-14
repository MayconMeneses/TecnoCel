<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('inicio'));

require __DIR__.'/identity.php';
