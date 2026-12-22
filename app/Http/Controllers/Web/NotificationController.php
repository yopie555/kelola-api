<?php

namespace App\Http\Controllers\Web;

use App\Enums\FcmStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendPushNotificationJob;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = 10;
        $page = max($request->integer('page', 1), 1);

        $allGroups = AppNotification::query()
            ->selectRaw('COALESCE(batch_id, CAST(id AS CHAR)) as batch_key')
            ->selectRaw('MAX(title) as title')
            ->selectRaw('MAX(body) as body')
            ->selectRaw('MAX(target_label) as target_label')
            ->selectRaw('COUNT(*) as recipients_count')
            ->selectRaw('SUM(sent_count) as total_sent')
            ->selectRaw('SUM(failed_count) as total_failed')
            ->selectRaw('MAX(created_at) as created_at')
            ->groupByRaw('COALESCE(batch_id, CAST(id AS CHAR))')
            ->orderByDesc(DB::raw('MAX(created_at)'))
            ->get();

        $batches = new LengthAwarePaginator(
            $allGroups->forPage($page, $perPage)->values(),
            $allGroups->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $registeredDevices = DeviceToken::query()->where('is_active', true)->count();
        $activeUsers = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.notifications.index', [
            'batches' => $batches,
            'registeredDevices' => $registeredDevices,
            'activeUsers' => $activeUsers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_mode' => ['required', Rule::in(['broadcast', 'role_user', 'single_user'])],
            'user_id' => ['nullable', 'integer', 'required_if:target_mode,single_user', Rule::exists('users', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'screen' => ['nullable', 'string', 'max:64'],
        ]);

        $sender = $request->user();
        $mode = $validated['target_mode'];

        $recipients = User::query()
            ->where('is_active', true)
            ->when($mode === 'role_user', fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', 'user')))
            ->when($mode === 'single_user', fn ($q) => $q->where('id', $validated['user_id']))
            ->get(['id', 'name']);

        if ($recipients->isEmpty()) {
            return back()->withErrors(['target_mode' => 'Tidak ada pengguna aktif yang sesuai target.'])->withInput();
        }

        $batchId = Str::uuid()->toString();
        $targetLabel = match ($mode) {
            'broadcast' => 'Semua',
            'role_user' => 'Staff Mobile',
            default => $recipients->first()?->name ?? 'Pengguna',
        };

        $dataPayload = ! empty($validated['screen']) ? ['screen' => $validated['screen']] : null;

        $created = DB::transaction(function () use ($recipients, $sender, $validated, $batchId, $targetLabel, $dataPayload) {
            return $recipients->map(fn (User $recipient) => AppNotification::create([
                'batch_id' => $batchId,
                'user_id' => $recipient->id,
                'sender_id' => $sender->id,
                'target_label' => $targetLabel,
                'title' => $validated['title'],
                'body' => $validated['body'],
                'data' => $dataPayload,
                'fcm_status' => FcmStatus::Pending,
                'sent_count' => 0,
                'failed_count' => 0,
            ]));
        });

        foreach ($created as $notification) {
            SendPushNotificationJob::dispatch($notification->id);
        }

        ActivityLogger::log(
            'notification.sent',
            sprintf('%s mengirim notifikasi "%s" ke %s', $sender->name, $validated['title'], $targetLabel),
            $sender,
            source: 'web',
        );

        return redirect()->route('admin.notifications.index')->with(
            'status',
            sprintf('Notifikasi "%s" dijadwalkan untuk %d penerima.', $validated['title'], $created->count()),
        );
    }
}
