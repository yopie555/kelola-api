<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleName;
use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DeviceToken;
use App\Models\Item;
use App\Models\Media;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\View\View;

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

    public function __invoke(): View
    {
        $since24h = now()->subHours(24);
        $weekStart = now()->startOfWeek();

        $totalMediaBytes = (int) Media::query()->sum('size');
        $syncSuccess24h = SyncLog::query()->where('synced_at', '>=', $since24h)->where('status', 'success')->count();
        $syncFailed24h = SyncLog::query()->where('synced_at', '>=', $since24h)->whereIn('status', ['failed', 'partial'])->count();
        $syncTotal24h = $syncSuccess24h + $syncFailed24h;

        $summary = [
            'total_items' => Item::query()->count(),
            'new_items_this_week' => Item::query()->where('created_at', '>=', $weekStart)->count(),
            'low_stock_items' => Item::query()->whereStockStatus(StockStatus::LowStock)->count(),
            'active_users' => User::query()->where('is_active', true)->count(),
            'mobile_users' => User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->where('name', RoleName::User->value))->count(),
            'admin_users' => User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->where('name', RoleName::Admin->value))->count(),
            'total_media' => Media::query()->count(),
            'total_media_mb' => round($totalMediaBytes / 1048576, 1),
            'sync_today' => SyncLog::query()->where('synced_at', '>=', now()->startOfDay())->count(),
            'sync_success_rate' => $syncTotal24h > 0 ? round(($syncSuccess24h / $syncTotal24h) * 100, 1) : 100.0,
            'sync_failed_24h' => $syncFailed24h,
            'notifications_sent' => (int) AppNotification::query()->sum('sent_count'),
            'registered_devices' => DeviceToken::query()->where('is_active', true)->count(),
            'last_sync_at' => SyncLog::query()->latest('synced_at')->value('synced_at'),
            'total_categories' => Category::query()->count(),
        ];

        $chartStart = now()->subDays(6)->startOfDay();
        $rawLogs = ActivityLog::query()->where('created_at', '>=', $chartStart)->get(['source', 'created_at']);
        $grouped = $rawLogs->groupBy(fn (ActivityLog $log): string => $log->created_at->toDateString());

        $chart = [];
        $maxChartVal = 1;
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateKey = $day->toDateString();
            $dayLogs = $grouped->get($dateKey, collect());
            $web = $dayLogs->where('source', 'web')->count();
            $mobile = $dayLogs->where('source', 'mobile')->count();
            $maxChartVal = max($maxChartVal, $web, $mobile);

            $chart[] = [
                'label' => self::DAY_LABELS[$day->format('D')] ?? $day->format('D'),
                'web' => $web,
                'mobile' => $mobile,
            ];
        }

        $recentActivities = ActivityLog::query()
            ->with('user')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'summary' => $summary,
            'chart' => $chart,
            'maxChartVal' => $maxChartVal,
            'recentActivities' => $recentActivities,
        ]);
    }
}
