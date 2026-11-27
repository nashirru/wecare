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
    /**
     * @param  Closure(Request): Response  $next
     */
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

        $redirects = $this->redirectMap();

        foreach ($candidates as $candidate) {
            $redirect = $redirects[$candidate] ?? null;

            if (! is_array($redirect)) {
                continue;
            }

            if ((int) $redirect['code'] === 410) {
                return response()->view('errors.410', app(PublicPortalService::class)->sharedLayoutData(), 410);
            }

            $to = $redirect['to_path'] ?? null;

            if (is_string($to) && $to !== '') {
                return redirect()->to($to, 301);
            }
        }

        return $next($request);
    }

    /**
     * Peta from_path => [to_path, code] dalam bentuk array agar aman disimpan
     * di cache (cache.serializable_classes = false).
     *
     * @return array<string, array{to_path: string|null, code: int}>
     */
    private function redirectMap(): array
    {
        /** @var array<string, array{to_path: string|null, code: int}> $map */
        $map = app(PublicCacheService::class)->remember('redirects', 600, static function (): array {
            $map = [];

            foreach (Redirect::query()->get(['from_path', 'to_path', 'code']) as $redirect) {
                $map[$redirect->from_path] = [
                    'to_path' => $redirect->to_path,
                    'code' => (int) $redirect->code,
                ];
            }

            return $map;
        });

        return $map;
    }
}
