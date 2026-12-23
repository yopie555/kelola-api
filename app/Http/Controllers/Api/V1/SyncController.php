<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Sync\SyncPullRequest;
use App\Http\Requests\Api\V1\Sync\SyncPushRequest;
use App\Http\Resources\SyncLogResource;
use App\Models\SyncLog;
use App\Services\ActivityLogger;
use App\Services\Sync\SyncService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $user = $request->user();
        $result = $this->syncService->pull(
            $updatedAfter,
            $types,
            $limit,
            $user,
        );

        $recordsCount = collect($result['changes'])->sum(function (array $section): int {
            return count($section['upserted'] ?? []) + count($section['deleted_ids'] ?? []);
        });

        $source = ActivityLogger::detectSource($request);
        $summary = sprintf('Tarik %d pembaruan data dari server', $recordsCount);

        SyncLog::create([
            'user_id' => $user->id,
            'direction' => 'pull',
            'source' => $source,
            'status' => 'success',
            'records_count' => $recordsCount,
            'conflicts_count' => 0,
            'summary' => $summary,
            'synced_at' => now(),
        ]);

        ActivityLogger::log(
            'sync.pull',
            sprintf('%s menarik %d pembaruan sinkronisasi', $user->name, $recordsCount),
            $user,
            source: $source,
        );

        return ApiResponse::success($result, 'Data sinkronisasi berhasil diambil.');
    }

    public function push(SyncPushRequest $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->syncService->push(
            $user,
            $request->validated('items'),
        );

        $appliedCount = count($result['applied']);
        $conflictsCount = count($result['conflicts']);
        $errorsCount = count($result['errors']);
        $hasConflicts = $conflictsCount > 0;
        $status = ($conflictsCount > 0 || $errorsCount > 0) ? 'partial' : 'success';
        $source = ActivityLogger::detectSource($request);
        $summary = sprintf('Kirim %d perubahan (%d konflik, %d gagal)', $appliedCount, $conflictsCount, $errorsCount);

        SyncLog::create([
            'user_id' => $user->id,
            'direction' => 'push',
            'source' => $source,
            'status' => $status,
            'records_count' => $appliedCount,
            'conflicts_count' => $conflictsCount,
            'summary' => $summary,
            'synced_at' => now(),
        ]);

        ActivityLogger::log(
            'sync.push',
            sprintf('%s mengirim %d perubahan sinkronisasi', $user->name, $appliedCount),
            $user,
            source: $source,
            status: $status === 'success' ? 'success' : 'conflict',
        );

        return ApiResponse::success(
            $result,
            $hasConflicts ? 'Sinkronisasi selesai dengan beberapa konflik.' : 'Sinkronisasi perubahan berhasil.',
        );
    }

    public function logs(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $baseQuery = SyncLog::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id));

        $logs = (clone $baseQuery)
            ->with('user')
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->string('direction')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('synced_at')
            ->paginate($perPage);

        $since24h = now()->subHours(24);
        $summary = [
            'success_24h' => (clone $baseQuery)->where('synced_at', '>=', $since24h)->where('status', 'success')->count(),
            'failed_24h' => (clone $baseQuery)->where('synced_at', '>=', $since24h)->whereIn('status', ['failed', 'partial'])->count(),
            'last_sync_at' => (clone $baseQuery)->latest('synced_at')->value('synced_at')?->toIso8601String(),
        ];

        return ApiResponse::paginated(
            SyncLogResource::collection($logs),
            'Riwayat sinkronisasi berhasil diambil.',
            200,
            ['summary' => $summary],
        );
    }
}
