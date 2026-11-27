<?php

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function validArticlePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Wisata Madura Menarik Wisatawan',
        'slug' => 'wisata-madura-menarik-wisatawan',
        'body' => '<p>Kunjungan ke Madura meningkat pesat.</p>',
        'category_id' => Category::factory()->create()->id,
        'tags' => [],
        'status' => 'draft',
        'published_at' => null,
        'is_headline' => false,
    ], $overrides);
}

test('penulis dapat menyimpan draft dan tidak dapat menerbitkan', function () {
    $penulis = User::factory()->penulis()->create();

    $this->actingAs($penulis)
        ->post(route('admin.articles.store'), validArticlePayload(['status' => 'draft']))
        ->assertRedirect();

    $this->assertDatabaseHas('posts', [
        'author_id' => $penulis->id,
        'status' => 'draft',
    ]);

    $this->actingAs($penulis)
        ->post(route('admin.articles.store'), validArticlePayload([
            'title' => 'Artikel terbitan',
            'slug' => 'artikel-terbitan',
            'status' => 'published',
        ]))
        ->assertForbidden();
});

test('admin dapat menerbitkan artikel dan isi disanitasi', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $body = '<script>alert(1)</script>'
        .'<p>Artikel <a href="https://wecarejatim.com" target="_blank">resmi</a>.</p>'
        .'<iframe src="https://www.youtube.com/embed/abc123"></iframe>'
        .'<iframe src="https://judi.example/embed"></iframe>'
        .'<p style="display:none">Konten tersembunyi</p>';

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), validArticlePayload([
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now()->subHour()->toISOString(),
            'body' => $body,
        ]))
        ->assertRedirect();

    $post = Post::query()->where('slug', 'wisata-madura-menarik-wisatawan')->firstOrFail();

    expect($post->status)->toBe(PostStatus::Published)
        ->and($post->body)->not->toContain('<script')
        ->and($post->body)->not->toContain('display:none')
        ->and($post->body)->not->toContain('judi.example')
        ->and($post->body)->toContain('youtube.com/embed/abc123')
        ->and($post->body)->toContain('rel="noopener nofollow"');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'artikel.terbit',
        'subject' => $post->title,
    ]);
});

test('artikel dengan kata kunci judi ditahan sebagai draft', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), validArticlePayload([
            'title' => 'Slot Gacor di Kota Surabaya',
            'slug' => 'slot-gacor-di-kota-surabaya',
            'body' => '<p>Promosi slot gacor dan 1xbet.</p>',
            'status' => 'published',
            'is_headline' => true,
        ]))
        ->assertRedirect();

    $post = Post::query()->where('slug', 'slot-gacor-di-kota-surabaya')->firstOrFail();

    expect($post->status)->toBe(PostStatus::Draft)
        ->and($post->is_headline)->toBeFalse()
        ->and($post->published_at)->toBeNull();

    $this->assertDatabaseHas('activity_logs', ['action' => 'artikel.ditahan']);
});

test('artikel terjadwal tidak tampil sebelum waktunya dan terbit lewat scheduler', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), validArticlePayload([
            'status' => 'scheduled',
            'published_at' => now()->addDay()->toISOString(),
        ]))
        ->assertRedirect();

    $post = Post::query()->where('slug', 'wisata-madura-menarik-wisatawan')->firstOrFail();

    expect($post->status)->toBe(PostStatus::Scheduled);

    $this->get('/'.$post->slug)->assertNotFound();

    $post->update(['published_at' => now()->subMinute()]);
    $this->artisan('schedule:run')->assertSuccessful();

    expect($post->refresh()->status)->toBe(PostStatus::Published);
    $this->get('/'.$post->slug)->assertOk();
});

test('autosave tidak mengubah status artikel', function () {
    $penulis = User::factory()->penulis()->create();
    $post = Post::factory()->create([
        'author_id' => $penulis->id,
        'status' => PostStatus::Review,
    ]);

    $this->actingAs($penulis)
        ->patchJson(route('admin.articles.autosave', $post), [
            'title' => 'Judul revisi autosave',
            'body' => '<p>Isi revisi <script>alert(1)</script> tanpa script.</p>',
        ])
        ->assertOk()
        ->assertJsonPath('title', 'Judul revisi autosave');

    $post->refresh();

    expect($post->status)->toBe(PostStatus::Review)
        ->and($post->body)->not->toContain('<script')
        ->and($post->title)->toBe('Judul revisi autosave');
});

test('penulis hanya melihat artikel sendiri dalam daftar', function () {
    $penulis = User::factory()->penulis()->create();
    $own = Post::factory()->create(['author_id' => $penulis->id, 'title' => 'Artikel Milik Sendiri']);
    Post::factory()->create(['title' => 'Artikel Orang Lain']);

    $this->actingAs($penulis)
        ->get(route('admin.articles.index', ['q' => 'Artikel']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 1)
            ->where('articles.data.0.title', $own->title));
});

test('slug bentrok dengan kategori ditolak', function () {
    $admin = User::factory()->admin()->create();
    Category::factory()->create(['slug' => 'topik-khusus']);

    $this->actingAs($admin)
        ->post(route('admin.articles.store'), validArticlePayload(['slug' => 'topik-khusus']))
        ->assertSessionHasErrors('slug');
});

test('aksi massal menghormati hak akses dan kata kunci judi', function () {
    $admin = User::factory()->admin()->create();
    $first = Post::factory()->create(['status' => PostStatus::Draft, 'title' => 'Laporan A', 'body' => '<p>Aman.</p>']);
    $second = Post::factory()->create(['status' => PostStatus::Draft, 'title' => 'Slot Gacor', 'body' => '<p>slot gacor.</p>']);

    $this->actingAs($admin)
        ->post(route('admin.articles.bulk'), [
            'action' => 'publish',
            'ids' => [$first->id, $second->id],
        ])
        ->assertRedirect();

    expect($first->refresh()->status)->toBe(PostStatus::Published)
        ->and($second->refresh()->status)->toBe(PostStatus::Draft);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'artikel.ditahan',
    ]);

    ActivityLog::query()->where('action', 'artikel.ditahan')->delete();
});
