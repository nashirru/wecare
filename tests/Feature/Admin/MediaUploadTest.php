<?php

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('admin dapat mengunggah gambar yang diencode ulang ke webp', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('gambar-asli.png', 640, 480),
            'alt' => 'Pemandangan Madura',
        ])
        ->assertRedirect();

    $media = Media::query()->firstOrFail();

    expect($media->mime)->toBe('image/webp')
        ->and($media->alt)->toBe('Pemandangan Madura')
        ->and($media->width)->toBe(640)
        ->and($media->height)->toBe(480)
        ->and($media->path)->toStartWith('uploads/')
        ->and($media->path)->toEndWith('.webp')
        ->and(str_contains($media->path, 'gambar-asli'))->toBeFalse()
        ->and($media->uploaded_by)->toBe($admin->id);

    Storage::disk('public')->assertExists($media->path);
});

test('upload menolak file php, ukuran besar, dan alt kosong', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->createWithContent('script.php', '<?php echo "judi";'),
            'alt' => 'Gambar',
        ])
        ->assertSessionHasErrors('file');

    $this->actingAs($admin)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('besar.png')->size(6000),
            'alt' => 'Gambar',
        ])
        ->assertSessionHasErrors('file');

    $this->actingAs($admin)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('tanpa-alt.png'),
            'alt' => '',
        ])
        ->assertSessionHasErrors('alt');

    expect(Media::query()->count())->toBe(0);
});

test('penulis tidak dapat menghapus media dan admin dapat menghapusnya', function () {
    $media = Media::factory()->create();
    Storage::disk('public')->put($media->path, 'isi');

    $penulis = User::factory()->penulis()->create();

    $this->actingAs($penulis)
        ->delete(route('admin.media.destroy', $media))
        ->assertForbidden();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('admin.media.destroy', $media))
        ->assertRedirect();

    $this->assertDatabaseMissing('media', ['id' => $media->id]);
    Storage::disk('public')->assertMissing($media->path);
});
