<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('sitemap index exposes home, static pages, categories, tags, authors, and published posts', function () {
    $category = Category::query()->where('slug', 'madura')->firstOrFail();

    $post = Post::factory()->published()->create([
        'category_id' => $category->id,
        'title' => 'Artikel Sitemap Wecare',
        'slug' => 'artikel-sitemap-wecare',
    ]);

    $draft = Post::factory()->create([
        'category_id' => $category->id,
        'title' => 'Artikel Draft Tersembunyi',
        'slug' => 'artikel-draft-tersembunyi',
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(url('/'), false)
        ->assertSee('artikel-sitemap-wecare', false)
        ->assertSee('/madura', false)
        ->assertDontSee($draft->slug, false);

    $page = Page::query()->published()->first();
    $this->assertNotNull($page);
    $this->assertStringContainsString($page->slug, $response->getContent());
});

test('news sitemap only contains articles published within the last 48 hours', function () {
    $category = Category::query()->where('slug', 'pemerintahan')->firstOrFail();

    $recent = Post::factory()->published()->create([
        'category_id' => $category->id,
        'title' => 'Kabar Terbaru Pemerintahan',
        'slug' => 'kabar-terbaru-pemerintahan',
        'published_at' => now()->subHours(6),
    ]);

    Post::factory()->published()->create([
        'category_id' => $category->id,
        'title' => 'Kabar Lama Pemerintahan',
        'slug' => 'kabar-lama-pemerintahan',
        'published_at' => now()->subDays(10),
    ]);

    $response = $this->get('/news-sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('kabar-terbaru-pemerintahan', false)
        ->assertSee(config('app.name'), false)
        ->assertDontSee('kabar-lama-pemerintahan', false);

    $this->assertStringContainsString($recent->title, $response->getContent());
});

test('rss feed exposes only published articles and hides drafts', function () {
    $category = Category::query()->where('slug', 'olahraga')->firstOrFail();

    Post::factory()->published()->create([
        'category_id' => $category->id,
        'title' => 'Berita Olahraga Terbit',
        'slug' => 'berita-olahraga-terbit',
        'published_at' => now()->subHour(),
    ]);

    Post::factory()->create([
        'category_id' => $category->id,
        'title' => 'Berita Olahraga Draft',
        'slug' => 'berita-olahraga-draft',
    ]);

    $response = $this->get('/feed');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertSee('Berita Olahraga Terbit')
        ->assertDontSee('Berita Olahraga Draft')
        ->assertSee('<rss version="2.0"', false)
        ->assertSee('<language>id</language>', false);
});

test('robots.txt allows crawlers, blocks admin area, and advertises sitemaps', function () {
    $response = $this->get('/robots.txt');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('User-agent: *', false)
        ->assertSee('Disallow: /redaksi/', false)
        ->assertSee('Sitemap: '.url('/sitemap.xml'), false)
        ->assertSee('Sitemap: '.url('/news-sitemap.xml'), false);
});

test('news sitemap stays empty and valid when no recent article exists', function () {
    $this->get('/news-sitemap.xml')
        ->assertOk()
        ->assertDontSee('<url>', false);
});
