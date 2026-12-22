@extends('layouts.admin')

@section('title', 'Manajemen Kategori')
@section('page-title', 'Manajemen Kategori')
@section('page-subtitle', 'Pengelompokan data utama agar mudah difilter di mobile dan web')

@section('content')
<div class="flex flex-col gap-5">
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-4 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <search class="flex-1">
                <form method="GET" action="{{ route('admin.categories.index') }}" class="flex items-center gap-2.5">
                    <input type="search"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari nama atau deskripsi kategori..."
                           aria-label="Cari kategori"
                           class="min-h-[42px] w-full rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b] sm:w-72">
                    <button type="submit" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-white px-4 text-sm font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                        Cari
                    </button>
                </form>
            </search>

            <button type="button"
                    data-open-dialog="category-create-dialog"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-[24px] bg-[#0f5132] px-5 text-sm font-semibold text-white hover:bg-[#0c4228]">
                + Tambah Kategori
            </button>
        </div>
    </section>

    <section class="overflow-hidden rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div tabindex="0" role="region" aria-label="Tabel kategori" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Nama Kategori</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5">Jumlah Item</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($categories as $category)
                        @php
                            $editPayload = json_encode([
                                'name' => $category->name,
                                'slug' => $category->slug,
                                'description' => $category->description,
                                'is_active' => $category->is_active,
                            ]);
                        @endphp
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <p class="font-semibold text-[#18181b]">{{ $category->name }}</p>
                                <p class="font-mono text-[11px] text-[#52525b]">{{ $category->slug }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-[#52525b]">
                                {{ $category->description ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-display font-semibold text-[#18181b]">
                                {{ number_format($category->items_count) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($category->is_active)
                                    <span class="inline-flex rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#14532d]">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#fee2e2] px-2.5 py-1 text-xs font-semibold text-[#7f1d1d]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            data-edit-target="category-edit-dialog"
                                            data-action="{{ route('admin.categories.update', $category) }}"
                                            data-payload="{{ $editPayload }}"
                                            class="rounded-full border border-[#e2dfd7] px-3 py-1 text-xs font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                                        Edit
                                    </button>
                                    <button type="button"
                                            data-edit-target="category-delete-dialog"
                                            data-action="{{ route('admin.categories.destroy', $category) }}"
                                            data-label="{{ $category->name }}"
                                            class="rounded-full border border-[#fee2e2] bg-[#fee2e2]/60 px-3 py-1 text-xs font-semibold text-[#b91c1c] hover:bg-[#fee2e2]">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-[#52525b]">Belum ada kategori.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->total() > 0)
            <div class="flex items-center justify-between border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $categories->firstItem() }}–{{ $categories->lastItem() }} dari {{ $categories->total() }} kategori</p>
                <div>{{ $categories->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
<dialog id="category-create-dialog" closedby="any" aria-labelledby="cat-create-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="cat-create-title" class="font-display text-lg font-semibold text-[#18181b]">Tambah Kategori</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 flex flex-col gap-3.5">
        @csrf
        <div>
            <label for="create-cat-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Kategori *</label>
            <input id="create-cat-name" name="name" type="text" required autofocus class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="create-cat-desc" class="mb-1 block text-xs font-semibold text-[#18181b]">Deskripsi</label>
            <textarea id="create-cat-desc" name="description" rows="2" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm"></textarea>
        </div>
        <label class="flex items-center gap-2 text-xs text-[#18181b]">
            <input type="checkbox" name="is_active" value="1" checked class="size-4 accent-[#0f5132]">
            <span>Kategori aktif</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="category-edit-dialog" closedby="any" aria-labelledby="cat-edit-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="cat-edit-title" class="font-display text-lg font-semibold text-[#18181b]">Edit Kategori</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="#" class="mt-4 flex flex-col gap-3.5">
        @csrf
        @method('PUT')
        <div>
            <label for="edit-cat-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Kategori *</label>
            <input id="edit-cat-name" name="name" type="text" required autofocus class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="edit-cat-slug" class="mb-1 block text-xs font-semibold text-[#18181b]">Slug</label>
            <input id="edit-cat-slug" name="slug" type="text" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 font-mono text-sm">
        </div>
        <div>
            <label for="edit-cat-desc" class="mb-1 block text-xs font-semibold text-[#18181b]">Deskripsi</label>
            <textarea id="edit-cat-desc" name="description" rows="2" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm"></textarea>
        </div>
        <label class="flex items-center gap-2 text-xs text-[#18181b]">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-[#0f5132]">
            <span>Kategori aktif</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="category-delete-dialog" closedby="any" aria-labelledby="cat-delete-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <h1 id="cat-delete-title" class="font-display text-lg font-semibold text-[#18181b]">Hapus Kategori?</h1>
    <p class="mt-2 text-sm text-[#52525b]">
        Anda akan menghapus kategori <strong data-delete-label class="text-[#18181b]"></strong>.
    </p>
    <form method="POST" action="#" class="mt-5 flex justify-end gap-2">
        @csrf
        @method('DELETE')
        <button type="button" data-close-dialog autofocus class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#18181b]">Batal</button>
        <button type="submit" class="rounded-full bg-[#b91c1c] px-5 py-2 text-sm font-semibold text-white hover:bg-[#991b1b]">Ya, Hapus</button>
    </form>
</dialog>
@endpush
