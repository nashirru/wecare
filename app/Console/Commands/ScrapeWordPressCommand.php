<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentSanitizerService;
use App\Services\GamblingKeywordService;
use App\Services\ImageUploadService;
use App\Services\PublicCacheService;
use App\Services\SlugService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengambil contoh konten dari portal WordPress live lewat REST API untuk
 * mengisi data lokal. Konten yang mengandung kata kunci judi, iframe asing,
 * atau tautan pendek mencurigakan dikarantina (tidak diimpor) dan URL-nya
 * diberi 410, sesuai kebijakan migrasi di prompt.md.
 */
class ScrapeWordPressCommand extends Command
{
    protected $signature = 'wecare:scrape
        {--base=https://wecarejatim.com : URL dasar portal WordPress}
        {--limit=40 : Jumlah artikel terbaru yang diperiksa}
        {--author=penulis@wecarejatim.com : Email akun lokal untuk penulis artikel}
        {--trusted-authors=redaksi,wecarejatim : Slug penulis WordPress yang dipercaya (selain ini dikarantina, kosongkan untuk menerima semua)}
        {--headlines=5 : Jumlah artikel terbaru yang dijadikan headline slider}
        {--dry-run : Ambil dan laporkan tanpa menyimpan apa pun}
        {--force : Lewati konfirmasi}';

    protected $description = 'Mengambil contoh artikel, kategori, tag, dan media dari portal WordPress live';

    private const SITES = ['wecarejatim.com', 'www.wecarejatim.com'];

    private const SHORTENERS = ['bit.ly', 'tinyurl.com', 's.id', 'rb.gy', 'cutt.ly', 'linktr.ee', 'shorturl.at'];

    private const SPAM_CATEGORY_MARKERS = ['bet', 'casino', 'slot', 'togel', 'judi', 'poker', 'gacor', 'uncategorized'];

    /**
     * Istilah judi lintas bahasa yang tidak selalu ada di daftar setting,
     * misalnya artikel spam berbahasa Polandia/Rusia/Ceko.
     *
     * @var list<string>
     */
    private const EXTRA_GAMBLING_TERMS = [
        'casino', 'kasino', 'kasyno', 'kasynach', 'kasyna', 'казино', 'kazino',
        'betting', 'bookmaker', 'bookie', 'sportsbook', 'scommesse', 'apuestas',
        'free spins', 'no deposit', 'bonus deposit', 'bonus new member', 'promo code',
        'promocode', 'paypal casino', 'paysafecard', 'roulette', 'ruletka', 'ruleta',
        'jackpot', 'aviator', 'maxwin', 'slot online', 'situs slot', 'bandar slot',
        'link alternatif', 'deposit pulsa', 'togel online', 'bandar togel',
        'mostbet', 'pin up', 'pin-up', 'qumar', 'bukmeker', 'bahis',
        'free spin', 'free spins', 'wager', 'wagering', 'gambling',
        'wettanbieter', 'wetten', 'sportwetten',
    ];

    /**
     * Batang kata (stem) yang dicocokkan sebagai substring karena selalu
     * berimbuhan: ставками, азартными, bukmekerlik, dan sejenisnya.
     *
     * @var list<string>
     */
    private const GAMBLING_STEMS = [
        'казино', 'ставк', 'азартн', 'букмекер', 'мостбет', 'тотализатор',
        'kasyn', 'zakład', 'bukmacher',
    ];

    /**
     * Penanda pada nama host tautan yang menandakan situs judi.
     *
     * @var list<string>
     */
    private const SPAM_HOST_MARKERS = [
        'casino', 'kasyn', 'kazino', 'казино', 'bet', 'slot', 'togel', 'judi', 'poker',
        'jackpot', 'promocode', 'bonus', 'maxwin', 'gacor',
    ];

    public function __construct(
        private readonly ContentSanitizerService $sanitizer,
        private readonly GamblingKeywordService $gambling,
        private readonly SlugService $slugs,
        private readonly ImageUploadService $images,
        private readonly PublicCacheService $cache,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $base = rtrim((string) $this->option('base'), '/');
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');

        $author = User::query()->where('email', (string) $this->option('author'))->first();

        if (! $author instanceof User && ! $dryRun) {
            $this->error('Akun penulis tidak ditemukan: '.$this->option('author'));
            $this->line('Buat dulu lewat tinker atau ubah --author.');

            return self::FAILURE;
        }

        if (! $dryRun && ! $this->option('force') && ! $this->confirm("Ambil hingga {$limit} artikel dari {$base} dan simpan ke database?")) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        try {
            $posts = $this->fetchPosts($base, $limit);
        } catch (Throwable $exception) {
            $this->error('Gagal mengambil data: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($posts === []) {
            $this->warn('Tidak ada artikel yang diterima dari REST API.');

            return self::SUCCESS;
        }

        $summary = [
            'inspected' => count($posts),
            'imported' => 0,
            'skipped' => 0,
            'quarantined' => [],
            'categories' => 0,
            'tags' => 0,
            'media' => 0,
            'redirects' => 0,
            'headlines' => 0,
        ];

        $runner = function () use ($posts, $author, $summary, $dryRun): array {
            /** @var User $author */
            $headlineQuota = max(0, (int) $this->option('headlines'));

            foreach ($posts as $wpPost) {
                $this->importPost($wpPost, $author, $summary, $dryRun);
            }

            if ($headlineQuota > 0) {
                $this->assignHeadlines($headlineQuota, $summary, $dryRun);
            }

            return $summary;
        };

        if ($dryRun) {
            DB::beginTransaction();

            try {
                $summary = $runner();
            } finally {
                DB::rollBack();
            }
        } else {
            $summary = DB::transaction(fn (): array => $runner());
            $this->cache->invalidate();
        }

        ActivityLog::record(null, 'wp.scrape', sprintf('Scrape %s: %d artikel diperiksa', $base, $summary['inspected']));

        $this->renderSummary($summary, $dryRun);

        return self::SUCCESS;
    }

    /**
     * Set headline berdasarkan artikel terbaru yang masih terbit, supaya urutan
     * tidak pernah duplikat walaupun dijalankan ulang.
     *
     * @param  array<string, mixed>  $summary
     */
    private function assignHeadlines(int $quota, array &$summary, bool $dryRun): void
    {
        if (! $dryRun) {
            // Reset dulu, baru muat ulang modelnya. Model yang dimuat sebelum
            // reset masih memegang is_headline=true di memori, sehingga update()
            // menganggap tidak ada perubahan dan tidak menulis apa pun.
            Post::query()->where('is_headline', true)->update([
                'is_headline' => false,
                'headline_order' => null,
            ]);
        }

        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->limit($quota)
            ->get();

        if ($posts->isEmpty()) {
            return;
        }

        foreach ($posts->values() as $index => $post) {
            if (! $dryRun) {
                $post->forceFill([
                    'is_headline' => true,
                    'headline_order' => $index + 1,
                ])->save();
            }

            $summary['headlines']++;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPosts(string $base, int $limit): array
    {
        $posts = [];
        $page = 1;

        while (count($posts) < $limit) {
            $perPage = min(100, $limit - count($posts));

            /** @var mixed $batch */
            $batch = $this->client()
                ->get("{$base}/wp-json/wp/v2/posts", [
                    'per_page' => $perPage,
                    'page' => $page,
                    '_embed' => 'wp:featuredmedia,author,wp:term',
                ])
                ->throw()
                ->json();

            if (! is_array($batch) || $batch === []) {
                break;
            }

            foreach ($batch as $item) {
                if (is_array($item)) {
                    $posts[] = $item;
                }
            }

            if (count($batch) < $perPage) {
                break;
            }

            $page++;
        }

        return array_slice($posts, 0, $limit);
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @param  array<string, mixed>  $summary
     */
    private function importPost(array $wpPost, User $author, array &$summary, bool $dryRun): ?int
    {
        $legacyId = (int) ($wpPost['id'] ?? 0);

        if ($legacyId <= 0) {
            return null;
        }

        if (Post::withTrashed()->where('legacy_wp_id', $legacyId)->exists()) {
            $this->recheckExisting($wpPost, $summary, $dryRun);

            return null;
        }

        $title = trim($this->sanitizer->plainText($this->rendered($wpPost['title'] ?? [])));

        if ($title === '') {
            $summary['skipped']++;

            return null;
        }

        $rawBody = $this->rendered($wpPost['content'] ?? []);
        $body = $this->sanitizer->sanitize($this->stripShortcodes($rawBody));
        $plainBody = $this->sanitizer->plainText($body);
        $slug = Str::slug((string) ($wpPost['slug'] ?? '')) ?: Str::slug($title);

        $reasons = $this->quarantineReasons($title, $body, $plainBody, $rawBody, $wpPost);

        if ($reasons !== []) {
            $summary['quarantined'][] = ['title' => $title, 'slug' => $slug, 'reasons' => $reasons];

            if ($slug !== '') {
                $this->createRedirect('/'.$slug, null, 410, $summary);
            }

            return null;
        }

        $category = $this->resolveCategory($wpPost, $summary);

        if (! $category instanceof Category) {
            $summary['skipped']++;

            return null;
        }

        $excerpt = trim($this->sanitizer->plainText($this->rendered($wpPost['excerpt'] ?? [])));

        if ($excerpt === '') {
            $excerpt = Str::limit($plainBody, 220);
        }

        $finalSlug = $slug;

        if ($this->slugs->isTaken($finalSlug)) {
            $finalSlug = $this->slugs->generateUnique($title);

            if ($finalSlug !== $slug) {
                $this->createRedirect('/'.$slug, '/'.$finalSlug, 301, $summary);
            }
        }

        $publishedAt = $this->parseDate((string) ($wpPost['date'] ?? ''));

        $mediaId = $this->resolveMedia($wpPost, $title, $summary, $dryRun);

        $post = Post::query()->create([
            'author_id' => $author->id,
            'category_id' => $category->id,
            'title' => Str::limit($title, 250, ''),
            'slug' => $finalSlug,
            'excerpt' => Str::limit($excerpt, 500, ''),
            'body' => $body,
            'featured_media_id' => $mediaId,
            'image_caption' => null,
            'status' => PostStatus::Published,
            'is_headline' => false,
            'published_at' => $publishedAt,
            'seo_title' => Str::limit($title, 250, ''),
            'seo_description' => Str::limit($excerpt, 315, ''),
            'views' => max(0, (int) random_int(40, 900)),
            'legacy_wp_id' => $legacyId,
        ]);

        $post->tags()->sync($this->resolveTags($wpPost, $summary));

        $summary['imported']++;

        return $post->id;
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @param  array<string, mixed>  $summary
     */
    private function resolveCategory(array $wpPost, array &$summary): ?Category
    {
        $terms = $this->terms($wpPost, 'category');

        foreach ($terms as $term) {
            $name = trim((string) ($term['name'] ?? ''));
            $slug = Str::slug((string) ($term['slug'] ?? $name));

            if ($slug === '' || $this->isSpamCategory($name, $slug)) {
                continue;
            }

            $existing = Category::query()->where('slug', $slug)->first();

            if ($existing instanceof Category) {
                return $existing;
            }

            $created = Category::query()->create([
                'parent_id' => null,
                'name' => $name !== '' ? $name : Str::title($slug),
                'slug' => $slug,
                'order' => 0,
                'show_in_menu' => false,
            ]);

            $summary['categories']++;

            return $created;
        }

        return Category::query()->orderBy('id')->first();
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @param  array<string, mixed>  $summary
     * @return list<int>
     */
    private function resolveTags(array $wpPost, array &$summary): array
    {
        $ids = [];

        foreach ($this->terms($wpPost, 'post_tag') as $term) {
            $name = trim((string) ($term['name'] ?? ''));
            $slug = Str::slug((string) ($term['slug'] ?? $name));

            if ($slug === '' || $this->detectGambling($name.' '.$slug) !== []) {
                continue;
            }

            $tag = Tag::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name !== '' ? $name : Str::title($slug)],
            );

            if ($tag->wasRecentlyCreated) {
                $summary['tags']++;
            }

            $ids[] = $tag->id;
        }

        return $ids;
    }

    /**
     * Artikel yang sudah pernah diimpor diperiksa ulang: media yang belum ada
     * dilengkapi, dan konten yang ternyata memenuhi kriteria karantina (misalnya
     * setelah daftar kata kunci diperkuat) dipindah ke draft + diberi 410.
     *
     * @param  array<string, mixed>  $wpPost
     * @param  array<string, mixed>  $summary
     */
    private function recheckExisting(array $wpPost, array &$summary, bool $dryRun): void
    {
        $legacyId = (int) ($wpPost['id'] ?? 0);
        $post = Post::query()->where('legacy_wp_id', $legacyId)->first();

        if (! $post instanceof Post) {
            $summary['skipped']++;

            return;
        }

        $rawBody = $this->rendered($wpPost['content'] ?? []);
        $plainBody = $this->sanitizer->plainText($this->sanitizer->sanitize($this->stripShortcodes($rawBody)));
        $reasons = $this->quarantineReasons($post->title, $post->body, $plainBody, $rawBody, $wpPost);

        if ($reasons !== []) {
            $summary['quarantined'][] = ['title' => $post->title, 'slug' => $post->slug, 'reasons' => $reasons];

            if (! $dryRun) {
                $post->update([
                    'status' => PostStatus::Draft,
                    'is_headline' => false,
                    'headline_order' => null,
                    'published_at' => null,
                ]);
            }

            $this->createRedirect('/'.$post->slug, null, 410, $summary);
            $summary['skipped']++;

            return;
        }

        if ($post->featured_media_id === null) {
            $mediaId = $this->resolveMedia($wpPost, $post->title, $summary, $dryRun);

            if ($mediaId !== null) {
                $post->update(['featured_media_id' => $mediaId]);
            }
        }

        $summary['skipped']++;
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @param  array<string, mixed>  $summary
     */
    private function resolveMedia(array $wpPost, string $title, array &$summary, bool $dryRun): ?int
    {
        $source = $this->featuredImageUrl($wpPost);

        if ($source === null) {
            return null;
        }

        if ($dryRun) {
            $summary['media']++;

            return null;
        }

        $existing = Media::query()->where('path', $source)->first();

        if ($existing instanceof Media) {
            return $existing->id;
        }

        try {
            $response = $this->client()->timeout(90)->get($source);

            if (! $response->successful()) {
                $this->warn("  media dilewati ({$response->status()}): {$source}");

                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));

            if (! str_starts_with($contentType, 'image/')) {
                // URL gambar lama sering dialihkan Rank Math ke beranda, jadi
                // balasan 200 berisi HTML dan bukan gambar yang bisa dipakai.
                $this->warn("  media dilewati (bukan gambar): {$source}");

                return null;
            }

            $bytes = $response->body();

            if ($bytes === '' || strlen($bytes) > 5 * 1024 * 1024) {
                $this->warn("  media dilewati (ukuran tidak wajar): {$source}");

                return null;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'wecare-media-');

            if ($tmp === false) {
                return null;
            }

            file_put_contents($tmp, $bytes);

            $stored = $this->images->store(
                new UploadedFile($tmp, basename((string) parse_url($source, PHP_URL_PATH)), null, null, true)
            );

            @unlink($tmp);

            $media = Media::query()->create([
                'path' => $stored['path'],
                'alt' => Str::limit($title, 200, ''),
                'mime' => $stored['mime'],
                'size' => $stored['size'],
                'width' => $stored['width'],
                'height' => $stored['height'],
                'variants' => $stored['variants'],
                'uploaded_by' => null,
            ]);

            $summary['media']++;

            return $media->id;
        } catch (Throwable $exception) {
            $this->warn("  media gagal ({$source}): ".$exception->getMessage());

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $wpPost
     */
    private function featuredImageUrl(array $wpPost): ?string
    {
        $embedded = $wpPost['_embedded']['wp:featuredmedia'][0] ?? null;

        $url = is_array($embedded) ? ($embedded['source_url'] ?? null) : null;

        if (! is_string($url) || $url === '') {
            $url = $wpPost['jetpack_featured_media_url'] ?? null;
        }

        if (! is_string($url) || preg_match('/^https?:\/\/[^\s]+\.(jpe?g|png|webp)(\?[^\s]*)?$/i', $url) !== 1) {
            return null;
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @return list<array<string, mixed>>
     */
    private function terms(array $wpPost, string $taxonomy): array
    {
        $groups = $wpPost['_embedded']['wp:term'] ?? [];

        if (! is_array($groups)) {
            return [];
        }

        $result = [];

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            foreach ($group as $term) {
                if (is_array($term) && ($term['taxonomy'] ?? null) === $taxonomy) {
                    $result[] = $term;
                }
            }
        }

        return $result;
    }

    /**
     * Akun WordPress yang tidak ada di daftar putih dianggap tidak tepercaya:
     * seluruh serangan judi di situs lama datang dari akun yang tidak dikenal
     * redaksi, dan artikelnya hampir selalu tanpa gambar.
     *
     * @param  array<string, mixed>  $wpPost
     */
    private function untrustedAuthorReason(array $wpPost): ?string
    {
        $raw = (string) $this->option('trusted-authors');

        if (trim($raw) === '') {
            return null;
        }

        $trusted = array_filter(array_map(
            static fn (string $value): string => Str::slug(trim($value)),
            explode(',', $raw),
        ));

        if ($trusted === []) {
            return null;
        }

        $embedded = $wpPost['_embedded']['author'][0] ?? null;
        $slug = is_array($embedded) ? Str::slug((string) ($embedded['slug'] ?? '')) : '';

        if ($slug === '') {
            return 'penulis tidak terverifikasi';
        }

        if (! in_array($slug, $trusted, true)) {
            return "penulis tidak terverifikasi: {$slug}";
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $wpPost
     * @return list<string>
     */
    private function quarantineReasons(string $title, string $body, string $plainBody, string $rawBody, array $wpPost): array
    {
        $reasons = [];

        $authorReason = $this->untrustedAuthorReason($wpPost);

        if ($authorReason !== null) {
            $reasons[] = $authorReason;
        }

        $keywords = $this->detectGambling($title.' '.$plainBody);

        if ($keywords !== []) {
            $reasons[] = 'kata kunci judi: '.implode(', ', $keywords);
        }

        foreach ($this->terms($wpPost, 'category') as $term) {
            $name = (string) ($term['name'] ?? '');
            $slug = (string) ($term['slug'] ?? '');

            if ($this->isSpamCategory($name, Str::slug($slug))) {
                $reasons[] = "kategori mencurigakan: {$name}";
            }
        }

        if (preg_match('/<\s*script\b/i', $rawBody) === 1) {
            $reasons[] = 'mengandung tag script';
        }

        if (mb_strlen(trim($plainBody)) < 80) {
            $reasons[] = 'isi artikel kosong atau terlalu pendek';
        }

        if (preg_match('/display\s*:\s*none|visibility\s*:\s*hidden|<[^>]+\bhidden\b|font-size\s*:\s*0/i', $rawBody) === 1) {
            $reasons[] = 'mengandung elemen tersembunyi';
        }

        if (preg_match_all('/<iframe\b[^>]*src=["\']([^"\']+)/i', $rawBody, $matches) > 0) {
            foreach ($matches[1] as $src) {
                $host = strtolower((string) parse_url($src, PHP_URL_HOST));

                if ($host !== '' && ! str_contains($host, 'youtube.com') && ! str_contains($host, 'youtube-nocookie.com')) {
                    $reasons[] = "iframe dari domain asing: {$host}";
                }
            }
        }

        foreach ($this->externalLinks($body) as $link) {
            $host = strtolower((string) parse_url($link['href'], PHP_URL_HOST));

            if ($host === '') {
                continue;
            }

            if ($this->isShortener($host) || $this->isSpamHost($host) || $this->detectGambling($link['href']) !== []) {
                $reasons[] = "tautan mencurigakan: {$link['href']}";

                continue;
            }

            if (! $this->isTrustedHost($host) && $this->detectGambling($link['text']) !== []) {
                $reasons[] = "tautan mencurigakan: {$link['href']}";
            }
        }

        return array_values(array_unique($reasons));
    }

    /**
     * Gabungkan daftar kata kunci dari setting dengan istilah lintas bahasa.
     *
     * @return list<string>
     */
    private function detectGambling(string $text): array
    {
        $found = $this->gambling->detect($text);

        foreach (self::EXTRA_GAMBLING_TERMS as $term) {
            $pattern = '/(?<![\pL\pN])'.preg_quote($term, '/').'(?![\pL\pN])/iu';

            if (preg_match($pattern, $text) === 1) {
                $found[] = $term;
            }
        }

        $lower = mb_strtolower($text);

        foreach (self::GAMBLING_STEMS as $stem) {
            if (mb_strpos($lower, $stem) !== false) {
                $found[] = $stem;
            }
        }

        return array_values(array_unique($found));
    }

    private function isSpamHost(string $host): bool
    {
        $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;

        foreach (self::SPAM_HOST_MARKERS as $marker) {
            if (str_contains($host, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{href: string, text: string}>
     */
    private function externalLinks(string $html): array
    {
        if (! str_contains($html, '<a')) {
            return [];
        }

        $links = [];
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ($document->getElementsByTagName('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));

            if ($href === '') {
                continue;
            }

            $links[] = ['href' => $href, 'text' => trim($anchor->textContent)];
        }

        return $links;
    }

    private function isSpamCategory(string $name, string $slug): bool
    {
        $haystack = mb_strtolower($name.' '.$slug);

        foreach (self::SPAM_CATEGORY_MARKERS as $marker) {
            if (str_contains($haystack, $marker)) {
                return true;
            }
        }

        if (preg_match('/[^\x00-\x7F]/u', $name) === 1 && preg_match('/[\x{0400}-\x{04FF}]/u', $name) === 1) {
            return true;
        }

        return $this->detectGambling($name.' '.$slug) !== [];
    }

    private function isShortener(string $host): bool
    {
        foreach (self::SHORTENERS as $shortener) {
            if ($host === $shortener || str_ends_with($host, '.'.$shortener)) {
                return true;
            }
        }

        return false;
    }

    private function isTrustedHost(string $host): bool
    {
        $trusted = array_merge(self::SITES, [
            'youtube.com', 'youtu.be', 'facebook.com', 'instagram.com', 'x.com', 'twitter.com',
        ]);

        foreach ($trusted as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function stripShortcodes(string $content): string
    {
        return trim((string) preg_replace('/\[[^\]]*\]/', '', $content));
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function rendered(array $field): string
    {
        $value = $field['rendered'] ?? '';

        return is_string($value) ? $value : '';
    }

    private function parseDate(string $value): Carbon
    {
        foreach (['Y-m-d\TH:i:s', 'Y-m-d H:i:s'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $value);

                if ($parsed instanceof Carbon) {
                    return $parsed;
                }
            } catch (Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return Carbon::now();
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function createRedirect(string $from, ?string $to, int $code, array &$summary): void
    {
        if (Redirect::query()->where('from_path', $from)->exists()) {
            return;
        }

        Redirect::query()->create(['from_path' => $from, 'to_path' => $to, 'code' => $code]);
        $summary['redirects']++;
    }

    private function client(): PendingRequest
    {
        $client = Http::withHeaders([
            'User-Agent' => 'WecareJatimImporter/1.0 (+https://wecarejatim.com)',
            'Accept' => 'application/json',
        ])->retry(2, 800);

        // PHP CLI di Windows sering tidak membawa CA bundle, sehingga verifikasi
        // SSL gagal. Pakai bundle yang tersedia bila php.ini belum menentukannya.
        $caBundle = $this->caBundle();

        if ($caBundle !== null) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }

        return $client;
    }

    private function caBundle(): ?string
    {
        if ((string) ini_get('curl.cainfo') !== '') {
            return null;
        }

        foreach ([
            getenv('CURL_CA_BUNDLE') ?: null,
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            'C:/xampp/php/extras/ssl/cacert.pem',
        ] as $candidate) {
            if (is_string($candidate) && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function renderSummary(array $summary, bool $dryRun): void
    {
        $this->table(['Bagian', 'Jumlah'], [
            ['Artikel diperiksa', $summary['inspected']],
            ['Artikel diimpor', $summary['imported']],
            ['Artikel dilewati (sudah ada)', $summary['skipped']],
            ['Artikel dikarantina', count($summary['quarantined'])],
            ['Kategori baru', $summary['categories']],
            ['Tag baru', $summary['tags']],
            ['Media diunduh', $summary['media']],
            ['Redirect dibuat', $summary['redirects']],
            ['Headline ditandai', $summary['headlines']],
        ]);

        foreach ($summary['quarantined'] as $item) {
            $this->line("  - ditahan: {$item['title']}");
            $this->line('    alasan: '.implode('; ', $item['reasons']));
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('Mode uji coba: tidak ada perubahan yang disimpan.');
        }
    }
}
