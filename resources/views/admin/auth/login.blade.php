<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Panel Admin — {{ config('app.name', 'Kelola') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|plus-jakarta-sans:600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f8f7f4] px-6 py-12 text-[#18181b] antialiased">
<main class="flex w-full max-w-[448px] flex-col items-center gap-5">
    <section class="w-full rounded-[16px] border border-[#e2dfd7]/70 bg-white p-8 shadow-[0_4px_10px_rgba(24,24,27,0.06)]">
        <header class="flex flex-col gap-2">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-full bg-[#0f5132] text-white shadow-xs">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                        <path d="M2 17l10 5 10-5"/>
                        <path d="M2 12l10 5 10-5"/>
                    </svg>
                </span>
                <span class="font-display text-[18px] font-semibold tracking-[-0.45px] text-[#18181b]">Kelola Web Admin</span>
            </div>

            <h1 class="pt-2 font-display text-[22px] font-semibold leading-7 tracking-[-0.1px] text-[#18181b]">
                Masuk ke Panel Admin
            </h1>
            <p class="text-[14px] leading-5 text-[#52525b]">
                Kelola pengguna, data utama, media, dan notifikasi melalui Laravel REST API.
            </p>
        </header>

        @if (session('status'))
            <div role="status" class="mt-5 rounded-2xl border border-[#15803d]/20 bg-[#dcfce7] px-4 py-3 text-xs font-medium text-[#14532d]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-2xl border border-[#b91c1c]/20 bg-[#fee2e2] px-4 py-3 text-xs font-medium text-[#7f1d1d]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 flex flex-col gap-4">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="email" class="text-[12px] font-semibold tracking-[0.2px] text-[#18181b]">
                    Email Admin
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       autocomplete="username"
                       spellcheck="false"
                       enterkeyhint="next"
                       required
                       autofocus
                       placeholder="admin@kelola.test"
                       class="min-h-[44px] w-full rounded-[24px] border border-transparent bg-[#f3f1ec] px-4 py-2.5 text-[14px] text-[#18181b] placeholder:text-[#52525b]/60 focus:border-[#0f5132]/40 focus:bg-white focus:outline-none">
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password" class="text-[12px] font-semibold tracking-[0.2px] text-[#18181b]">
                    Kata Sandi
                </label>
                <div class="relative flex items-center">
                    <input id="password"
                           name="password"
                           type="password"
                           autocomplete="current-password"
                           enterkeyhint="done"
                           required
                           placeholder="••••••••••"
                           class="min-h-[44px] w-full rounded-[24px] border border-transparent bg-[#f3f1ec] py-2.5 pl-4 pr-12 text-[14px] text-[#18181b] placeholder:text-[#52525b]/60 focus:border-[#0f5132]/40 focus:bg-white focus:outline-none">
                    <button type="button"
                            data-toggle-password="password"
                            aria-pressed="false"
                            aria-label="Tampilkan kata sandi"
                            class="absolute right-1.5 flex size-9 items-center justify-center rounded-2xl text-[#52525b] transition hover:bg-black/5">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-[#52525b]">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-[#0f5132]">
                <span>Ingat sesi login saya</span>
            </label>

            <div class="pt-2">
                <button type="submit"
                        class="flex min-h-[48px] w-full items-center justify-center rounded-[24px] bg-[#0f5132] px-5 py-3 text-[14px] font-semibold tracking-[0.1px] text-white shadow-xs transition hover:bg-[#0c4228]">
                    Masuk ke Dashboard
                </button>
            </div>
        </form>
    </section>

    <p class="text-center text-xs text-[#52525b]">
        <a href="{{ route('home') }}" class="font-semibold text-[#18181b] hover:underline">Beranda API</a>
        &bull; Kelola Backend &bull;
        <a href="{{ url('/docs/api') }}" class="font-semibold text-[#0f5132] hover:underline">Dokumentasi API (Stoplight)</a>
    </p>
</main>
</body>
</html>
