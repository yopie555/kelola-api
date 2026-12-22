@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('page-title', 'Manajemen Pengguna')
@section('page-subtitle', 'Kelola akun admin web dan pengguna aplikasi mobile Android')

@section('content')
<div class="flex flex-col gap-5">
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-4 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <search class="flex-1">
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="search"
                           name="q"
                           value="{{ $filters['q'] }}"
                           placeholder="Cari nama atau email pengguna..."
                           aria-label="Cari nama atau email pengguna"
                           class="min-h-[42px] w-full rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b] sm:w-64">

                    <select name="role" aria-label="Filter role" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b]">
                        <option value="">Semua Role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected($filters['role'] === $role->name)>{{ $role->display_name }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-white px-4 text-sm font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                        Filter
                    </button>
                    @if ($filters['q'] !== '' || $filters['role'] !== '')
                        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-[#52525b] hover:text-[#18181b]">Reset</a>
                    @endif
                </form>
            </search>

            <button type="button"
                    data-open-dialog="user-create-dialog"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-[24px] bg-[#0f5132] px-5 text-sm font-semibold text-white transition hover:bg-[#0c4228]">
                + Tambah Pengguna
            </button>
        </div>
    </section>

    <section class="overflow-hidden rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div tabindex="0" role="region" aria-label="Tabel daftar pengguna" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($users as $user)
                        @php
                            $userInitials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                            $primaryRole = $user->roles->first()?->name ?? 'user';
                            $editPayload = json_encode([
                                'name' => $user->name,
                                'email' => $user->email,
                                'phone' => $user->phone,
                                'role' => $primaryRole,
                                'is_active' => $user->is_active,
                            ]);
                        @endphp
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#e4efe9] text-xs font-semibold text-[#0f5132]">
                                        {{ $userInitials }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-[#18181b]">{{ $user->name }}</p>
                                        @if ($user->phone)
                                            <p class="text-xs text-[#52525b]">{{ $user->phone }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-[#52525b]">{{ $user->email }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($primaryRole === 'admin')
                                    <span class="inline-flex rounded-full bg-[#e4efe9] px-2.5 py-1 text-xs font-semibold text-[#0f5132]">Super Admin</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#e0f2fe] px-2.5 py-1 text-xs font-semibold text-[#0c4a6e]">Staff Mobile</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($user->is_active)
                                    <span class="inline-flex rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#14532d]">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#fee2e2] px-2.5 py-1 text-xs font-semibold text-[#7f1d1d]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            data-edit-target="user-edit-dialog"
                                            data-action="{{ route('admin.users.update', $user) }}"
                                            data-payload="{{ $editPayload }}"
                                            class="rounded-full border border-[#e2dfd7] px-3 py-1 text-xs font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                                        Edit
                                    </button>
                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    @class([
                                                        'rounded-full px-3 py-1 text-xs font-semibold transition',
                                                        'border border-[#fef3c7] bg-[#fef3c7] text-[#78350f] hover:bg-[#fde68a]' => $user->is_active,
                                                        'border border-[#dcfce7] bg-[#dcfce7] text-[#14532d] hover:bg-[#bbf7d0]' => ! $user->is_active,
                                                    ])>
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-[#52525b]">Belum ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ number_format($users->total()) }} pengguna</p>
                <div>{{ $users->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
<dialog id="user-create-dialog" closedby="any" aria-labelledby="user-create-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="user-create-title" class="font-display text-lg font-semibold text-[#18181b]">Tambah Pengguna Baru</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 flex flex-col gap-3.5">
        @csrf
        <div>
            <label for="create-user-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Lengkap *</label>
            <input id="create-user-name" name="name" type="text" required autofocus autocomplete="name" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="create-user-email" class="mb-1 block text-xs font-semibold text-[#18181b]">Email *</label>
            <input id="create-user-email" name="email" type="email" required autocomplete="email" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="create-user-phone" class="mb-1 block text-xs font-semibold text-[#18181b]">Nomor HP</label>
            <input id="create-user-phone" name="phone" type="tel" autocomplete="tel" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="create-user-password" class="mb-1 block text-xs font-semibold text-[#18181b]">Kata Sandi *</label>
            <input id="create-user-password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="create-user-role" class="mb-1 block text-xs font-semibold text-[#18181b]">Role *</label>
            <select id="create-user-role" name="role" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                @foreach ($roles as $role)
                    <option value="{{ $role->name }}">{{ $role->display_name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-xs text-[#18181b]">
            <input type="checkbox" name="is_active" value="1" checked class="size-4 accent-[#0f5132]">
            <span>Aktifkan akun segera</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="user-edit-dialog" closedby="any" aria-labelledby="user-edit-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="user-edit-title" class="font-display text-lg font-semibold text-[#18181b]">Edit Pengguna</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="#" class="mt-4 flex flex-col gap-3.5">
        @csrf
        @method('PUT')
        <div>
            <label for="edit-user-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Lengkap *</label>
            <input id="edit-user-name" name="name" type="text" required autofocus class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="edit-user-email" class="mb-1 block text-xs font-semibold text-[#18181b]">Email *</label>
            <input id="edit-user-email" name="email" type="email" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="edit-user-phone" class="mb-1 block text-xs font-semibold text-[#18181b]">Nomor HP</label>
            <input id="edit-user-phone" name="phone" type="tel" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="edit-user-password" class="mb-1 block text-xs font-semibold text-[#18181b]">Kata Sandi Baru (Opsional)</label>
            <input id="edit-user-password" name="password" type="password" autocomplete="new-password" placeholder="Biarkan kosong jika tidak diubah" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="edit-user-role" class="mb-1 block text-xs font-semibold text-[#18181b]">Role *</label>
            <select id="edit-user-role" name="role" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                @foreach ($roles as $role)
                    <option value="{{ $role->name }}">{{ $role->display_name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-xs text-[#18181b]">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-[#0f5132]">
            <span>Akun aktif</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endpush
