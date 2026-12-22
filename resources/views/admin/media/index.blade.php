@extends('layouts.admin')

@section('title', 'Manajemen Media')
@section('page-title', 'Manajemen Media')
@section('page-subtitle', 'Daftar file dan gambar yang diunggah dari mobile maupun web')

@section('content')
<div class="flex flex-col gap-5">
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-4 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <search>
                    <form method="GET" action="{{ route('admin.media.index') }}" class="flex items-center gap-2.5">
                        <input type="search"
                               name="q"
                               value="{{ $search }}"
                               placeholder="Cari nama atau tipe file..."
                               aria-label="Cari media"
                               class="min-h-[42px] w-full rounded-[24px] border border-[#e2dfd7] bg-[#f8f7f4] px-4 text-sm text-[#18181b] sm:w-64">
                        <button type="submit" class="min-h-[42px] rounded-[24px] border border-[#e2dfd7] bg-white px-4 text-sm font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                            Cari
                        </button>
                    </form>
                </search>

                <span class="rounded-full bg-[#f3f1ec] px-3.5 py-1.5 text-xs font-semibold text-[#52525b]">
                    {{ number_format($summary['total_files']) }} file &bull; {{ $summary['total_size_mb'] }} MB terpakai
                </span>
            </div>

            <button type="button"
                    data-open-dialog="media-upload-dialog"
                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center rounded-[24px] bg-[#0f5132] px-5 text-sm font-semibold text-white hover:bg-[#0c4228]">
                + Unggah File
            </button>
        </div>
    </section>

    <section class="overflow-hidden rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div tabindex="0" role="region" aria-label="Tabel media" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Preview</th>
                        <th class="px-5 py-3.5">Nama File</th>
                        <th class="px-5 py-3.5">Pemilik</th>
                        <th class="px-5 py-3.5">Tanggal Unggah</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($media as $file)
                        @php
                            $isImage = str_starts_with($file->mime_type, 'image/');
                            $sizeFormatted = $file->size >= 1048576
                                ? round($file->size / 1048576, 2).' MB'
                                : round($file->size / 1024, 1).' KB';
                            $ext = strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE');
                        @endphp
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="px-5 py-3.5">
                                @if ($isImage)
                                    <img src="{{ $file->url() }}"
                                         alt="{{ $file->original_name }}"
                                         class="size-11 rounded-xl border border-[#e2dfd7] object-cover bg-[#f3f1ec]">
                                @else
                                    <span class="flex size-11 items-center justify-center rounded-xl border border-[#e2dfd7] bg-[#f3f1ec] font-mono text-[11px] font-semibold text-[#0f5132]">
                                        {{ $ext }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ $file->url() }}" target="_blank" rel="noopener" class="font-semibold text-[#18181b] hover:text-[#0f5132] hover:underline">
                                    {{ $file->original_name }}
                                </a>
                                <p class="text-xs text-[#52525b]">{{ $ext }} &bull; {{ $sizeFormatted }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-[#52525b]">
                                {{ $file->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#52525b]">
                                {{ $file->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ $file->url() }}" target="_blank" rel="noopener" class="rounded-full border border-[#e2dfd7] px-3 py-1 text-xs font-semibold text-[#18181b] hover:bg-[#f3f1ec]">
                                        Buka
                                    </a>
                                    <button type="button"
                                            data-edit-target="media-delete-dialog"
                                            data-action="{{ route('admin.media.destroy', $file) }}"
                                            data-label="{{ $file->original_name }}"
                                            class="rounded-full border border-[#fee2e2] bg-[#fee2e2]/60 px-3 py-1 text-xs font-semibold text-[#b91c1c] hover:bg-[#fee2e2]">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-[#52525b]">Belum ada media yang diunggah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($media->total() > 0)
            <div class="flex items-center justify-between border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $media->firstItem() }}–{{ $media->lastItem() }} dari {{ $media->total() }} file</p>
                <div>{{ $media->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
<dialog id="media-upload-dialog" closedby="any" aria-labelledby="media-upload-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <div class="flex items-center justify-between pb-4 border-b border-[#e2dfd7]/70">
        <h1 id="media-upload-title" class="font-display text-lg font-semibold text-[#18181b]">Unggah File Baru</h1>
        <button type="button" data-close-dialog aria-label="Tutup dialog" class="rounded-full p-1.5 text-[#52525b] hover:bg-[#f3f1ec]">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3.5">
        @csrf
        <div>
            <label for="upload-media-file" class="mb-1 block text-xs font-semibold text-[#18181b]">Pilih File *</label>
            <input id="upload-media-file" name="file" type="file" required autofocus class="w-full rounded-xl border border-dashed border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 text-xs text-[#52525b]">
            <p class="mt-1 text-[11px] text-[#52525b]">JPG, PNG, WEBP, PDF, DOCX, XLSX (Maks 10 MB)</p>
        </div>
        <div>
            <label for="upload-media-item" class="mb-1 block text-xs font-semibold text-[#18181b]">Tautkan ke Item (Opsional)</label>
            <select id="upload-media-item" name="item_id" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
                <option value="">Tidak ditautkan</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->code ? $item->code.' — ' : '' }}{{ $item->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="upload-media-collection" class="mb-1 block text-xs font-semibold text-[#18181b]">Koleksi</label>
            <input id="upload-media-collection" name="collection" type="text" value="default" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2 text-sm">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" data-close-dialog class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#52525b]">Batal</button>
            <button type="submit" class="rounded-full bg-[#0f5132] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0c4228]">Unggah</button>
        </div>
    </form>
</dialog>

<dialog id="media-delete-dialog" closedby="any" aria-labelledby="media-delete-title" class="w-full max-w-md rounded-[16px] border border-[#e2dfd7] bg-white p-6 shadow-xl">
    <h1 id="media-delete-title" class="font-display text-lg font-semibold text-[#18181b]">Hapus File?</h1>
    <p class="mt-2 text-sm text-[#52525b]">
        File <strong data-delete-label class="text-[#18181b]"></strong> akan dihapus permanen dari storage dan database.
    </p>
    <form method="POST" action="#" class="mt-5 flex justify-end gap-2">
        @csrf
        @method('DELETE')
        <button type="button" data-close-dialog autofocus class="rounded-full border border-[#e2dfd7] px-4 py-2 text-sm font-semibold text-[#18181b]">Batal</button>
        <button type="submit" class="rounded-full bg-[#b91c1c] px-5 py-2 text-sm font-semibold text-white hover:bg-[#991b1b]">Ya, Hapus</button>
    </form>
</dialog>
@endpush
