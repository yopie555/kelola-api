<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppNotificationResource;
use App\Models\AppNotification;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $notifications = AppNotification::query()
            ->where('user_id', $user->id)
            ->when($request->boolean('unread_only'), fn ($q) => $q->whereNull('read_at'))
            ->latest('id')
            ->paginate($perPage);

        $unreadCount = AppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return ApiResponse::paginated(
            AppNotificationResource::collection($notifications),
            'Riwayat notifikasi berhasil diambil.',
            200,
            ['unread_count' => $unreadCount],
        );
    }

    public function markAsRead(AppNotification $notification): JsonResponse
    {
        Gate::authorize('markAsRead', $notification);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return ApiResponse::success(
            new AppNotificationResource($notification->fresh()),
            'Notifikasi ditandai telah dibaca.',
        );
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $markedCount = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return ApiResponse::success(
            ['marked_count' => $markedCount],
            'Semua notifikasi ditandai telah dibaca.',
        );
    }
}
