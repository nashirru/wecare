<?php

use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('penulis dapat membuka pustaka media dan mengunggah gambar', function () {
    $penulis = User::factory()->penulis()->create();

    $this->actingAs($penulis)
        ->get(route('admin.media.index'))
        ->assertOk();

    $this->actingAs($penulis)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('foto.png', 320, 240),
            'alt' => 'Kegiatan redaksi',
        ])
        ->assertRedirect();

    expect(Media::query()->where('alt', 'Kegiatan redaksi')->exists())->toBeTrue();
});

test('unggah media dari editor artikel mengembalikan json berisi media baru', function () {
    $penulis = User::factory()->penulis()->create();

    $response = $this->actingAs($penulis)
        ->postJson(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('utama.webp', 800, 450),
            'alt' => 'Gambar utama',
        ])
        ->assertCreated();

    $media = Media::query()->firstOrFail();

    $response->assertJson([
        'id' => $media->id,
        'alt' => 'Gambar utama',
    ])->assertJsonStructure(['id', 'url', 'alt']);

    expect($media->uploaded_by)->toBe($penulis->id);
});

test('penulis tetap tidak boleh menghapus media', function () {
    $media = Media::factory()->create();
    $penulis = User::factory()->penulis()->create();

    $this->actingAs($penulis)
        ->delete(route('admin.media.destroy', $media))
        ->assertForbidden();
});

test('gambar utama dari unggahan editor dipakai saat artikel disimpan', function () {
    Storage::fake('public');

    $penulis = User::factory()->penulis()->create();
    $category = Category::factory()->create();

    $this->actingAs($penulis)
        ->post(route('admin.articles.store'), [
            'title' => 'Artikel dengan gambar unggahan',
            'slug' => 'artikel-dengan-gambar-unggahan',
            'body' => '<p>Isi artikel.</p>',
            'category_id' => $category->id,
            'tags' => [],
            'status' => 'draft',
            'is_headline' => false,
            'featured_image' => UploadedFile::fake()->image('utama.png', 640, 480),
            'image_caption' => 'Keterangan gambar',
        ])
        ->assertRedirect();

    $media = Media::query()->firstOrFail();

    $this->assertDatabaseHas('posts', [
        'slug' => 'artikel-dengan-gambar-unggahan',
        'featured_media_id' => $media->id,
    ]);
});
