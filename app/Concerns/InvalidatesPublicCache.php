<?php

namespace App\Concerns;

use App\Services\PublicCacheService;

/**
 * Helper untuk menandai cache halaman publik kedaluwarsa dari controller admin.
 *
 * Perubahan lewat model Eloquent sudah ditangani otomatis oleh listener di
 * AppServiceProvider; trait ini dipakai untuk aksi tulis yang melewati event
 * model (mis. update massal lewat query builder).
 */
trait InvalidatesPublicCache
{
    protected function invalidatePublicCache(): void
    {
        app(PublicCacheService::class)->invalidate();
    }
}
