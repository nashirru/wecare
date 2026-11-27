<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Memvalidasi, meng-encode ulang, dan menyimpan gambar unggahan beserta
 * beberapa varian WebP untuk responsive images.
 */
class ImageUploadService
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var list<int> */
    private const VARIANT_WIDTHS = [480, 800, 1200, 1600];

    /**
     * @return array{path: string, url: string, mime: string, size: int, width: int, height: int, variants: array<int, string>}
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

        $this->prepare($source);

        $bytes = $this->encode($source);

        if ($bytes === null) {
            imagedestroy($source);
            throw ValidationException::withMessages(['file' => 'Gambar gagal dikonversi ke WebP.']);
        }

        $path = sprintf(
            'uploads/%s/%s/%s.webp',
            now()->format('Y'),
            now()->format('m'),
            Str::random(32),
        );

        if (! Storage::disk('public')->put($path, $bytes, 'public')) {
            imagedestroy($source);
            throw ValidationException::withMessages(['file' => 'Gambar gagal disimpan.']);
        }

        $variants = $this->storeVariants($source, $path, $width, $height);

        imagedestroy($source);

        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'mime' => 'image/webp',
            'size' => strlen($bytes),
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
    }

    public function delete(?string $path): void
    {
        if ($path === '' || $path === null) {
            return;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return;
        }

        $base = pathinfo($path, PATHINFO_FILENAME);
        $directory = dirname($path);

        foreach ($disk->files($directory) as $file) {
            if ($file === $path || str_starts_with(basename($file), $base.'-')) {
                $disk->delete($file);
            }
        }
    }

    /**
     * @param  \GdImage  $source
     */
    private function prepare($source): void
    {
        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }

        imagealphablending($source, true);
        imagesavealpha($source, true);
    }

    /**
     * @param  \GdImage  $image
     */
    private function encode($image): ?string
    {
        ob_start();
        $result = imagewebp($image, null, 82);
        $bytes = ob_get_clean();

        if ($result === false || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        return $bytes;
    }

    /**
     * @param  \GdImage  $source
     * @return array<int, string>
     */
    private function storeVariants($source, string $path, int $width, int $height): array
    {
        $variants = [];

        foreach (self::VARIANT_WIDTHS as $targetWidth) {
            if ($width <= $targetWidth) {
                continue;
            }

            $targetHeight = max(1, (int) round($height * ($targetWidth / $width)));
            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

            if ($canvas === false) {
                continue;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

            if ($transparent === false) {
                imagedestroy($canvas);

                continue;
            }

            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

            $bytes = $this->encode($canvas);
            imagedestroy($canvas);

            if ($bytes === null) {
                continue;
            }

            $variantPath = str_replace('.webp', "-{$targetWidth}.webp", $path);

            if (Storage::disk('public')->put($variantPath, $bytes, 'public')) {
                $variants[$targetWidth] = $variantPath;
            }
        }

        return $variants;
    }
}
