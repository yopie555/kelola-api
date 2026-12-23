<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\ItemResource;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DeviceToken;
use App\Models\Item;
use App\Models\Media;
use App\Models\SyncLog;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const DAY_LABELS = [
        'Mon' => 'Sen',
        'Tue' => 'Sel',
        'Wed' => 'Rab',
        'Thu' => 'Kam',
        'Fri' => 'Jum',
        'Sat' => 'Sab',
        'Sun' => 'Min',
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $since24h = now()->subHours(24);
        $weekStart = now()->startOfWeek();

        $itemBase = Item::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $mediaBase = Media::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $itemsByStatus = (clone $itemBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $itemsByCategory = Category::query()
            ->withCount([
                'items' => fn ($q) => $q->when(! $isAdmin, fn ($sub) => $sub->where('user_id', $user->id)),
            ])
            ->orderByDesc('items_count')
            ->limit(10)
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'items_count' => $category->items_count,
            ])
            ->values()
            ->all();

        $recentItems = (clone $itemBase)
            ->with(['category', 'user'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $recentActivities = ActivityLog::query()
            ->with('user')
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(5)
            ->get();

        $chartStart = now()->subDays(6)->startOfDay();
        $rawActivities = ActivityLog::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
            ->where('created_at', '>=', $chartStart)
            ->get(['source', 'created_at']);

        $groupedByDay = $rawActivities->groupBy(fn (ActivityLog $log): string => $log->created_at->toDateString());
        $activityChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->toDateString();
            $dayLogs = $groupedByDay->get($dateKey, collect());

            $activityChart[] = [
                'date' => $dateKey,
                'label' => self::DAY_LABELS[$day->format('D')] ?? $day->format('D'),
                'web_count' => $dayLogs->where('source', 'web')->count(),
                'mobile_count' => $dayLogs->where('source', 'mobile')->count(),
            ];
        }

        $syncBase = SyncLog::query()
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $summary = [
            'total_items' => (clone $itemBase)->count(),
            'low_stock_items' => (clone $itemBase)->whereStockStatus(StockStatus::LowStock)->count(),
            'out_of_stock_items' => (clone $itemBase)->whereStockStatus(StockStatus::OutOfStock)->count(),
            'new_items_this_week' => (clone $itemBase)->where('created_at', '>=', $weekStart)->count(),
            'total_categories' => Category::query()->count(),
            'total_media' => (clone $mediaBase)->count(),
            'total_media_size_bytes' => (int) (clone $mediaBase)->sum('size'),
            'unread_notifications' => AppNotification::query()
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count(),
            'registered_devices_count' => DeviceToken::query()
                ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->where('is_active', true)
                ->count(),
            'notifications_sent_count' => (int) AppNotification::query()
                ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->sum('sent_count'),
            'sync_today_count' => (clone $syncBase)->where('synced_at', '>=', now()->startOfDay())->count(),
            'sync_success_24h' => (clone $syncBase)->where('synced_at', '>=', $since24h)->where('status', 'success')->count(),
            'sync_failed_24h' => (clone $syncBase)->where('synced_at', '>=', $since24h)->whereIn('status', ['failed', 'partial'])->count(),
            'last_sync_at' => (clone $syncBase)->latest('synced_at')->value('synced_at')?->toIso8601String(),
        ];

        if ($isAdmin) {
            $summary['total_users'] = User::query()->count();
            $summary['active_users'] = User::query()->where('is_active', true)->count();
        }

        return ApiResponse::success([
            'summary' => $summary,
            'items_by_status' => $itemsByStatus,
            'items_by_category' => $itemsByCategory,
            'activity_chart_7_days' => $activityChart,
            'recent_items' => ItemResource::collection($recentItems),
            'recent_activities' => ActivityLogResource::collection($recentActivities),
        ], 'Ringkasan dashboard berhasil diambil.');
    }
}
