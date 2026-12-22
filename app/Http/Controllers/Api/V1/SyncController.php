<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Sync\SyncPullRequest;
use App\Http\Requests\Api\V1\Sync\SyncPushRequest;
use App\Services\Sync\SyncService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class SyncController extends Controller
{
    public function __construct(
        private SyncService $syncService,
    ) {}

    public function pull(SyncPullRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $updatedAfter = ! empty($validated['updated_after'])
            ? CarbonImmutable::parse($validated['updated_after'])
            : null;

        $types = $validated['types'] ?? ['items', 'categories'];
        $limit = (int) ($validated['limit'] ?? 100);

        $result = $this->syncService->pull(
            $updatedAfter,
            $types,
            $limit,
        );

        return ApiResponse::success($result, 'Data sinkronisasi berhasil diambil.');
    }

    public function push(SyncPushRequest $request): JsonResponse
    {
        $result = $this->syncService->push(
            $request->user(),
            $request->validated('items'),
        );

        $hasConflicts = $result['conflicts'] !== [];

        return ApiResponse::success(
            $result,
            $hasConflicts ? 'Sinkronisasi selesai dengan beberapa konflik.' : 'Sinkronisasi perubahan berhasil.',
        );
    }
}
