<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Category::query()->create([
        'name' => 'Berita',
        'slug' => 'berita',
        'order' => 0,
        'show_in_menu' => true,
    ]);

    $this->author = User::factory()->penulis()->create([
        'email' => 'penulis@wecarejatim.com',
    ]);
});

/**
 * Bangun respons WP REST API tiruan dengan struktur _embedded seperti aslinya.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function wpPost(array $overrides = []): array
{
    return array_merge([
        'id' => 1001,
        'date' => '2026-11-27T22:04:21',
        'slug' => 'contoh-artikel-berita',
        'title' => ['rendered' => 'Contoh Artikel Berita'],
        'excerpt' => ['rendered' => '<p>Ringkasan berita contoh.</p>'],
        'content' => ['rendered' => '<p>'.str_repeat('Isi berita yang sah dan layak terbit. ', 20).'</p>'],
        '_embedded' => [
            'author' => [[
                'id' => 12,
                'name' => 'Redaksi Wecare Jatim',
                'slug' => 'redaksi',
            ]],
            'wp:term' => [
                [['id' => 5863, 'taxonomy' => 'category', 'name' => 'Berita', 'slug' => 'berita']],
                [['id' => 26, 'taxonomy' => 'post_tag', 'name' => 'Bangkalan', 'slug' => 'bangkalan']],
            ],
            'wp:featuredmedia' => [],
        ],
    ], $overrides);
}

test('artikel sah diimpor lengkap dengan kategori dan tag', function () {
    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([wpPost()], 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--force' => true])
        ->assertSuccessful();

    $post = Post::query()->where('legacy_wp_id', 1001)->first();

    expect($post)->not->toBeNull()
        ->and($post->slug)->toBe('contoh-artikel-berita')
        ->and($post->status->value)->toBe('published')
        ->and($post->author_id)->toBe($this->author->id)
        ->and($post->category->slug)->toBe('berita')
        ->and($post->tags()->pluck('slug')->all())->toContain('bangkalan');

    expect(Tag::query()->where('slug', 'bangkalan')->exists())->toBeTrue();
});

test('artikel judi dikarantina dan diberi redirect 410', function () {
    $spam = wpPost([
        'id' => 2002,
        'slug' => 'situs-slot-gacor-terbaru',
        'title' => ['rendered' => 'Situs Slot Gacor Terbaru'],
    ]);

    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([$spam], 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--force' => true])
        ->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 2002)->exists())->toBeFalse();

    $redirect = Redirect::query()->where('from_path', '/situs-slot-gacor-terbaru')->first();

    expect($redirect)->not->toBeNull()
        ->and($redirect->code)->toBe(410);
});

test('artikel dari akun WordPress tak dikenal dikarantina', function () {
    $post = wpPost([
        'id' => 3003,
        'slug' => 'artikel-dari-akun-aneh',
        '_embedded' => [
            'author' => [['id' => 14, 'name' => 'nova32567', 'slug' => 'nova32567']],
            'wp:term' => [
                [['id' => 5863, 'taxonomy' => 'category', 'name' => 'Berita', 'slug' => 'berita']],
                [],
            ],
            'wp:featuredmedia' => [],
        ],
    ]);

    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([$post], 200),
    ]);

    $this->artisan('wecare:scrape', [
        '--limit' => 1,
        '--headlines' => 0,
        '--trusted-authors' => 'redaksi',
        '--force' => true,
    ])->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 3003)->exists())->toBeFalse();
});

test('artikel berisi iframe domain asing dikarantina', function () {
    $post = wpPost([
        'id' => 4004,
        'slug' => 'artikel-dengan-iframe-asing',
        'content' => ['rendered' => '<p>Isi panjang yang cukup untuk lolos batas minimal.</p><iframe src="https://situs-asing.example/embed"></iframe>'],
    ]);

    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([$post], 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--force' => true])
        ->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 4004)->exists())->toBeFalse();
});

test('dry run tidak menyimpan apa pun', function () {
    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([wpPost()], 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--dry-run' => true])
        ->assertSuccessful();

    expect(Post::query()->count())->toBe(0)
        ->and(Redirect::query()->count())->toBe(0);
});

test('menjalankan ulang tidak menggandakan artikel', function () {
    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response([wpPost()], 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--force' => true])->assertSuccessful();
    $this->artisan('wecare:scrape', ['--limit' => 1, '--headlines' => 0, '--force' => true])->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 1001)->count())->toBe(1);
});

test('headline ditetapkan berurutan dan tidak hilang saat dijalankan ulang', function () {
    $batch = [];

    foreach (range(1, 4) as $index) {
        $batch[] = wpPost([
            'id' => 5000 + $index,
            'slug' => "artikel-headline-{$index}",
            'date' => '2026-11-2'.$index.'T10:00:00',
            'title' => ['rendered' => "Artikel Headline {$index}"],
        ]);
    }

    Http::fake([
        '*/wp-json/wp/v2/posts*' => Http::response($batch, 200),
    ]);

    $this->artisan('wecare:scrape', ['--limit' => 4, '--headlines' => 3, '--force' => true])->assertSuccessful();
    $this->artisan('wecare:scrape', ['--limit' => 4, '--headlines' => 3, '--force' => true])->assertSuccessful();

    $headlines = Post::query()->headlines()->get();

    expect($headlines)->toHaveCount(3)
        ->and($headlines->pluck('headline_order')->all())->toBe([1, 2, 3])
        ->and($headlines->first()->slug)->toBe('artikel-headline-4');
});
