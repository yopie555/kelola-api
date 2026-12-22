<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbConnected = true;

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $dbConnected = false;
        }

        $payload = [
            'status' => $dbConnected ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'version' => config('scramble.info.version', '1.0.0'),
            'database' => $dbConnected ? 'connected' : 'disconnected',
            'timestamp' => now()->toIso8601String(),
        ];

        if (! $dbConnected) {
            return ApiResponse::error('Layanan tidak sehat: koneksi database gagal.', 503);
        }

        return ApiResponse::success($payload, 'Layanan berjalan normal.');
    }
}
