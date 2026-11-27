<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\Cache;

class ViewCounterService
{
    private const PENDING_PREFIX = 'wecare.views.pending.';

    private const PENDING_IDS = 'wecare.views.pending_ids';

    private const DAILY_PREFIX = 'wecare.views.daily.';

    private const RETENTION_DAYS = 60;

    /**
     * Count a page view without writing to the database on every request.
     * Bots and crawlers are ignored.
     */
    public function record(Post $post): void
    {
        if ($this->isBot()) {
            return;
        }

        $pendingKey = self::PENDING_PREFIX.$post->id;
        Cache::add($pendingKey, 0, now()->addDay());
        Cache::increment($pendingKey);

        $ids = Cache::get(self::PENDING_IDS, []);
        if (! in_array($post->id, $ids, true)) {
            $ids[] = $post->id;
            Cache::forever(self::PENDING_IDS, $ids);
        }

        $dailyKey = self::DAILY_PREFIX.now()->toDateString();
        Cache::add($dailyKey, 0, now()->addDays(self::RETENTION_DAYS));
        Cache::increment($dailyKey);
    }

    /**
     * Flush cached counters into the posts table. Scheduled to run periodically.
     */
    public function flush(): void
    {
        $ids = Cache::pull(self::PENDING_IDS, []);

        foreach ($ids as $id) {
            $count = (int) Cache::pull(self::PENDING_PREFIX.$id, 0);

            if ($count > 0) {
                Post::query()->whereKey($id)->increment('views', $count);
            }
        }
    }

    /**
     * Daily view totals for the last N days, oldest first.
     *
     * @return list<array{date: string, views: int}>
     */
    public function series(int $days = 30): array
    {
        $series = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = now()->subDays($offset)->toDateString();

            $series[] = [
                'date' => $date,
                'views' => (int) Cache::get(self::DAILY_PREFIX.$date, 0),
            ];
        }

        return $series;
    }

    /**
     * Sum of the last N entries of a view series.
     *
     * @param  list<array{date: string, views: int}>  $series
     */
    public function totalForDays(array $series, int $days): int
    {
        return (int) collect($series)
            ->slice(-1 * $days)
            ->sum('views');
    }

    public function isBot(): bool
    {
        $userAgent = (string) request()->userAgent();

        if (trim($userAgent) === '') {
            return true;
        }

        $patterns = [
            'bot', 'crawl', 'spider', 'slurp', 'preview', 'monitoring',
            'curl', 'wget', 'python', 'node-fetch', 'headless', 'lighthouse',
            'pingdom', 'uptimer', 'facebookexternalhit', 'whatsapp', 'telegram',
        ];

        $userAgent = strtolower($userAgent);

        foreach ($patterns as $pattern) {
            if (str_contains($userAgent, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
