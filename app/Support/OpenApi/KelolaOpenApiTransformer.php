<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\Support\Generator\Components;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Server;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\MixedType;
use Dedoc\Scramble\Support\Generator\Types\NumberType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;

class KelolaOpenApiTransformer
{
    public function __invoke(OpenApi $openApi): void
    {
        $this->configureInfoAndServers($openApi);
        $this->configureSecurityScheme($openApi);
        $this->registerComponentSchemas($openApi->components);
        $this->registerSharedErrorResponses($openApi->components);

        foreach ($openApi->paths as $pathItem) {
            $normalizedPath = '/'.ltrim($pathItem->path, '/');

            foreach ($pathItem->operations as $operation) {
                $this->enrichOperation($operation, $normalizedPath, $openApi->components);
            }
        }
    }

    private function configureInfoAndServers(OpenApi $openApi): void
    {
        $appUrl = rtrim((string) config('app.url', 'http://localhost:8000'), '/');

        $openApi->info->setDescription(implode("\n\n", [
            'Backend **REST API Kelola** (Mata Kuliah Pemrograman Mobile Lanjut — SE0118) untuk aplikasi mobile **React Native (Expo)** dan **Panel Admin Web Blade**.',
            "### 1. Autentikasi, Registrasi Mahasiswa & Umur Token Sanctum\n".
            "- **Registrasi Mandiri Mahasiswa (Jalur Resmi):** Mahasiswa baru mendaftar langsung melalui **`POST /api/v1/auth/register`** (otomatis mendapat role `user` dan Sanctum Bearer Token). Tidak ada halaman registrasi publik di web admin maupun akun demo admin publik di server produksi; isi variabel `user_email` & `user_password` Postman Environment secara mandiri setelah registrasi.\n".
            "- **Cara Menggunakan Token di Try-It:** Salin `data.token` utuh dari hasil `login`/`register` (format `ID|randomString`, contoh: `1|KelolaSanctumToken...`). **Jangan gunakan nilai placeholder `123`** bawaan UI Try-It.\n".
            "- **Umur Token & Trade-Off Keamanan (`'expiration' => null`):** Konfigurasi `config/sanctum.php` menetapkan `'expiration' => null` sehingga token **tidak kedaluwarsa otomatis** — praktis untuk aplikasi mobile *offline-first* agar sesi tidak terputus mendadak saat praktikum. **Trade-off keamanannya:** token yang bocor akan tetap valid selamanya sampai dicabut manual. Karena itu, aplikasi wajib menyimpan token secara aman di `SecureStore` (bukan `AsyncStorage`), memakai HTTPS, dan mencabut token via `POST /api/v1/auth/logout` (`all_devices: true/false`), `DELETE /api/v1/auth/tokens` (`except_current=1`), atau `PUT /api/v1/auth/password` (`revoke_other_tokens: true`).",
            "### 2. Matriks Role, Isolasi Data & Kode Error\n".
            "- **Isolasi Data Per Pengguna:** Role **`user`** hanya dapat melihat, mengubah, menghapus, dan menyinkronkan `items`, `media`, `notifications`, `sync/logs`, dan `activities` milik `user_id` sendiri (`ItemPolicy`, `MediaPolicy`).\n".
            "- **Akses `admin`:** Melihat seluruh data lintas pengguna serta mengelola `/users`, `/roles`, mutasi `/categories` (`POST`/`PUT`/`PATCH`/`DELETE`), dan siaran `/admin/notifications`.\n".
            '- **Perbedaan `401` vs `403`:** `401 Unauthorized` (`"Tidak terautentikasi."`) muncul jika header `Authorization: Bearer ...` kosong/tidak valid atau kredensial salah. `403 Forbidden` muncul jika akun dinonaktifkan (`is_active = false`), role tidak mencukupi (bukan `admin`), atau mencoba mengakses resource milik pengguna lain.',
            "### 3. Push Notification — Firebase Cloud Messaging (FCM)\n".
            "- **Provider:** **Firebase Cloud Messaging (FCM)** melalui `kreait/firebase-php` + antrean Laravel Queue (`SendPushNotificationJob`).\n".
            "- **Alur End-to-End:** `POST /api/v1/device-tokens` (daftarkan token FCM Android/iOS) → `POST /api/v1/admin/notifications` (admin kirim broadcast/role/user ke Queue FCM sekaligus menyimpan riwayat in-app ke tabel `notifications`) → `GET /api/v1/notifications` (daftar notifikasi + `unread_count`) → `POST /api/v1/notifications/{notification}/read` atau `/read-all`.\n".
            '- **Struktur Payload `data`:** Objek JSON key-value (mis. `{"screen": "item-detail", "item_id": "1"}`) dikirim sebagai FCM `data` payload dan disimpan di kolom `data` notifikasi in-app untuk navigasi deep-link di aplikasi Expo.',
            "### 4. Semantik Sinkronisasi Mobile–Web (`/api/v1/sync`)\n".
            "- **Pull Incremental (`GET /api/v1/sync`):** Gunakan query `updated_after` (ISO 8601 dari `data.sync_timestamp` sebelumnya). Server mengembalikan `changes.categories` & `changes.items` berisi `upserted`, **`deleted_ids` (tombstone soft-delete)**, dan flag paginasi `has_more`.\n".
            "- **Push Offline (`POST /api/v1/sync`):** Mengirim array **`items[]`** (bukan `operations[]`), masing-masing berisi `client_id` (korelasi ID lokal client), `action` (`create` | `update` | `delete`), `id` (wajib untuk `update`/`delete`), `client_updated_at` (ISO 8601), dan `payload`.\n".
            '- **Resolusi Konflik:** Jika `item.updated_at` di server lebih baru daripada `client_updated_at`, server menolak menimpa data dan mengembalikan item ke array `conflicts[]` lengkap dengan `server_record` terbaru.',
            "### 5. Katalog Kode Status HTTP & Berkas Pendamping\n".
            "- `200` OK • `201` Created • `202` Accepted (antrean FCM) • `401` Unauthenticated • `403` Forbidden / Akun nonaktif • `404` Not Found • `422` Validation Error (`{success:false, message, errors}`) • `429` Too Many Requests • `500` Server Error • `503` Health Degraded.\n".
            '- **Unduhan Langsung:** [Postman Collection](/downloads/postman-collection.json) • [Postman Environment](/downloads/postman-environment.json) • [OpenAPI 3.1 JSON](/downloads/openapi.json)',
        ]));

        $servers = [
            Server::make($appUrl)->setDescription('Server Aktif (APP_URL)'),
        ];

        $knownServers = [
            'https://kelola-api.ytcode.my.id' => 'Server Produksi Kelas (Coolify)',
            'http://localhost:8000' => 'Server Pengembangan Lokal',
        ];

        foreach ($knownServers as $url => $description) {
            if ($url !== $appUrl) {
                $servers[] = Server::make($url)->setDescription($description);
            }
        }

        $openApi->servers = $servers;
    }

    private function configureSecurityScheme(OpenApi $openApi): void
    {
        $scheme = SecurityScheme::http('bearer', 'Sanctum Personal Access Token')
            ->setDescription(
                'Autentikasi Bearer Token Laravel Sanctum. Tempel nilai `data.token` dari `POST /api/v1/auth/login` atau `POST /api/v1/auth/register` (format `ID|randomToken`). Jangan isi placeholder `123`.'
            );

        $openApi->components->addSecurityScheme('http', $scheme);
    }

    private function registerComponentSchemas(Components $components): void
    {
        $components->addSchema('Role', Schema::fromType(
            $this->obj([
                'id' => $this->int(1),
                'name' => $this->str('user')->enum(['admin', 'user']),
                'display_name' => $this->str('Pengguna Mobile'),
                'description' => $this->str('Mengelola item, media, sinkronisasi, dan notifikasi milik sendiri.', true),
            ], ['id', 'name', 'display_name'])
        ));

        $components->addSchema('User', Schema::fromType(
            $this->obj([
                'id' => $this->int(2),
                'name' => $this->str('Budi Santoso'),
                'email' => $this->str('mahasiswa@kelola.test')->format('email'),
                'phone' => $this->str('081234567891', true),
                'avatar_url' => $this->str(null, true)->format('uri'),
                'is_active' => $this->bool(true),
                'roles' => $this->arrOf($this->ref($components, 'Role')),
                'email_verified_at' => $this->dt('2026-12-22T05:00:00+00:00', true),
                'created_at' => $this->dt('2026-12-22T05:00:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:00:00+00:00'),
            ], ['id', 'name', 'email', 'is_active'])
        ));

        $components->addSchema('Category', Schema::fromType(
            $this->obj([
                'id' => $this->int(1),
                'name' => $this->str('Elektronik'),
                'slug' => $this->str('elektronik'),
                'description' => $this->str('Perangkat keras, laptop, scanner, dan perlengkapan TI.', true),
                'is_active' => $this->bool(true),
                'items_count' => $this->int(3),
                'created_at' => $this->dt('2026-12-22T05:00:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:00:00+00:00'),
            ], ['id', 'name', 'slug', 'is_active'])
        ));

        $components->addSchema('Media', Schema::fromType(
            $this->obj([
                'id' => $this->int(10),
                'user_id' => $this->int(2),
                'mediable_type' => $this->str('Item', true),
                'mediable_id' => $this->int(1, true),
                'disk' => $this->str('public'),
                'path' => $this->str('media/2026/12/scanner-gudang.jpg'),
                'url' => $this->str('https://kelola-api.ytcode.my.id/storage/media/2026/12/scanner-gudang.jpg')->format('uri'),
                'original_name' => $this->str('scanner-gudang.jpg'),
                'file_name' => $this->str('scanner-gudang.jpg'),
                'mime_type' => $this->str('image/jpeg'),
                'size' => $this->int(109240),
                'collection' => $this->str('thumbnail'),
                'user' => $this->ref($components, 'User'),
                'created_at' => $this->dt('2026-12-22T05:15:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:15:00+00:00'),
            ], ['id', 'user_id', 'disk', 'path', 'url', 'original_name', 'file_name', 'mime_type', 'size', 'collection'])
        ));

        $components->addSchema('Item', Schema::fromType(
            $this->obj([
                'id' => $this->int(1),
                'user_id' => $this->int(2),
                'category_id' => $this->int(1, true),
                'code' => $this->str('KLL-101', true),
                'name' => $this->str('Scanner Barcode Wireless'),
                'description' => $this->str('Scanner 2D wireless untuk pencatatan stok gudang.', true),
                'status' => $this->str('active')->enum(['active', 'draft', 'archived']),
                'quantity' => $this->int(8),
                'min_stock' => $this->int(5),
                'stock_status' => $this->str('available')->enum(['available', 'low_stock', 'out_of_stock']),
                'stock_status_label' => $this->str('Tersedia'),
                'unit' => $this->str('unit'),
                'price' => $this->num(950000, true),
                'metadata' => $this->obj([
                    'location' => $this->str('Rak A-02'),
                    'condition' => $this->str('Baik'),
                ], [], true)->examples([['location' => 'Rak A-02', 'condition' => 'Baik']]),
                'category' => $this->ref($components, 'Category'),
                'user' => $this->ref($components, 'User'),
                'media' => $this->arrOf($this->ref($components, 'Media')),
                'created_at' => $this->dt('2026-12-22T05:00:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:10:00+00:00'),
            ], ['id', 'user_id', 'name', 'status', 'quantity', 'min_stock', 'stock_status', 'unit'])
        ));

        $components->addSchema('DeviceToken', Schema::fromType(
            $this->obj([
                'id' => $this->int(5),
                'user_id' => $this->int(2),
                'platform' => $this->str('android')->enum(['android', 'ios', 'web']),
                'device_name' => $this->str('Pixel 7 Emulator', true),
                'app_version' => $this->str('1.0.0', true),
                'is_active' => $this->bool(true),
                'last_used_at' => $this->dt('2026-12-22T05:12:00+00:00', true),
                'created_at' => $this->dt('2026-12-22T05:12:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:12:00+00:00'),
            ], ['id', 'user_id', 'platform', 'is_active'])
        ));

        $components->addSchema('AppNotification', Schema::fromType(
            $this->obj([
                'id' => $this->int(12),
                'user_id' => $this->int(2),
                'sender_id' => $this->int(1, true),
                'title' => $this->str('Peringatan Stok Menipis'),
                'body' => $this->str('Stok Scanner Barcode Wireless tersisa 2 unit. Segera lakukan pengecekan.'),
                'data' => $this->obj([
                    'screen' => $this->str('item-detail'),
                    'item_id' => $this->str('1'),
                ], [], true)->examples([['screen' => 'item-detail', 'item_id' => '1']]),
                'fcm_status' => $this->str('sent')->enum(['pending', 'sent', 'failed', 'skipped']),
                'sent_count' => $this->int(1),
                'failed_count' => $this->int(0),
                'is_read' => $this->bool(false),
                'read_at' => $this->dt(null, true),
                'sent_at' => $this->dt('2026-12-22T05:16:00+00:00', true),
                'created_at' => $this->dt('2026-12-22T05:16:00+00:00'),
                'updated_at' => $this->dt('2026-12-22T05:16:00+00:00'),
            ], ['id', 'user_id', 'title', 'body', 'fcm_status', 'sent_count', 'failed_count', 'is_read'])
        ));

        $components->addSchema('AdminNotificationBatch', Schema::fromType(
            $this->obj([
                'batch_id' => $this->str('9e2c1a40-4d33-4a8e-b7b1-1234567890ab'),
                'title' => $this->str('Pembaruan Jadwal Audit Stok'),
                'body' => $this->str('Mohon sinkronkan data inventaris sebelum pukul 17.00 WIB.'),
                'target_label' => $this->str('Semua'),
                'recipients_count' => $this->int(25),
                'sent_count' => $this->int(24),
                'failed_count' => $this->int(1),
                'status_label' => $this->str('Terkirim (24/25)'),
                'created_at' => $this->dt('2026-12-22T05:16:00+00:00'),
            ], ['batch_id', 'title', 'body', 'target_label', 'recipients_count', 'sent_count', 'failed_count', 'status_label'])
        ));

        $components->addSchema('SyncLog', Schema::fromType(
            $this->obj([
                'id' => $this->int(8),
                'user_id' => $this->int(2),
                'direction' => $this->str('push')->enum(['pull', 'push']),
                'source' => $this->str('mobile')->enum(['web', 'mobile', 'system']),
                'status' => $this->str('success')->enum(['success', 'partial', 'failed']),
                'records_count' => $this->int(3),
                'conflicts_count' => $this->int(0),
                'summary' => $this->str('Kirim 3 perubahan (0 konflik, 0 gagal)', true),
                'error_message' => $this->str(null, true),
                'user' => $this->ref($components, 'User'),
                'synced_at' => $this->dt('2026-12-22T05:20:00+00:00'),
                'created_at' => $this->dt('2026-12-22T05:20:00+00:00'),
            ], ['id', 'user_id', 'direction', 'source', 'status', 'records_count', 'conflicts_count'])
        ));

        $components->addSchema('ActivityLog', Schema::fromType(
            $this->obj([
                'id' => $this->int(15),
                'user_id' => $this->int(2, true),
                'action' => $this->str('item.created'),
                'description' => $this->str('Budi Santoso menambahkan Scanner Barcode Wireless'),
                'subject_type' => $this->str('Item', true),
                'subject_id' => $this->int(1, true),
                'source' => $this->str('mobile')->enum(['web', 'mobile', 'system']),
                'status' => $this->str('success')->enum(['success', 'conflict', 'failed']),
                'metadata' => $this->obj([], [], true),
                'user' => $this->ref($components, 'User'),
                'created_at' => $this->dt('2026-12-22T05:20:00+00:00'),
            ], ['id', 'action', 'description', 'source', 'status'])
        ));

        $components->addSchema('PaginationMeta', Schema::fromType(
            $this->obj([
                'current_page' => $this->int(1),
                'from' => $this->int(1, true),
                'last_page' => $this->int(1),
                'per_page' => $this->int(15),
                'to' => $this->int(3, true),
                'total' => $this->int(3),
            ], ['current_page', 'last_page', 'per_page', 'total'])
        ));

        $components->addSchema('PaginationLinks', Schema::fromType(
            $this->obj([
                'first' => $this->str('https://kelola-api.ytcode.my.id/api/v1/items?page=1', true),
                'last' => $this->str('https://kelola-api.ytcode.my.id/api/v1/items?page=1', true),
                'prev' => $this->str(null, true),
                'next' => $this->str(null, true),
            ])
        ));

        $components->addSchema('AuthTokenData', Schema::fromType(
            $this->obj([
                'token' => $this->str('1|KelolaSanctumTokenExample9a8b7c6d5e'),
                'token_type' => $this->str('Bearer'),
                'user' => $this->ref($components, 'User'),
            ], ['token', 'token_type', 'user'])
        ));

        $components->addSchema('ErrorResponse', Schema::fromType(
            $this->obj([
                'success' => $this->bool(false),
                'message' => $this->str('Tidak terautentikasi.'),
            ], ['success', 'message'])
        ));

        $components->addSchema('ValidationErrorResponse', Schema::fromType(
            $this->obj([
                'success' => $this->bool(false),
                'message' => $this->str('Data yang dikirim tidak valid.'),
                'errors' => $this->obj([
                    'email' => $this->arrOf($this->str('Email wajib diisi dengan format email yang valid.')),
                ], [], true)->examples([[
                    'email' => ['Email wajib diisi dengan format email yang valid.'],
                ]]),
            ], ['success', 'message', 'errors'])
        ));
    }

    private function registerSharedErrorResponses(Components $components): void
    {
        $components->responses['AuthenticationException'] = $this->errorResponse(
            401,
            'Autentikasi diperlukan atau token Bearer tidak valid.',
            'Tidak terautentikasi.',
            $components,
        );

        $components->responses['AuthorizationException'] = $this->errorResponse(
            403,
            'Akses ditolak: role tidak mencukupi, akun nonaktif, atau bukan pemilik resource.',
            'Anda tidak memiliki izin untuk mengakses resource ini.',
            $components,
        );

        $components->responses['ModelNotFoundException'] = $this->errorResponse(
            404,
            'Resource atau endpoint tidak ditemukan.',
            'Data tidak ditemukan.',
            $components,
        );

        $components->responses['ValidationException'] = Response::make(422)
            ->setDescription('Validasi input gagal. Periksa rincian field pada properti `errors`.')
            ->setContent('application/json', Schema::fromType($this->ref($components, 'ValidationErrorResponse')));

        $components->responses['TooManyRequestsException'] = $this->errorResponse(
            429,
            'Batas laju permintaan (rate limit) terlampaui.',
            'Terlalu banyak permintaan. Silakan coba lagi beberapa saat.',
            $components,
        );
    }

    private function enrichOperation(Operation $operation, string $path, Components $components): void
    {
        $this->localizeParameters($operation->parameters);

        if (strtoupper($operation->method) === 'POST' && $path === '/api/v1/sync') {
            $operation->addRequestBodyObject($this->buildSyncPushRequestBody($components));
        } elseif ($operation->requestBodyObject !== null) {
            $this->localizeRequestBody($operation, $path);
        }

        $spec = $this->endpointSpec($operation, $path, $components);
        if ($spec === null) {
            return;
        }

        $operation->summary($spec['summary']);
        $operation->description($spec['description']);
        $operation->responses = $spec['responses'];
    }

    /**
     * @return array{summary: string, description: string, responses: array<int, Response|Reference>}|null
     */
    private function endpointSpec(Operation $operation, string $path, Components $components): ?array
    {
        $method = strtoupper($operation->method);
        $key = $method.' '.$path;

        $userRef = $this->ref($components, 'User');
        $roleRef = $this->ref($components, 'Role');
        $catRef = $this->ref($components, 'Category');
        $itemRef = $this->ref($components, 'Item');
        $mediaRef = $this->ref($components, 'Media');
        $deviceRef = $this->ref($components, 'DeviceToken');
        $notifRef = $this->ref($components, 'AppNotification');
        $batchRef = $this->ref($components, 'AdminNotificationBatch');
        $syncLogRef = $this->ref($components, 'SyncLog');
        $activityRef = $this->ref($components, 'ActivityLog');
        $authDataRef = $this->ref($components, 'AuthTokenData');

        return match ($key) {
            'GET /api/v1/health' => [
                'summary' => 'Pemeriksaan kesehatan layanan & database',
                'description' => '**Akses:** Publik (tanpa token). Memeriksa status aplikasi dan koneksi PDO database. Mengembalikan `200` bila normal atau `503` bila database gagal.',
                'responses' => [
                    $this->successResponse(200, 'Layanan dan koneksi database berjalan normal.', 'Layanan berjalan normal.', $this->obj([
                        'status' => $this->str('ok'),
                        'app' => $this->str('Kelola'),
                        'version' => $this->str('1.0.0'),
                        'database' => $this->str('connected'),
                        'timestamp' => $this->dt('2026-12-22T05:10:00+00:00'),
                    ], ['status', 'app', 'version', 'database', 'timestamp'])),
                    $this->errorResponse(503, 'Koneksi database gagal.', 'Layanan tidak sehat: koneksi database gagal.', $components),
                ],
            ],

            'POST /api/v1/auth/register' => [
                'summary' => 'Registrasi mandiri akun mahasiswa (role user)',
                'description' => "**Akses:** Publik (`throttle:login`, 10 req/menit).\n\nJalur utama bagi mahasiswa untuk membuat akun dan langsung memperoleh Bearer Token Sanctum (`role: user`). Tidak perlu registrasi lewat web.",
                'responses' => [
                    $this->successResponse(201, 'Akun baru berhasil dibuat beserta Bearer Token Sanctum.', 'Registrasi berhasil.', $authDataRef),
                    $this->validationErrorRef($components),
                    $this->rateLimitRef($components),
                ],
            ],

            'POST /api/v1/auth/login' => [
                'summary' => 'Masuk dengan email & kata sandi untuk mendapatkan token',
                'description' => "**Akses:** Publik (`throttle:login`, 10 req/menit).\n\nMenghasilkan `data.token` Sanctum tanpa kedaluwarsa otomatis (`expiration => null`). Mengembalikan `401` jika kredensial salah atau `403` jika akun dinonaktifkan.",
                'responses' => [
                    $this->successResponse(200, 'Login berhasil dan token Sanctum diterbitkan.', 'Login berhasil.', $authDataRef),
                    $this->errorResponse(401, 'Email atau password tidak valid.', 'Email atau password tidak valid.', $components),
                    $this->errorResponse(403, 'Akun pengguna berstatus nonaktif.', 'Akun Anda dinonaktifkan. Silakan hubungi administrator.', $components),
                    $this->validationErrorRef($components),
                    $this->rateLimitRef($components),
                ],
            ],

            'POST /api/v1/auth/forgot-password' => [
                'summary' => 'Kirim tautan reset kata sandi via email',
                'description' => '**Akses:** Publik (`throttle:login`). Mengirim email berisi tautan reset kata sandi jika alamat email terdaftar.',
                'responses' => [
                    $this->successResponse(200, 'Permintaan tautan reset kata sandi diproses.', 'Jika email terdaftar, tautan reset password telah dikirim.', $this->nullableMixed()),
                    $this->validationErrorRef($components),
                    $this->rateLimitRef($components),
                ],
            ],

            'POST /api/v1/auth/reset-password' => [
                'summary' => 'Atur ulang kata sandi menggunakan token reset',
                'description' => '**Akses:** Publik (`throttle:login`). Memperbarui kata sandi pengguna berdasarkan token email reset dan mencabut seluruh token Sanctum aktif.',
                'responses' => [
                    $this->successResponse(200, 'Kata sandi berhasil direset.', 'Password berhasil direset. Silakan login kembali.', $this->nullableMixed()),
                    $this->validationErrorRef($components),
                    $this->rateLimitRef($components),
                ],
            ],

            'POST /api/v1/auth/logout' => [
                'summary' => 'Cabut token sesi saat ini (atau seluruh perangkat)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Kirim `{"all_devices": true}` untuk mencabut seluruh token perangkat milik akun Anda.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Token berhasil dicabut.', 'Logout berhasil.', $this->nullableMixed()),
                ], $this->authErrorRefs($components)),
            ],

            'DELETE /api/v1/auth/tokens' => [
                'summary' => 'Cabut daftar token Sanctum aktif',
                'description' => '**Akses:** `auth:sanctum`, `active`. Tambahkan query `?except_current=1` untuk hanya mencabut token pada perangkat lain.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Token aktif berhasil dicabut.', 'Token aktif berhasil dicabut.', $this->nullableMixed()),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/auth/me' => [
                'summary' => 'Ambil profil pengguna aktif & metadata token/sync',
                'description' => '**Akses:** `auth:sanctum`, `active`. Mengembalikan profil pengguna, daftar `roles`, serta ringkasan `meta` (`active_tokens_count`, `device_tokens_count`, `last_sync_at`).',
                'responses' => array_merge([
                    $this->successResponse(200, 'Profil pengguna beserta metadata sesi.', 'Profil pengguna berhasil diambil.', $userRef, [
                        'meta' => $this->obj([
                            'active_tokens_count' => $this->int(2),
                            'device_tokens_count' => $this->int(1),
                            'last_sync_at' => $this->dt('2026-12-22T05:20:00+00:00', true),
                        ], ['active_tokens_count', 'device_tokens_count']),
                    ]),
                ], $this->authErrorRefs($components)),
            ],

            'PUT /api/v1/auth/profile' => [
                'summary' => 'Perbarui profil pengguna aktif',
                'description' => '**Akses:** `auth:sanctum`, `active`. Memperbarui `name`, `email`, dan `phone` akun yang sedang login.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Profil pengguna diperbarui.', 'Profil berhasil diperbarui.', $userRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'PUT /api/v1/auth/password' => [
                'summary' => 'Ubah kata sandi & opsi cabut token perangkat lain',
                'description' => '**Akses:** `auth:sanctum`, `active`. Secara default (`revoke_other_tokens: true`), token di perangkat lain langsung dicabut.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Kata sandi berhasil diperbarui.', 'Password berhasil diperbarui.', $this->nullableMixed()),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/roles' => [
                'summary' => 'Daftar seluruh role sistem (Admin)',
                'description' => '**Akses:** `admin`. Mengembalikan daftar role (`admin`, `user`). Role `user` akan menerima `403 Forbidden`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Daftar role tersedia.', 'Daftar role berhasil diambil.', $this->arrOf($roleRef)),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/users' => [
                'summary' => 'Daftar pengguna paginasi (Admin)',
                'description' => '**Akses:** `admin`. Mendukung filter `q`, `role`, `is_active`, dan `per_page`.',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar pengguna paginasi.', 'Daftar pengguna berhasil diambil.', $userRef),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/users' => [
                'summary' => 'Buat akun pengguna baru (Admin)',
                'description' => '**Akses:** `admin`. Menambahkan pengguna baru sekaligus menetapkan role (`roles`).',
                'responses' => array_merge([
                    $this->successResponse(201, 'Pengguna berhasil dibuat.', 'Pengguna berhasil dibuat.', $userRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/users/{user}' => [
                'summary' => 'Detail pengguna berdasarkan ID (Admin)',
                'description' => '**Akses:** `admin`. Menampilkan profil lengkap pengguna beserta `roles`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Detail pengguna.', 'Detail pengguna berhasil diambil.', $userRef),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'PUT /api/v1/users/{user}', 'PATCH /api/v1/users/{user}' => [
                'summary' => 'Perbarui data & status aktif pengguna (Admin)',
                'description' => '**Akses:** `admin`. Menonaktifkan pengguna (`is_active: false`) otomatis mencabut seluruh token aktifnya.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Pengguna diperbarui.', 'Pengguna berhasil diperbarui.', $userRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'DELETE /api/v1/users/{user}' => [
                'summary' => 'Nonaktifkan & hapus pengguna (Admin)',
                'description' => '**Akses:** `admin`. Menonaktifkan akun, mencabut seluruh token, dan melakukan soft-delete (admin tidak dapat menghapus akun sendiri).',
                'responses' => array_merge([
                    $this->successResponse(200, 'Pengguna dinonaktifkan dan dihapus.', 'Pengguna berhasil dinonaktifkan dan dihapus.', $this->nullableMixed()),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'GET /api/v1/categories' => [
                'summary' => 'Daftar kategori inventaris (paginasi)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Mengembalikan `items_count` yang otomatis dihitung sesuai cakupan data user (atau seluruh item bagi `admin`).',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar kategori paginasi.', 'Daftar kategori berhasil diambil.', $catRef),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/categories' => [
                'summary' => 'Tambah kategori baru (Admin)',
                'description' => '**Akses:** `admin`. Membuat kategori baru (`slug` otomatis dibuat dari `name` jika dikosongkan).',
                'responses' => array_merge([
                    $this->successResponse(201, 'Kategori berhasil dibuat.', 'Kategori berhasil dibuat.', $catRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/categories/{category}' => [
                'summary' => 'Detail kategori berdasarkan ID',
                'description' => '**Akses:** `auth:sanctum`, `active`. Menampilkan detail kategori beserta `items_count`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Detail kategori.', 'Detail kategori berhasil diambil.', $catRef),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'PUT /api/v1/categories/{category}', 'PATCH /api/v1/categories/{category}' => [
                'summary' => 'Perbarui kategori (Admin)',
                'description' => '**Akses:** `admin`. Memperbarui nama, slug, deskripsi, atau status aktif kategori.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Kategori diperbarui.', 'Kategori berhasil diperbarui.', $catRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'DELETE /api/v1/categories/{category}' => [
                'summary' => 'Hapus kategori (Admin)',
                'description' => '**Akses:** `admin`. Melakukan soft-delete kategori.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Kategori dihapus.', 'Kategori berhasil dihapus.', $this->nullableMixed()),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'GET /api/v1/items' => [
                'summary' => 'Daftar item inventaris (terisolasi per user)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Role `user` hanya melihat item milik sendiri; `admin` dapat melihat semua atau memfilter `?user_id=`. Mendukung pencarian `q`, `category_id`, `status`, `stock_status`, `updated_after`, `sort_by`, `sort_dir`.',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar item paginasi.', 'Daftar item berhasil diambil.', $itemRef),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/items' => [
                'summary' => 'Tambah item inventaris baru',
                'description' => '**Akses:** `auth:sanctum`, `active`. Membuat item baru atas nama pengguna aktif dan dapat melampirkan `media_ids` yang sudah diunggah.',
                'responses' => array_merge([
                    $this->successResponse(201, 'Item berhasil dibuat.', 'Item berhasil dibuat.', $itemRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/items/{item}' => [
                'summary' => 'Detail item inventaris',
                'description' => '**Akses:** Pemilik item (`item.user_id === user.id`) atau `admin`. Mengakses item milik user lain mengembalikan `403`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Detail item beserta kategori, pemilik, dan media.', 'Detail item berhasil diambil.', $itemRef),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'PUT /api/v1/items/{item}', 'PATCH /api/v1/items/{item}' => [
                'summary' => 'Perbarui item inventaris',
                'description' => '**Akses:** Pemilik item atau `admin`. Memperbarui atribut item dan lampiran `media_ids`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Item berhasil diperbarui.', 'Item berhasil diperbarui.', $itemRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'DELETE /api/v1/items/{item}' => [
                'summary' => 'Hapus item inventaris (soft-delete)',
                'description' => '**Akses:** Pemilik item atau `admin`. Melakukan soft-delete item sehingga ikut muncul di `deleted_ids` pada endpoint `/api/v1/sync`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Item berhasil dihapus.', 'Item berhasil dihapus.', $this->nullableMixed()),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'GET /api/v1/media' => [
                'summary' => 'Daftar file media terunggah beserta ringkasan ukuran',
                'description' => '**Akses:** `auth:sanctum`, `active` (terisolasi per `user_id` kecuali `admin`). Mengembalikan daftar file paginasi beserta objek `summary` (`total_files`, `total_size_bytes`).',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar media paginasi beserta summary.', 'Daftar media berhasil diambil.', $mediaRef, [
                        'summary' => $this->obj([
                            'total_files' => $this->int(4),
                            'total_size_bytes' => $this->int(482100),
                        ], ['total_files', 'total_size_bytes']),
                    ]),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/media' => [
                'summary' => 'Unggah file gambar/dokumen (multipart/form-data)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Maksimal `10 MB` (`jpg, jpeg, png, webp, gif, pdf, doc, docx, xls, xlsx, csv, txt`). Opsional kaitkan ke `mediable_type=item` + `mediable_id`.',
                'responses' => array_merge([
                    $this->successResponse(201, 'File berhasil disimpan ke storage.', 'File berhasil diunggah.', $mediaRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/media/{media}' => [
                'summary' => 'Detail metadata media',
                'description' => '**Akses:** Pemilik media atau `admin`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Detail metadata media.', 'Detail media berhasil diambil.', $mediaRef),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'DELETE /api/v1/media/{media}' => [
                'summary' => 'Hapus file media dari storage & database',
                'description' => '**Akses:** Pemilik media atau `admin`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'File berhasil dihapus.', 'File berhasil dihapus.', $this->nullableMixed()),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'POST /api/v1/device-tokens' => [
                'summary' => 'Daftarkan atau perbarui token FCM perangkat mobile',
                'description' => '**Akses:** `auth:sanctum`, `active`. Melakukan upsert token FCM berdasarkan hash SHA-256 (`201` jika token baru, `200` jika pembaruan).',
                'responses' => array_merge([
                    $this->successResponse(201, 'Token perangkat FCM baru terdaftar.', 'Token perangkat berhasil didaftarkan.', $deviceRef),
                    $this->successResponse(200, 'Metadata token perangkat FCM yang sudah ada diperbarui.', 'Token perangkat berhasil didaftarkan.', $deviceRef),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'DELETE /api/v1/device-tokens/{deviceToken}' => [
                'summary' => 'Hapus token FCM perangkat',
                'description' => '**Akses:** Pemilik token atau `admin`. Cocok dipanggil saat pengguna menonaktifkan notifikasi atau logout dari perangkat.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Token perangkat berhasil dihapus.', 'Token perangkat berhasil dihapus.', $this->nullableMixed()),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'GET /api/v1/notifications' => [
                'summary' => 'Daftar notifikasi in-app pengguna & jumlah belum dibaca',
                'description' => '**Akses:** `auth:sanctum`, `active`. Gunakan `?unread_only=1` untuk memfilter notifikasi belum dibaca. Mengembalikan `unread_count` pada level root JSON.',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar notifikasi pengguna beserta unread_count.', 'Riwayat notifikasi berhasil diambil.', $notifRef, [
                        'unread_count' => $this->int(2),
                    ]),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/notifications/read-all' => [
                'summary' => 'Tandai seluruh notifikasi sebagai sudah dibaca',
                'description' => '**Akses:** `auth:sanctum`, `active`. Mengembalikan jumlah notifikasi yang baru ditandai pada `data.marked_count`.',
                'responses' => array_merge([
                    $this->successResponse(200, 'Semua notifikasi ditandai dibaca.', 'Semua notifikasi ditandai telah dibaca.', $this->obj([
                        'marked_count' => $this->int(3),
                    ], ['marked_count'])),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/notifications/{notification}/read' => [
                'summary' => 'Tandai satu notifikasi sebagai sudah dibaca',
                'description' => '**Akses:** Pemilik notifikasi (`notification.user_id === user.id`).',
                'responses' => array_merge([
                    $this->successResponse(200, 'Notifikasi ditandai telah dibaca.', 'Notifikasi ditandai telah dibaca.', $notifRef),
                ], $this->authErrorRefs($components, includeNotFound: true)),
            ],

            'GET /api/v1/admin/notifications' => [
                'summary' => 'Riwayat batch siaran notifikasi FCM (Admin)',
                'description' => '**Akses:** `admin`. Menampilkan riwayat pengiriman per `batch_id` dan statistik `summary` (`registered_devices_count`, `total_notifications_sent`).',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Riwayat batch notifikasi admin.', 'Riwayat notifikasi admin berhasil diambil.', $batchRef, [
                        'summary' => $this->obj([
                            'registered_devices_count' => $this->int(18),
                            'total_notifications_sent' => $this->int(142),
                        ], ['registered_devices_count', 'total_notifications_sent']),
                    ]),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/admin/notifications' => [
                'summary' => 'Kirim push notification FCM & in-app (Admin)',
                'description' => "**Akses:** `admin`.\n\nMengantrekan `SendPushNotificationJob` ke Laravel Queue untuk mengirim FCM melalui `kreait/firebase-php` sekaligus menyimpan notifikasi in-app. Wajib memilih minimal salah satu target: `user_ids`, `role`, atau `broadcast: true`.",
                'responses' => array_merge([
                    $this->successResponse(202, 'Notifikasi dijadwalkan ke antrean pengiriman FCM.', 'Notifikasi dijadwalkan untuk dikirim.', $this->obj([
                        'batch_id' => $this->str('9e2c1a40-4d33-4a8e-b7b1-1234567890ab'),
                        'target_label' => $this->str('Semua'),
                        'queued_count' => $this->int(25),
                        'notifications' => $this->arrOf($notifRef),
                    ], ['batch_id', 'target_label', 'queued_count', 'notifications'])),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/sync' => [
                'summary' => 'Tarik perubahan inkremental dari server (Pull Sync)',
                'description' => "**Akses:** `auth:sanctum`, `active`.\n\nMengambil `categories` dan `items` (milik user sendiri untuk role `user`) yang berubah setelah `updated_after`, beserta daftar **`deleted_ids`** (tombstone soft-delete). Simpan `data.sync_timestamp` untuk pemanggilan berikutnya.",
                'responses' => array_merge([
                    $this->successResponse(200, 'Data perubahan inkremental dan tombstone deleted_ids.', 'Data sinkronisasi berhasil diambil.', $this->obj([
                        'sync_timestamp' => $this->dt('2026-12-22T05:25:00+00:00'),
                        'updated_after' => $this->dt('2026-12-22T05:00:00+00:00', true),
                        'changes' => $this->obj([
                            'categories' => $this->obj([
                                'upserted' => $this->arrOf($catRef),
                                'deleted_ids' => $this->arrOf($this->int(4)),
                                'has_more' => $this->bool(false),
                            ], ['upserted', 'deleted_ids', 'has_more']),
                            'items' => $this->obj([
                                'upserted' => $this->arrOf($itemRef),
                                'deleted_ids' => $this->arrOf($this->int(12)),
                                'has_more' => $this->bool(false),
                            ], ['upserted', 'deleted_ids', 'has_more']),
                        ]),
                    ], ['sync_timestamp', 'updated_after', 'changes'])),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'POST /api/v1/sync' => [
                'summary' => 'Kirim antrean perubahan offline dari mobile (Push Sync)',
                'description' => "**Akses:** `auth:sanctum`, `active`.\n\nMenggunakan array **`items[]`** (berisi `client_id`, `action`, `id`, `client_updated_at`, `payload`). Konflik timestamp mengembalikan record server terbaru pada `conflicts[].server_record`.",
                'responses' => array_merge([
                    $this->successResponse(200, 'Hasil pemrosesan batch sinkronisasi offline.', 'Sinkronisasi perubahan berhasil.', $this->obj([
                        'sync_timestamp' => $this->dt('2026-12-22T05:26:00+00:00'),
                        'applied' => $this->arrOf($this->obj([
                            'index' => $this->int(0),
                            'client_id' => $this->str('tmp-1', true),
                            'action' => $this->str('create')->enum(['create', 'update', 'delete']),
                            'id' => $this->int(15),
                            'item' => $itemRef,
                        ], ['index', 'action'])),
                        'conflicts' => $this->arrOf($this->obj([
                            'index' => $this->int(1),
                            'client_id' => $this->str('local-2', true),
                            'id' => $this->int(5),
                            'action' => $this->str('update'),
                            'reason' => $this->str('Data di server lebih baru daripada salinan lokal.'),
                            'server_record' => $itemRef,
                        ], ['index', 'id', 'action', 'reason', 'server_record'])),
                        'errors' => $this->arrOf($this->obj([
                            'index' => $this->int(2),
                            'client_id' => $this->str('tmp-9', true),
                            'id' => $this->int(99, true),
                            'action' => $this->str('delete'),
                            'reason' => $this->str('Item tidak ditemukan atau sudah dihapus.'),
                        ], ['index', 'action', 'reason'])),
                    ], ['sync_timestamp', 'applied', 'conflicts', 'errors'])),
                    $this->validationErrorRef($components),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/sync/logs' => [
                'summary' => 'Riwayat sinkronisasi (terisolasi per user)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Menampilkan log `pull`/`push` beserta `summary` 24 jam terakhir.',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Riwayat log sinkronisasi.', 'Riwayat sinkronisasi berhasil diambil.', $syncLogRef, [
                        'summary' => $this->obj([
                            'success_24h' => $this->int(4),
                            'failed_24h' => $this->int(0),
                            'last_sync_at' => $this->dt('2026-12-22T05:26:00+00:00', true),
                        ], ['success_24h', 'failed_24h']),
                    ]),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/activities' => [
                'summary' => 'Log aktivitas perubahan data (terisolasi per user)',
                'description' => '**Akses:** `auth:sanctum`, `active`. Kirim header `X-Client-Source: mobile` dari Expo agar tercatat sebagai sumber `mobile`.',
                'responses' => array_merge([
                    $this->paginatedResponse($components, 'Daftar log aktivitas paginasi.', 'Log aktivitas berhasil diambil.', $activityRef),
                ], $this->authErrorRefs($components)),
            ],

            'GET /api/v1/dashboard' => [
                'summary' => 'Ringkasan metrik dashboard, grafik 7 hari & aktivitas terbaru',
                'description' => '**Akses:** `auth:sanctum`, `active`. Metrik dihitung khusus milik pengguna login (atau keseluruhan sistem plus `total_users` & `active_users` jika `admin`).',
                'responses' => array_merge([
                    $this->successResponse(200, 'Ringkasan statistik dashboard.', 'Ringkasan dashboard berhasil diambil.', $this->obj([
                        'summary' => $this->obj([
                            'total_items' => $this->int(12),
                            'low_stock_items' => $this->int(2),
                            'out_of_stock_items' => $this->int(1),
                            'new_items_this_week' => $this->int(4),
                            'total_categories' => $this->int(3),
                            'total_media' => $this->int(5),
                            'total_media_size_bytes' => $this->int(482100),
                            'unread_notifications' => $this->int(2),
                            'registered_devices_count' => $this->int(1),
                            'notifications_sent_count' => $this->int(6),
                            'sync_today_count' => $this->int(3),
                            'sync_success_24h' => $this->int(3),
                            'sync_failed_24h' => $this->int(0),
                            'last_sync_at' => $this->dt('2026-12-22T05:26:00+00:00', true),
                            'total_users' => $this->int(26),
                            'active_users' => $this->int(25),
                        ]),
                        'items_by_status' => $this->obj([
                            'active' => $this->int(10),
                            'draft' => $this->int(2),
                        ], [], true)->examples([['active' => 10, 'draft' => 2]]),
                        'items_by_category' => $this->arrOf($this->obj([
                            'id' => $this->int(1),
                            'name' => $this->str('Elektronik'),
                            'items_count' => $this->int(7),
                        ], ['id', 'name', 'items_count'])),
                        'activity_chart_7_days' => $this->arrOf($this->obj([
                            'date' => $this->str('2026-12-22'),
                            'label' => $this->str('Sel'),
                            'web_count' => $this->int(2),
                            'mobile_count' => $this->int(5),
                        ], ['date', 'label', 'web_count', 'mobile_count'])),
                        'recent_items' => $this->arrOf($itemRef),
                        'recent_activities' => $this->arrOf($activityRef),
                    ], ['summary', 'items_by_status', 'items_by_category', 'activity_chart_7_days', 'recent_items', 'recent_activities'])),
                ], $this->authErrorRefs($components)),
            ],

            default => null,
        };
    }

    private function localizeRequestBody(Operation $operation, string $path): void
    {
        $body = $operation->requestBodyObject;
        if ($body === null) {
            return;
        }

        foreach ($body->content as $mediaType => $content) {
            $schema = $content instanceof Schema ? $content : null;
            if ($schema === null && method_exists($content, 'getSchema')) {
                $schema = $content->getSchema();
            }

            if ($schema instanceof Schema) {
                $this->applyIndonesianExamples($schema->type, $path);
            }
        }
    }

    /**
     * @param  array<int, Parameter|Reference>  $parameters
     */
    private function localizeParameters(array $parameters): void
    {
        $paramExamples = [
            'q' => 'Scanner',
            'role' => 'user',
            'is_active' => true,
            'per_page' => 15,
            'page' => 1,
            'category_id' => 1,
            'status' => 'active',
            'stock_status' => 'available',
            'sort_by' => 'updated_at',
            'sort_dir' => 'desc',
            'updated_after' => '2026-12-22T05:00:00+00:00',
            'mediable_type' => 'item',
            'mediable_id' => 1,
            'collection' => 'thumbnail',
            'unread_only' => true,
            'direction' => 'push',
            'source' => 'mobile',
            'action' => 'item.created',
            'except_current' => true,
            'limit' => 100,
        ];

        foreach ($parameters as $param) {
            if (! $param instanceof Parameter || $param->schema === null) {
                continue;
            }

            $type = $param->schema->type;
            if (array_key_exists($param->name, $paramExamples) && empty($type->examples)) {
                $type->examples([$paramExamples[$param->name]]);
            }
        }
    }

    private function buildSyncPushRequestBody(Components $components): RequestBodyObject
    {
        $mutationSchema = $this->obj([
            'client_id' => $this->str('tmp-item-001', true)->setMax(128),
            'action' => $this->str('update')->enum(['create', 'update', 'delete']),
            'id' => $this->int(5, true),
            'client_updated_at' => $this->dt('2026-12-22T05:10:00+00:00', true),
            'payload' => $this->obj([
                'category_id' => $this->int(1, true),
                'code' => $this->str('KLL-101', true)->setMax(64),
                'name' => $this->str('Scanner Barcode Wireless', true)->setMax(255),
                'description' => $this->str('Scanner 2D wireless untuk stok gudang.', true)->setMax(5000),
                'status' => $this->str('active', true)->enum(['active', 'draft', 'archived']),
                'quantity' => $this->int(8, true)->setMin(0),
                'min_stock' => $this->int(5, true)->setMin(0),
                'unit' => $this->str('unit', true)->setMax(32),
                'price' => $this->num(950000, true)->setMin(0),
                'metadata' => $this->obj([
                    'location' => $this->str('Rak A-02'),
                    'condition' => $this->str('Baik'),
                ], [], true)->nullable(true)->examples([['location' => 'Rak A-02', 'condition' => 'Baik']]),
            ], [], false)->nullable(true),
        ], ['action']);

        $bodyType = $this->obj([
            'items' => $this->arrOf($mutationSchema)
                ->setMin(1)
                ->setMax(100)
                ->examples([[
                    [
                        'client_id' => 'tmp-item-001',
                        'action' => 'create',
                        'payload' => [
                            'category_id' => 1,
                            'code' => 'KLL-101',
                            'name' => 'Scanner Barcode Wireless',
                            'quantity' => 8,
                            'min_stock' => 5,
                            'unit' => 'unit',
                            'status' => 'active',
                            'metadata' => ['location' => 'Rak A-02'],
                        ],
                    ],
                    [
                        'client_id' => 'local-item-5',
                        'action' => 'update',
                        'id' => 5,
                        'client_updated_at' => '2026-12-22T05:10:00+00:00',
                        'payload' => [
                            'quantity' => 10,
                        ],
                    ],
                ]]),
        ], ['items']);

        $components->addSchema('SyncPushRequest', Schema::fromType($bodyType));

        return RequestBodyObject::make()
            ->required(true)
            ->description('Batch perubahan offline menggunakan array `items[]` dengan korelasi `client_id` dan deteksi konflik `client_updated_at`.')
            ->setContent('application/json', Schema::fromType($this->ref($components, 'SyncPushRequest')));
    }

    private function applyIndonesianExamples(Type $type, string $path, ?string $propertyName = null): void
    {
        if ($type instanceof ObjectType) {
            foreach ($type->properties as $propName => $propType) {
                if ($propType instanceof Type) {
                    $this->applyIndonesianExamples($propType, $path, $propName);
                }
            }

            return;
        }

        if ($type instanceof ArrayType && $type->items instanceof Type) {
            if ($propertyName === 'media_ids') {
                $type->examples([[1, 2]]);
            } elseif ($propertyName === 'roles') {
                $type->examples([['user']]);
            } elseif ($propertyName === 'user_ids') {
                $type->examples([[2, 3]]);
            } elseif ($propertyName === 'types') {
                $type->examples([['items', 'categories']]);
            }
            $this->applyIndonesianExamples($type->items, $path, $propertyName);

            return;
        }

        if ($propertyName === null) {
            return;
        }

        $examplesByField = [
            'name' => str_contains($path, 'items') ? 'Scanner Barcode Wireless' : (str_contains($path, 'categories') ? 'Elektronik' : 'Budi Santoso'),
            'email' => str_contains($path, 'login') ? 'mahasiswa@kelola.test' : 'mahasiswa@kelola.test',
            'phone' => '081234567891',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'current_password' => 'password',
            'device_name' => 'Expo Android (Pixel 7)',
            'app_version' => '1.0.0',
            'platform' => 'android',
            'token' => str_contains($path, 'device-tokens') ? 'fcm_token_android_contoh_xyz123' : 'reset_token_contoh_abc123',
            'code' => 'KLL-101',
            'slug' => 'elektronik',
            'description' => str_contains($path, 'items') ? 'Scanner 2D wireless untuk pencatatan stok gudang.' : 'Kategori perangkat dan perlengkapan kerja.',
            'status' => 'active',
            'quantity' => 8,
            'min_stock' => 5,
            'unit' => 'unit',
            'price' => 950000,
            'category_id' => 1,
            'mediable_type' => 'item',
            'mediable_id' => 1,
            'collection' => 'thumbnail',
            'title' => 'Pengingat Sinkronisasi Data',
            'body' => 'Mohon lakukan sinkronisasi data inventaris sebelum pukul 17.00 WIB.',
            'role' => 'user',
            'broadcast' => true,
            'all_devices' => false,
            'revoke_other_tokens' => true,
            'is_active' => true,
            'client_id' => 'tmp-item-001',
            'action' => 'create',
            'id' => 1,
            'client_updated_at' => '2026-12-22T05:10:00+00:00',
        ];

        if (array_key_exists($propertyName, $examplesByField)) {
            $type->examples([$examplesByField[$propertyName]]);
        }
    }

    private function successResponse(
        int $statusCode,
        string $description,
        string $messageExample,
        Type $dataType,
        array $extraRootProperties = [],
    ): Response {
        $properties = array_merge([
            'success' => $this->bool(true),
            'message' => $this->str($messageExample),
            'data' => $dataType,
        ], $extraRootProperties);

        return Response::make($statusCode)
            ->setDescription($description)
            ->setContent('application/json', Schema::fromType($this->obj($properties, ['success', 'message', 'data'])));
    }

    private function paginatedResponse(
        Components $components,
        string $description,
        string $messageExample,
        Type $itemType,
        array $extraRootProperties = [],
    ): Response {
        $properties = array_merge([
            'success' => $this->bool(true),
            'message' => $this->str($messageExample),
            'data' => $this->arrOf($itemType),
            'meta' => $this->ref($components, 'PaginationMeta'),
            'links' => $this->ref($components, 'PaginationLinks'),
        ], $extraRootProperties);

        return Response::make(200)
            ->setDescription($description)
            ->setContent('application/json', Schema::fromType($this->obj($properties, ['success', 'message', 'data', 'meta', 'links'])));
    }

    private function errorResponse(int $code, string $description, string $messageExample, Components $components): Response
    {
        return Response::make($code)
            ->setDescription($description)
            ->setContent('application/json', Schema::fromType(
                $this->obj([
                    'success' => $this->bool(false),
                    'message' => $this->str($messageExample),
                ], ['success', 'message'])
            ));
    }

    /**
     * @return array<int, Reference>
     */
    private function authErrorRefs(Components $components, bool $includeNotFound = false): array
    {
        $refs = [
            new Reference('responses', 'AuthenticationException', $components),
            new Reference('responses', 'AuthorizationException', $components),
        ];

        if ($includeNotFound) {
            $refs[] = new Reference('responses', 'ModelNotFoundException', $components);
        }

        $refs[] = $this->rateLimitRef($components);

        return $refs;
    }

    private function validationErrorRef(Components $components): Reference
    {
        return new Reference('responses', 'ValidationException', $components);
    }

    private function rateLimitRef(Components $components): Reference
    {
        return new Reference('responses', 'TooManyRequestsException', $components);
    }

    private function ref(Components $components, string $schemaName): Reference
    {
        return new Reference('schemas', $schemaName, $components);
    }

    /**
     * @param  array<string, Type>  $properties
     * @param  list<string>  $required
     */
    private function obj(array $properties, array $required = [], bool $additionalProperties = false): ObjectType
    {
        $obj = new ObjectType;
        foreach ($properties as $name => $type) {
            $obj->addProperty($name, $type);
        }
        if ($required !== []) {
            $obj->setRequired($required);
        }
        if ($additionalProperties) {
            $obj->additionalProperties(new MixedType);
        }

        return $obj;
    }

    private function arrOf(Type $itemType): ArrayType
    {
        return (new ArrayType)->setItems($itemType);
    }

    private function str(?string $example = null, bool $nullable = false): StringType
    {
        $type = (new StringType)->nullable($nullable);
        if ($example !== null || $nullable) {
            $type->examples([$example]);
        }

        return $type;
    }

    private function dt(?string $example = null, bool $nullable = false): StringType
    {
        return $this->str($example, $nullable)->format('date-time');
    }

    private function int(?int $example = null, bool $nullable = false): IntegerType
    {
        $type = (new IntegerType)->nullable($nullable);
        if ($example !== null || $nullable) {
            $type->examples([$example]);
        }

        return $type;
    }

    private function num(float|int|null $example = null, bool $nullable = false): NumberType
    {
        $type = (new NumberType)->nullable($nullable);
        if ($example !== null || $nullable) {
            $type->examples([$example]);
        }

        return $type;
    }

    private function bool(bool $example = true, bool $nullable = false): BooleanType
    {
        return (new BooleanType)->nullable($nullable)->examples([$example]);
    }

    private function nullableMixed(): MixedType
    {
        return (new MixedType)->nullable(true)->examples([null]);
    }
}
