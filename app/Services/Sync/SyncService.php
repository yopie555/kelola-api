<?php

namespace App\Services\Sync;

use App\Http\Resources\CategoryResource;
use App\Http\Resources\ItemResource;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SyncService
{
    /**
     * Pull incremental changes since $updatedAfter for requested resource types.
     *
     * @param  list<string>  $types
     * @return array<string, mixed>
     */
    public function pull(?CarbonImmutable $updatedAfter, array $types = ['items', 'categories'], int $limit = 100, ?User $user = null): array
    {
        $syncTimestamp = now()->toImmutable();
        $changes = [];
        $scopeByUser = $user !== null && ! $user->isAdmin();

        if (in_array('categories', $types, true)) {
            $categoryQuery = Category::query()->orderBy('updated_at');
            if ($updatedAfter !== null) {
                $categoryQuery->where('updated_at', '>', $updatedAfter);
            }
            $categories = $categoryQuery->limit($limit + 1)->get();
            $hasMoreCategories = $categories->count() > $limit;
            $categories = $categories->take($limit);

            $deletedCategoryIds = $updatedAfter !== null
                ? Category::onlyTrashed()
                    ->where('deleted_at', '>', $updatedAfter)
                    ->pluck('id')
                    ->values()
                    ->all()
                : [];

            $changes['categories'] = [
                'upserted' => CategoryResource::collection($categories)->resolve(request()),
                'deleted_ids' => $deletedCategoryIds,
                'has_more' => $hasMoreCategories,
            ];
        }

        if (in_array('items', $types, true)) {
            $itemQuery = Item::query()
                ->with(['category', 'user', 'media'])
                ->when($scopeByUser, fn ($q) => $q->where('user_id', $user->id))
                ->orderBy('updated_at');

            if ($updatedAfter !== null) {
                $itemQuery->where('updated_at', '>', $updatedAfter);
            }

            $items = $itemQuery->limit($limit + 1)->get();
            $hasMoreItems = $items->count() > $limit;
            $items = $items->take($limit);

            $deletedItemIds = $updatedAfter !== null
                ? Item::onlyTrashed()
                    ->when($scopeByUser, fn ($q) => $q->where('user_id', $user->id))
                    ->where('deleted_at', '>', $updatedAfter)
                    ->pluck('id')
                    ->values()
                    ->all()
                : [];

            $changes['items'] = [
                'upserted' => ItemResource::collection($items)->resolve(request()),
                'deleted_ids' => $deletedItemIds,
                'has_more' => $hasMoreItems,
            ];
        }

        return [
            'sync_timestamp' => $syncTimestamp->toIso8601String(),
            'updated_after' => $updatedAfter?->toIso8601String(),
            'changes' => $changes,
        ];
    }

    /**
     * Apply a batch of client mutations using timestamp-based conflict detection.
     *
     * @param  array<int, array<string, mixed>>  $mutations
     * @return array<string, mixed>
     */
    public function push(User $user, array $mutations): array
    {
        $applied = [];
        $conflicts = [];
        $errors = [];

        DB::transaction(function () use ($user, $mutations, &$applied, &$conflicts, &$errors): void {
            foreach ($mutations as $index => $mutation) {
                $action = $mutation['action'];
                $clientId = $mutation['client_id'] ?? null;
                $payload = $mutation['payload'] ?? [];

                if ($action === 'create') {
                    $code = $payload['code'] ?? null;
                    if ($code !== null && Item::withTrashed()->where('code', $code)->exists()) {
                        $errors[] = [
                            'index' => $index,
                            'client_id' => $clientId,
                            'action' => $action,
                            'reason' => 'Kode item sudah digunakan.',
                        ];

                        continue;
                    }

                    $item = Item::create([
                        'user_id' => $user->id,
                        'category_id' => $payload['category_id'] ?? null,
                        'code' => $code,
                        'name' => $payload['name'],
                        'description' => $payload['description'] ?? null,
                        'status' => $payload['status'] ?? 'active',
                        'quantity' => $payload['quantity'] ?? 0,
                        'min_stock' => $payload['min_stock'] ?? 5,
                        'unit' => $payload['unit'] ?? 'pcs',
                        'price' => $payload['price'] ?? null,
                        'metadata' => $payload['metadata'] ?? null,
                    ]);

                    $item->load(['category', 'user', 'media']);

                    $applied[] = [
                        'index' => $index,
                        'client_id' => $clientId,
                        'action' => $action,
                        'item' => (new ItemResource($item))->resolve(request()),
                    ];

                    continue;
                }

                $item = Item::find($mutation['id']);

                if ($item === null) {
                    $errors[] = [
                        'index' => $index,
                        'client_id' => $clientId,
                        'id' => $mutation['id'],
                        'action' => $action,
                        'reason' => 'Item tidak ditemukan atau sudah dihapus.',
                    ];

                    continue;
                }

                if (! $user->can($action === 'delete' ? 'delete' : 'update', $item)) {
                    $errors[] = [
                        'index' => $index,
                        'client_id' => $clientId,
                        'id' => $item->id,
                        'action' => $action,
                        'reason' => 'Anda tidak memiliki izin untuk mengubah item ini.',
                    ];

                    continue;
                }

                if (! empty($mutation['client_updated_at'])) {
                    $clientUpdatedAt = CarbonImmutable::parse($mutation['client_updated_at']);
                    if ($item->updated_at !== null && $item->updated_at->gt($clientUpdatedAt)) {
                        $item->load(['category', 'user', 'media']);
                        $conflicts[] = [
                            'index' => $index,
                            'client_id' => $clientId,
                            'id' => $item->id,
                            'action' => $action,
                            'reason' => 'Data di server lebih baru daripada salinan lokal.',
                            'server_record' => (new ItemResource($item))->resolve(request()),
                        ];

                        continue;
                    }
                }

                if ($action === 'delete') {
                    $itemId = $item->id;
                    $item->delete();

                    $applied[] = [
                        'index' => $index,
                        'client_id' => $clientId,
                        'id' => $itemId,
                        'action' => 'delete',
                    ];

                    continue;
                }

                if (array_key_exists('code', $payload) && $payload['code'] !== null) {
                    $duplicate = Item::withTrashed()
                        ->where('code', $payload['code'])
                        ->where('id', '!=', $item->id)
                        ->exists();

                    if ($duplicate) {
                        $errors[] = [
                            'index' => $index,
                            'client_id' => $clientId,
                            'id' => $item->id,
                            'action' => $action,
                            'reason' => 'Kode item sudah digunakan oleh data lain.',
                        ];

                        continue;
                    }
                }

                $updatableFields = collect($payload)->only([
                    'category_id',
                    'code',
                    'name',
                    'description',
                    'status',
                    'quantity',
                    'min_stock',
                    'unit',
                    'price',
                    'metadata',
                ])->all();

                $item->update($updatableFields);
                $item->load(['category', 'user', 'media']);

                $applied[] = [
                    'index' => $index,
                    'client_id' => $clientId,
                    'action' => 'update',
                    'item' => (new ItemResource($item))->resolve(request()),
                ];
            }
        });

        return [
            'sync_timestamp' => now()->toIso8601String(),
            'applied' => $applied,
            'conflicts' => $conflicts,
            'errors' => $errors,
        ];
    }
}
