<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin dan redaktur wajib mengaktifkan 2FA sebelum memakai area redaksi.
 *
 * Middleware ini hanya dipasang pada grup route /redaksi; halaman pengaturan
 * profil dan keamanan tetap dapat diakses supaya user bisa mendaftarkan 2FA.
 */
class EnsureTwoFactorIsEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->role->requiresTwoFactor()) {
            return $next($request);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Aktifkan autentikasi dua faktor terlebih dahulu.');
        }

        return redirect()
            ->route('security.edit')
            ->with('status', 'Aktifkan autentikasi dua faktor untuk mengakses ruang redaksi.');
    }
}
