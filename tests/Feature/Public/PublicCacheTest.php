<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    // Store array menyimpan objek apa adanya, sedangkan produksi memakai
    // file/database yang menyerialisasi nilai cache. Tes ini memakai store file
    // supaya regresi "__PHP_Incomplete_Class" ketahuan.
    config([
        'cache.default' => 'file',
        'cache.stores.file.directory' => storage_path('framework/cache/testing'),
    ]);

    Cache::flush();
});

afterEach(function () {
    Cache::flush();
});

test('beranda tetap tampil ketika cache diisi dan dibaca ulang dari store terserialisasi', function () {
    $category = Category::query()->where('slug', 'madura')->firstOrFail();
    $post = Post::factory()->headline(1)->create([
        'category_id' => $category->id,
        'title' => 'Berita Cache File Pertama',
    ]);

    $this->get('/')->assertOk()->assertSee('Berita Cache File Pertama');

    // Request kedua membaca nilai dari disk, bukan dari memori.
    $this->get('/')
        ->assertOk()
        ->assertSee('Berita Cache File Pertama')
        ->assertSee($post->title);
});

test('arsip kategori terbaca dari cache terserialisasi', function () {
    $category = Category::query()->where('slug', 'pemerintahan')->firstOrFail();
    Post::factory()->published()->create([
        'category_id' => $category->id,
        'title' => 'Arsip Cache Pemerintahan',
    ]);

    $this->get('/pemerintahan')->assertOk()->assertSee('Arsip Cache Pemerintahan');
    $this->get('/pemerintahan')->assertOk()->assertSee('Arsip Cache Pemerintahan');
});

test('redirect 301 dan 410 tetap bekerja dari cache terserialisasi', function () {
    Redirect::factory()->create([
        'from_path' => '/cache-lama',
        'to_path' => '/madura',
        'code' => 301,
    ]);

    Redirect::factory()->create([
        'from_path' => '/cache-spam',
        'to_path' => null,
        'code' => 410,
    ]);

    $this->get('/cache-lama')->assertStatus(301)->assertRedirect('/madura');
    $this->get('/cache-spam')->assertStatus(410);

    // Panggilan kedua memakai cache redirect yang sudah terserialisasi.
    $this->get('/cache-lama')->assertStatus(301)->assertRedirect('/madura');
    $this->get('/cache-spam')->assertStatus(410);
});

test('perubahan konten langsung invalidasi cache beranda', function () {
    $category = Category::query()->where('slug', 'madura')->firstOrFail();
    $admin = User::factory()->admin()->create();

    $this->get('/')->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), [
            'title' => 'Terbit Setelah Cache',
            'body' => '<p>Isi berita baru.</p>',
            'category_id' => $category->id,
            'tags' => [],
            'status' => 'published',
            'published_at' => now()->subMinute()->toIso8601String(),
            'is_headline' => false,
        ])
        ->assertRedirect();

    $this->get('/')->assertOk()->assertSee('Terbit Setelah Cache');
});
