<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor konten dari dump WordPress lama ke skema Wecare Jatim.
 *
 * Aturan penting:
 * - hanya post berstatus publish yang diimpor;
 * - slug dan URL lama dipertahankan, bentrok slug diberi 301 dari URL lama;
 * - post yang dicurigai spam/judi dikarantina dan URL-nya diberi 410;
 * - aman dijalankan ulang karena memakai legacy_wp_id sebagai kunci;
 * - tidak pernah menyalin file PHP dari wp-content.
 */
class WordPressImportService
{
    public function __construct(
        private readonly ContentSanitizerService $sanitizer,
        private readonly GamblingKeywordService $gambling,
        private readonly SlugService $slugs,
    ) {}

    /**
     * @param  list<string>  $approvedPageSlugs  Slug halaman yang disetujui owner.
     * @return array<string, mixed>
     */
    public function import(bool $dryRun, array $approvedPageSlugs = []): array
    {
        $result = [
            'dry_run' => $dryRun,
            'categories' => 0,
            'tags' => 0,
            'authors' => 0,
            'posts_imported' => 0,
            'posts_skipped' => 0,
            'posts_updated' => 0,
            'pages' => 0,
            'media' => 0,
            'redirects' => 0,
            'quarantined' => [],
        ];

        $run = function () use ($dryRun, $approvedPageSlugs, &$result): array {
            $this->importTerms($result, $dryRun, 'category', 'categories');
            $this->importTerms($result, $dryRun, 'post_tag', 'tags');
            $this->importAuthors($result, $dryRun);
            $this->importPosts($result, $dryRun);
            $this->importPages($result, $dryRun, $approvedPageSlugs);

            return $result;
        };

        if ($dryRun) {
            // Dry run tetap memakai transaksi lalu dibatalkan agar tidak ada data tersimpan.
            DB::beginTransaction();

            try {
                return $run();
            } finally {
                DB::rollBack();
            }
        }

        return DB::transaction(fn (): array => $run());
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function importTerms(array &$result, bool $dryRun, string $taxonomy, string $counter): void
    {
        $terms = $this->wp()
            ->table('term_taxonomy')
            ->join('terms', 'terms.term_id', '=', 'term_taxonomy.term_id')
            ->where('term_taxonomy.taxonomy', $taxonomy)
            ->orderBy('term_taxonomy.parent')
            ->get(['term_taxonomy.term_id', 'term_taxonomy.parent', 'terms.name', 'terms.slug']);

        foreach ($terms as $term) {
            $slug = Str::slug((string) ($term->slug ?: $term->name));

            if ($slug === '') {
                continue;
            }

            if ($taxonomy === 'category') {
                $parentId = null;

                if ((int) $term->parent !== 0) {
                    $parentWpId = $this->wp()->table('term_taxonomy')
                        ->where('term_taxonomy_id', (int) $term->parent)
                        ->value('term_id');
                    $parentSlug = $parentWpId === null ? null : $this->wp()->table('terms')
                        ->where('term_id', (int) $parentWpId)
                        ->value('slug');
                    $parentId = is_string($parentSlug)
                        ? Category::query()->where('slug', Str::slug($parentSlug))->value('id')
                        : null;
                }

                $exists = Category::query()->where('slug', $slug)->exists();

                if (! $exists) {
                    Category::query()->create([
                        'parent_id' => is_int($parentId) ? $parentId : null,
                        'name' => (string) $term->name,
                        'slug' => $slug,
                        'order' => 0,
                        'show_in_menu' => false,
                    ]);
                    $result[$counter]++;
                }

                continue;
            }

            if (! Tag::query()->where('slug', $slug)->exists()) {
                Tag::query()->create(['name' => (string) $term->name, 'slug' => $slug]);
                $result[$counter]++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function importAuthors(array &$result, bool $dryRun): void
    {
        $authorIds = $this->wp()->table('posts')
            ->where('post_type', 'post')
            ->where('post_status', 'publish')
            ->distinct()
            ->pluck('post_author')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($authorIds === []) {
            return;
        }

        $users = $this->wp()->table('users')->whereIn('ID', $authorIds)->get(['ID', 'user_email', 'display_name', 'user_login']);

        foreach ($users as $user) {
            $email = strtolower(trim((string) $user->user_email));

            if ($email === '') {
                continue;
            }

            if (User::query()->where('email', $email)->exists()) {
                continue;
            }

            User::query()->create([
                'name' => (string) ($user->display_name ?: $user->user_login),
                'email' => $email,
                'password' => Str::password(32),
                'role' => UserRole::Penulis,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $result['authors']++;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function importPosts(array &$result, bool $dryRun): void
    {
        $fallbackCategoryId = Category::query()->orderBy('id')->value('id');
        $fallbackCategoryId = is_int($fallbackCategoryId) ? $fallbackCategoryId : null;

        $posts = $this->wp()->table('posts')
            ->where('post_type', 'post')
            ->where('post_status', 'publish')
            ->orderBy('ID')
            ->get(['ID', 'post_author', 'post_date', 'post_title', 'post_name', 'post_excerpt', 'post_content']);

        foreach ($posts as $wpPost) {
            $legacyId = (int) $wpPost->ID;

            if (Post::withTrashed()->where('legacy_wp_id', $legacyId)->exists()) {
                $result['posts_skipped']++;

                continue;
            }

            $title = trim($this->sanitizer->plainText((string) $wpPost->post_title));

            if ($title === '') {
                $result['posts_skipped']++;

                continue;
            }

            $body = $this->sanitizer->sanitize($this->stripShortcodes((string) $wpPost->post_content));
            $plain = $this->sanitizer->plainText($body);
            $reasons = $this->quarantineReasons($title, $body, $plain, (string) $wpPost->post_content);

            $originalSlug = trim((string) $wpPost->post_name) ?: Str::slug($title);
            $slug = Str::slug($originalSlug) ?: Str::slug($title);

            if ($reasons !== []) {
                $result['quarantined'][] = [
                    'type' => 'post',
                    'wp_id' => $legacyId,
                    'title' => $title,
                    'slug' => $slug,
                    'reasons' => $reasons,
                ];

                $this->registerGoneRedirect($slug, $result);

                continue;
            }

            $categoryId = $this->categoryIdForPost($legacyId) ?? $fallbackCategoryId;

            if ($categoryId === null) {
                $result['posts_skipped']++;

                continue;
            }

            $authorId = $this->authorIdForPost((int) $wpPost->post_author);
            $publishedAt = $this->parseDate((string) $wpPost->post_date);

            $finalSlug = $slug;

            if ($this->slugs->isTaken($finalSlug)) {
                $finalSlug = $this->slugs->generateUnique($title);

                if ($originalSlug !== $finalSlug) {
                    $this->registerRedirect($originalSlug, $finalSlug, $result);
                }
            }

            $excerpt = trim((string) $wpPost->post_excerpt);

            $post = Post::query()->create([
                'author_id' => $authorId,
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => $finalSlug,
                'excerpt' => $excerpt !== '' ? Str::limit($this->sanitizer->plainText($excerpt), 300) : Str::limit($plain, 220),
                'body' => $body,
                'featured_media_id' => $this->featuredMediaId($legacyId, $result),
                'status' => PostStatus::Published,
                'is_headline' => false,
                'published_at' => $publishedAt,
                'legacy_wp_id' => $legacyId,
            ]);

            $this->syncTags($post, $legacyId);

            ActivityLog::record(null, 'wp.import', "Post #{$legacyId} → {$post->slug}");

            $result['posts_imported']++;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  list<string>  $approvedPageSlugs
     */
    private function importPages(array &$result, bool $dryRun, array $approvedPageSlugs): void
    {
        if ($approvedPageSlugs === []) {
            return;
        }

        $pages = $this->wp()->table('posts')
            ->where('post_type', 'page')
            ->where('post_status', 'publish')
            ->whereIn('post_name', $approvedPageSlugs)
            ->get(['ID', 'post_title', 'post_name', 'post_content']);

        foreach ($pages as $wpPage) {
            $legacyId = (int) $wpPage->ID;
            $title = trim($this->sanitizer->plainText((string) $wpPage->post_title));
            $slug = Str::slug((string) $wpPage->post_name) ?: Str::slug($title);

            if ($title === '' || $slug === '') {
                continue;
            }

            $body = $this->sanitizer->sanitize($this->stripShortcodes((string) $wpPage->post_content));
            $reasons = $this->quarantineReasons($title, $body, $this->sanitizer->plainText($body), (string) $wpPage->post_content);

            if ($reasons !== []) {
                $result['quarantined'][] = [
                    'type' => 'page',
                    'wp_id' => $legacyId,
                    'title' => $title,
                    'slug' => $slug,
                    'reasons' => $reasons,
                ];

                continue;
            }

            if (Page::query()->where('slug', $slug)->exists()) {
                continue;
            }

            Page::query()->create([
                'title' => $title,
                'slug' => $slug,
                'body' => $body,
                'is_published' => true,
            ]);

            $result['pages']++;
        }
    }

    /**
     * Saring konten berisiko sebelum masuk database.
     *
     * @return list<string>
     */
    private function quarantineReasons(string $title, string $sanitizedBody, string $plainBody, string $rawContent): array
    {
        $reasons = [];

        $keywords = $this->gambling->detect($title.' '.$plainBody);

        if ($keywords !== []) {
            $reasons[] = 'kata kunci judi: '.implode(', ', $keywords);
        }

        if (preg_match('/<\s*script\b/i', $rawContent) === 1) {
            $reasons[] = 'mengandung tag script';
        }

        if (preg_match('/display\s*:\s*none|visibility\s*:\s*hidden|<[^>]+\bhidden\b|font-size\s*:\s*0/i', $rawContent) === 1) {
            $reasons[] = 'mengandung elemen tersembunyi';
        }

        if (preg_match_all('/<iframe\b[^>]*src=["\']([^"\']+)/i', $rawContent, $matches) > 0) {
            foreach ($matches[1] as $src) {
                $host = strtolower((string) parse_url($src, PHP_URL_HOST));

                if ($host !== '' && ! str_contains($host, 'youtube.com') && ! str_contains($host, 'youtube-nocookie.com')) {
                    $reasons[] = "iframe dari domain asing: {$host}";
                }
            }
        }

        foreach ($this->externalLinks($sanitizedBody) as $link) {
            if ($this->isSuspiciousLink($link['href'], $link['text'])) {
                $reasons[] = 'tautan mencurigakan: '.$link['href'];
            }
        }

        return array_values(array_unique($reasons));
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
            $host = strtolower((string) parse_url($href, PHP_URL_HOST));

            if ($host === '' || $this->isTrustedHost($host)) {
                continue;
            }

            $links[] = ['href' => $href, 'text' => trim($anchor->textContent)];
        }

        return $links;
    }

    private function isSuspiciousLink(string $href, string $text): bool
    {
        $host = strtolower((string) parse_url($href, PHP_URL_HOST));

        if ($host === '' || $this->isTrustedHost($host)) {
            return false;
        }

        $shorteners = ['bit.ly', 'tinyurl.com', 's.id', 'rb.gy', 'cutt.ly', 'linktr.ee', 'shorturl.at'];

        foreach ($shorteners as $shortener) {
            if ($host === $shortener || str_ends_with($host, '.'.$shortener)) {
                return true;
            }
        }

        return $this->gambling->detect($text.' '.$href) !== [];
    }

    private function isTrustedHost(string $host): bool
    {
        $trusted = ['wecarejatim.com', 'www.wecarejatim.com', 'youtube.com', 'www.youtube.com', 'youtu.be', 'facebook.com', 'www.facebook.com', 'instagram.com', 'www.instagram.com', 'x.com', 'twitter.com'];

        foreach ($trusted as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function stripShortcodes(string $content): string
    {
        $stripped = (string) preg_replace('/\[[^\]]*\]/', '', $content);

        return trim($stripped);
    }

    private function categoryIdForPost(int $legacyId): ?int
    {
        $slug = $this->wp()
            ->table('term_relationships')
            ->join('term_taxonomy', 'term_taxonomy.term_taxonomy_id', '=', 'term_relationships.term_taxonomy_id')
            ->join('terms', 'terms.term_id', '=', 'term_taxonomy.term_id')
            ->where('term_relationships.object_id', $legacyId)
            ->where('term_taxonomy.taxonomy', 'category')
            ->orderBy('term_taxonomy.term_id')
            ->value('terms.slug');

        if (! is_string($slug)) {
            return null;
        }

        $id = Category::query()->where('slug', Str::slug($slug))->value('id');

        return is_int($id) ? $id : null;
    }

    private function syncTags(Post $post, int $legacyId): void
    {
        $slugs = $this->wp()
            ->table('term_relationships')
            ->join('term_taxonomy', 'term_taxonomy.term_taxonomy_id', '=', 'term_relationships.term_taxonomy_id')
            ->join('terms', 'terms.term_id', '=', 'term_taxonomy.term_id')
            ->where('term_relationships.object_id', $legacyId)
            ->where('term_taxonomy.taxonomy', 'post_tag')
            ->pluck('terms.slug');

        $ids = [];

        foreach ($slugs as $slug) {
            if (is_string($slug)) {
                $tagId = Tag::query()->where('slug', Str::slug($slug))->value('id');

                if (is_int($tagId)) {
                    $ids[] = $tagId;
                }
            }
        }

        $post->tags()->sync($ids);
    }

    private function authorIdForPost(int $wpAuthorId): int
    {
        $email = $this->wp()->table('users')->where('ID', $wpAuthorId)->value('user_email');
        $userId = is_string($email) ? User::query()->where('email', strtolower($email))->value('id') : null;

        if (is_int($userId)) {
            return $userId;
        }

        $fallback = User::query()->where('role', UserRole::Admin)->orderBy('id')->value('id');

        if (! is_int($fallback)) {
            $fallback = User::query()->orderBy('id')->value('id');
        }

        if (is_int($fallback)) {
            return $fallback;
        }

        return User::query()->create([
            'name' => 'Redaksi Wecare',
            'email' => 'redaksi-import@wecarejatim.local',
            'password' => Str::password(32),
            'role' => UserRole::Admin,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->id;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function featuredMediaId(int $legacyId, array &$result): ?int
    {
        $thumbnailId = $this->wp()->table('postmeta')
            ->where('post_id', $legacyId)
            ->where('meta_key', '_thumbnail_id')
            ->value('meta_value');

        if (! is_numeric($thumbnailId)) {
            return null;
        }

        $attachment = $this->wp()->table('posts')
            ->where('ID', (int) $thumbnailId)
            ->first(['guid', 'post_mime_type', 'post_title']);

        if ($attachment === null) {
            return null;
        }

        $url = trim((string) $attachment->guid);

        if (preg_match('/^https?:\/\/[^\s]+\.(jpe?g|png|webp)(\?[^\s]*)?$/i', $url) !== 1) {
            return null;
        }

        $mime = is_string($attachment->post_mime_type) && str_starts_with($attachment->post_mime_type, 'image/')
            ? $attachment->post_mime_type
            : 'image/jpeg';

        $media = Media::query()->firstOrCreate(
            ['path' => $url],
            [
                'alt' => Str::limit(trim((string) $attachment->post_title) ?: 'Gambar artikel', 200, ''),
                'mime' => $mime,
                'size' => 0,
                'width' => null,
                'height' => null,
            ],
        );

        if ($media->wasRecentlyCreated) {
            $result['media']++;
        }

        return $media->id;
    }

    private function parseDate(string $value): Carbon
    {
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return Carbon::now();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return Carbon::now();
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function registerRedirect(string $from, string $to, array &$result): void
    {
        $this->createRedirect('/'.ltrim($from, '/'), '/'.ltrim($to, '/'), 301, $result);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function registerGoneRedirect(string $slug, array &$result): void
    {
        $this->createRedirect('/'.ltrim($slug, '/'), null, 410, $result);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function createRedirect(string $from, ?string $to, int $code, array &$result): void
    {
        $exists = Redirect::query()->where('from_path', $from)->exists();

        if ($exists) {
            return;
        }

        Redirect::query()->create([
            'from_path' => $from,
            'to_path' => $to,
            'code' => $code,
        ]);

        $result['redirects']++;
    }

    private function wp(): ConnectionInterface
    {
        return DB::connection('wordpress');
    }
}
