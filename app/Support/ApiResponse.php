<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\AbstractPaginator;

class ApiResponse
{
    /**
     * Return a standardized success JSON response.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function success(
        mixed $data = null,
        string $message = 'Berhasil',
        int $status = 200,
        array $extra = [],
    ): JsonResponse {
        if ($data instanceof AnonymousResourceCollection && $data->resource instanceof AbstractPaginator) {
            return self::paginated($data, $message, $status, $extra);
        }

        if ($data instanceof AbstractPaginator) {
            return self::paginated($data, $message, $status, $extra);
        }

        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        return response()->json(array_merge($payload, $extra), $status);
    }

    /**
     * Return a standardized paginated JSON response.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function paginated(
        AnonymousResourceCollection|AbstractPaginator $paginatorOrCollection,
        string $message = 'Data berhasil diambil',
        int $status = 200,
        array $extra = [],
    ): JsonResponse {
        $paginator = $paginatorOrCollection instanceof AnonymousResourceCollection
            ? $paginatorOrCollection->resource
            : $paginatorOrCollection;

        $items = $paginatorOrCollection instanceof AnonymousResourceCollection
            ? $paginatorOrCollection->resolve(request())
            : $paginator->items();

        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => method_exists($paginator, 'lastPage') ? $paginator->lastPage() : null,
                'per_page' => $paginator->perPage(),
                'total' => method_exists($paginator, 'total') ? $paginator->total() : count($items),
            ],
            'links' => [
                'first' => method_exists($paginator, 'url') ? $paginator->url(1) : null,
                'last' => method_exists($paginator, 'lastPage') && method_exists($paginator, 'url')
                    ? $paginator->url($paginator->lastPage())
                    : null,
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];

        return response()->json(array_merge($payload, $extra), $status);
    }

    /**
     * Return a standardized error JSON response.
     *
     * @param  array<string, mixed>|null  $errors
     */
    public static function error(
        string $message = 'Terjadi kesalahan',
        int $status = 400,
        ?array $errors = null,
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
