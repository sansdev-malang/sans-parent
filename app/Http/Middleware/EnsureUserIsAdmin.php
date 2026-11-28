<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $requiredUnit = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Akses Ditolak: Halaman ini hanya diperuntukkan bagi Super Admin atau Admin Unit Sekolah.');
        }

        if ($requiredUnit && ! $user->canAccessUnit($requiredUnit)) {
            abort(403, "Akses Ditolak: Anda tidak memiliki wewenang untuk mengelola unit {$requiredUnit}.");
        }

        return $next($request);
    }
}
