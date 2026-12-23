<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Item\StoreItemRequest;
use App\Http\Requests\Api\V1\Item\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    private const ALLOWED_SORTS = [
        'id',
        'name',
        'code',
        'status',
        'quantity',
        'price',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Item::class);

        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('q')->toString());
        $sortBy = $request->string('sort_by', 'updated_at')->toString();
        $sortBy = in_array($sortBy, self::ALLOWED_SORTS, true) ? $sortBy : 'updated_at';
        $sortDir = strtolower($request->string('sort_dir', 'desc')->toString()) === 'asc' ? 'asc' : 'desc';

        $query = Item::query()
            ->with(['category', 'user', 'media'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('category_id'), function ($q) use ($request): void {
                $q->where('category_id', $request->integer('category_id'));
            })
            ->when($request->filled('status'), function ($q) use ($request): void {
                $q->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('stock_status'), function ($q) use ($request): void {
                $q->whereStockStatus($request->string('stock_status')->toString());
            })
            ->when($user->isAdmin() && $request->filled('user_id'), function ($q) use ($request): void {
                $q->where('user_id', $request->integer('user_id'));
            })
            ->when($request->filled('updated_after'), function ($q) use ($request): void {
                $updatedAfter = CarbonImmutable::parse($request->string('updated_after')->toString());
                $q->where('updated_at', '>', $updatedAfter);
            })
            ->orderBy($sortBy, $sortDir);

        $items = $query->paginate($perPage);

        return ApiResponse::paginated(ItemResource::collection($items), 'Daftar item berhasil diambil.');
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        Gate::authorize('create', Item::class);

        $validated = $request->validated();
        $user = $request->user();

        $item = DB::transaction(function () use ($validated, $user): Item {
            $item = Item::create([
                'user_id' => $user->id,
                'category_id' => $validated['category_id'] ?? null,
                'code' => $validated['code'] ?? null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'] ?? ItemStatus::Active->value,
                'quantity' => $validated['quantity'] ?? 0,
                'min_stock' => $validated['min_stock'] ?? 5,
                'unit' => $validated['unit'] ?? 'pcs',
                'price' => $validated['price'] ?? null,
                'metadata' => $validated['metadata'] ?? null,
            ]);

            if (! empty($validated['media_ids'])) {
                Media::query()
                    ->whereIn('id', $validated['media_ids'])
                    ->update([
                        'mediable_type' => Item::class,
                        'mediable_id' => $item->id,
                    ]);
            }

            ActivityLogger::log(
                'item.created',
                sprintf('%s menambahkan %s', $user->name, $item->name),
                $user,
                $item,
            );

            return $item->load(['category', 'user', 'media']);
        });

        return ApiResponse::success(new ItemResource($item), 'Item berhasil dibuat.', 201);
    }

    public function show(Item $item): JsonResponse
    {
        Gate::authorize('view', $item);

        $item->load(['category', 'user', 'media']);

        return ApiResponse::success(new ItemResource($item), 'Detail item berhasil diambil.');
    }

    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        Gate::authorize('update', $item);

        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($item, $validated, $user): void {
            $attributes = collect($validated)->except(['media_ids'])->all();
            if ($attributes !== []) {
                $item->update($attributes);
            }

            if (array_key_exists('media_ids', $validated) && is_array($validated['media_ids'])) {
                if ($validated['media_ids'] !== []) {
                    Media::query()
                        ->whereIn('id', $validated['media_ids'])
                        ->update([
                            'mediable_type' => Item::class,
                            'mediable_id' => $item->id,
                        ]);
                }
            }

            ActivityLogger::log(
                'item.updated',
                sprintf('%s memperbarui %s', $user->name, $item->name),
                $user,
                $item,
            );
        });

        $item->load(['category', 'user', 'media']);

        return ApiResponse::success(new ItemResource($item), 'Item berhasil diperbarui.');
    }

    public function destroy(Request $request, Item $item): JsonResponse
    {
        Gate::authorize('delete', $item);

        $itemName = $item->name;
        $user = $request->user();

        $item->delete();

        ActivityLogger::log(
            'item.deleted',
            sprintf('%s menghapus %s', $user->name, $itemName),
            $user,
        );

        return ApiResponse::success(null, 'Item berhasil dihapus.');
    }
}
