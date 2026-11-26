<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('homepage renders hero headlines ordered by headline_order and falls back to latest when empty', function () {
    $madura = Category::query()->where('slug', 'madura')->firstOrFail();

    $second = Post::factory()->headline(2)->create([
        'category_id' => $madura->id,
        'title' => 'Headline Kedua Wecare',
    ]);
    $first = Post::factory()->headline(1)->create([
        'category_id' => $madura->id,
        'title' => 'Headline Pertama Wecare',
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Headline Pertama Wecare')
        ->assertSee('Headline Kedua Wecare')
        ->assertSeeInOrder(['Headline Pertama Wecare', 'Headline Kedua Wecare']);

    $first->update(['is_headline' => false]);
    $second->update(['is_headline' => false]);

    $latest = Post::factory()->published()->create([
        'category_id' => $madura->id,
        'title' => 'Berita Fallback Terbaru',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee($latest->title);
});

test('draft, review, scheduled, and future-dated articles never leak on public routes', function () {
    $author = User::factory()->penulis()->create(['name' => 'Wartawan Uji']);
    $category = Category::query()->where('slug', 'pemerintahan')->firstOrFail();
    $tag = Tag::factory()->create(['name' => 'Jatim', 'slug' => 'jatim']);

    $draft = Post::factory()->create(['author_id' => $author->id, 'category_id' => $category->id, 'title' => 'Rahasia Draft Artikel']);
    $review = Post::factory()->review()->create(['author_id' => $author->id, 'category_id' => $category->id, 'title' => 'Rahasia Review Artikel']);
    $scheduled = Post::factory()->scheduled()->create(['author_id' => $author->id, 'category_id' => $category->id, 'title' => 'Rahasia Terjadwal Artikel']);
    $futurePublished = Post::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'Rahasia Masa Depan Artikel',
        'status' => 'published',
        'published_at' => now()->addHour(),
    ]);

    foreach ([$draft, $review, $scheduled, $futurePublished] as $hidden) {
        $hidden->tags()->attach($tag->id);

        $this->get('/'.$hidden->slug)->assertNotFound();
    }

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Rahasia Draft Artikel')
        ->assertDontSee('Rahasia Review Artikel')
        ->assertDontSee('Rahasia Terjadwal Artikel')
        ->assertDontSee('Rahasia Masa Depan Artikel');

    $this->get('/pemerintahan')
        ->assertOk()
        ->assertDontSee('Rahasia Draft Artikel')
        ->assertDontSee('Rahasia Terjadwal Artikel');

    $this->get('/tag/jatim')
        ->assertOk()
        ->assertDontSee('Rahasia Draft Artikel');

    $this->get('/penulis/'.$author->slug)
        ->assertOk()
        ->assertDontSee('Rahasia Review Artikel');

    $this->get('/cari?q=Rahasia')
        ->assertOk()
        ->assertDontSee('Rahasia Draft Artikel')
        ->assertDontSee('Rahasia Masa Depan Artikel');
});

test('published article detail, category, subcategory, tag, author, and search routes work properly', function () {
    $author = User::factory()->penulis()->create(['name' => 'Budi Santoso']);
    $madura = Category::query()->where('slug', 'madura')->firstOrFail();
    $bangkalan = Category::query()->where('slug', 'bangkalan')->firstOrFail();
    $tag = Tag::factory()->create(['name' => 'Kuliner Madura', 'slug' => 'kuliner-madura']);

    $post = Post::factory()->published()->create([
        'author_id' => $author->id,
        'category_id' => $bangkalan->id,
        'title' => 'Festival Kuliner Pesisir Bangkalan 2026',
        'slug' => 'festival-kuliner-pesisir-bangkalan-2026',
        'body' => '<p>Paragraf pembuka berita pesisir Bangkalan.</p>',
    ]);
    $post->tags()->attach($tag->id);

    $this->get('/festival-kuliner-pesisir-bangkalan-2026')
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026')
        ->assertSee('Budi Santoso')
        ->assertSee('Madura')
        ->assertSee('Bangkalan')
        ->assertSee('#Kuliner Madura');

    $this->get('/madura')
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026');

    $this->get('/madura/bangkalan')
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026');

    $this->get('/tag/kuliner-madura')
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026');

    $this->get('/penulis/'.$author->slug)
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026');

    $this->get('/cari?q=Pesisir')
        ->assertOk()
        ->assertSee('Festival Kuliner Pesisir Bangkalan 2026');

    // Wildcard LIKE characters should be escaped safely and not match unrelated articles
    $this->get('/cari?q=%25')
        ->assertOk()
        ->assertSee('Berita tidak ditemukan');
});

test('static pages render when published and return 404 when unpublished', function () {
    $this->get('/susunan-redaksi')
        ->assertOk()
        ->assertSee('Susunan Redaksi Wecare Jatim');

    $unpublished = Page::factory()->create([
        'title' => 'Halaman Tersembunyi',
        'slug' => 'halaman-tersembunyi',
        'is_published' => false,
    ]);

    $this->get('/'.$unpublished->slug)->assertNotFound();
});

test('redirects handle 301 permanent redirect and 410 gone status', function () {
    Redirect::factory()->create([
        'from_path' => '/berita-lama-wp',
        'to_path' => '/madura',
        'code' => 301,
    ]);

    Redirect::factory()->create([
        'from_path' => '/slot-gacor-spam',
        'to_path' => null,
        'code' => 410,
    ]);

    $this->get('/berita-lama-wp')
        ->assertRedirect('/madura')
        ->assertStatus(301);

    $this->get('/slot-gacor-spam')
        ->assertStatus(410)
        ->assertSee('Konten Telah Dihapus Permanen');
});

test('homepage load more partial returns next page of published articles', function () {
    $category = Category::query()->where('slug', 'peristiwa')->firstOrFail();

    Post::factory()->count(8)->published()->create([
        'category_id' => $category->id,
    ]);

    $this->get('/?page=2&partial=1')
        ->assertOk()
        ->assertSee('data-page="2"', false);
});
