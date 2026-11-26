<?php

use App\Http\Controllers\Public\ArchiveController;
use App\Http\Controllers\Public\ContentController;
use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('redaksi')
    ->middleware(['auth', 'verified'])
    ->group(function (): void {
        Route::inertia('/', 'dashboard')->name('dashboard');
    });

require __DIR__.'/settings.php';

Route::get('/cari', [ArchiveController::class, 'search'])->name('search');
Route::get('/tag/{slug}', [ArchiveController::class, 'tag'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('tag.show');
Route::get('/penulis/{slug}', [ArchiveController::class, 'author'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('author.show');

Route::get('/{category}/{subcategory}', [ArchiveController::class, 'subcategory'])
    ->where('category', '^(?!redaksi|tag|penulis|storage|build|up|api)[a-z0-9\-]+$')
    ->where('subcategory', '[a-z0-9\-]+')
    ->name('subcategory.show');

Route::get('/{slug}', [ContentController::class, 'show'])
    ->where('slug', '^(?!redaksi|tag|penulis|cari|storage|build|up|api|sitemap\.xml|news-sitemap\.xml|feed|robots\.txt)[a-z0-9\-]+$')
    ->name('content.show');
