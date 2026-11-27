<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Memvalidasi, meng-encode ulang, dan menyimpan gambar unggahan.
 */
class ImageUploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return array{path: string, url: string, mime: string, size: int, width: int, height: int}
     */
    public function store(UploadedFile $file): array
    {
        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => 'Ukuran gambar maksimal 5 MB.']);
        }

        $mime = $file->getMimeType() ?: '';

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages(['file' => 'Format gambar harus JPG, PNG, atau WebP.']);
        }

        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages(['file' => 'Gambar tidak dapat dibaca.']);
        }

        $info = @getimagesizefromstring($contents);

        if ($info === false || ! in_array($info['mime'], self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages(['file' => 'Isi file bukan gambar yang valid.']);
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw ValidationException::withMessages(['file' => 'Gambar tidak dapat diproses.']);
        }

        $width = $info[0];
        $height = $info[1];

        if ($width < 1 || $height < 1) {
            imagedestroy($source);
            throw ValidationException::withMessages(['file' => 'Dimensi gambar tidak valid.']);
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }

        imagealphablending($source, true);
        imagesavealpha($source, true);

        ob_start();
        $encoded = imagewebp($source, null, 82);
        $bytes = ob_get_clean();

        imagedestroy($source);

        if ($encoded === false || ! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages(['file' => 'Gambar gagal dikonversi ke WebP.']);
        }

        $path = sprintf(
            'uploads/%s/%s/%s.webp',
            now()->format('Y'),
            now()->format('m'),
            Str::random(32),
        );

        if (! Storage::disk('public')->put($path, $bytes, 'public')) {
            throw ValidationException::withMessages(['file' => 'Gambar gagal disimpan.']);
        }

        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'mime' => 'image/webp',
            'size' => strlen($bytes),
            'width' => $width,
            'height' => $height,
        ];
    }

    public function delete(?string $path): void
    {
        if ($path !== '' && $path !== null && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
