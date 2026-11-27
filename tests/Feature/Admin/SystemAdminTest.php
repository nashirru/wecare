<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;

test('redaktur dapat mengatur headline dan urutannya', function () {
    $redaktur = User::factory()->redaktur()->create();
    $first = Post::factory()->published()->create(['title' => 'Headline Satu']);
    $second = Post::factory()->published()->create(['title' => 'Headline Dua']);

    $this->actingAs($redaktur)
        ->post(route('admin.headline.toggle'), ['post_id' => $first->id])
        ->assertRedirect();

    $this->actingAs($redaktur)
        ->post(route('admin.headline.toggle'), ['post_id' => $second->id])
        ->assertRedirect();

    $this->actingAs($redaktur)
        ->patch(route('admin.headline.order'), ['ids' => [$second->id, $first->id]])
        ->assertRedirect();

    expect($second->refresh()->headline_order)->toBe(1)
        ->and($first->refresh()->headline_order)->toBe(2);
});

test('penulis tidak dapat mengatur headline', function () {
    $penulis = User::factory()->penulis()->create();
    $post = Post::factory()->published()->create();

    $this->actingAs($penulis)
        ->post(route('admin.headline.toggle'), ['post_id' => $post->id])
        ->assertForbidden();

    $this->actingAs($penulis)
        ->patch(route('admin.headline.order'), ['ids' => [$post->id]])
        ->assertForbidden();
});

test('kategori dibuat dengan slug otomatis dan tidak bisa dihapus saat dipakai', function () {
    $redaktur = User::factory()->redaktur()->create();

    $this->actingAs($redaktur)
        ->post(route('admin.categories.store'), [
            'name' => 'Wisata Desa',
            'order' => 4,
            'show_in_menu' => true,
        ])
        ->assertRedirect();

    $category = Category::query()->where('name', 'Wisata Desa')->firstOrFail();

    expect($category->slug)->toBe('wisata-desa');

    Post::factory()->create(['category_id' => $category->id]);

    $this->actingAs($redaktur)
        ->delete(route('admin.categories.destroy', $category))
        ->assertSessionHasErrors('category');
});

test('halaman disanitasi dan slug tidak boleh bentrok dengan artikel', function () {
    $redaktur = User::factory()->redaktur()->create();
    $post = Post::factory()->create(['slug' => 'tentang-redaksi']);

    $this->actingAs($redaktur)
        ->post(route('admin.pages.store'), [
            'title' => 'Tentang Redaksi',
            'slug' => 'tentang-redaksi',
            'body' => '<p>Halaman <script>alert(1)</script> resmi.</p>',
            'is_published' => true,
        ])
        ->assertSessionHasErrors('slug');

    $this->actingAs($redaktur)
        ->post(route('admin.pages.store'), [
            'title' => 'Tentang Redaksi',
            'body' => '<p>Halaman <script>alert(1)</script> resmi.</p>',
            'is_published' => true,
        ])
        ->assertRedirect();

    $page = Page::query()->where('slug', 'tentang-redaksi-2')->firstOrFail();

    expect($page->body)->not->toContain('<script');
    expect($post->slug)->toBe('tentang-redaksi');
});

test('redirect 301 dan 410 berfungsi di publik', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.redirects.store'), [
            'from_path' => '/berita-lama',
            'to_path' => '/',
            'code' => 301,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('admin.redirects.store'), [
            'from_path' => '/spam-lama',
            'code' => 410,
        ])
        ->assertRedirect();

    $this->get('/berita-lama')->assertRedirect('/');
    $this->get('/spam-lama')->assertStatus(410);

    $this->actingAs($admin)
        ->put(route('admin.redirects.update', Redirect::query()->where('from_path', '/berita-lama')->firstOrFail()), [
            'from_path' => '/spam-lama',
            'to_path' => '/',
            'code' => 301,
        ])
        ->assertSessionHasErrors('from_path');
});

test('redirect 301 wajib memiliki tujuan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.redirects.store'), [
            'from_path' => '/tanpa-tujuan',
            'code' => 301,
        ])
        ->assertSessionHasErrors('to_path');
});

test('pengaturan hanya bisa diubah admin', function () {
    $redaktur = User::factory()->redaktur()->create();

    $this->actingAs($redaktur)
        ->put(route('admin.settings.update'), ['site_name' => 'Wecare Jatim'])
        ->assertForbidden();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'site_name' => 'Wecare Jatim',
            'gambling_keywords' => "slot\njudi online",
        ])
        ->assertRedirect();

    expect(Setting::getValue('site_name'))->toBe('Wecare Jatim')
        ->and(Setting::getValue('gambling_keywords'))->toContain('judi online');
});

test('admin membuat user dengan password kuat dan tidak dapat menghapus dirinya', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Redaktur Baru',
            'email' => 'redaktur.baru@example.com',
            'role' => 'redaktur',
            'password' => 'rahasia',
            'password_confirmation' => 'rahasia',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('password');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Redaktur Baru',
            'email' => 'redaktur.baru@example.com',
            'role' => 'redaktur',
            'password' => 'KataSandiKuat123!',
            'password_confirmation' => 'KataSandiKuat123!',
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'redaktur.baru@example.com', 'role' => 'redaktur']);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();
});

test('log aktivitas hanya dapat dilihat admin', function () {
    $redaktur = User::factory()->redaktur()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($redaktur)->get(route('admin.logs.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.logs.index'))->assertOk();
});
