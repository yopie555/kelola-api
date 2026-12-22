<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FcmStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Notification\SendAdminNotificationRequest;
use App\Http\Resources\AppNotificationResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminNotificationController extends Controller
{
    public function __invoke(SendAdminNotificationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $senderId = $request->user()->id;

        $recipientIds = User::query()
            ->where('is_active', true)
            ->when(! $request->boolean('broadcast'), function ($query) use ($validated): void {
                if (! empty($validated['user_ids'])) {
                    $query->whereIn('id', $validated['user_ids']);
                }

                if (! empty($validated['role'])) {
                    $query->whereHas('roles', fn ($r) => $r->where('name', $validated['role']));
                }
            })
            ->pluck('id')
            ->unique()
            ->values();

        if ($recipientIds->isEmpty()) {
            return ApiResponse::error('Tidak ada penerima aktif yang cocok.', 422);
        }

        $created = DB::transaction(function () use ($recipientIds, $senderId, $validated) {
            return $recipientIds->map(function (int $userId) use ($senderId, $validated): AppNotification {
                return AppNotification::create([
                    'user_id' => $userId,
                    'sender_id' => $senderId,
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

        return ApiResponse::success([
            'queued_count' => $created->count(),
            'notifications' => AppNotificationResource::collection($created),
        ], 'Notifikasi dijadwalkan untuk dikirim.', 202);
    }
}
