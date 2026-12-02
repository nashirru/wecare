<?php

use App\Models\Ad;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('iklan tampil pada slot header, sidebar bawah, dan footer', function () {
    $headerMedia = Media::factory()->create(['alt' => 'Banner Header']);
    $bottomMedia = Media::factory()->create(['alt' => 'Banner Sidebar Bawah']);
    $footerMedia = Media::factory()->create(['alt' => 'Banner Footer']);

    Ad::factory()->create(['slot' => 'header', 'media_id' => $headerMedia->id]);
    Ad::factory()->create(['slot' => 'sidebar_bottom', 'media_id' => $bottomMedia->id]);
    Ad::factory()->create(['slot' => 'footer', 'media_id' => $footerMedia->id]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Banner Header')
        ->assertSee('Banner Sidebar Bawah')
        ->assertSee('Banner Footer');
});

test('iklan nonaktif atau di luar jadwal tidak tampil', function () {
    $media = Media::factory()->create(['alt' => 'Banner Tidak Tayang']);

    Ad::factory()->create([
        'slot' => 'header',
        'media_id' => $media->id,
        'is_active' => false,
    ]);

    $this->get('/')->assertOk()->assertDontSee('Banner Tidak Tayang');
});

test('admin dapat mengunggah banner iklan langsung tanpa memilih media', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.ads.store'), [
            'slot' => 'header',
            'banner' => UploadedFile::fake()->image('banner.png', 728, 90),
            'url' => 'https://contoh.com/promo',
            'is_active' => true,
        ])
        ->assertRedirect();

    $ad = Ad::query()->firstOrFail();
    $media = Media::query()->firstOrFail();

    expect($ad->slot)->toBe('header')
        ->and($ad->media_id)->toBe($media->id)
        ->and($media->mime)->toBe('image/webp')
        ->and($media->uploaded_by)->toBe($admin->id);

    Storage::disk('public')->assertExists($media->path);
});

test('unggah banner menolak berkas bukan gambar', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.ads.store'), [
            'slot' => 'footer',
            'banner' => UploadedFile::fake()->createWithContent('jahat.php', '<?php echo "x";'),
            'is_active' => true,
        ])
        ->assertSessionHasErrors('banner');

    expect(Ad::query()->count())->toBe(0);
});
