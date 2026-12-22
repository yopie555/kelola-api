@extends('layouts.admin')

@section('title', 'Manajemen Data Utama')
@section('page-title', 'Manajemen Data Utama')
@section('page-subtitle', 'Kelola item, lampiran media, dan perubahan yang disinkronkan ke mobile')

@section('content')
<div class="flex flex-col gap-5">
    <!-- Filter & Action Bar -->
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-4 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <search class="flex-1">
                <form method="GET" action="{{ route('admin.items.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="search"
                           name="q"
                           value="{{ $filters['q'] }}"
                           placeholder="Cari kode atau nama data..."
                           aria-label="Cari kode atau nama data"
                           class="min-h-[42px] w-full rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b] placeholder:text-[#52525b]/70 sm:w-64">

                    <select name="category_id" aria-label="Filter kategori" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b]">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="stock_status" aria-label="Filter status stok" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b]">
                        <option value="">Semua Status</option>
                        <option value="available" @selected($filters['stock_status'] === 'available')>Tersedia</option>
                        <option value="low_stock" @selected($filters['stock_status'] === 'low_stock')>Stok Menipis</option>
                        <option value="out_of_stock" @selected($filters['stock_status'] === 'out_of_stock')>Habis</option>
                    </select>

                    <button type="submit" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-white px-4 text-sm font-semibold text-[#18181b] transition hover:bg-[#f3f1ec]">
                        Terapkan
                    </button>
                    @if ($filters['q'] !== '' || $filters['category_id'] > 0 || $filters['stock_status'] !== '')
                        <a href="{{ route('admin.items.index') }}" class="text-xs font-semibold text-[#52525b] hover:text-[#18181b]">Reset</a>
                    @endif
                </form>
            </search>

            <button type="button"
                    data-open-dialog="item-create-dialog"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center gap-2 rounded-[24px] bg-[#0f5132] px-5 text-sm font-semibold text-white transition hover:bg-[#0c4228]">
                <span>+ Tambah Data</span>
            </button>
        </div>
    </section>

    <!-- Data Table -->
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)] overflow-hidden">
        <div tabindex="0" role="region" aria-label="Tabel data utama" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Data</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Media</th>
                        <th class="px-5 py-3.5">Stok</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Diperbarui</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($items as $item)
                        @php
                            $stockStatus = $item->stockStatus();
                            $firstMedia = $item->media->first();
                            $editPayload = json_encode([
                                'code' => $item->code,
                                'name' => $item->name,
                                'category_id' => $item->category_id,
                                'quantity' => $item->quantity,
                                'min_stock' => $item->min_stock ?? 5,
                                'unit' => $item->unit,
                                'price' => $item->price,
                                'status' => $item->status?->value ?? 'active',
                                'location' => $item->metadata['location'] ?? '',
                                'condition' => $item->metadata['condition'] ?? '',
                                'description' => $item->description,
                            ]);
                        @endphp
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-[#52525b]">
                                {{ $item->code ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#18181b]">{{ $item->name }}</p>
                                @if (! empty($item->metadata['location']))
                                    <p class="text-xs text-[#52525b]">{{ $item->metadata['location'] }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-[#52525b]">
                                {{ $item->category?->name ?? 'Tanpa Kategori' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#52525b]">
                                @if ($firstMedia)
                                    <a href="{{ $firstMedia->url() }}" target="_blank" rel="noopener" class="font-medium text-[#0f5132] hover:underline">
                                        {{ \Illuminate\Support\Str::limit($firstMedia->original_name, 18) }}
                                    </a>
                                @else
                                    <span class="text-[#52525b]/70">Tidak ada</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#18181b]">
                                {{ $item->quantity }} {{ $item->unit }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($stockStatus === \App\Enums\StockStatus::Available)
                                    <span class="inline-flex rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#14532d]">Tersedia</span>
                                @elseif ($stockStatus === \App\Enums\StockStatus::LowStock)
                                    <span class="inline-flex rounded-full bg-[#fef3c7] px-2.5 py-1 text-xs font-semibold text-[#78350f]">Stok Menipis</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#fee2e2] px-2.5 py-1 text-xs font-semibold text-[#7f1d1d]">Habis</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#52525b]">
                                {{ $item->updated_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            data-edit-target="item-edit-dialog"
                                            data-action="{{ route('admin.items.update', $item) }}"
                                            data-payload="{{ $editPayload }}"
                                            class="rounded-full border border-[#e2dfd7] px-3 py-1 text-xs font-semibold text-[#18181b] transition hover:bg-[#f3f1ec]">
                                        Edit
                                    </button>
                                    <button type="button"
                                            data-edit-target="item-delete-dialog"
                                            data-action="{{ route('admin.items.destroy', $item) }}"
                                            data-label="{{ $item->name }}"
                                            class="rounded-full border border-[#fee2e2] bg-[#fee2e2]/60 px-3 py-1 text-xs font-semibold text-[#b91c1c] transition hover:bg-[#fee2e2]">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-[#52525b]">
                                Tidak ada data yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ number_format($items->total()) }} data</p>
                <div>{{ $items->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
<!-- Create Item Modal -->
<dialog id="item-create-dialog" closedby="any" aria-labelledby="item-create-title" class="w-full max-w-xl rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="item-create-title" class="font-display text-lg font-semibold text-[#18181b]">Tambah Data Baru</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.items.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="create-item-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Item *</label>
                <input id="create-item-name" name="name" type="text" required autofocus class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-code" class="mb-1 block text-xs font-semibold text-[#18181b]">Kode / SKU</label>
                <input id="create-item-code" name="code" type="text" placeholder="INV-2026-001" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 font-mono text-sm">
            </div>
            <div>
                <label for="create-item-category" class="mb-1 block text-xs font-semibold text-[#18181b]">Kategori</label>
                <select id="create-item-category" name="category_id" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="create-item-status" class="mb-1 block text-xs font-semibold text-[#18181b]">Status Publikasi *</label>
                <select id="create-item-status" name="status" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                    <option value="active">Aktif</option>
                    <option value="draft">Draft</option>
                    <option value="archived">Arsip</option>
                </select>
            </div>
            <div>
                <label for="create-item-qty" class="mb-1 block text-xs font-semibold text-[#18181b]">Jumlah Stok *</label>
                <input id="create-item-qty" name="quantity" type="number" min="0" value="1" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-min" class="mb-1 block text-xs font-semibold text-[#18181b]">Batas Stok Menipis *</label>
                <input id="create-item-min" name="min_stock" type="number" min="0" value="5" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-unit" class="mb-1 block text-xs font-semibold text-[#18181b]">Satuan *</label>
                <input id="create-item-unit" name="unit" type="text" value="unit" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-price" class="mb-1 block text-xs font-semibold text-[#18181b]">Harga (Rp)</label>
                <input id="create-item-price" name="price" type="number" min="0" step="0.01" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-location" class="mb-1 block text-xs font-semibold text-[#18181b]">Lokasi Penyimpanan</label>
                <input id="create-item-location" name="location" type="text" placeholder="Gudang Utama Lt. 2" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="create-item-condition" class="mb-1 block text-xs font-semibold text-[#18181b]">Kondisi</label>
                <input id="create-item-condition" name="condition" type="text" placeholder="Baik / Layak Pakai" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="create-item-desc" class="mb-1 block text-xs font-semibold text-[#18181b]">Catatan / Deskripsi</label>
            <textarea id="create-item-desc" name="description" rows="2" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm"></textarea>
        </div>

        <div>
            <label for="create-item-attachment" class="mb-1 block text-xs font-semibold text-[#18181b]">Lampiran Foto / Dokumen</label>
            <input id="create-item-attachment" name="attachment" type="file" class="w-full rounded-xl border border-dashed border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-xs text-[#52525b]">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b] hover:bg-[#f3f1ec]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan Data</button>
        </div>
    </form>
</dialog>

<!-- Edit Item Modal -->
<dialog id="item-edit-dialog" closedby="any" aria-labelledby="item-edit-title" class="w-full max-w-xl rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="item-edit-title" class="font-display text-lg font-semibold text-[#18181b]">Edit Data Item</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="#" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="edit-item-name" class="mb-1 block text-xs font-semibold text-[#18181b]">Nama Item *</label>
                <input id="edit-item-name" name="name" type="text" required autofocus class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-code" class="mb-1 block text-xs font-semibold text-[#18181b]">Kode / SKU</label>
                <input id="edit-item-code" name="code" type="text" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 font-mono text-sm">
            </div>
            <div>
                <label for="edit-item-category" class="mb-1 block text-xs font-semibold text-[#18181b]">Kategori</label>
                <select id="edit-item-category" name="category_id" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-item-status" class="mb-1 block text-xs font-semibold text-[#18181b]">Status Publikasi *</label>
                <select id="edit-item-status" name="status" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                    <option value="active">Aktif</option>
                    <option value="draft">Draft</option>
                    <option value="archived">Arsip</option>
                </select>
            </div>
            <div>
                <label for="edit-item-qty" class="mb-1 block text-xs font-semibold text-[#18181b]">Jumlah Stok *</label>
                <input id="edit-item-qty" name="quantity" type="number" min="0" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-min" class="mb-1 block text-xs font-semibold text-[#18181b]">Batas Stok Menipis *</label>
                <input id="edit-item-min" name="min_stock" type="number" min="0" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-unit" class="mb-1 block text-xs font-semibold text-[#18181b]">Satuan *</label>
                <input id="edit-item-unit" name="unit" type="text" required class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-price" class="mb-1 block text-xs font-semibold text-[#18181b]">Harga (Rp)</label>
                <input id="edit-item-price" name="price" type="number" min="0" step="0.01" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-location" class="mb-1 block text-xs font-semibold text-[#18181b]">Lokasi Penyimpanan</label>
                <input id="edit-item-location" name="location" type="text" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="edit-item-condition" class="mb-1 block text-xs font-semibold text-[#18181b]">Kondisi</label>
                <input id="edit-item-condition" name="condition" type="text" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="edit-item-desc" class="mb-1 block text-xs font-semibold text-[#18181b]">Catatan / Deskripsi</label>
            <textarea id="edit-item-desc" name="description" rows="2" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm"></textarea>
        </div>

        <div>
            <label for="edit-item-attachment" class="mb-1 block text-xs font-semibold text-[#18181b]">Tambah Lampiran Baru (Opsional)</label>
            <input id="edit-item-attachment" name="attachment" type="file" class="w-full rounded-xl border border-dashed border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-xs text-[#52525b]">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b] hover:bg-[#f3f1ec]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<!-- Delete Item Confirmation Modal -->
<dialog id="item-delete-dialog" closedby="any" aria-labelledby="item-delete-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <h1 id="item-delete-title" class="font-display text-lg font-semibold text-[#18181b]">Hapus Data Item?</h1>
    <p class="mt-2 text-sm text-[#52525b]">
        Anda akan menghapus item <strong data-delete-label class="text-[#18181b]"></strong>. Perubahan ini akan ikut disinkronkan ke perangkat mobile.
    </p>
    <form method="POST" action="#" class="mt-5 flex justify-end gap-2">
        @csrf
        @method('DELETE')
        <button type="button" data-close-dialog autofocus class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#18181b] hover:bg-[#f3f1ec]">Batal</button>
        <button type="submit" class="rounded-full bg-[#b91c1c] px-5 py-2 text-sm font-semibold text-white hover:bg-[#991b1b]">Ya, Hapus</button>
    </form>
</dialog>
@endpush
