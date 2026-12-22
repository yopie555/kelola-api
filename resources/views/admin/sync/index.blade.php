@extends('layouts.admin')

@section('title', 'Aktivitas & Sinkronisasi')
@section('page-title', 'Aktivitas & Sinkronisasi')
@section('page-subtitle', 'Pantau perubahan data dua arah antara Web Admin dan Mobile Android')

@section('content')
<div class="flex flex-col gap-6">
    <!-- Top Endpoint & Filter Pill Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['' => 'Semua Sumber', 'web' => 'Web Admin', 'mobile' => 'Mobile Android', 'system' => 'Laravel API'] as $key => $label)
                <a href="{{ route('admin.sync.index', $key !== '' ? ['source' => $key] : []) }}"
                   @class([
                       'rounded-full px-4 py-1.5 text-xs font-semibold transition',
                       'bg-[#0f5132] text-white' => $sourceFilter === $key,
                       'border border-[#e2dfd7] bg-white text-[#52525b] hover:bg-[#f3f1ec]' => $sourceFilter !== $key,
                   ])>
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <span class="rounded-full border border-[#e2dfd7] bg-white px-3.5 py-1.5 font-mono text-xs text-[#52525b]">
            GET /api/v1/sync
        </span>
    </div>

    <!-- 3 Sync Metric Cards -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Sinkronisasi Berhasil (24 Jam)</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#15803d]">
                {{ number_format($summary['success_24h']) }}
            </p>
        </article>
        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Gagal / Timeout / Konflik</p>
            <p class="mt-2 font-display text-[28px] font-bold leading-none text-[#b45309]">
                {{ number_format($summary['failed_24h']) }}
            </p>
        </article>
        <article class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-5 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <p class="text-xs font-semibold text-[#52525b]">Sinkronisasi Terakhir</p>
            <p class="mt-2 font-display text-lg font-bold text-[#18181b]">
                {{ $summary['last_sync_at'] ? $summary['last_sync_at']->timezone('Asia/Jakarta')->format('d M, H:i') : 'Belum ada' }}
            </p>
        </article>
    </section>

    <!-- Activity Feed Table -->
    <section class="overflow-hidden rounded-[16px] border border-[#e2dfd7]/70 bg-white shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
        <div class="border-b border-[#e2dfd7]/70 px-6 py-4">
            <h2 class="font-display text-base font-semibold text-[#18181b]">Log Perubahan Data &amp; Aktivitas</h2>
        </div>

        <div tabindex="0" role="region" aria-label="Tabel log aktivitas" class="table-wrapper">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-xs font-semibold text-[#52525b]">
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Perubahan Data</th>
                        <th class="px-5 py-3.5">Sumber</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7]/60">
                    @forelse ($activities as $act)
                        <tr class="hover:bg-[#f8f7f4]/60">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-[#52525b]">
                                {{ $act->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#18181b]">
                                {{ $act->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="px-5 py-3.5 text-[#18181b]">
                                {{ $act->description }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($act->source === 'mobile')
                                    <span class="inline-flex rounded-full bg-[#e0f2fe] px-2.5 py-1 text-xs font-semibold text-[#0c4a6e]">Mobile Android</span>
                                @elseif ($act->source === 'system')
                                    <span class="inline-flex rounded-full bg-[#fef3c7] px-2.5 py-1 text-xs font-semibold text-[#78350f]">Laravel API</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#e4efe9] px-2.5 py-1 text-xs font-semibold text-[#0f5132]">Web Admin</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($act->status === 'success')
                                    <span class="inline-flex rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#14532d]">
                                        {{ $act->source === 'mobile' ? 'Tersinkron ke Web' : 'Tersinkron ke Mobile' }}
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#fee2e2] px-2.5 py-1 text-xs font-semibold text-[#7f1d1d]">
                                        Perlu Cek ({{ $act->status }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-[#52525b]">Belum ada log aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->total() > 0)
            <div class="flex items-center justify-between border-t border-[#e2dfd7]/70 px-5 py-3.5 text-xs text-[#52525b]">
                <p>Menampilkan {{ $activities->firstItem() }}–{{ $activities->lastItem() }} dari {{ $activities->total() }} log</p>
                <div>{{ $activities->links() }}</div>
            </div>
        @endif
    </section>

    <!-- Recent Sync Endpoint Pull/Push Log -->
    @if ($syncLogs->isNotEmpty())
        <section class="rounded-[16px] border border-[#e2dfd7]/70 bg-white p-6 shadow-[0_1px_2px_rgba(24,24,27,0.05)]">
            <h2 class="font-display text-base font-semibold text-[#18181b]">Riwayat Panggilan Endpoint Sinkronisasi</h2>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($syncLogs as $log)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#e2dfd7]/60 bg-[#f8f7f4] px-4 py-3 text-xs">
                        <div>
                            <p class="font-semibold text-[#18181b]">
                                {{ strtoupper($log->direction) }} &bull; {{ $log->summary }}
                            </p>
                            <p class="mt-0.5 text-[#52525b]">
                                {{ $log->user?->name ?? 'User' }} &bull; {{ $log->synced_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                            </p>
                        </div>
                        <span @class([
                            'rounded-full px-2.5 py-1 font-semibold',
                            'bg-[#dcfce7] text-[#14532d]' => $log->status === 'success',
                            'bg-[#fef3c7] text-[#78350f]' => $log->status !== 'success',
                        ])>
                            {{ ucfirst($log->status) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
