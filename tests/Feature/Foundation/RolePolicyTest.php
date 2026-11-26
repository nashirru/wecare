<?php

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;

test('admin and redaktur can edit, publish, schedule, and manage headlines for any post', function () {
    $admin = User::factory()->admin()->create();
    $redaktur = User::factory()->redaktur()->create();
    $penulis = User::factory()->penulis()->create();
    $post = Post::factory()->create(['author_id' => $penulis->id, 'status' => PostStatus::Review]);

    foreach ([$admin, $redaktur] as $staff) {
        expect($staff->can('view', $post))->toBeTrue()
            ->and($staff->can('update', $post))->toBeTrue()
            ->and($staff->can('publish', $post))->toBeTrue()
            ->and($staff->can('schedule', $post))->toBeTrue()
            ->and($staff->can('manageHeadline', Post::class))->toBeTrue()
            ->and($staff->can('delete', $post))->toBeTrue();
    }
});

test('penulis can only edit own draft/review posts and delete own drafts, never publish or manage headlines', function () {
    $penulis = User::factory()->penulis()->create();
    $otherPenulis = User::factory()->penulis()->create();

    $ownDraft = Post::factory()->create(['author_id' => $penulis->id, 'status' => PostStatus::Draft]);
    $ownReview = Post::factory()->review()->create(['author_id' => $penulis->id]);
    $ownPublished = Post::factory()->published()->create(['author_id' => $penulis->id]);
    $otherDraft = Post::factory()->create(['author_id' => $otherPenulis->id, 'status' => PostStatus::Draft]);

    expect($penulis->can('create', Post::class))->toBeTrue()
        ->and($penulis->can('update', $ownDraft))->toBeTrue()
        ->and($penulis->can('update', $ownReview))->toBeTrue()
        ->and($penulis->can('update', $ownPublished))->toBeFalse()
        ->and($penulis->can('update', $otherDraft))->toBeFalse()
        ->and($penulis->can('delete', $ownDraft))->toBeTrue()
        ->and($penulis->can('delete', $ownReview))->toBeFalse()
        ->and($penulis->can('delete', $ownPublished))->toBeFalse()
        ->and($penulis->can('delete', $otherDraft))->toBeFalse()
        ->and($penulis->can('publish', $ownDraft))->toBeFalse()
        ->and($penulis->can('schedule', $ownDraft))->toBeFalse()
        ->and($penulis->can('manageHeadline', Post::class))->toBeFalse();
});

test('categories, tags, pages, and ads are restricted to admin and redaktur', function () {
    $admin = User::factory()->admin()->create();
    $redaktur = User::factory()->redaktur()->create();
    $penulis = User::factory()->penulis()->create();

    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $page = Page::factory()->create();
    $ad = Ad::factory()->create();

    foreach ([$admin, $redaktur] as $staff) {
        expect($staff->can('create', Category::class))->toBeTrue()
            ->and($staff->can('update', $category))->toBeTrue()
            ->and($staff->can('create', Tag::class))->toBeTrue()
            ->and($staff->can('update', $tag))->toBeTrue()
            ->and($staff->can('create', Page::class))->toBeTrue()
            ->and($staff->can('update', $page))->toBeTrue()
            ->and($staff->can('create', Ad::class))->toBeTrue()
            ->and($staff->can('update', $ad))->toBeTrue();
    }

    expect($penulis->can('viewAny', Category::class))->toBeFalse()
        ->and($penulis->can('create', Category::class))->toBeFalse()
        ->and($penulis->can('viewAny', Tag::class))->toBeFalse()
        ->and($penulis->can('viewAny', Page::class))->toBeFalse()
        ->and($penulis->can('viewAny', Ad::class))->toBeFalse();
});

test('users, settings, redirects, and activity logs are restricted to admin only', function () {
    $admin = User::factory()->admin()->create();
    $redaktur = User::factory()->redaktur()->create();
    $penulis = User::factory()->penulis()->create();

    $redirect = Redirect::factory()->create();
    $log = ActivityLog::record($admin->id, 'test.action', 'subject');

    expect($admin->can('viewAny', User::class))->toBeTrue()
        ->and($admin->can('create', User::class))->toBeTrue()
        ->and($admin->can('delete', $admin))->toBeFalse()
        ->and($admin->can('delete', $redaktur))->toBeTrue()
        ->and($admin->can('viewAny', Setting::class))->toBeTrue()
        ->and($admin->can('update', Setting::class))->toBeTrue()
        ->and($admin->can('viewAny', Redirect::class))->toBeTrue()
        ->and($admin->can('update', $redirect))->toBeTrue()
        ->and($admin->can('viewAny', ActivityLog::class))->toBeTrue()
        ->and($admin->can('view', $log))->toBeTrue();

    foreach ([$redaktur, $penulis] as $nonAdmin) {
        expect($nonAdmin->can('viewAny', User::class))->toBeFalse()
            ->and($nonAdmin->can('viewAny', Setting::class))->toBeFalse()
            ->and($nonAdmin->can('viewAny', Redirect::class))->toBeFalse()
            ->and($nonAdmin->can('viewAny', ActivityLog::class))->toBeFalse();
    }
});

test('inactive users cannot pass any policy ability', function () {
    $inactiveAdmin = User::factory()->admin()->inactive()->create();
    $media = Media::factory()->create();

    expect($inactiveAdmin->can('viewAny', Post::class))->toBeFalse()
        ->and($inactiveAdmin->can('viewAny', User::class))->toBeFalse()
        ->and($inactiveAdmin->can('view', $media))->toBeFalse();
});
