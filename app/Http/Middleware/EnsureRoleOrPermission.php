<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleOrPermission
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        $userRole = $user->roleSlug();

        foreach ($guards as $guard) {
            if ($guard === $userRole || $user->hasPermission($guard)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk fitur ini.',
            ], 403);
        }

        abort(403, 'Anda tidak memiliki hak akses untuk mengakses halaman atau tindakan ini.');
    }
}
