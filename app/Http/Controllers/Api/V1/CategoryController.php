<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Category\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Category::class);

        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('q')->toString());

        $categories = Category::query()
            ->withCount([
                'items' => fn ($q) => $q->when(! $user->isAdmin(), fn ($sub) => $sub->where('user_id', $user->id)),
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->has('is_active'), function ($q) use ($request): void {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('name')
            ->paginate($perPage);

        return ApiResponse::paginated(CategoryResource::collection($categories), 'Daftar kategori berhasil diambil.');
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

        $validated = $request->validated();
        $slug = $validated['slug'] ?? $this->generateUniqueSlug($validated['name']);

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return ApiResponse::success(new CategoryResource($category), 'Kategori berhasil dibuat.', 201);
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        Gate::authorize('view', $category);

        $user = $request->user();
        $category->loadCount([
            'items' => fn ($q) => $q->when(! $user->isAdmin(), fn ($sub) => $sub->where('user_id', $user->id)),
        ]);

        return ApiResponse::success(new CategoryResource($category), 'Detail kategori berhasil diambil.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validated();
        if (array_key_exists('slug', $validated) && empty($validated['slug'])) {
            unset($validated['slug']);
        }

        $category->update($validated);

        return ApiResponse::success(new CategoryResource($category->fresh()->loadCount('items')), 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): JsonResponse
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return ApiResponse::success(null, 'Kategori berhasil dihapus.');
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
