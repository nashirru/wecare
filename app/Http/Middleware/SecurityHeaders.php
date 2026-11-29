<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security header untuk seluruh respons web: CSP, HSTS, anti-sniffing,
 * referrer policy, dan pembatasan fitur browser.
 *
 * Catatan CSP: Alpine.js mengevaluasi ekspresi x-data/x-on saat runtime
 * sehingga 'unsafe-eval' diperlukan. Script eksternal tetap dibatasi ke
 * origin tepercaya (Google Analytics bila analytics_id diisi).
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Content-Security-Policy', $this->policy());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            URL::forceScheme('https');
        }

        return $response;
    }

    private function policy(): string
    {
        $dev = app()->environment('local')
            ? ' http://127.0.0.1:5173 ws://127.0.0.1:5173'
            : '';

        // $directives = [
        //     "default-src 'self'",
        //     "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com{$dev}",
        //     "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$dev}",
        //     "font-src 'self' data: https://fonts.gstatic.com",
        //     "img-src 'self' data: blob: https:",
        //     "connect-src 'self' https://www.google-analytics.com https://www.googletagmanager.com{$dev}",
        //     "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
        //     "media-src 'self' https:",
        //     "object-src 'none'",
        //     "base-uri 'self'",
        //     "form-action 'self'",
        //     "frame-ancestors 'self'",
        // ];
        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com{$dev}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$dev}",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob: https:",
            "connect-src 'self' https://www.google-analytics.com https://www.googletagmanager.com{$dev}",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
            "media-src 'self' https:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
