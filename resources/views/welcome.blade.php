<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola REST API v1 — Dokumentasi &amp; Portal Mahasiswa (SE0118)</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|plus-jakarta-sans:600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .portal-table-wrap {
            overflow: auto;
            max-inline-size: 100%;
            container-type: inline-size;
        }
        .portal-table-wrap table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .portal-table-wrap thead th {
            position: sticky;
            inset-block-start: 0;
            z-index: 1;
            background-color: #f3f1ec;
        }
        @container (width < 620px) {
            .portal-table-wrap table,
            .portal-table-wrap thead,
            .portal-table-wrap tbody,
            .portal-table-wrap tr,
            .portal-table-wrap th,
            .portal-table-wrap td {
                display: block;
            }
            .portal-table-wrap thead {
                display: none;
            }
            .portal-table-wrap tbody tr {
                margin-block-end: 0.875rem;
                border: 1px solid #e2dfd7;
                border-radius: 0.75rem;
                padding: 0.75rem;
                background: #ffffff;
            }
            .portal-table-wrap td {
                padding: 0.375rem 0;
                border: none;
            }
            .portal-table-wrap td[data-label]::before {
                content: attr(data-label) ": ";
                font-weight: 600;
                color: #18181b;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f8f7f4] text-[#18181b] antialiased">
<header class="sticky top-0 z-20 border-b border-[#e2dfd7] bg-[#f8f7f4]/95 backdrop-blur-xs">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-3.5 sm:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-[#18181b] no-underline">
            <span class="flex size-9 items-center justify-center rounded-full bg-[#0f5132] text-white shadow-xs">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                    <path d="M2 17l10 5 10-5"/>
                    <path d="M2 12l10 5 10-5"/>
                </svg>
            </span>
            <span>
                <span class="font-display block text-[15px] font-bold tracking-tight">Kelola API v1</span>
                <span class="block text-[11px] text-[#52525b]">Pemrograman Mobile Lanjut (SE0118)</span>
            </span>
        </a>

        <nav aria-label="Navigasi Portal API" class="flex flex-wrap items-center gap-3 text-[13px] font-medium text-[#52525b]">
            <a href="#mulai-cepat" class="rounded-lg px-2.5 py-1.5 hover:bg-[#e4efe9] hover:text-[#0f5132]">Mulai Cepat</a>
            <a href="#akses-role" class="rounded-lg px-2.5 py-1.5 hover:bg-[#e4efe9] hover:text-[#0f5132]">Matriks Role</a>
            <a href="#push-sync" class="rounded-lg px-2.5 py-1.5 hover:bg-[#e4efe9] hover:text-[#0f5132]">FCM &amp; Sync</a>
            <a href="#katalog-error" class="rounded-lg px-2.5 py-1.5 hover:bg-[#e4efe9] hover:text-[#0f5132]">Kode Error</a>
            <a href="{{ $docsUrl }}" class="rounded-xl bg-[#0f5132] px-3.5 py-2 font-semibold text-white hover:bg-[#0c4228]">
                Dokumentasi API
            </a>
            <a href="{{ $isAdminAuthenticated ? route('admin.dashboard') : route('login') }}"
               class="rounded-xl border border-[#e2dfd7] bg-white px-3.5 py-2 font-semibold text-[#18181b] hover:border-[#0f5132] hover:text-[#0f5132]">
                {{ $isAdminAuthenticated ? 'Dashboard Admin' : 'Panel Admin' }}
            </a>
        </nav>
    </div>
</header>

<main class="mx-auto flex max-w-6xl flex-col gap-10 px-5 py-8 sm:px-8 sm:py-12">
    {{-- Hero & Base URL --}}
    <section class="grid gap-6 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs sm:p-8 lg:grid-cols-[1.4fr_1fr]">
        <div class="flex flex-col gap-4">
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-[#0f5132]/20 bg-[#e4efe9] px-3 py-1 text-xs font-semibold text-[#0f5132]">
                <span class="size-2 rounded-full bg-[#15803d]" aria-hidden="true"></span>
                Layanan Aktif &bull; Versi {{ $appVersion }}
            </div>

            <h1 class="font-display text-2xl font-bold tracking-tight text-[#18181b] sm:text-3xl">
                Backend REST API Kelola
            </h1>

            <p class="max-w-2xl text-sm leading-6 text-[#52525b] sm:text-[15px]">
                Layanan backend Laravel untuk aplikasi mobile <strong>React Native (Expo)</strong> dan Web Admin pada mata kuliah Pemrograman Mobile Lanjut (SE0118). Mendukung autentikasi Bearer Token Sanctum, isolasi data per mahasiswa, unggah media, sinkronisasi offline, dan push notification Firebase Cloud Messaging (FCM).
            </p>

            <div class="flex flex-wrap gap-3 pt-1">
                <a href="{{ $docsUrl }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#0f5132] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0c4228]">
                    Buka Dokumentasi API (Stoplight)
                </a>
                <a href="{{ url('/api/v1/health') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] px-4 py-2.5 text-sm font-semibold text-[#18181b] hover:border-[#0f5132]">
                    Cek Health API (`/api/v1/health`)
                </a>
            </div>
        </div>

        <aside class="flex flex-col justify-between gap-4 rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] p-5">
            <div class="flex flex-col gap-2">
                <h2 class="font-display text-sm font-semibold text-[#18181b]">Informasi Endpoint &amp; Unduhan</h2>
                <p class="text-xs text-[#52525b]">Gunakan Base URL berikut di `kelolas-app` dan Postman:</p>
                <div class="flex items-center justify-between gap-2 rounded-lg border border-[#e2dfd7] bg-white px-3 py-2">
                    <code id="api-base-url" class="overflow-x-auto font-mono text-xs text-[#0f5132]">{{ $apiBaseUrl }}</code>
                    <button type="button"
                            id="copy-base-url-btn"
                            class="shrink-0 rounded-md border border-[#e2dfd7] bg-[#f8f7f4] px-2.5 py-1 text-[11px] font-semibold text-[#18181b] hover:border-[#0f5132]">
                        Salin
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <p class="text-xs font-semibold text-[#18181b]">Unduh Berkas API</p>
                <ul class="flex flex-col gap-2 text-xs">
                    <li>
                        <a href="{{ route('downloads.postman-collection') }}"
                           class="flex items-center justify-between rounded-lg border border-[#e2dfd7] bg-white px-3 py-2 font-medium text-[#18181b] hover:border-[#0f5132] hover:text-[#0f5132]">
                            <span>Postman Collection (v1)</span>
                            <span class="font-mono text-[11px] text-[#52525b]">.json</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('downloads.postman-environment') }}"
                           class="flex items-center justify-between rounded-lg border border-[#e2dfd7] bg-white px-3 py-2 font-medium text-[#18181b] hover:border-[#0f5132] hover:text-[#0f5132]">
                            <span>Postman Environment (Aktif)</span>
                            <span class="font-mono text-[11px] text-[#52525b]">.json</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('downloads.openapi') }}"
                           class="flex items-center justify-between rounded-lg border border-[#e2dfd7] bg-white px-3 py-2 font-medium text-[#18181b] hover:border-[#0f5132] hover:text-[#0f5132]">
                            <span>OpenAPI 3.1 Specification</span>
                            <span class="font-mono text-[11px] text-[#52525b]">.json</span>
                        </a>
                    </li>
                </ul>
            </div>
        </aside>
    </section>

    {{-- Panduan Mahasiswa & Lifecycle Token --}}
    <section id="mulai-cepat" class="flex flex-col gap-5 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs sm:p-8">
        <div>
            <h2 class="font-display text-xl font-bold text-[#18181b]">1. Panduan Registrasi Mahasiswa &amp; Token Sanctum</h2>
            <p class="mt-1 text-sm text-[#52525b]">
                Web panel hanya diperuntukkan bagi administrator. Mahasiswa mendaftarkan akun langsung melalui endpoint registrasi API untuk memperoleh token Sanctum dengan role default <code class="rounded bg-[#f3f1ec] px-1.5 py-0.5 font-mono text-xs">user</code>.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <figure class="flex flex-col gap-2">
                <figcaption id="register-example-caption" class="text-xs font-semibold text-[#18181b]">
                    Contoh Registrasi Mandiri: <code>POST {{ $apiBaseUrl }}/auth/register</code>
                </figcaption>
                <pre role="region" aria-labelledby="register-example-caption" tabindex="0"
                     class="overflow-x-auto rounded-xl border border-[#e2dfd7] bg-[#18181b] p-4 font-mono text-xs leading-5 text-[#f8f7f4]"><code>{
  "name": "Budi Santoso",
  "email": "budi.nim123@kelola.test",
  "phone": "081234567891",
  "password": "password123",
  "password_confirmation": "password123",
  "device_name": "Expo Android"
}</code></pre>
            </figure>

            <div class="flex flex-col justify-between gap-4 rounded-xl border border-[#e2dfd7] bg-[#f8f7f4] p-5 text-sm">
                <div class="flex flex-col gap-2.5">
                    <h3 class="font-display text-sm font-bold text-[#18181b]">Umur Token, Trade-Off Keamanan &amp; Akun</h3>
                    <ul class="flex flex-col gap-2 text-xs leading-5 text-[#52525b]">
                        <li>
                            <strong>Jalur Resmi Mahasiswa:</strong> Daftar langsung melalui <code class="font-mono">POST /api/v1/auth/register</code> (otomatis mendapat role <code class="font-mono">user</code>). Server kelas/produksi <strong>tidak</strong> menyediakan akun demo admin publik; isi sendiri <code class="font-mono">user_email</code> &amp; <code class="font-mono">user_password</code> di Postman Environment setelah mendaftar.
                        </li>
                        <li>
                            <strong>Umur Token Sanctum &amp; Trade-Off Keamanan:</strong> Pada <code class="font-mono">config/sanctum.php</code>, nilai <code class="font-mono">'expiration' =&gt; null</code> membuat token aktif permanen agar aplikasi mobile offline-first tidak putus sesi tiba-tiba saat praktikum. <strong>Konsekuensinya:</strong> token yang bocor akan tetap valid selamanya sampai dicabut manual. Wajib simpan token di <code class="font-mono">SecureStore</code> (bukan <code class="font-mono">AsyncStorage</code>), gunakan HTTPS, dan cabut token lewat endpoint revoke saat logout.
                        </li>
                        <li>
                            <strong>Mencabut / Refresh Token:</strong> Gunakan <code class="font-mono">POST /api/v1/auth/logout</code> (<code class="font-mono">all_devices</code>), <code class="font-mono">DELETE /api/v1/auth/tokens</code> (<code class="font-mono">?except_current=1</code>), atau <code class="font-mono">PUT /api/v1/auth/password</code> (<code class="font-mono">revoke_other_tokens</code>).
                        </li>
                        <li>
                            <strong>Stoplight Try-It:</strong> Tempel <code class="font-mono">data.token</code> utuh (mis. <code class="font-mono">1|abc...</code>). Jangan pakai placeholder bawaan <code class="font-mono">123</code>.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Matriks Role & Isolasi Data --}}
    <section id="akses-role" class="flex flex-col gap-4 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs sm:p-8">
        <div>
            <h2 class="font-display text-xl font-bold text-[#18181b]">2. Matriks Role, Otorisasi &amp; Isolasi Data</h2>
            <p class="mt-1 text-sm text-[#52525b]">
                Setiap akun mahasiswa (<code class="rounded bg-[#f3f1ec] px-1.5 py-0.5 font-mono text-xs">user</code>) terisolasi secara otomatis berdasarkan <code class="rounded bg-[#f3f1ec] px-1.5 py-0.5 font-mono text-xs">user_id</code> agar data antar 25+ mahasiswa tidak bercampur.
            </p>
        </div>

        <div tabindex="0" role="region" aria-labelledby="role-matrix-caption" class="portal-table-wrap rounded-xl border border-[#e2dfd7]">
            <table class="text-left text-xs leading-5">
                <caption id="role-matrix-caption" class="sr-only">Matriks hak akses endpoint API Kelola berdasarkan role</caption>
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-[#18181b]">
                        <th scope="col" class="px-4 py-3 font-semibold">Kelompok Endpoint</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Role `user` (Mahasiswa)</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Role `admin` (Dosen / Pengelola)</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Status Jika Ditolak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7] bg-white text-[#52525b]">
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/health`, `/auth/register`, `/auth/login`, reset password</th>
                        <td data-label="user" class="px-4 py-3">Akses publik (dibatasi `throttle:login` 10 req/menit)</td>
                        <td data-label="admin" class="px-4 py-3">Akses publik (`throttle:login`)</td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">401</code> (kredensial salah), <code class="font-mono">403</code> (nonaktif), <code class="font-mono">429</code></td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/auth/me`, `/profile`, `/password`, `/logout`, `/tokens`</th>
                        <td data-label="user" class="px-4 py-3">Mengelola profil dan token miliknya sendiri</td>
                        <td data-label="admin" class="px-4 py-3">Mengelola profil dan token miliknya sendiri</td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">401</code> jika tanpa Bearer Token valid</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/items`, `/media`, `/sync`, `/sync/logs`, `/activities`, `/dashboard`</th>
                        <td data-label="user" class="px-4 py-3">Hanya melihat &amp; mengubah data milik <code class="font-mono">user_id</code> sendiri</td>
                        <td data-label="admin" class="px-4 py-3">Melihat seluruh data lintas pengguna + filter <code class="font-mono">?user_id=</code></td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">403 Forbidden</code> bila mengakses ID milik user lain</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/categories` (`GET`)</th>
                        <td data-label="user" class="px-4 py-3">Baca kategori (<code class="font-mono">items_count</code> dihitung dari item sendiri)</td>
                        <td data-label="admin" class="px-4 py-3">Baca kategori (<code class="font-mono">items_count</code> total seluruh item)</td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">401</code> jika belum terautentikasi</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/categories` (`POST`/`PUT`/`DELETE`), `/users`, `/roles`, `/admin/notifications`</th>
                        <td data-label="user" class="px-4 py-3">Tidak diizinkan</td>
                        <td data-label="admin" class="px-4 py-3">Akses penuh CRUD pengguna, kategori master, &amp; siaran FCM</td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">403 Forbidden</code></td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-[#18181b]">`/device-tokens`, `/notifications`, `/notifications/{id}/read`</th>
                        <td data-label="user" class="px-4 py-3">Daftarkan token perangkat &amp; baca notifikasi milik sendiri</td>
                        <td data-label="admin" class="px-4 py-3">Token perangkat milik sendiri; hapus token perangkat bila perlu</td>
                        <td data-label="Ditolak" class="px-4 py-3"><code class="font-mono">403 Forbidden</code> untuk notifikasi user lain</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Push Notification (FCM) & Sync Semantics --}}
    <section id="push-sync" class="grid gap-6 lg:grid-cols-2">
        <article class="flex flex-col gap-4 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs">
            <h2 class="font-display text-lg font-bold text-[#18181b]">3. Push Notification — Firebase Cloud Messaging (FCM)</h2>
            <p class="text-xs leading-5 text-[#52525b]">
                Pengiriman push menggunakan <strong>Firebase Cloud Messaging (FCM)</strong> melalui paket <code class="font-mono">kreait/firebase-php</code> yang diproses asinkron via Laravel Queue (<code class="font-mono">SendPushNotificationJob</code>), sekaligus menyimpan riwayat in-app ke tabel <code class="font-mono">notifications</code>.
            </p>
            <ol class="flex list-decimal flex-col gap-1.5 pl-4 text-xs leading-5 text-[#52525b]">
                <li>Aplikasi Expo mendaftarkan token perangkat via <code class="font-mono">POST /api/v1/device-tokens</code> (<code class="font-mono">platform: android|ios|web</code>).</li>
                <li>Admin mengirim pesan via <code class="font-mono">POST /api/v1/admin/notifications</code> (<code class="font-mono">user_ids</code>, <code class="font-mono">role</code>, atau <code class="font-mono">broadcast: true</code>) → HTTP <code class="font-mono">202 Accepted</code>.</li>
                <li>Mobile menarik riwayat in-app lewat <code class="font-mono">GET /api/v1/notifications</code> (menyertakan <code class="font-mono">unread_count</code>) dan menandai baca dengan <code class="font-mono">POST /notifications/{id}/read</code>.</li>
            </ol>
            <figure class="flex flex-col gap-1.5">
                <figcaption id="fcm-payload-caption" class="text-xs font-semibold text-[#18181b]">Contoh Payload `data` untuk Deep-Link Mobile</figcaption>
                <pre role="region" aria-labelledby="fcm-payload-caption" tabindex="0"
                     class="overflow-x-auto rounded-xl border border-[#e2dfd7] bg-[#18181b] p-3.5 font-mono text-xs text-[#f8f7f4]"><code>{
  "title": "Peringatan Stok Menipis",
  "body": "Scanner Barcode Wireless tersisa 2 unit.",
  "data": { "screen": "item-detail", "item_id": "1" },
  "broadcast": true
}</code></pre>
            </figure>
        </article>

        <article class="flex flex-col gap-4 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs">
            <h2 class="font-display text-lg font-bold text-[#18181b]">4. Semantik Sinkronisasi Mobile–Web</h2>
            <p class="text-xs leading-5 text-[#52525b]">
                Endpoint <code class="font-mono">/api/v1/sync</code> dirancang untuk aplikasi Expo offline-first dengan deteksi konflik berbasis timestamp dan tombstone soft-delete.
            </p>
            <ul class="flex list-disc flex-col gap-1.5 pl-4 text-xs leading-5 text-[#52525b]">
                <li><strong>Pull (`GET /api/v1/sync?updated_after=...`):</strong> Mengembalikan <code class="font-mono">changes.categories</code> &amp; <code class="font-mono">changes.items</code> berisi <code class="font-mono">upserted</code>, <code class="font-mono">deleted_ids</code> (tombstone), dan <code class="font-mono">has_more</code>.</li>
                <li><strong>Push (`POST /api/v1/sync`):</strong> Mengirim array <code class="font-mono">items[]</code> (bukan <code class="font-mono">operations[]</code>) berisi <code class="font-mono">client_id</code>, <code class="font-mono">action</code> (<code class="font-mono">create|update|delete</code>), <code class="font-mono">id</code>, <code class="font-mono">client_updated_at</code>, dan <code class="font-mono">payload</code>.</li>
                <li><strong>Resolusi Konflik:</strong> Bila <code class="font-mono">server.updated_at &gt; client_updated_at</code>, mutasi ditolak aman dan dikembalikan di <code class="font-mono">conflicts[].server_record</code> agar client dapat menyelaraskan data terbaru.</li>
            </ul>
            <figure class="flex flex-col gap-1.5">
                <figcaption id="sync-push-caption" class="text-xs font-semibold text-[#18181b]">Contoh Body <code>POST /api/v1/sync</code></figcaption>
                <pre role="region" aria-labelledby="sync-push-caption" tabindex="0"
                     class="overflow-x-auto rounded-xl border border-[#e2dfd7] bg-[#18181b] p-3.5 font-mono text-xs text-[#f8f7f4]"><code>{
  "items": [
    {
      "client_id": "tmp-item-001",
      "action": "update",
      "id": 5,
      "client_updated_at": "2026-12-22T05:10:00+00:00",
      "payload": { "quantity": 8 }
    }
  ]
}</code></pre>
            </figure>
        </article>
    </section>

    {{-- Katalog Error HTTP --}}
    <section id="katalog-error" class="flex flex-col gap-4 rounded-2xl border border-[#e2dfd7] bg-white p-6 shadow-xs sm:p-8">
        <div>
            <h2 class="font-display text-xl font-bold text-[#18181b]">5. Katalog Kode Status HTTP &amp; Format Error</h2>
            <p class="mt-1 text-sm text-[#52525b]">
                Seluruh respons error JSON mengikuti format seragam <code class="rounded bg-[#f3f1ec] px-1.5 py-0.5 font-mono text-xs">{ "success": false, "message": "...", "errors": ... }</code>.
            </p>
        </div>

        <div tabindex="0" role="region" aria-labelledby="error-catalog-caption" class="portal-table-wrap rounded-xl border border-[#e2dfd7]">
            <table class="text-left text-xs leading-5">
                <caption id="error-catalog-caption" class="sr-only">Katalog kode status HTTP Kelola API</caption>
                <thead>
                    <tr class="border-b border-[#e2dfd7] text-[#18181b]">
                        <th scope="col" class="px-4 py-3 font-semibold">Kode</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Makna</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Contoh Pesan &amp; Penyebab Umum</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2dfd7] bg-white text-[#52525b]">
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#0f5132]">200 / 201 / 202</th>
                        <td data-label="Makna" class="px-4 py-2.5">Berhasil / Dibuat / Diantrekan</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">201</code> pada register/create resource; <code class="font-mono">202</code> pada antrean siaran FCM admin.</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#b91c1c]">401 Unauthorized</th>
                        <td data-label="Makna" class="px-4 py-2.5">Belum terautentikasi</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">"Tidak terautentikasi."</code> — header <code class="font-mono">Authorization: Bearer</code> tidak ada/salah, atau kredensial login salah.</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#b91c1c]">403 Forbidden</th>
                        <td data-label="Makna" class="px-4 py-2.5">Tidak punya izin / Akun nonaktif</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">"Anda tidak memiliki izin..."</code> — role <code class="font-mono">user</code> mengakses endpoint <code class="font-mono">admin</code>, mengakses item user lain, atau <code class="font-mono">is_active = false</code>.</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#92400e]">404 Not Found</th>
                        <td data-label="Makna" class="px-4 py-2.5">Data / Endpoint tidak ada</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">"Data tidak ditemukan."</code> — ID model tidak ditemukan atau sudah di-soft-delete.</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#92400e]">422 Unprocessable</th>
                        <td data-label="Makna" class="px-4 py-2.5">Validasi input gagal</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">"Data yang dikirim tidak valid."</code> disertai objek <code class="font-mono">errors</code> per field (mis. <code class="font-mono">errors.email</code>).</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#92400e]">429 Too Many Requests</th>
                        <td data-label="Makna" class="px-4 py-2.5">Rate limit terlampaui</td>
                        <td data-label="Contoh" class="px-4 py-2.5">Batas <code class="font-mono">throttle:login</code> (10/menit) atau <code class="font-mono">throttle:api</code> (120/menit) tercapai.</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-2.5 font-mono font-semibold text-[#b91c1c]">500 / 503</th>
                        <td data-label="Makna" class="px-4 py-2.5">Galat server / Database putus</td>
                        <td data-label="Contoh" class="px-4 py-2.5"><code class="font-mono">503</code> pada <code class="font-mono">/api/v1/health</code> apabila koneksi database bermasalah.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<footer class="border-t border-[#e2dfd7] bg-white py-6">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 text-xs text-[#52525b] sm:px-8">
        <p>Kelola Backend &bull; Laravel REST API v1 &bull; Pemrograman Mobile Lanjut (SE0118)</p>
        <div class="flex flex-wrap gap-4">
            <a href="{{ $docsUrl }}" class="font-medium text-[#0f5132] hover:underline">Dokumentasi API (Stoplight)</a>
            <a href="{{ route('downloads.postman-collection') }}" class="hover:text-[#18181b] hover:underline">Postman Collection</a>
            <a href="{{ route('login') }}" class="hover:text-[#18181b] hover:underline">Masuk Panel Admin</a>
        </div>
    </div>
</footer>

<script>
    const copyButton = document.getElementById('copy-base-url-btn');
    const baseUrlText = document.getElementById('api-base-url');
    if (copyButton && baseUrlText && navigator.clipboard) {
        copyButton.addEventListener('click', async () => {
            await navigator.clipboard.writeText(baseUrlText.textContent.trim());
            const previousLabel = copyButton.textContent;
            copyButton.textContent = 'Tersalin';
            setTimeout(() => {
                copyButton.textContent = previousLabel;
            }, 1500);
        });
    }
</script>
</body>
</html>
