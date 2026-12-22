<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Media\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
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

        return ApiResponse::success(new MediaResource($media), 'File berhasil diunggah.', 201);
    }

    public function show(Media $media): JsonResponse
    {
        Gate::authorize('view', $media);

        return ApiResponse::success(new MediaResource($media), 'Detail media berhasil diambil.');
    }

    public function destroy(Media $media): JsonResponse
    {
        Gate::authorize('delete', $media);

        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }

        $media->delete();

        return ApiResponse::success(null, 'File berhasil dihapus.');
    }
}
