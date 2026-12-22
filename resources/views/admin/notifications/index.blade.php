@extends('layouts.admin')

@section('title', 'Manajemen Notifikasi')
@section('page-title', 'Manajemen Notifikasi')
@section('page-subtitle', 'Kirim pengumuman ke perangkat mobile Android dan pantau riwayat pengiriman')

@section('content')
<div class="flex flex-col gap-6">
    <!-- Compose Notification Card -->
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-6 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[#e2dfd7]/70">
            <h2 class="font-display text-base font-semibold text-[#18181b]">Buat Notifikasi Baru</h2>
            <span class="rounded-full bg-[#e4efe9] px-3 py-1 text-xs font-semibold text-[#0f5132]">
                {{ number_format($registeredDevices) }} perangkat FCM terdaftar
            </span>
        </div>

        <form method="POST" action="{{ route('admin.notifications.store') }}" class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
            @csrf
            <div>
                <label for="notification-target-mode" class="mb-1 block text-xs font-semibold text-[#18181b]">Target Penerima *</label>
                <select id="notification-target-mode" name="target_mode" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 text-sm">
                    <option value="broadcast">Semua Pengguna Aktif ({{ $registeredDevices }} perangkat)</option>
                    <option value="role_user">Hanya Staff Mobile (Role User)</option>
                    <option value="single_user">Pengguna Tertentu</option>
                </select>
            </div>

            <div id="notification-single-user-wrap" class="hidden">
                <label for="notification-user-id" class="mb-1 block text-xs font-semibold text-[#18181b]">Pilih Pengguna *</label>
                <select id="notification-user-id" name="user_id" class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 text-sm">
                    <option value="">-- Pilih Pengguna --</option>
                    @foreach ($activeUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="notification-title" class="mb-1 block text-xs font-semibold text-[#18181b]">Judul Notifikasi *</label>
                <input id="notification-title"
                       name="title"
                       type="text"
                       required
                       value="{{ old('title') }}"
                       placeholder="Contoh: Pembaruan Stok Gudang Utama"
                       class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="notification-screen" class="mb-1 block text-xs font-semibold text-[#18181b]">Konteks Layar Mobile (Opsional)</label>
                <input id="notification-screen"
                       name="screen"
                       type="text"
                       value="{{ old('screen') }}"
                       placeholder="items / sync / notifications"
                       class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 font-mono text-sm">
            </div>

            <div class="md:col-span-2">
                <label for="notification-body" class="mb-1 block text-xs font-semibold text-[#18181b]">Isi Pesan *</label>
                <textarea id="notification-body"
                          name="body"
                          rows="3"
                          required
                          placeholder="Tulis pesan push notification yang akan tampil di perangkat Android/iOS..."
                          class="w-full rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-3.5 py-2.5 text-sm">{{ old('body') }}</textarea>
            </div>

            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-[24px] bg-[#0f5132] px-6 text-sm font-semibold text-white transition hover:bg-[#0c4228]">
                    Kirim Notifikasi
                </button>
            </div>
        </form>
    </section>

    <!-- Notification History Table -->
    <section class="overflow-hidden rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="px-6 py-4 border-b border-[#e2dfd7]/70">
            <h2 class="font-display text-base font-semibold text-[#18181b]">Riwayat Notifikasi</h2>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel riwayat notifikasi" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Judul &amp; Isi Pesan</th>
                        <th class="px-5 py-3.5">Target</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($batches as $batch)
                        @php
                            $recipients = (int) $batch->recipients_count;
                            $sent = (int) $batch->total_sent;
                            $created = \Carbon\Carbon::parse($batch->created_at)->timezone('Asia/Jakarta');
                        @endphp
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-[#52525b]">
                                {{ $created->format('d M, H:i') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#18181b]">{{ $batch->title }}</p>
                                <p class="text-xs text-[#52525b]">{{ \Illuminate\Support\Str::limit($batch->body, 90) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-[#52525b]">
                                {{ $batch->target_label ?? 'Pengguna' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#14532d]">
                                    Terkirim ({{ $sent }}/{{ $recipients }})
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-sm text-[#52525b]">Belum ada riwayat notifikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->total() > 0)
            <div class="flex items-center justify-between border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $batches->firstItem() }}–{{ $batches->lastItem() }} dari {{ $batches->total() }} pengiriman</p>
                <div>{{ $batches->links() }}</div>
            </div>
        @endif
    </section>
</div>
@endsection
