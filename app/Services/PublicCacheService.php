<?php

namespace App\Services;

use App\Support\EloquentPayload;
use Closure;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Cache helper untuk data publik dengan invalidation berbasis versi.
 *
 * Database cache store tidak mendukung cache tags, jadi setiap perubahan
 * konten cukup menaikkan nomor versi. Key lama akan kedaluwarsa dengan
 * sendirinya.
 *
 * Laravel menyetel cache.serializable_classes = false sebagai perlindungan
 * gadget chain, sehingga objek PHP tidak bisa dibaca kembali dari store
 * file/database/redis. Semua nilai disimpan sebagai array lewat EloquentPayload
 * lalu dihidupkan kembali menjadi model.
 */
class PublicCacheService
{
    private const VERSION_KEY = 'wecare.public.version';

    private const PREFIX = 'wecare.public.';

    /**
     * @param  Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function remember(string $key, int $seconds, Closure $callback): array
    {
        /** @var mixed $payload */
        $payload = Cache::remember($this->key($key), $seconds, $callback);

        return is_array($payload) ? $payload : [];
    }

    /**
     * @param  Closure(): iterable<mixed>  $callback
     * @param  class-string<Model>  $modelClass
     * @return EloquentCollection<int, Model>
     */
    public function rememberCollection(string $key, int $seconds, Closure $callback, string $modelClass): EloquentCollection
    {
        $payload = $this->remember($key, $seconds, static fn (): array => EloquentPayload::collection($callback()));

        return EloquentPayload::toCollection($payload, $modelClass);
    }

    public function forget(string $key): void
    {
        Cache::forget($this->key($key));
    }

    public function invalidate(): void
    {
        if (Cache::has(self::VERSION_KEY)) {
            Cache::increment(self::VERSION_KEY);

            return;
        }

        Cache::forever(self::VERSION_KEY, 2);
    }

    private function key(string $key): string
    {
        $version = Cache::get(self::VERSION_KEY, 1);

        return self::PREFIX.(is_int($version) ? $version : 1).'.'.$key;
    }
}
