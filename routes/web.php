<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::prefix('redaksi')
    ->middleware(['auth', 'verified'])
    ->group(function (): void {
        Route::inertia('/', 'dashboard')->name('dashboard');
    });

require __DIR__.'/settings.php';
