<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HeadlineController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureTwoFactorIsEnabled;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('redaksi')
    ->middleware(['auth', 'verified', EnsureUserIsActive::class, EnsureTwoFactorIsEnabled::class])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        /*
        |----------------------------------------------------------------------
        | Konten
        |----------------------------------------------------------------------
        */

        Route::prefix('artikel')->name('admin.articles.')->group(function (): void {
            Route::get('/', [ArticleController::class, 'index'])->name('index');
            Route::get('create', [ArticleController::class, 'create'])->name('create');
            Route::post('/', [ArticleController::class, 'store'])->name('store');
            Route::post('bulk', [ArticleController::class, 'bulk'])->name('bulk');
            Route::get('{post}/edit', [ArticleController::class, 'edit'])->whereNumber('post')->name('edit');
            Route::put('{post}', [ArticleController::class, 'update'])->whereNumber('post')->name('update');
            Route::patch('{post}/autosave', [ArticleController::class, 'autosave'])->whereNumber('post')->name('autosave');
            Route::delete('{post}', [ArticleController::class, 'destroy'])->whereNumber('post')->name('destroy');
        });

        Route::prefix('headline')->name('admin.headline.')->group(function (): void {
            Route::get('/', [HeadlineController::class, 'index'])->name('index');
            Route::post('toggle', [HeadlineController::class, 'toggle'])->name('toggle');
            Route::patch('order', [HeadlineController::class, 'order'])->name('order');
        });

        Route::prefix('kategori')->name('admin.categories.')->group(function (): void {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::get('create', [CategoryController::class, 'create'])->name('create');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::get('{category}/edit', [CategoryController::class, 'edit'])->whereNumber('category')->name('edit');
            Route::put('{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('update');
            Route::delete('{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('destroy');
        });

        Route::prefix('tag')->name('admin.tags.')->group(function (): void {
            Route::get('/', [TagController::class, 'index'])->name('index');
            Route::get('create', [TagController::class, 'create'])->name('create');
            Route::post('/', [TagController::class, 'store'])->name('store');
            Route::get('{tag}/edit', [TagController::class, 'edit'])->whereNumber('tag')->name('edit');
            Route::put('{tag}', [TagController::class, 'update'])->whereNumber('tag')->name('update');
            Route::delete('{tag}', [TagController::class, 'destroy'])->whereNumber('tag')->name('destroy');
        });

        Route::prefix('halaman')->name('admin.pages.')->group(function (): void {
            Route::get('/', [PageController::class, 'index'])->name('index');
            Route::get('create', [PageController::class, 'create'])->name('create');
            Route::post('/', [PageController::class, 'store'])->name('store');
            Route::get('{page}/edit', [PageController::class, 'edit'])->whereNumber('page')->name('edit');
            Route::put('{page}', [PageController::class, 'update'])->whereNumber('page')->name('update');
            Route::delete('{page}', [PageController::class, 'destroy'])->whereNumber('page')->name('destroy');
        });

        Route::prefix('media')->name('admin.media.')->group(function (): void {
            Route::get('/', [MediaController::class, 'index'])->name('index');
            Route::post('/', [MediaController::class, 'store'])->name('store');
            Route::patch('{media}', [MediaController::class, 'update'])->whereNumber('media')->name('update');
            Route::delete('{media}', [MediaController::class, 'destroy'])->whereNumber('media')->name('destroy');
        });

        /*
        |----------------------------------------------------------------------
        | Monetisasi
        |----------------------------------------------------------------------
        */

        Route::prefix('iklan')->name('admin.ads.')->group(function (): void {
            Route::get('/', [AdController::class, 'index'])->name('index');
            Route::get('create', [AdController::class, 'create'])->name('create');
            Route::post('/', [AdController::class, 'store'])->name('store');
            Route::get('{ad}/edit', [AdController::class, 'edit'])->whereNumber('ad')->name('edit');
            Route::put('{ad}', [AdController::class, 'update'])->whereNumber('ad')->name('update');
            Route::delete('{ad}', [AdController::class, 'destroy'])->whereNumber('ad')->name('destroy');
        });

        /*
        |----------------------------------------------------------------------
        | Sistem
        |----------------------------------------------------------------------
        */

        Route::prefix('pengguna')->name('admin.users.')->group(function (): void {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('edit');
            Route::put('{user}', [UserController::class, 'update'])->whereNumber('user')->name('update');
            Route::delete('{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('destroy');
        });

        Route::prefix('pengaturan')->name('admin.settings.')->group(function (): void {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::put('/', [SettingController::class, 'update'])->name('update');
        });

        Route::prefix('redirect')->name('admin.redirects.')->group(function (): void {
            Route::get('/', [RedirectController::class, 'index'])->name('index');
            Route::get('create', [RedirectController::class, 'create'])->name('create');
            Route::post('/', [RedirectController::class, 'store'])->name('store');
            Route::get('{redirect}/edit', [RedirectController::class, 'edit'])->whereNumber('redirect')->name('edit');
            Route::put('{redirect}', [RedirectController::class, 'update'])->whereNumber('redirect')->name('update');
            Route::delete('{redirect}', [RedirectController::class, 'destroy'])->whereNumber('redirect')->name('destroy');
        });

        Route::get('log', [LogController::class, 'index'])->name('admin.logs.index');
    });
