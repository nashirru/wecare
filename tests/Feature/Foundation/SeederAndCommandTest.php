<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('database seeder creates initial categories, static pages, and default settings', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Category::query()->where('slug', 'berita')->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'internasional')->whereNotNull('parent_id')->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'madura')->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'bangkalan')->whereNotNull('parent_id')->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'kuliner')->where('menu_group', 'Lainnya')->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'teknologi')->where('show_in_menu', false)->exists())->toBeTrue()
        ->and(Category::query()->where('slug', 'otomotif')->where('show_in_menu', false)->exists())->toBeTrue()
        ->and(Page::query()->count())->toBe(5)
        ->and(Setting::getValue('site_name'))->toBe('Wecare Jatim')
        ->and(Setting::getValue('site_tagline'))->toBe('Inspirasi Jawa Timur');
});

test('wecare:create-admin command creates an active admin user and enforces 12 char password', function () {
    $this->artisan('wecare:create-admin', [
        '--name' => 'Pemimpin Redaksi',
        '--email' => 'pemred@wecarejatim.com',
        '--password' => 'pendek123',
    ])->assertFailed();

    expect(User::query()->where('email', 'pemred@wecarejatim.com')->exists())->toBeFalse();

    $this->artisan('wecare:create-admin', [
        '--name' => 'Pemimpin Redaksi',
        '--email' => 'pemred@wecarejatim.com',
        '--password' => 'PasswordRedaksi2026!',
    ])->assertSuccessful();

    $admin = User::query()->where('email', 'pemred@wecarejatim.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull();
});
