<?php

namespace App\Http\Controllers\Web;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $roleFilter = trim($request->string('role')->toString());

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($roleFilter !== '', function ($q) use ($roleFilter): void {
                $q->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::query()->orderBy('id')->get();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => [
                'q' => $search,
                'role' => $roleFilter,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([$validated['role']]);
        });

        return redirect()->route('admin.users.index')->with('status', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $actor = $request->user();
        $isActive = $request->boolean('is_active');

        if ($actor->id === $user->id) {
            if (! $isActive) {
                return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
            if ($validated['role'] !== RoleName::Admin->value) {
                return back()->withErrors(['user' => 'Anda tidak dapat mengubah role akun Anda sendiri menjadi non-admin.']);
            }
        }

        DB::transaction(function () use ($user, $validated, $isActive): void {
            $attrs = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $isActive,
            ];

            if (! empty($validated['password'])) {
                $attrs['password'] = $validated['password'];
            }

            $user->update($attrs);
            $user->syncRoles([$validated['role']]);

            if (! $isActive) {
                $user->tokens()->delete();
            }
        });

        return redirect()->route('admin.users.index')->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $nextState = ! $user->is_active;
        $user->update(['is_active' => $nextState]);

        if (! $nextState) {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.users.index')->with(
            'status',
            $nextState ? "Akun {$user->name} diaktifkan kembali." : "Akun {$user->name} dinonaktifkan dan tokennya dicabut.",
        );
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        DB::transaction(function () use ($user): void {
            $user->update(['is_active' => false]);
            $user->tokens()->delete();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('status', 'Pengguna berhasil dihapus.');
    }
}
