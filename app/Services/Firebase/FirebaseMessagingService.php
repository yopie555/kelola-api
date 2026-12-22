<?php

namespace App\Services\Firebase;

use App\Enums\FcmStatus;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Throwable;

class FirebaseMessagingService
{
    public function __construct(
        private ?Messaging $messaging = null,
    ) {}

    /**
     * Send an AppNotification to all active device tokens of its target user.
     *
     * @return array{status: FcmStatus, sent_count: int, failed_count: int, invalid_tokens: list<string>}
     */
    public function sendNotification(AppNotification $notification): array
    {
        $tokens = DeviceToken::query()
            ->where('user_id', $notification->user_id)
            ->where('is_active', true)
            ->pluck('token')
            ->filter()
            ->values()
            ->all();

        if ($tokens === []) {
            return [
                'status' => FcmStatus::Skipped,
                'sent_count' => 0,
                'failed_count' => 0,
                'invalid_tokens' => [],
            ];
        }

        $messaging = $this->resolveMessaging();
        if ($messaging === null) {
            Log::info('FCM pengiriman dilewati karena kredensial Firebase belum dikonfigurasi.', [
                'notification_id' => $notification->id,
            ]);

            return [
                'status' => FcmStatus::Skipped,
                'sent_count' => 0,
                'failed_count' => 0,
                'invalid_tokens' => [],
            ];
        }

        $dataPayload = $this->stringifyData(array_merge(
            $notification->data ?? [],
            ['notification_id' => (string) $notification->id],
        ));

        $message = CloudMessage::new()
            ->withNotification(FcmNotification::create($notification->title, $notification->body))
            ->withData($dataPayload);

        try {
            $report = $messaging->sendMulticast($message, $tokens);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim pesan FCM.', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => FcmStatus::Failed,
                'sent_count' => 0,
                'failed_count' => count($tokens),
                'invalid_tokens' => [],
            ];
        }

        $sentCount = $report->successes()->count();
        $failedCount = $report->failures()->count();
        $validTokens = $report->validTokens();
        $invalidTokens = array_values(array_unique(array_merge(
            $report->unknownTokens(),
            $report->invalidTokens(),
        )));

        if ($validTokens !== []) {
            $validHashes = array_map(static fn (string $token): string => hash('sha256', $token), $validTokens);
            DeviceToken::query()
                ->whereIn('token_hash', $validHashes)
                ->update(['last_used_at' => now()]);
        }

        if ($invalidTokens !== []) {
            $invalidHashes = array_map(static fn (string $token): string => hash('sha256', $token), $invalidTokens);
            DeviceToken::query()
                ->whereIn('token_hash', $invalidHashes)
                ->delete();
        }

        $status = match (true) {
            $sentCount > 0 && $failedCount === 0 => FcmStatus::Sent,
            $sentCount > 0 && $failedCount > 0 => FcmStatus::Partial,
            default => FcmStatus::Failed,
        };

        return [
            'status' => $status,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'invalid_tokens' => $invalidTokens,
        ];
    }

    protected function resolveMessaging(): ?Messaging
    {
        if ($this->messaging !== null) {
            return $this->messaging;
        }

        $credentials = config('services.firebase.credentials');
        if (empty($credentials) || ! is_string($credentials)) {
            return null;
        }

        $trimmed = trim($credentials);
        $factory = new Factory;

        if (str_starts_with($trimmed, '{')) {
            $factory = $factory->withServiceAccount($trimmed);
        } else {
            $path = str_starts_with($trimmed, '/') ? $trimmed : base_path($trimmed);
            if (! is_file($path)) {
                Log::warning('File kredensial Firebase tidak ditemukan.', ['path' => $path]);

                return null;
            }
            $factory = $factory->withServiceAccount($path);
        }

        $projectId = config('services.firebase.project_id');
        if (is_string($projectId) && $projectId !== '') {
            $factory = $factory->withProjectId($projectId);
        }

        $this->messaging = $factory->createMessaging();

        return $this->messaging;
    }

    /**
     * FCM requires every entry in the data payload to be a string.
     *
     * @param  array<string, mixed>  $data
     * @return array<non-empty-string, string>
     */
    private function stringifyData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $keyString = (string) $key;
            if ($keyString === '') {
                continue;
            }

            $result[$keyString] = is_scalar($value) || $value === null
                ? (string) $value
                : (json_encode($value) ?: '');
        }

        return $result;
    }
}
