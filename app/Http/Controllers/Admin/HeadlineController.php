<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HeadlineOrderRequest;
use App\Http\Requests\Admin\HeadlineToggleRequest;
use App\Models\ActivityLog;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HeadlineController extends Controller
{
    use InvalidatesPublicCache;

    public function index(Request $request): Response
    {
        $this->authorize('manageHeadline', Post::class);
        $user = $request->user();

        return Inertia::render('admin/headline/index', [
            'headlines' => $this->present(Post::query()->headlines()->with('category:id,name,slug')->limit(5)->get()),
            'candidates' => $this->present(Post::query()->published()->with('category:id,name,slug')->latest('published_at')->limit(25)->get()),
            'can' => [
                'manage' => $user !== null && Gate::forUser($user)->allows('manageHeadline', Post::class),
            ],
        ]);
    }

    public function toggle(HeadlineToggleRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $post = Post::query()->findOrFail($request->integer('post_id'));
        $this->assertReady($post);

        $wasHeadline = $post->is_headline;

        if (! $wasHeadline && Post::query()->headlines()->count() >= 5) {
            throw ValidationException::withMessages([
                'post_id' => 'Headline maksimal 5 artikel. Hapus salah satu sebelum menambah yang baru.',
            ]);
        }

        $post->update([
            'is_headline' => ! $wasHeadline,
            'headline_order' => $wasHeadline ? null : (Post::query()->headlines()->max('headline_order') ?? 0) + 1,
        ]);

        ActivityLog::record(
            $request->user()?->id,
            'headline.ubah',
            ($wasHeadline ? 'Hapus ' : 'Tambah ').$post->title,
            $request->ip(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $wasHeadline ? 'Artikel dihapus dari headline.' : 'Artikel ditambahkan ke headline.',
        ]);

        return back();
    }

    public function order(HeadlineOrderRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        /** @var array<int, int> $ids */
        $ids = array_values(array_map('intval', $request->array('ids')));

        $posts = Post::query()->whereKey($ids)->get()->keyBy('id');

        if ($posts->count() !== count($ids)) {
            throw ValidationException::withMessages(['ids' => 'Satu atau lebih artikel tidak ditemukan.']);
        }

        foreach ($ids as $id) {
            $this->assertReady($posts->get($id));
        }

        Post::query()
            ->where('is_headline', true)
            ->whereNotIn('id', $ids)
            ->update(['is_headline' => false, 'headline_order' => null]);

        foreach ($ids as $index => $id) {
            $posts->get($id)?->update([
                'is_headline' => true,
                'headline_order' => $index + 1,
            ]);
        }

        ActivityLog::record($request->user()?->id, 'headline.urut', 'Urutan headline diperbarui', $request->ip());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Urutan headline berhasil disimpan.']);

        return back();
    }

    private function assertReady(?Post $post): void
    {
        if ($post === null
            || $post->status !== PostStatus::Published
            || $post->published_at === null
            || $post->published_at->isFuture()) {
            throw ValidationException::withMessages([
                'post_id' => 'Hanya artikel yang sudah terbit yang boleh menjadi headline.',
            ]);
        }
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return list<array<string, mixed>>
     */
    private function present(Collection $posts): array
    {
        return array_values($posts->map(static fn (Post $post): array => [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'is_headline' => $post->is_headline,
            'headline_order' => $post->headline_order,
            'published_at' => $post->published_at?->toISOString(),
            'category' => $post->category?->only(['id', 'name', 'slug']),
        ])->all());
    }
}
