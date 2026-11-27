<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LogIndexRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Pagination;
use DateTimeInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LogController extends Controller
{
    public function index(LogIndexRequest $request): Response
    {
        /** @var LengthAwarePaginator<int|string, mixed> $paginator */
        $paginator = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($request->filled('q'), static function ($builder) use ($request): void {
                $search = '%'.$request->string('q')->toString().'%';
                $builder->where(static function ($nested) use ($search): void {
                    $nested->where('subject', 'like', $search)
                        ->orWhere('action', 'like', $search)
                        ->orWhere('ip', 'like', $search);
                });
            })
            ->when($request->filled('action'), static fn ($builder) => $builder->where('action', $request->string('action')->toString()))
            ->when($request->filled('user_id'), static fn ($builder) => $builder->where('user_id', $request->integer('user_id')))
            ->when($request->filled('date_from'), static fn ($builder) => $builder->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), static fn ($builder) => $builder->whereDate('created_at', '<=', $request->date('date_to')))
            ->latest('created_at')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString()
            ->through(function (ActivityLog $log): array {
                $user = $log->user;

                return [
                    'id' => $log->id,
                    'user' => $user === null ? null : [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'action' => $log->action,
                    'subject' => $log->subject,
                    'ip' => $log->ip,
                    'created_at' => $this->formatTimestamp($log->created_at),
                ];
            });

        return Inertia::render('admin/logs/index', [
            'logs' => Pagination::toArray($paginator),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'action' => $request->string('action')->toString(),
                'user_id' => $request->input('user_id'),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'users' => $this->userOptions(),
            'actions' => $this->actionOptions(),
        ]);
    }

    /**
     * @return list<array{id: int, name: string, email: string}>
     */
    private function userOptions(): array
    {
        return array_values(User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->all());
    }

    /**
     * @return list<string>
     */
    private function actionOptions(): array
    {
        $actions = [];

        foreach (ActivityLog::query()->distinct()->orderBy('action')->pluck('action') as $action) {
            if (is_string($action) && $action !== '' && ! in_array($action, $actions, true)) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    private function formatTimestamp(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toISOString();
    }
}
