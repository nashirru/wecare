<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RedirectIndexRequest;
use App\Http\Requests\Admin\RedirectStoreRequest;
use App\Http\Requests\Admin\RedirectUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RedirectController extends Controller
{
    use InvalidatesPublicCache;

    public function index(RedirectIndexRequest $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/redirects/index', [
            'redirects' => Redirect::query()
                ->orderBy('from_path')
                ->get(['id', 'from_path', 'to_path', 'code'])
                ->map(static fn (Redirect $redirect): array => [
                    'id' => $redirect->id,
                    'from_path' => $redirect->from_path,
                    'to_path' => $redirect->to_path,
                    'code' => (int) $redirect->code,
                ])
                ->values()
                ->all(),
            'can' => [
                'create' => $user !== null && Gate::forUser($user)->allows('create', Redirect::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Redirect::class);

        return Inertia::render('admin/redirects/form', [
            'redirect' => null,
        ]);
    }

    public function store(RedirectStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $fromPath = $request->string('from_path')->toString();

        Redirect::create([
            'from_path' => $fromPath,
            'to_path' => $request->filled('to_path') ? $request->string('to_path')->toString() : null,
            'code' => $request->integer('code'),
        ]);

        ActivityLog::record($this->userId(), 'redirect.buat', $fromPath, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Redirect berhasil disimpan.']);

        return to_route('admin.redirects.index');
    }

    public function edit(Request $request, Redirect $redirect): Response
    {
        $this->authorize('update', $redirect);

        return Inertia::render('admin/redirects/form', [
            'redirect' => [
                'id' => $redirect->id,
                'from_path' => $redirect->from_path,
                'to_path' => $redirect->to_path,
                'code' => (int) $redirect->code,
            ],
        ]);
    }

    public function update(RedirectUpdateRequest $request, Redirect $redirect): RedirectResponse
    {
        $this->invalidatePublicCache();
        $fromPath = $request->string('from_path')->toString();

        $redirect->update([
            'from_path' => $fromPath,
            'to_path' => $request->filled('to_path') ? $request->string('to_path')->toString() : null,
            'code' => $request->integer('code'),
        ]);

        ActivityLog::record($this->userId(), 'redirect.ubah', $fromPath, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Redirect berhasil diperbarui.']);

        return to_route('admin.redirects.index');
    }

    public function destroy(Request $request, Redirect $redirect): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $redirect);

        ActivityLog::record($this->userId(), 'redirect.hapus', $redirect->from_path, $request->ip());
        $redirect->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Redirect berhasil dihapus.']);

        return to_route('admin.redirects.index');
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
