<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Mendeteksi kata kunci judi sebelum artikel diterbitkan.
 *
 * Daftar bawaan bisa ditimpa admin lewat pengaturan `gambling_keywords`
 * (satu kata kunci per baris, dipisah koma juga diterima).
 */
class GamblingKeywordService
{
    /** @var list<string> */
    private const DEFAULT_KEYWORDS = [
        'slot',
        'slot gacor',
        'gacor',
        '1xbet',
        '1win',
        'casino',
        'togel',
        'bandar togel',
        'judi online',
        'situs judi',
        'poker',
        'dompet 4d',
    ];

    /**
     * @return list<string>
     */
    public function keywords(): array
    {
        $configured = Setting::getValue('gambling_keywords');

        if ($configured === null || trim($configured) === '') {
            return array_values(array_unique(array_map('trim', self::DEFAULT_KEYWORDS)));
        }

        $parts = preg_split('/[\r\n,]+/u', $configured) ?: [];
        $keywords = array_values(array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== ''));

        return $keywords === [] ? self::defaultKeywords() : array_values(array_unique($keywords));
    }

    /**
     * @return list<string>
     */
    private static function defaultKeywords(): array
    {
        return array_values(array_unique(array_map('trim', self::DEFAULT_KEYWORDS)));
    }

    /**
     * @return list<string> Kata kunci yang cocok, sudah dihilangkan duplikatnya.
     */
    public function detect(string $text): array
    {
        $found = [];

        foreach ($this->keywords() as $keyword) {
            $needle = trim($keyword);

            if ($needle === '') {
                continue;
            }

            $pattern = '/(?<![\pL\pN])'.preg_quote($needle, '/').'(?![\pL\pN])/iu';

            if (preg_match($pattern, $text) === 1) {
                $found[] = $needle;
            }
        }

        return array_values(array_unique($found));
    }
}
