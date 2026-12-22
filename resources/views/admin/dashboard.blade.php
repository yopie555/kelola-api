@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')
@section('page-subtitle', 'Ringkasan operasional, sinkronisasi mobile-web, dan notifikasi')

@section('content')
<div class="flex flex-col gap-6">
    <!-- Summary Metric Cards -->
    <section aria-label="Kartu ringkasan data" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Total Data Utama</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#18181b]">
                {{ number_format($summary['total_items']) }}
            </p>
            <p class="mt-2.5 text-xs font-medium text-[#15803d]">
                +{{ $summary['new_items_this_week'] }} item ditambahkan minggu ini
                @if ($summary['low_stock_items'] > 0)
                    &bull; <span class="text-[#b45309]">{{ $summary['low_stock_items'] }} menipis</span>
                @endif
            </p>
        </article>

        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Pengguna Aktif</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#18181b]">
                {{ number_format($summary['active_users']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#52525b]">
                {{ $summary['mobile_users'] }} Staff Mobile &bull; {{ $summary['admin_users'] }} Admin Web
            </p>
        </article>

        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Media &amp; File</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#18181b]">
                {{ number_format($summary['total_media']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#52525b]">
                {{ $summary['total_media_mb'] }} MB terpakai di penyimpanan
            </p>
        </article>

        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Sinkronisasi Hari Ini</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#18181b]">
                {{ number_format($summary['sync_today']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#52525b]">
                <span class="font-medium text-[#15803d]">{{ $summary['sync_success_rate'] }}% berhasil</span>
                &bull; {{ $summary['sync_failed_24h'] }} gagal
            </p>
        </article>
    </section>

    <!-- Chart + Notification/Sync Summary -->
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-6 shadow-[0_1px_2px_rgba(24,24,27,0.05)] lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-base font-semibold text-[#18181b]">Aktivitas Perubahan Data (7 Hari)</h2>
                    <p class="mt-0.5 text-xs text-[#52525b]">Perbandingan pembaruan dari Web Admin dan Mobile Android</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-medium text-[#52525b]">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-[#0f5132]"></span> Web
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-[#0ea5e9]"></span> Mobile
                    </span>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-7 items-end gap-3 h-44 pt-4 border-b border-[#e2dfd7]/80 pb-3">
                @foreach ($chart as $point)
                    @php
                        $webHeight = $point['web'] > 0 ? max(12, (int) round(($point['web'] / $maxChartVal) * 120)) : 4;
                        $mobileHeight = $point['mobile'] > 0 ? max(12, (int) round(($point['mobile'] / $maxChartVal) * 120)) : 4;
                    @endphp
                    <div class="flex flex-col items-center justify-end gap-2 h-full">
                        <div class="flex items-end gap-1.5">
                            <div title="Web: {{ $point['web'] }}"
                                 style="height: {{ $webHeight }}px"
                                 class="w-3.5 rounded-t-md bg-[#0f5132] transition-all sm:w-4"></div>
                            <div title="Mobile: {{ $point['mobile'] }}"
                                 style="height: {{ $mobileHeight }}px"
                                 class="w-3.5 rounded-t-md bg-[#0ea5e9] transition-all sm:w-4"></div>
                        </div>
                        <span class="text-[11px] font-medium text-[#52525b]">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-[16px] border border-[#e2dfd7]/70 bg-white p-6 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <div>
                <h2 class="font-display text-base font-semibold text-[#18181b]">Status Pengiriman ke Perangkat</h2>
                <p class="mt-0.5 text-xs text-[#52525b]">Ringkasan push notification FCM &amp; sinkronisasi</p>

                <dl class="mt-5 flex flex-col gap-3">
                    <div class="flex items-center justify-between rounded-2xl bg-[#f8f7f4] px-4 py-3">
                        <dt class="text-xs font-medium text-[#52525b]">Notifikasi Terkirim</dt>
                        <dd class="font-display text-base font-bold text-[#18181b]">{{ number_format($summary['notifications_sent']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-[#f8f7f4] px-4 py-3">
                        <dt class="text-xs font-medium text-[#52525b]">Perangkat Terdaftar</dt>
                        <dd class="font-display text-base font-bold text-[#18181b]">{{ number_format($summary['registered_devices']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-[#f8f7f4] px-4 py-3">
                        <dt class="text-xs font-medium text-[#52525b]">Sinkronisasi Terakhir</dt>
                        <dd class="font-mono text-xs font-medium text-[#18181b]">
                            {{ $summary['last_sync_at'] ? $summary['last_sync_at']->timezone('Asia/Jakarta')->format('d M, H:i') : 'Belum ada' }}
                        </dd>
                    </div>
                </dl>
            </div>

            <a href="{{ route('admin.notifications.index') }}"
               class="mt-5 flex min-h-[44px] w-full items-center justify-center rounded-[24px] bg-[#0f5132] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0c4228]">
                Kirim Notifikasi Baru
            </a>
        </div>
    </section>

    <!-- Recent Activity Table -->
    <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-6 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="flex items-center justify-between gap-4 pb-4">
            <div>
                <h2 class="font-display text-base font-semibold text-[#18181b]">Aktivitas Terbaru</h2>
                <p class="text-xs text-[#52525b]">Perubahan data terbaru dari Web Admin dan Mobile</p>
            </div>
            <a href="{{ route('admin.sync.index') }}" class="text-xs font-semibold text-[#0f5132] hover:underline">
                Lihat semua log &rarr;
            </a>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel aktivitas terbaru" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7]/80 text-xs font-semibold text-[#52525b]">
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Sumber</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($recentActivities as $activity)
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-[#52525b]">
                                {{ $activity->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-[#18181b]">
                                {{ $activity->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="px-4 py-3 text-[#18181b]">
                                {{ $activity->description }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($activity->source === 'mobile')
                                    <span class="inline-flex rounded-full bg-[#e0f2fe] px-2.5 py-1 text-xs font-semibold text-[#0c4a6e]">Mobile Android</span>
                                @elseif ($activity->source === 'system')
                                    <span class="inline-flex rounded-full bg-[#fef3c7] px-2.5 py-1 text-xs font-semibold text-[#78350f]">Laravel API</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#e4efe9] px-2.5 py-1 text-xs font-semibold text-[#0f5132]">Web Admin</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-sm text-[#52525b]">
                                Belum ada catatan aktivitas. Aktivitas otomatis tercatat saat ada perubahan data, unggah media, atau sinkronisasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
