<?php

namespace App\Jobs;

use App\Models\AppNotification;
use App\Services\Firebase\FirebaseMessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public int $notificationId,
    ) {}

    public function handle(FirebaseMessagingService $messaging): void
    {
        $notification = AppNotification::find($this->notificationId);
        if ($notification === null) {
            return;
        }

        $result = $messaging->sendNotification($notification);

        $notification->update([
            'fcm_status' => $result['status'],
            'sent_count' => $result['sent_count'],
            'failed_count' => $result['failed_count'],
            'sent_at' => now(),
        ]);
    }
}
