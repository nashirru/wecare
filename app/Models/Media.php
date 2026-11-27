<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property array<int, string>|null $variants
 */
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'path',
        'alt',
        'mime',
        'size',
        'width',
        'height',
        'variants',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variants' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'featured_media_id');
    }

    /**
     * @return HasMany<Ad, $this>
     */
    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://') || str_starts_with($this->path, '/')) {
            return $this->path;
        }

        return Storage::disk('public')->url($this->path);
    }

    /**
     * @return array<int, string>
     */
    public function variantPaths(): array
    {
        $variants = $this->variants;

        if (! is_array($variants)) {
            return [];
        }

        $paths = [];

        foreach ($variants as $width => $path) {
            $paths[(int) $width] = $path;
        }

        ksort($paths);

        return $paths;
    }

    public function srcset(): string
    {
        $parts = [];

        foreach ($this->variantPaths() as $width => $path) {
            $url = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
                ? $path
                : Storage::disk('public')->url($path);

            $parts[] = "{$url} {$width}w";
        }

        $parts[] = $this->url.' '.($this->width ?? 1600).'w';

        return implode(', ', $parts);
    }
}
