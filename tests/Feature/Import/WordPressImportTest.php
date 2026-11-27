<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    touch(wordPressTestDatabase());

    config([
        'database.connections.wordpress' => [
            'driver' => 'sqlite',
            'database' => wordPressTestDatabase(),
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
    ]);

    DB::purge('wordpress');
    createWordPressSchema();
});

afterEach(function () {
    DB::purge('wordpress');
    @unlink(wordPressTestDatabase());
});

function wordPressTestDatabase(): string
{
    return database_path('wordpress-test.sqlite');
}

function createWordPressSchema(): void
{
    $schema = Schema::connection('wordpress');

    $schema->create('posts', function ($table): void {
        $table->increments('ID');
        $table->unsignedBigInteger('post_author')->default(1);
        $table->dateTime('post_date')->nullable();
        $table->string('post_title')->nullable();
        $table->string('post_name')->nullable();
        $table->text('post_excerpt')->nullable();
        $table->longText('post_content')->nullable();
        $table->string('post_status', 20)->default('publish');
        $table->string('post_type', 20)->default('post');
        $table->string('guid')->nullable();
        $table->string('post_mime_type')->nullable();
    });

    $schema->create('users', function ($table): void {
        $table->increments('ID');
        $table->string('display_name');
        $table->string('user_login');
        $table->string('user_email');
    });

    $schema->create('terms', function ($table): void {
        $table->increments('term_id');
        $table->string('name');
        $table->string('slug');
    });

    $schema->create('term_taxonomy', function ($table): void {
        $table->increments('term_taxonomy_id');
        $table->unsignedBigInteger('term_id');
        $table->string('taxonomy', 32);
        $table->unsignedBigInteger('parent')->default(0);
    });

    $schema->create('term_relationships', function ($table): void {
        $table->unsignedBigInteger('object_id');
        $table->unsignedBigInteger('term_taxonomy_id');
    });

    $schema->create('postmeta', function ($table): void {
        $table->unsignedBigInteger('post_id');
        $table->string('meta_key');
        $table->text('meta_value')->nullable();
    });

    DB::connection('wordpress')->table('users')->insert([
        'ID' => 1,
        'display_name' => 'Wartawan Lama',
        'user_login' => 'wartawan',
        'user_email' => 'wartawan@wecarejatim.com',
    ]);

    DB::connection('wordpress')->table('terms')->insert([
        ['term_id' => 1, 'name' => 'Madura', 'slug' => 'madura'],
        ['term_id' => 2, 'name' => 'Kuliner Khas', 'slug' => 'kuliner-khas'],
    ]);

    DB::connection('wordpress')->table('term_taxonomy')->insert([
        ['term_taxonomy_id' => 1, 'term_id' => 1, 'taxonomy' => 'category', 'parent' => 0],
        ['term_taxonomy_id' => 2, 'term_id' => 2, 'taxonomy' => 'post_tag', 'parent' => 0],
    ]);
}

function insertWordPressPost(int $id, array $overrides = []): void
{
    $defaults = [
        'ID' => $id,
        'post_author' => 1,
        'post_date' => '2024-05-01 08:00:00',
        'post_title' => 'Berita Lama '.$id,
        'post_name' => 'berita-lama-'.$id,
        'post_excerpt' => 'Ringkasan lama.',
        'post_content' => '<p>Isi berita lama [gallery ids="1,2"].</p>',
        'post_status' => 'publish',
        'post_type' => 'post',
        'guid' => null,
        'post_mime_type' => null,
    ];

    DB::connection('wordpress')->table('posts')->insert(array_merge($defaults, $overrides));
}

function linkWordPressTerm(int $postId, int $termTaxonomyId): void
{
    DB::connection('wordpress')->table('term_relationships')->insert([
        'object_id' => $postId,
        'term_taxonomy_id' => $termTaxonomyId,
    ]);
}

test('wp:import hanya mengambil post publish dan membersihkan shortcode', function () {
    insertWordPressPost(10, [
        'post_title' => 'Festival Kuliner Lama',
        'post_name' => 'festival-kuliner-lama',
        'post_content' => '<p>Paragraf asli.</p>[caption]Keterangan[/caption]<a href="https://wecarejatim.com/berita">tautan</a>',
    ]);
    linkWordPressTerm(10, 1);
    linkWordPressTerm(10, 2);

    insertWordPressPost(11, [
        'post_status' => 'draft',
        'post_title' => 'Draft Tidak Boleh Masuk',
        'post_name' => 'draft-tidak-boleh-masuk',
    ]);

    $this->artisan('wp:import', ['--force' => true])->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 10)->exists())->toBeTrue()
        ->and(Post::query()->where('legacy_wp_id', 11)->exists())->toBeFalse();

    $post = Post::query()->where('legacy_wp_id', 10)->firstOrFail();

    expect($post->slug)->toBe('festival-kuliner-lama')
        ->and($post->body)->not->toContain('[caption]')
        ->and($post->body)->not->toContain('<script')
        ->and($post->status->value)->toBe('published')
        ->and($post->category->slug)->toBe('madura')->and($post->tags()->pluck('slug')->all())->toBe(['kuliner-khas']);

    // Penulis dibuat tanpa password dari WP dan tidak bisa login.
    $author = User::query()->where('email', 'wartawan@wecarejatim.com')->firstOrFail();
    expect($author->role->value)->toBe('penulis')
        ->and($post->author_id)->toBe($author->id);
});

test('wp:import aman dijalankan ulang memakai legacy_wp_id', function () {
    insertWordPressPost(20, ['post_title' => 'Berita Idempoten', 'post_name' => 'berita-idempoten']);
    linkWordPressTerm(20, 1);

    $this->artisan('wp:import', ['--force' => true])->assertSuccessful();
    $this->artisan('wp:import', ['--force' => true])->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 20)->count())->toBe(1);
});

test('wp:import mengarantina artikel berbau judi dan membuat redirect 410', function () {
    insertWordPressPost(30, [
        'post_title' => 'Slot Gacor Hari Ini',
        'post_name' => 'slot-gacor-hari-ini',
        'post_content' => '<p>Main slot gacor di situs kami.</p>',
    ]);
    insertWordPressPost(31, [
        'post_title' => 'Berita dengan Elemen Tersembunyi',
        'post_name' => 'berita-tersembunyi',
        'post_content' => '<p>Teks terlihat.</p><div style="display:none">judi</div>',
    ]);
    insertWordPressPost(32, [
        'post_title' => 'Berita Aman',
        'post_name' => 'berita-aman',
        'post_content' => '<p>Isi bersih.</p>',
    ]);

    $report = storage_path('app/import/test-quarantine.csv');
    @unlink($report);

    $this->artisan('wp:import', ['--force' => true, '--report' => $report])->assertSuccessful();

    expect(Post::query()->where('legacy_wp_id', 30)->exists())->toBeFalse()
        ->and(Post::query()->where('legacy_wp_id', 31)->exists())->toBeFalse()
        ->and(Post::query()->where('legacy_wp_id', 32)->exists())->toBeTrue()
        ->and(Redirect::query()->where('from_path', '/slot-gacor-hari-ini')->where('code', 410)->exists())->toBeTrue()
        ->and(file_exists($report))->toBeTrue();

    $csv = (string) file_get_contents($report);
    expect($csv)->toContain('slot-gacor-hari-ini')
        ->and($csv)->toContain('kata kunci judi');

    @unlink($report);
});

test('wp:import dry-run tidak menyimpan apa pun', function () {
    insertWordPressPost(40, ['post_title' => 'Berita Dry Run', 'post_name' => 'berita-dry-run']);
    linkWordPressTerm(40, 1);

    $this->artisan('wp:import', ['--dry-run' => true])->assertSuccessful();

    expect(Post::query()->count())->toBe(0)
        ->and(Redirect::query()->count())->toBe(0)
        ->and(Page::query()->count())->toBe(5);
});

test('wp:import mengarantina kalau ada perubahan nyata saat dry-run', function () {
    insertWordPressPost(41, [
        'post_title' => 'Slot Online Terpercaya',
        'post_name' => 'slot-online-terpercaya',
        'post_content' => '<p>Situs slot online terbaik.</p>',
    ]);

    $report = storage_path('app/import/test-quarantine-dry.csv');
    @unlink($report);

    $this->artisan('wp:import', ['--dry-run' => true, '--report' => $report])->assertSuccessful();

    // Dry run boleh menulis laporan untuk dibaca manusia, tetapi tidak boleh
    // menulis ke database.
    expect(Post::query()->count())->toBe(0)
        ->and(Redirect::query()->count())->toBe(0)
        ->and(file_exists($report))->toBeTrue();

    @unlink($report);
});

test('wp:import memberi 301 ketika slug lama bentrok dengan artikel yang sudah ada', function () {
    $madura = Category::query()->where('slug', 'madura')->firstOrFail();
    $author = User::factory()->penulis()->create();

    Post::factory()->published()->create([
        'author_id' => $author->id,
        'category_id' => $madura->id,
        'slug' => 'judul-bentrok',
        'title' => 'Artikel Baru dengan Slug Sama',
    ]);

    insertWordPressPost(50, ['post_title' => 'Judul Bentrok', 'post_name' => 'judul-bentrok']);
    linkWordPressTerm(50, 1);

    $this->artisan('wp:import', ['--force' => true])->assertSuccessful();

    $post = Post::query()->where('legacy_wp_id', 50)->firstOrFail();

    expect($post->slug)->not->toBe('judul-bentrok')
        ->and(Redirect::query()->where('from_path', '/judul-bentrok')->where('code', 301)->exists())->toBeTrue();
});

test('wp:import mengimpor halaman hanya bila slug disetujui', function () {
    insertWordPressPost(60, [
        'post_title' => 'Tentang Kami Lama',
        'post_name' => 'tentang-kami-lama',
        'post_content' => '<p>Profil redaksi lama.</p>',
        'post_type' => 'page',
    ]);

    $this->artisan('wp:import', ['--force' => true])->assertSuccessful();
    expect(Page::query()->where('slug', 'tentang-kami-lama')->exists())->toBeFalse();

    $this->artisan('wp:import', ['--force' => true, '--pages' => 'tentang-kami-lama'])->assertSuccessful();
    expect(Page::query()->where('slug', 'tentang-kami-lama')->exists())->toBeTrue();
});
