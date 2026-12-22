<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error('Tidak terautentikasi.', 401);
            }

            return redirect()->route('login');
        }

        $user->loadMissing('roles');

        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return ApiResponse::error('Anda tidak memiliki hak akses untuk endpoint ini.', 403);
        }

        abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
    }
}
