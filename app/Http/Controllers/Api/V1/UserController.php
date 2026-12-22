<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('q')->toString());
        $role = trim($request->string('role')->toString());

        $query = User::query()
            ->with('roles')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($role !== '', function ($q) use ($role): void {
                $q->whereHas('roles', fn ($r) => $r->where('name', $role));
            })
            ->when($request->has('is_active'), function ($q) use ($request): void {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->latest('id');

        $users = $query->paginate($perPage);

        return ApiResponse::paginated(UserResource::collection($users), 'Daftar pengguna berhasil diambil.');
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $roles = $validated['roles'] ?? [RoleName::User->value];
            $user->syncRoles($roles);

            return $user->load('roles');
        });

        return ApiResponse::success(new UserResource($user), 'Pengguna berhasil dibuat.', 201);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return ApiResponse::success(new UserResource($user->load('roles')), 'Detail pengguna berhasil diambil.');
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();
        $actor = $request->user();

        if ($actor->id === $user->id) {
            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => ['Anda tidak dapat menonaktifkan akun Anda sendiri.'],
                ]);
            }

            if (array_key_exists('roles', $validated) && ! in_array(RoleName::Admin->value, $validated['roles'], true)) {
                throw ValidationException::withMessages([
                    'roles' => ['Anda tidak dapat mencabut role admin dari akun Anda sendiri.'],
                ]);
            }
        }

        DB::transaction(function () use ($user, $validated): void {
            $attributes = collect($validated)->only(['name', 'email', 'phone', 'is_active'])->all();

            if (! empty($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            if ($attributes !== []) {
                $user->update($attributes);
            }

            if (array_key_exists('roles', $validated)) {
                $user->syncRoles($validated['roles']);
            }

            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                $user->tokens()->delete();
            }
        });

        return ApiResponse::success(new UserResource($user->fresh('roles')), 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user->update(['is_active' => false]);
            $user->tokens()->delete();
            $user->delete();
        });

        return ApiResponse::success(null, 'Pengguna berhasil dinonaktifkan dan dihapus.');
    }
}
