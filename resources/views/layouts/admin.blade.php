<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Web Admin') — {{ config('app.name', 'Kelola') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|plus-jakarta-sans:600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f7f4] text-[#18181b] antialiased">
@php
    $currentUser = auth()->user();
    $initials = collect(explode(' ', trim($currentUser?->name ?? 'AK')))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $navItems = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
        ['route' => 'admin.items.index', 'active' => 'admin.items.*', 'label' => 'Manajemen Data', 'icon' => 'items'],
        ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Pengguna', 'icon' => 'users'],
        ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'Kategori', 'icon' => 'categories'],
        ['route' => 'admin.media.index', 'active' => 'admin.media.*', 'label' => 'Media & File', 'icon' => 'media'],
        ['route' => 'admin.notifications.index', 'active' => 'admin.notifications.*', 'label' => 'Notifikasi', 'icon' => 'notifications'],
        ['route' => 'admin.sync.index', 'active' => 'admin.sync.*', 'label' => 'Sinkronisasi', 'icon' => 'sync'],
    ];
@endphp

<div class="flex min-h-screen w-full">
    <!-- Mobile Drawer Backdrop -->
    <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-zinc-900/40 backdrop-blur-[1px] lg:hidden"></div>

    <!-- Collapsible Sidebar -->
    <aside id="admin-sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-[240px] shrink-0 -translate-x-full flex-col justify-between bg-[#f3f1ec] p-4 transition-all duration-200 lg:static lg:translate-x-0">
        <div class="flex flex-col gap-6">
            <div class="sidebar-brand-wrap flex items-center justify-between px-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#0f5132] text-white shadow-xs">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                            <path d="M2 17l10 5 10-5"/>
                            <path d="M2 12l10 5 10-5"/>
                        </svg>
                    </span>
                    <span class="sidebar-label font-display text-[18px] font-semibold tracking-tight text-[#18181b]">Kelola</span>
                </a>
                <button id="sidebar-collapse-btn"
                        type="button"
                        aria-expanded="true"
                        aria-label="Ciutkan sidebar"
                        class="sidebar-label hidden size-9 items-center justify-center rounded-2xl text-[#52525b] transition hover:bg-black/5 lg:flex">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M9 3v18"/>
                    </svg>
                </button>
            </div>

            <nav aria-label="Navigasi Web Admin" class="flex flex-col gap-1">
                @foreach ($navItems as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'sidebar-link flex min-h-[44px] items-center gap-3 rounded-full px-3 py-2.5 text-[14px] font-semibold transition',
                           'bg-white text-[#0f5132] shadow-[0_1px_1px_rgba(24,24,27,0.05)]' => $isActive,
                           'text-[#52525b] hover:bg-white/60 hover:text-[#18181b]' => ! $isActive,
                       ])>
                        @switch($item['icon'])
                            @case('dashboard')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                                @break
                            @case('items')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                                @break
                            @case('users')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                @break
                            @case('categories')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
                                @break
                            @case('media')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                @break
                            @case('notifications')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                                @break
                            @case('sync')
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                @break
                        @endswitch
                        <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="flex flex-col gap-3 border-t border-[#e2dfd7]/70 pt-4 px-1">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="size-2.5 shrink-0 rounded-full bg-[#15803d]"></span>
                    <span class="sidebar-label font-mono text-xs text-[#52525b]">Laravel API v1</span>
                </div>
                <a href="{{ url('/docs/api') }}" target="_blank" rel="noopener" class="sidebar-label text-xs font-medium text-[#0f5132] hover:underline">
                    Docs
                </a>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="sidebar-link flex w-full items-center gap-2.5 rounded-full px-3 py-2 text-[13px] font-semibold text-[#52525b] transition hover:bg-white/80 hover:text-[#b91c1c]">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" x2="9" y1="12" y2="12"/>
                    </svg>
                    <span class="sidebar-label">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 border-b border-[#e2dfd7]/80 bg-[#f8f7f4]/90 px-4 py-4 backdrop-blur-sm sm:px-8">
            <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button id="mobile-menu-btn"
                            type="button"
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#e2dfd7] bg-white text-[#18181b] lg:hidden">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-display truncate text-xl font-semibold tracking-tight text-[#18181b] sm:text-[22px]">
                            @yield('page-title', 'Dashboard Admin')
                        </h1>
                        @hasSection('page-subtitle')
                            <p class="truncate text-xs text-[#52525b] sm:text-[13px]">@yield('page-subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <span class="hidden items-center gap-2 rounded-full border border-[#e2dfd7]/80 bg-white px-3 py-1.5 text-xs font-semibold text-[#14532d] sm:inline-flex">
                        <span class="size-2 rounded-full bg-[#15803d]"></span>
                        Sinkron Aktif
                    </span>

                    <div class="flex items-center gap-2.5 rounded-full border border-[#e2dfd7]/80 bg-white py-1 pl-1.5 pr-3">
                        <span class="flex size-8 items-center justify-center rounded-full bg-[#e4efe9] text-xs font-semibold text-[#0f5132]">
                            {{ $initials }}
                        </span>
                        <div class="hidden text-left leading-tight sm:block">
                            <p class="text-xs font-semibold text-[#18181b]">{{ $currentUser?->name }}</p>
                            <p class="text-[11px] text-[#52525b]">Super Admin</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1200px] flex-1 px-4 py-6 sm:px-8">
            @if (session('status'))
                <div role="status" class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-[#15803d]/20 bg-[#dcfce7] px-4 py-3 text-sm font-medium text-[#14532d]">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-2xl border border-[#b91c1c]/20 bg-[#fee2e2] px-4 py-3 text-sm text-[#7f1d1d]">
                    <p class="font-semibold">Mohon periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('dialogs')
</body>
</html>
