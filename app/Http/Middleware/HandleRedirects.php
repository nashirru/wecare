<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Services\PublicCacheService;
use App\Services\PublicPortalService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');

        if ($path === '/redaksi' || str_starts_with($path, '/redaksi/') || str_starts_with($path, '/storage/') || str_starts_with($path, '/build/')) {
            return $next($request);
        }

        $trimmed = rtrim($path, '/') ?: '/';
        $candidates = array_unique([$path, $trimmed, $trimmed.'/']);

        $redirects = app(PublicCacheService::class)->remember(
            'redirects',
            600,
            static fn () => Redirect::query()->get(['from_path', 'to_path', 'code'])->keyBy('from_path'),
        );

        $redirect = collect($candidates)
            ->map(fn (string $candidate) => $redirects->get($candidate))
            ->first();

        if ($redirect) {
            if ($redirect->code === 410) {
                return response()->view('errors.410', app(PublicPortalService::class)->sharedLayoutData(), 410);
            }

            if ($redirect->to_path) {
                return redirect()->to($redirect->to_path, 301);
            }
        }

        return $next($request);
    }
}
