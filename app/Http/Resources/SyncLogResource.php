<?php

namespace App\Http\Resources;

use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SyncLog
 */
class SyncLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'direction' => $this->direction,
            'source' => $this->source,
            'status' => $this->status,
            'records_count' => $this->records_count,
            'conflicts_count' => $this->conflicts_count,
            'summary' => $this->summary,
            'error_message' => $this->error_message,
            'user' => new UserResource($this->whenLoaded('user')),
            'synced_at' => $this->synced_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
