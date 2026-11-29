<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediaIndexRequest;
use App\Http\Requests\Admin\MediaStoreRequest;
use App\Http\Requests\Admin\MediaUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Services\ImageUploadService;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(private readonly ImageUploadService $images) {}

    public function index(MediaIndexRequest $request): Response
    {
        $user = $request->user();

        /** @var LengthAwarePaginator<int|string, mixed> $paginator */
        $paginator = Media::query()
            ->when($request->filled('q'), static function ($builder) use ($request): void {
                $search = '%'.$request->string('q')->toString().'%';
                $builder->where(static function ($nested) use ($search): void {
                    $nested->where('alt', 'like', $search)
                        ->orWhere('path', 'like', $search);
                });
            })
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return Inertia::render('admin/media/index', [
            'media' => Pagination::toArray($paginator),
            'filters' => [
                'q' => $request->string('q')->toString(),
            ],
            'can' => [
                'create' => $user !== null && Gate::forUser($user)->allows('create', Media::class),
                'delete' => $user !== null && Gate::forUser($user)->allows('deleteAny', Media::class),
            ],
        ]);
    }

    public function store(MediaStoreRequest $request): RedirectResponse|JsonResponse
    {
        $this->invalidatePublicCache();
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Berkas gambar wajib diunggah.']);
        }

        $uploaded = $this->images->store($file);
        $alt = $request->string('alt')->toString();

        $media = Media::create([
            'path' => $uploaded['path'],
            'alt' => $alt,
            'mime' => $uploaded['mime'],
            'size' => $uploaded['size'],
            'width' => $uploaded['width'],
            'height' => $uploaded['height'],
            'variants' => $uploaded['variants'],
            'uploaded_by' => $this->userId(),
        ]);

        ActivityLog::record($this->userId(), 'media.unggah', $alt, $request->ip());

        // Editor artikel mengunggah lewat fetch + Accept: application/json agar
        // draf yang sedang ditulis tidak hilang. Respons JSON berisi media baru.
        if ($request->expectsJson()) {
            return response()->json([
                'id' => $media->id,
                'url' => $media->url,
                'alt' => $media->alt,
            ], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gambar berhasil diunggah.']);

        return back();
    }

    public function update(MediaUpdateRequest $request, Media $media): RedirectResponse
    {
        $this->invalidatePublicCache();
        $alt = $request->string('alt')->toString();

        $media->update(['alt' => $alt]);

        ActivityLog::record($this->userId(), 'media.ubah', $alt, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Keterangan gambar berhasil diperbarui.']);

        return back();
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $media);

        ActivityLog::record($this->userId(), 'media.hapus', $media->alt, $request->ip());
        $this->images->delete($media->path);
        $media->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gambar berhasil dihapus.']);

        return back();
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
