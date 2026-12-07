<?php

use App\Http\Controllers\ClienteController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('clientes', ClienteController::class)->except('show');
});

require __DIR__.'/settings.php';
