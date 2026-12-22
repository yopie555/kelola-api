<?php

namespace App\Http\Controllers\Web;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Media;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $categoryId = $request->integer('category_id');
        $stockStatus = trim($request->string('stock_status')->toString());

        $items = Item::query()
            ->with(['category', 'user', 'media'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($stockStatus !== '', fn ($q) => $q->whereStockStatus($stockStatus))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get();

        return view('admin.items.index', [
            'items' => $items,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedMimes = implode(',', config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxSizeKb = (int) config('media.max_size_kb', 10240);

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:64', Rule::unique('items', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:32'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(ItemStatus::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($validated, $request, $user): void {
            $metadata = array_filter([
                'location' => $validated['location'] ?? null,
                'condition' => $validated['condition'] ?? null,
            ], fn (?string $v): bool => $v !== null && $v !== '');

            $item = Item::create([
                'user_id' => $user->id,
                'category_id' => $validated['category_id'] ?? null,
                'code' => $validated['code'] ?: null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'quantity' => $validated['quantity'],
                'min_stock' => $validated['min_stock'],
                'unit' => $validated['unit'],
                'price' => $validated['price'] ?? null,
                'metadata' => $metadata !== [] ? $metadata : null,
            ]);

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $disk = (string) config('media.disk', 'public');
                $storedPath = $file->store('media/'.now()->format('Y/m'), $disk);

                Media::create([
                    'user_id' => $user->id,
                    'mediable_type' => Item::class,
                    'mediable_id' => $item->id,
                    'disk' => $disk,
                    'path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'file_name' => basename($storedPath),
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'size' => (int) $file->getSize(),
                    'collection' => 'attachment',
                ]);
            }

            ActivityLogger::log(
                'item.created',
                sprintf('%s menambahkan %s', $user->name, $item->name),
                $user,
                $item,
                'web',
            );
        });

        return redirect()->route('admin.items.index')->with('status', 'Data item berhasil ditambahkan.');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $allowedMimes = implode(',', config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxSizeKb = (int) config('media.max_size_kb', 10240);

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:64', Rule::unique('items', 'code')->ignore($item)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:32'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(ItemStatus::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($item, $validated, $request, $user): void {
            $metadata = $item->metadata ?? [];
            if (array_key_exists('location', $validated)) {
                $metadata['location'] = $validated['location'];
            }
            if (array_key_exists('condition', $validated)) {
                $metadata['condition'] = $validated['condition'];
            }
            $metadata = array_filter($metadata, fn ($v): bool => $v !== null && $v !== '');

            $item->update([
                'category_id' => $validated['category_id'] ?? null,
                'code' => $validated['code'] ?: null,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'quantity' => $validated['quantity'],
                'min_stock' => $validated['min_stock'],
                'unit' => $validated['unit'],
                'price' => $validated['price'] ?? null,
                'metadata' => $metadata !== [] ? $metadata : null,
            ]);

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $disk = (string) config('media.disk', 'public');
                $storedPath = $file->store('media/'.now()->format('Y/m'), $disk);

                Media::create([
                    'user_id' => $user->id,
                    'mediable_type' => Item::class,
                    'mediable_id' => $item->id,
                    'disk' => $disk,
                    'path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'file_name' => basename($storedPath),
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'size' => (int) $file->getSize(),
                    'collection' => 'attachment',
                ]);
            }

            ActivityLogger::log(
                'item.updated',
                sprintf('%s memperbarui %s', $user->name, $item->name),
                $user,
                $item,
                'web',
            );
        });

        return redirect()->route('admin.items.index')->with('status', 'Data item berhasil diperbarui.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        $itemName = $item->name;
        $user = $request->user();
        $item->delete();

        ActivityLogger::log(
            'item.deleted',
            sprintf('%s menghapus %s', $user->name, $itemName),
            $user,
            source: 'web',
        );

        return redirect()->route('admin.items.index')->with('status', 'Data item berhasil dihapus.');
    }
}
