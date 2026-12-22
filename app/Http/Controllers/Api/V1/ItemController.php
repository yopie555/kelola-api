<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Item\StoreItemRequest;
use App\Http\Requests\Api\V1\Item\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('q')->toString());
        $sortBy = $request->string('sort_by', 'updated_at')->toString();
        $sortBy = in_array($sortBy, self::ALLOWED_SORTS, true) ? $sortBy : 'updated_at';
        $sortDir = strtolower($request->string('sort_dir', 'desc')->toString()) === 'asc' ? 'asc' : 'desc';

        $query = Item::query()
            ->with(['category', 'user', 'media'])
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
            ->when($request->filled('user_id'), function ($q) use ($request): void {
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

        $item = Item::create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'code' => $validated['code'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? ItemStatus::Active->value,
            'quantity' => $validated['quantity'] ?? 0,
            'unit' => $validated['unit'] ?? 'pcs',
            'price' => $validated['price'] ?? null,
            'metadata' => $validated['metadata'] ?? null,
        ]);

        $item->load(['category', 'user', 'media']);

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

        $item->update($request->validated());
        $item->load(['category', 'user', 'media']);

        return ApiResponse::success(new ItemResource($item), 'Item berhasil diperbarui.');
    }

    public function destroy(Item $item): JsonResponse
    {
        Gate::authorize('delete', $item);

        $item->delete();

        return ApiResponse::success(null, 'Item berhasil dihapus.');
    }
}
