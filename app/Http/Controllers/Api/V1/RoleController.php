<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $roles = Role::query()->orderBy('id')->get();

        return ApiResponse::success(RoleResource::collection($roles), 'Daftar role berhasil diambil.');
    }
}
