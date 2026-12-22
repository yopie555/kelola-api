<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Item;
use App\Models\Media;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $itemsByStatus = Item::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $itemsByCategory = Category::query()
            ->withCount('items')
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

        $recentItems = Item::query()
            ->with(['category', 'user'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $summary = [
            'total_items' => Item::query()->count(),
            'total_categories' => Category::query()->count(),
            'total_media' => Media::query()->count(),
            'unread_notifications' => AppNotification::query()
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count(),
        ];

        if ($user->isAdmin()) {
            $summary['total_users'] = User::query()->count();
            $summary['active_users'] = User::query()->where('is_active', true)->count();
        }

        return ApiResponse::success([
            'summary' => $summary,
            'items_by_status' => $itemsByStatus,
            'items_by_category' => $itemsByCategory,
            'recent_items' => ItemResource::collection($recentItems),
        ], 'Ringkasan dashboard berhasil diambil.');
    }
}
