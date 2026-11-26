<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Services\SlugService;

test('slug service detects collisions across posts, categories, pages, and reserved paths', function () {
    $service = app(SlugService::class);

    $category = Category::factory()->create(['slug' => 'madura']);
    $page = Page::factory()->create(['slug' => 'redaksi-profil']);
    $post = Post::factory()->create(['slug' => 'berita-utama-jatim', 'category_id' => $category->id]);

    expect($service->isTaken('redaksi'))->toBeTrue()
        ->and($service->isTaken('cari'))->toBeTrue()
        ->and($service->isTaken('madura'))->toBeTrue()
        ->and($service->isTaken('madura', ignoreCategoryId: $category->id))->toBeFalse()
        ->and($service->isTaken('redaksi-profil'))->toBeTrue()
        ->and($service->isTaken('redaksi-profil', ignorePageId: $page->id))->toBeFalse()
        ->and($service->isTaken('berita-utama-jatim'))->toBeTrue()
        ->and($service->isTaken('berita-utama-jatim', ignorePostId: $post->id))->toBeFalse()
        ->and($service->generateUnique('madura'))->toBe('madura-2');
});
