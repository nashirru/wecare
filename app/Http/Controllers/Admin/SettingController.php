<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingIndexRequest;
use App\Http\Requests\Admin\SettingUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    use InvalidatesPublicCache;

    /** @var list<string> */
    private const KEYS = [
        'site_name',
        'site_tagline',
        'site_description',
        'logo_media_id',
        'contact_email',
        'contact_phone',
        'contact_address',
        'social_facebook',
        'social_instagram',
        'social_x',
        'social_youtube',
        'meta_title',
        'meta_description',
        'analytics_id',
        'gambling_keywords',
    ];

    public function index(SettingIndexRequest $request): Response
    {
        $values = Setting::query()->whereIn('key', self::KEYS)->pluck('value', 'key');

        $settings = [];

        foreach (self::KEYS as $key) {
            $value = $values->get($key);
            $settings[$key] = is_string($value) ? $value : null;
        }

        return Inertia::render('admin/settings/index', [
            'settings' => $settings,
            'media' => $this->mediaOptions(),
        ]);
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        foreach ($request->validated() as $key => $value) {
            Setting::setValue($key, $value === null ? null : $request->string($key)->toString());
        }

        ActivityLog::record($this->userId(), 'pengaturan.ubah', 'Pengaturan situs', $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan berhasil disimpan.']);

        return back();
    }

    /**
     * @return list<array{id: int, url: string, alt: string}>
     */
    private function mediaOptions(): array
    {
        return array_values(Media::query()
            ->latest()
            ->limit(100)
            ->get(['id', 'path', 'alt'])
            ->map(static fn (Media $media): array => [
                'id' => $media->id,
                'url' => $media->url,
                'alt' => $media->alt,
            ])
            ->all());
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        if ($id === null) {
            return null;
        }

        $validated = filter_var($id, FILTER_VALIDATE_INT);

        return $validated === false ? null : $validated;
    }
}
