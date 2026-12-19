<?php

namespace App\Http\Middleware;

use App\Exceptions\DomainException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                throw new DomainException('UNAUTHENTICATED', 'Akun tidak aktif atau sesi berakhir.', 401);
            }
            abort(403, 'Akun tidak aktif.');
        }

        if (! in_array($user->role->value, $allowedRoles, true)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                throw new DomainException('FORBIDDEN', 'Peran Anda tidak memiliki izin untuk aksi ini.', 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk halaman atau aksi ini.');
        }

        return $next($request);
    }
}
