<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FcmStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Notification\SendAdminNotificationRequest;
use App\Http\Resources\AppNotificationResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $page = max($request->integer('page', 1), 1);

        $groupedQuery = AppNotification::query()
            ->selectRaw('COALESCE(batch_id, CAST(id AS CHAR)) as batch_key')
            ->selectRaw('MAX(title) as title')
            ->selectRaw('MAX(body) as body')
            ->selectRaw('MAX(target_label) as target_label')
            ->selectRaw('COUNT(*) as recipients_count')
            ->selectRaw('SUM(sent_count) as total_sent')
            ->selectRaw('SUM(failed_count) as total_failed')
            ->selectRaw('MAX(created_at) as created_at')
            ->groupByRaw('COALESCE(batch_id, CAST(id AS CHAR))')
            ->orderByDesc(DB::raw('MAX(created_at)'));

        $allGroups = $groupedQuery->get();
        $total = $allGroups->count();
        $items = $allGroups->forPage($page, $perPage)->values()->map(function ($row): array {
            $recipients = (int) $row->recipients_count;
            $sent = (int) $row->total_sent;
            $failed = (int) $row->total_failed;

            return [
                'batch_id' => $row->batch_key,
                'title' => $row->title,
                'body' => $row->body,
                'target_label' => $row->target_label ?? 'Pengguna',
                'recipients_count' => $recipients,
                'sent_count' => $sent,
                'failed_count' => $failed,
                'status_label' => sprintf('Terkirim (%d/%d)', $sent, $recipients),
                'created_at' => $row->created_at,
            ];
        });

        $paginator = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $summary = [
            'registered_devices_count' => DeviceToken::query()->where('is_active', true)->count(),
            'total_notifications_sent' => (int) AppNotification::query()->sum('sent_count'),
        ];

        return ApiResponse::paginated(
            $paginator,
            'Riwayat notifikasi admin berhasil diambil.',
            200,
            ['summary' => $summary],
        );
    }

    public function store(SendAdminNotificationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sender = $request->user();

        $recipients = User::query()
            ->where('is_active', true)
            ->when(! $request->boolean('broadcast'), function ($query) use ($validated): void {
                if (! empty($validated['user_ids'])) {
                    $query->whereIn('id', $validated['user_ids']);
                }

                if (! empty($validated['role'])) {
                    $query->whereHas('roles', fn ($r) => $r->where('name', $validated['role']));
                }
            })
            ->get(['id', 'name']);

        if ($recipients->isEmpty()) {
            return ApiResponse::error('Tidak ada penerima aktif yang cocok.', 422);
        }

        $batchId = Str::uuid()->toString();
        $targetLabel = match (true) {
            $request->boolean('broadcast') => 'Semua',
            ! empty($validated['role']) => 'Role: '.$validated['role'],
            $recipients->count() === 1 => $recipients->first()->name,
            default => $recipients->count().' pengguna',
        };

        $created = DB::transaction(function () use ($recipients, $sender, $validated, $batchId, $targetLabel) {
            return $recipients->map(function (User $recipient) use ($sender, $validated, $batchId, $targetLabel): AppNotification {
                return AppNotification::create([
                    'batch_id' => $batchId,
                    'user_id' => $recipient->id,
                    'sender_id' => $sender->id,
                    'target_label' => $targetLabel,
                    'title' => $validated['title'],
                    'body' => $validated['body'],
                    'data' => $validated['data'] ?? null,
                    'fcm_status' => FcmStatus::Pending,
                    'sent_count' => 0,
                    'failed_count' => 0,
                ]);
            });
        });

        foreach ($created as $notification) {
            SendPushNotificationJob::dispatch($notification->id);
        }

        ActivityLogger::log(
            'notification.sent',
            sprintf('%s mengirim notifikasi "%s" (%s)', $sender->name, $validated['title'], $targetLabel),
            $sender,
        );

        return ApiResponse::success([
            'batch_id' => $batchId,
            'target_label' => $targetLabel,
            'queued_count' => $created->count(),
            'notifications' => AppNotificationResource::collection($created),
        ], 'Notifikasi dijadwalkan untuk dikirim.', 202);
    }
}
