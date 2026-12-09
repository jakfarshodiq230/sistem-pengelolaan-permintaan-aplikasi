<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Batasi akses route berdasarkan peran pengguna (misal role:admin atau role:admin,operator).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error('Sesi atau token autentikasi tidak ditemukan.', 401);
            }

            return redirect()->route('login');
        }

        if (! in_array($user->peran, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error('Anda tidak memiliki hak akses untuk operasi ini.', 403);
            }

            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
