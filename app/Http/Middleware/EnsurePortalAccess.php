<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAccess
{
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            abort(403, 'Akun Anda sedang dinonaktifkan.');
        }

        $allowed = match ($portal) {
            'admin' => $user->hasAnyRole(UserRole::adminRoles()),
            'tutor' => $user->hasRole(UserRole::Tutor->value),
            'belajar' => $user->hasAnyRole(UserRole::belajarRoles()),
            default => false,
        };

        if (! $allowed) {
            abort(403, 'Anda tidak memiliki hak akses ke portal ini.');
        }

        return $next($request);
    }
}
