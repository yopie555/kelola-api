<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    /**
     * Determine client source ('mobile', 'web', or 'system') from request headers.
     */
    public static function detectSource(?Request $request = null): string
    {
        $request ??= request();
        $header = strtolower(trim($request->header('X-Client-Source', '')));

        if (in_array($header, ['web', 'mobile', 'system'], true)) {
            return $header;
        }

        $platform = strtolower(trim($request->header('X-Client-Platform', '')));
        if (in_array($platform, ['android', 'ios', 'expo', 'mobile'], true)) {
            return 'mobile';
        }

        $ua = strtolower((string) $request->userAgent());
        if (str_contains($ua, 'expo') || str_contains($ua, 'okhttp') || str_contains($ua, 'reactnative') || str_contains($ua, 'cfnetwork')) {
            return 'mobile';
        }

        return 'web';
    }

    /**
     * Record an activity log entry.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function log(
        string $action,
        string $description,
        ?User $user = null,
        ?Model $subject = null,
        ?string $source = null,
        string $status = 'success',
        ?array $metadata = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'source' => $source ?? self::detectSource(),
            'status' => $status,
            'metadata' => $metadata,
        ]);
    }
}
