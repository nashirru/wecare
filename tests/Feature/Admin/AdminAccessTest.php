<?php

use App\Models\User;

$protectedRoutes = [
    'admin.categories.index',
    'admin.tags.index',
    'admin.pages.index',
    'admin.ads.index',
    'admin.headline.index',
    'admin.users.index',
    'admin.settings.index',
    'admin.redirects.index',
    'admin.logs.index',
];

test('tamu dialihkan ke halaman masuk', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.articles.index'))->assertRedirect(route('login'));
});

test('penulis hanya boleh mengakses modul redaksi dasar', function () use ($protectedRoutes) {
    $penulis = User::factory()->penulis()->create();

    $this->actingAs($penulis)
        ->get(route('dashboard'))
        ->assertOk();

    $this->actingAs($penulis)
        ->get(route('admin.articles.index'))
        ->assertOk();

    $this->actingAs($penulis)
        ->get(route('admin.media.index'))
        ->assertOk();

    foreach ($protectedRoutes as $route) {
        $this->actingAs($penulis)->get(route($route))->assertForbidden();
    }
});

test('redaktur boleh mengelola konten tetapi bukan sistem', function () {
    $redaktur = User::factory()->redaktur()->create();

    foreach (['admin.categories.index', 'admin.tags.index', 'admin.pages.index', 'admin.media.index', 'admin.ads.index', 'admin.headline.index'] as $route) {
        $this->actingAs($redaktur)->get(route($route))->assertOk();
    }

    foreach (['admin.users.index', 'admin.settings.index', 'admin.redirects.index', 'admin.logs.index'] as $route) {
        $this->actingAs($redaktur)->get(route($route))->assertForbidden();
    }
});

test('admin boleh mengakses seluruh modul', function () use ($protectedRoutes) {
    $admin = User::factory()->admin()->create();

    foreach ($protectedRoutes as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk();
    }
});

test('user nonaktif ditolak di semua halaman admin', function () {
    $inactive = User::factory()->admin()->inactive()->create();

    $this->actingAs($inactive)->get(route('dashboard'))->assertForbidden();
    $this->actingAs($inactive)->get(route('admin.articles.index'))->assertForbidden();
});
