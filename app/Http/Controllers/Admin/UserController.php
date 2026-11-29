<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ImageUploadService;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(private readonly ImageUploadService $images) {}

    public function index(UserIndexRequest $request): Response
    {
        /** @var LengthAwarePaginator<int|string, mixed> $paginator */
        $paginator = User::query()
            ->withCount('posts')
            ->when($request->filled('q'), static function ($builder) use ($request): void {
                $search = '%'.$request->string('q')->toString().'%';
                $builder->where(static function ($nested) use ($search): void {
                    $nested->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('slug', 'like', $search);
                });
            })
            ->latest()
            ->paginate($request->integer('per_page', 15))
            ->withQueryString()
            ->through(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'slug' => $user->slug,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'role' => $user->role->value,
                'is_active' => (bool) $user->is_active,
                'posts_count' => (int) $user->posts_count,
            ]);

        return Inertia::render('admin/users/index', [
            'users' => Pagination::toArray($paginator),
            'roles' => $this->roleOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('admin/users/form', [
            'user' => null,
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'role' => UserRole::from($request->string('role')->toString()),
            'password' => $request->string('password')->toString(),
            'is_active' => $request->boolean('is_active'),
            'avatar' => $request->hasFile('avatar')
                ? $this->images->store($request->file('avatar'))['path']
                : null,
            // Admin yang membuat akun sekaligus memverifikasi emailnya; tanpa ini
            // middleware "verified" akan menolak user masuk ke /redaksi.
            'email_verified_at' => now(),
        ]);

        $this->invalidatePublicCache();

        ActivityLog::record($this->userId(), 'pengguna.buat', $user->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna berhasil disimpan.']);

        return to_route('admin.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        $this->authorize('update', $user);

        return Inertia::render('admin/users/form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'slug' => $user->slug,
                'email' => $user->email,
                'role' => $user->role->value,
                'avatar' => $user->avatar,
                'is_active' => (bool) $user->is_active,
            ],
            'roles' => $this->roleOptions(),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $this->invalidatePublicCache();
        $data = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'role' => UserRole::from($request->string('role')->toString()),
            'avatar' => $request->hasFile('avatar')
                ? $this->images->store($request->file('avatar'))['path']
                : $user->avatar,
        ];

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        if ($user->id === $this->userId()) {
            if ($data['role'] !== UserRole::Admin) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat mengubah peran sendiri menjadi non-admin.',
                ]);
            }

            if (array_key_exists('is_active', $data) && $data['is_active'] === false) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }
        }

        $user->update($data);

        ActivityLog::record($this->userId(), 'pengguna.ubah', $user->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna berhasil diperbarui.']);

        return to_route('admin.users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $user);

        ActivityLog::record($this->userId(), 'pengguna.hapus', $user->name, $request->ip());
        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna berhasil dihapus.']);

        return to_route('admin.users.index');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return array_map(static fn (UserRole $role): array => [
            'value' => $role->value,
            'label' => $role->label(),
        ], UserRole::cases());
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
