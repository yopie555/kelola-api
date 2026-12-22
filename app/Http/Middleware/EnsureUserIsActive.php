<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            $token = $user->currentAccessToken();
            if ($token !== null) {
                $token->delete();
            }

            return ApiResponse::error(
                'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
                403,
            );
        }

        return $next($request);
    }
}
