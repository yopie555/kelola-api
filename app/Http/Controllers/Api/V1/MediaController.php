<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Media\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);

        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('q')->toString());
        $typeKey = trim($request->string('mediable_type')->toString());
        $map = config('media.mediable_map', []);

        $query = Media::query()
            ->with('user')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('original_name', 'like', '%'.$search.'%')
                        ->orWhere('file_name', 'like', '%'.$search.'%')
                        ->orWhere('mime_type', 'like', '%'.$search.'%');
                });
            })
            ->when($typeKey !== '' && isset($map[$typeKey]), function ($q) use ($map, $typeKey): void {
                $q->where('mediable_type', $map[$typeKey]);
            })
            ->when($request->filled('mediable_id'), function ($q) use ($request): void {
                $q->where('mediable_id', $request->integer('mediable_id'));
            })
            ->when($request->filled('collection'), function ($q) use ($request): void {
                $q->where('collection', $request->string('collection')->toString());
            })
            ->when($user->isAdmin() && $request->filled('user_id'), function ($q) use ($request): void {
                $q->where('user_id', $request->integer('user_id'));
            })
            ->latest('id');

        $media = $query->paginate($perPage);

        $summaryBase = Media::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isAdmin() && $request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')));

        $summary = [
            'total_files' => (clone $summaryBase)->count(),
            'total_size_bytes' => (int) (clone $summaryBase)->sum('size'),
        ];

        return ApiResponse::paginated(
            MediaResource::collection($media),
            'Daftar media berhasil diambil.',
            200,
            ['summary' => $summary],
        );
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $file = $request->file('file');
        $disk = (string) config('media.disk', 'public');
        $directory = 'media/'.now()->format('Y/m');
        $storedPath = $file->store($directory, $disk);

        $mediableType = null;
        $mediableId = null;

        if ($request->filled('mediable_type')) {
            $map = config('media.mediable_map', []);
            $mediableType = $map[$request->string('mediable_type')->toString()] ?? null;
            $mediableId = $request->integer('mediable_id');
        }

        $media = Media::create([
            'user_id' => $request->user()->id,
            'mediable_type' => $mediableType,
            'mediable_id' => $mediableId,
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'file_name' => basename($storedPath),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'collection' => $request->string('collection', 'default')->toString() ?: 'default',
        ]);

        ActivityLogger::log(
            'media.uploaded',
            sprintf('%s mengunggah file %s', $request->user()->name, $media->original_name),
            $request->user(),
            $media,
        );

        $media->load('user');

        return ApiResponse::success(new MediaResource($media), 'File berhasil diunggah.', 201);
    }

    public function show(Media $media): JsonResponse
    {
        Gate::authorize('view', $media);

        $media->load('user');

        return ApiResponse::success(new MediaResource($media), 'Detail media berhasil diambil.');
    }

    public function destroy(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('delete', $media);

        $fileName = $media->original_name;

        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        ActivityLogger::log(
            'media.deleted',
            sprintf('%s menghapus file %s', $request->user()->name, $fileName),
            $request->user(),
        );

        return ApiResponse::success(null, 'File berhasil dihapus.');
    }
}
