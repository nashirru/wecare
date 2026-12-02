<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdIndexRequest;
use App\Http\Requests\Admin\AdStoreRequest;
use App\Http\Requests\Admin\AdUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Media;
use App\Services\ImageUploadService;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(private readonly ImageUploadService $images) {}

    /** @var list<string> */
    private const SLOTS = ['header', 'sidebar_top', 'sidebar_bottom', 'footer'];

    public function index(AdIndexRequest $request): Response
    {
        return Inertia::render('admin/ads/index', [
            'ads' => $this->presentAds(),
            'media' => $this->mediaOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Ad::class);

        return Inertia::render('admin/ads/form', [
            'ad' => null,
            'media' => $this->mediaOptions(),
            'slots' => self::SLOTS,
        ]);
    }

    public function store(AdStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $slot = $request->string('slot')->toString();

        Ad::create([
            'slot' => $slot,
            'media_id' => $this->bannerMediaId($request),
            'url' => $request->filled('url') ? $request->string('url')->toString() : null,
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
        ]);

        ActivityLog::record($this->userId(), 'iklan.buat', $slot, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Iklan berhasil disimpan.']);

        return to_route('admin.ads.index');
    }

    public function edit(Request $request, Ad $ad): Response
    {
        $this->authorize('update', $ad);

        return Inertia::render('admin/ads/form', [
            'ad' => $this->presentAd($ad),
            'media' => $this->mediaOptions(),
            'slots' => self::SLOTS,
        ]);
    }

    public function update(AdUpdateRequest $request, Ad $ad): RedirectResponse
    {
        $this->invalidatePublicCache();
        $slot = $request->string('slot')->toString();

        $ad->update([
            'slot' => $slot,
            'media_id' => $this->bannerMediaId($request),
            'url' => $request->filled('url') ? $request->string('url')->toString() : null,
            'is_active' => $request->boolean('is_active'),
            'starts_at' => $request->date('starts_at'),
            'ends_at' => $request->date('ends_at'),
        ]);

        ActivityLog::record($this->userId(), 'iklan.ubah', $slot, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Iklan berhasil diperbarui.']);

        return to_route('admin.ads.index');
    }

    public function destroy(Request $request, Ad $ad): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $ad);

        ActivityLog::record($this->userId(), 'iklan.hapus', $ad->slot, $request->ip());
        $ad->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Iklan berhasil dihapus.']);

        return to_route('admin.ads.index');
    }

    /**
     * @return list<array{id: int, slot: string, media: array{id: int, url: string, alt: string}|null, url: string|null, is_active: bool, starts_at: string|null, ends_at: string|null}>
     */
    private function presentAds(): array
    {
        return array_values(Ad::query()
            ->with('media:id,path,alt')
            ->orderBy('slot')
            ->latest()
            ->get()
            ->map(function (Ad $ad): array {
                $media = $ad->media;

                return [
                    'id' => $ad->id,
                    'slot' => $ad->slot,
                    'media' => $media === null ? null : [
                        'id' => $media->id,
                        'url' => $media->url,
                        'alt' => $media->alt,
                    ],
                    'url' => $ad->url,
                    'is_active' => (bool) $ad->is_active,
                    'starts_at' => $this->formatDate($ad->starts_at),
                    'ends_at' => $this->formatDate($ad->ends_at),
                ];
            })
            ->all());
    }

    /**
     * @return array{id: int, slot: string, media_id: int|null, media: array{id: int, url: string, alt: string}|null, url: string|null, is_active: bool, starts_at: string|null, ends_at: string|null}
     */
    private function presentAd(Ad $ad): array
    {
        $media = $ad->media;

        return [
            'id' => $ad->id,
            'slot' => $ad->slot,
            'media_id' => $ad->media_id,
            'media' => $media === null ? null : [
                'id' => $media->id,
                'url' => $media->url,
                'alt' => $media->alt,
            ],
            'url' => $ad->url,
            'is_active' => (bool) $ad->is_active,
            'starts_at' => $this->formatDate($ad->starts_at),
            'ends_at' => $this->formatDate($ad->ends_at),
        ];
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

    /**
     * Banner bisa dipilih dari pustaka media atau diunggah langsung. Unggahan
     * langsung disimpan sebagai Media baru (WebP + varian) agar ikut terkelola.
     */
    private function bannerMediaId(Request $request): ?int
    {
        if ($request->hasFile('banner')) {
            $file = $request->file('banner');

            if (! $file instanceof UploadedFile) {
                return null;
            }

            $uploaded = $this->images->store($file);
            $alt = 'Iklan '.match ($slot = $request->string('slot')->toString()) {
                'header' => 'header',
                'sidebar_top' => 'sidebar atas',
                'sidebar_bottom' => 'sidebar bawah',
                'footer' => 'footer',
                default => $slot,
            };

            return Media::create([
                'path' => $uploaded['path'],
                'alt' => $alt,
                'mime' => $uploaded['mime'],
                'size' => $uploaded['size'],
                'width' => $uploaded['width'],
                'height' => $uploaded['height'],
                'variants' => $uploaded['variants'],
                'uploaded_by' => $this->userId(),
            ])->id;
        }

        return $request->input('media_id') !== null ? $request->integer('media_id') : null;
    }

    private function formatDate(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d\TH:i');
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
