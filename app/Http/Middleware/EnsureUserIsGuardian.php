<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsGuardian
{
    /**
     * Batasi akses rute portal hanya untuk pengguna aktif dengan role orang_tua.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('portal.login');
        }

        if (! $user->canAccessPortal()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Orang Tua/Wali aktif.');
        }

        return $next($request);
    }
}
