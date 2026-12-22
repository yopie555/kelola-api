<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Media;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $media = Media::query()
            ->with('user')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('original_name', 'like', '%'.$search.'%')
                        ->orWhere('mime_type', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $totalFiles = Media::query()->count();
        $totalBytes = (int) Media::query()->sum('size');
        $items = Item::query()->orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.media.index', [
            'media' => $media,
            'items' => $items,
            'summary' => [
                'total_files' => $totalFiles,
                'total_size_mb' => round($totalBytes / 1048576, 1),
            ],
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedMimes = implode(',', config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxSizeKb = (int) config('media.max_size_kb', 10240);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
            'item_id' => ['nullable', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'collection' => ['nullable', 'string', 'max:64'],
        ]);

        $file = $request->file('file');
        $disk = (string) config('media.disk', 'public');
        $storedPath = $file->store('media/'.now()->format('Y/m'), $disk);
        $user = $request->user();

        $media = Media::create([
            'user_id' => $user->id,
            'mediable_type' => ! empty($validated['item_id']) ? Item::class : null,
            'mediable_id' => $validated['item_id'] ?? null,
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'file_name' => basename($storedPath),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'collection' => ($validated['collection'] ?? null) ?: 'default',
        ]);

        ActivityLogger::log(
            'media.uploaded',
            sprintf('%s mengunggah %s', $user->name, $media->original_name),
            $user,
            $media,
            'web',
        );

        return redirect()->route('admin.media.index')->with('status', 'File berhasil diunggah.');
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        $fileName = $media->original_name;

        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        ActivityLogger::log(
            'media.deleted',
            sprintf('%s menghapus %s', $request->user()->name, $fileName),
            $request->user(),
            source: 'web',
        );

        return redirect()->route('admin.media.index')->with('status', 'File berhasil dihapus.');
    }
}
