<?php

use App\Enums\PostStatus;
use App\Models\Post;
use App\Services\PublicCacheService;
use App\Services\ViewCounterService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(ViewCounterService::class)->flush())
    ->name('views:flush')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::call(static function (): void {
    $published = Post::query()
        ->where('status', PostStatus::Scheduled)
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->update(['status' => PostStatus::Published]);

    if ($published > 0) {
        app(PublicCacheService::class)->invalidate();
    }
})
    ->name('articles:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();
