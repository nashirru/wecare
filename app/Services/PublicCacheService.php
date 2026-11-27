<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache helper untuk data publik dengan invalidation berbasis versi.
 *
 * Database cache store tidak mendukung cache tags, jadi setiap perubahan
 * konten cukup menaikkan nomor versi. Key lama akan kedaluwarsa dengan sendirinya.
 */
class PublicCacheService
{
    private const VERSION_KEY = 'wecare.public.version';

    private const PREFIX = 'wecare.public.';

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $key, int $seconds, Closure $callback): mixed
    {
        return Cache::remember($this->key($key), $seconds, $callback);
    }

    public function forget(string $key): void
    {
        Cache::forget($this->key($key));
    }

    public function invalidate(): void
    {
        Cache::increment(self::VERSION_KEY);

        if (! is_int(Cache::get(self::VERSION_KEY))) {
            Cache::forever(self::VERSION_KEY, 1);
        }
    }

    private function key(string $key): string
    {
        $version = Cache::get(self::VERSION_KEY, 1);

        return self::PREFIX.$version.'.'.$key;
    }
}
