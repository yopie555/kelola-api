<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyncController extends Controller
{
    public function __invoke(Request $request): View
    {
        $source = trim($request->string('source')->toString());
        $since24h = now()->subHours(24);

        $summary = [
            'success_24h' => SyncLog::query()->where('synced_at', '>=', $since24h)->where('status', 'success')->count(),
            'failed_24h' => SyncLog::query()->where('synced_at', '>=', $since24h)->whereIn('status', ['failed', 'partial'])->count(),
            'last_sync_at' => SyncLog::query()->latest('synced_at')->value('synced_at'),
        ];

        $activities = ActivityLog::query()
            ->with('user')
            ->when(in_array($source, ['web', 'mobile', 'system'], true), fn ($q) => $q->where('source', $source))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $syncLogs = SyncLog::query()
            ->with('user')
            ->latest('synced_at')
            ->limit(8)
            ->get();

        return view('admin.sync.index', [
            'summary' => $summary,
            'activities' => $activities,
            'syncLogs' => $syncLogs,
            'sourceFilter' => $source,
        ]);
    }
}
