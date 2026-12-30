# Dokumentasi REST API — Kelola (`v1`)

Backend REST API Laravel untuk aplikasi mobile **React Native (Expo)** dan **Web Admin**.

---

## 1. Informasi Umum & Akses Dokumentasi

| Item | Nilai / Lokasi |
|---|---|
| **Base URL (Produksi Kelas)** | `https://kelola-api.ytcode.my.id/api/v1` |
| **Base URL (Lokal)** | `http://localhost:8000/api/v1` |
| **Versi API** | `1.0.0` |
| **Autentikasi** | Bearer Token (`Laravel Sanctum`, `'expiration' => null`) |
| **Dokumentasi API (Stoplight Elements)** | `GET /docs/api` (publik bila `SCRAMBLE_PUBLIC_DOCS=true`) |
| **OpenAPI JSON (Live)** | `GET /docs/api.json` |
| **Unduhan Publik** | `/downloads/postman-collection.json`, `/downloads/postman-environment.json`, `/downloads/openapi.json` |
| **OpenAPI JSON (Statis)** | [openapi.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/openapi.json) |
| **Postman Collection** | [Kelola.postman_collection.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/Kelola.postman_collection.json) |
| **Postman Environment** | [Kelola.postman_environment.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/Kelola.postman_environment.json) |

### Panduan Registrasi Mahasiswa & Trade-Off Umur Token Sanctum

- **Registrasi Mandiri Mahasiswa (Jalur Resmi):** Mahasiswa membuat akun langsung melalui `POST /api/v1/auth/register` (otomatis mendapat role `user` dan `data.token` Sanctum). Halaman web `/login` khusus administrator dan tidak memiliki fitur registrasi publik. Tidak ada akun demo admin publik di server produksi — isi kredensial Anda sendiri di Postman Environment setelah mendaftar.
- **Umur Token Sanctum & Trade-Off Keamanan:** Konfigurasi `config/sanctum.php` menetapkan `'expiration' => null`, artinya token **tidak kedaluwarsa otomatis**. Kelebihannya, aplikasi mobile *offline-first* tidak putus sesi di tengah praktikum; **konsekuensinya**, token yang bocor tetap berlaku sampai dicabut manual melalui `POST /api/v1/auth/logout`, `DELETE /api/v1/auth/tokens`, atau `PUT /api/v1/auth/password` (`revoke_other_tokens: true`). Oleh karena itu client wajib menyimpan token di `SecureStore` (bukan `AsyncStorage`) dan menggunakan HTTPS.
- **Catatan Stoplight Try-It:** Salin seluruh nilai `data.token` (mis. `1|xYz...`). Jangan gunakan placeholder `"123"`.

### Matriks Role & Isolasi Data (`admin` vs `user`)

| Endpoint / Resource | Role `user` (Mahasiswa) | Role `admin` | Error Jika Ditolak |
|---|---|---|---|
| `/health`, `/auth/register`, `/auth/login`, `/auth/forgot-password`, `/auth/reset-password` | Publik (`throttle:login`) | Publik (`throttle:login`) | `401` (login salah), `403` (`is_active = false`), `429` |
| `/items`, `/media`, `/sync`, `/sync/logs`, `/activities`, `/dashboard` | Terisolasi hanya milik `user_id` sendiri | Seluruh data lintas user + filter `?user_id=` | `403 Forbidden` |
| `/categories` (`GET`) | Baca kategori (`items_count` sesuai user sendiri) | Baca kategori (`items_count` total) | `401 Unauthorized` |
| `/categories` (`POST`/`PUT`/`PATCH`/`DELETE`), `/users`, `/roles`, `/admin/notifications` | Ditolak | Akses penuh | `403 Forbidden` |
| `/device-tokens`, `/notifications`, `/notifications/{id}/read` | Milik sendiri (`user_id`) | Token/notifikasi sesuai policy | `403 Forbidden` |

### Header Standar

- Semua endpoint JSON:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- Endpoint terproteksi:
  ```http
  Authorization: Bearer <sanctum_plain_text_token>
  ```
- Endpoint upload file (`/media`):
  ```http
  Accept: application/json
  Content-Type: multipart/form-data
  Authorization: Bearer <sanctum_plain_text_token>
  ```

### Rate Limiting

| Limiter | Batas | Berlaku Pada |
|---|---|---|
| `api` | 120 request / menit per user ID atau IP | Seluruh route `/api/v1/*` |
| `login` | 10 request / menit per kombinasi `email + IP` | `POST /api/v1/auth/login` |

### Seeder Lokal (Hanya Lingkungan Development)

Saat mengembangkan di mesin lokal masing-masing (`php artisan db:seed`), seeder membuat akun uji lokal (`admin@kelola.test` dan `user@kelola.test` — segera ganti password setelah pengujian dan jangan aktifkan kredensial default pada server produksi). Di server kelas/produksi, mahasiswa wajib menggunakan `POST /api/v1/auth/register`.

---

## 2. Format Response Standar

### Sukses (Single / Action)

```json
{
  "success": true,
  "message": "Berhasil",
  "data": {}
}
```

### Sukses (Paginated List)

```json
{
  "success": true,
  "message": "Daftar item berhasil diambil.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 42
  },
  "links": {
    "first": "http://localhost:8000/api/v1/items?page=1",
    "last": "http://localhost:8000/api/v1/items?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/v1/items?page=2"
  }
}
```

### Error (`4xx` / `5xx`)

```json
{
  "success": false,
  "message": "Data yang dikirim tidak valid.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  }
}
```

- `401 Unauthorized` (`"Tidak terautentikasi."`) berarti header `Authorization: Bearer ...` tidak ada atau token sudah dicabut/tidak valid.
- `403 Forbidden` berarti autentikasi valid, tetapi role/policy tidak mengizinkan atau `is_active = false`.

### Kode Status HTTP

| Kode | Arti |
|---|---|
| `200` | Permintaan berhasil |
| `201` | Resource baru berhasil dibuat |
| `202` | Permintaan diterima dan masuk antrean queue (notifikasi admin) |
| `401` | Token tidak ada / tidak valid / kredensial login salah |
| `403` | Akun dinonaktifkan (`is_active = false`) atau role/policy tidak mengizinkan |
| `404` | Data atau endpoint tidak ditemukan |
| `422` | Validasi input gagal |
| `429` | Terlalu banyak permintaan (rate limit terlampaui) |
| `503` | Health check gagal (koneksi database bermasalah) |

---

## 3. Daftar Endpoint

### 3.0 Health Check

#### `GET /api/v1/health`
- **Akses:** Publik (tanpa token)
- **Fungsi:** Memeriksa status aplikasi dan koneksi database.

**Response `200`:**
```json
{
  "success": true,
  "message": "Layanan berjalan normal.",
  "data": {
    "status": "ok",
    "app": "Kelola",
    "version": "1.0.0",
    "database": "connected",
    "timestamp": "2026-12-22T05:10:00+00:00"
  }
}
```

---

### 3.1 Autentikasi (`/auth`)

#### `POST /api/v1/auth/register`
- **Akses:** Publik (`throttle:login`)
- **Body:**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `name` | string (max 255) | Ya | Nama lengkap pengguna |
| `email` | string (email, unique) | Ya | Email pengguna |
| `phone` | string (max 30) | Tidak | Nomor telepon |
| `password` | string (min 8) | Ya | Password akun |
| `password_confirmation` | string | Ya | Konfirmasi password |
| `device_name` | string (max 255) | Tidak | Nama perangkat, mis. `"Expo Android"` |

**Response `201`:** Mengembalikan `token`, `token_type` (`Bearer`), dan objek `user` dengan role default `user`.

#### `POST /api/v1/auth/login`
- **Akses:** Publik (`throttle:login`)
- **Body:**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `email` | string (email) | Ya | Email pengguna |
| `password` | string | Ya | Password akun |
| `device_name` | string (max 255) | Tidak | Nama perangkat, mis. `"Expo Android"` |

**Response `200`:**
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "1|xYzAbCdEf...",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Admin Kelola",
      "email": "admin@kelola.test",
      "phone": "081234567890",
      "avatar_url": null,
      "is_active": true,
      "roles": [
        {
          "id": 1,
          "name": "admin",
          "display_name": "Administrator",
          "description": "Akses penuh untuk mengelola pengguna, master data, notifikasi, dan konfigurasi."
        }
      ],
      "email_verified_at": "2026-12-22T05:00:00+00:00",
      "created_at": "2026-12-22T05:00:00+00:00",
      "updated_at": "2026-12-22T05:00:00+00:00"
    }
  }
}
```
- **Error:** `401` jika email/password salah; `403` jika `is_active = false`.

#### `GET /api/v1/auth/me`
- **Akses:** `auth:sanctum`, `active`
- **Fungsi:** Mengambil profil pengguna aktif beserta role, `meta.active_tokens_count`, `meta.device_tokens_count`, dan `meta.last_sync_at`.

#### `PUT /api/v1/auth/profile`
- **Akses:** `auth:sanctum`, `active`
- **Body:** `name` (required, max 255), `email` (required, email, unique kecuali diri sendiri), `phone` (nullable, max 32).

#### `PUT /api/v1/auth/password`
- **Akses:** `auth:sanctum`, `active`
- **Body:**
  - `current_password` (required, harus cocok dengan password saat ini)
  - `password` (required, minimal aturan default password Laravel, wajib `password_confirmation`)
  - `password_confirmation` (required)
  - `revoke_other_tokens` (boolean, opsional, default `true` — mencabut token di perangkat lain)

#### `POST /api/v1/auth/logout`
- **Akses:** `auth:sanctum`, `active`
- **Body:** `all_devices` (boolean, opsional, default `false`). Jika `true`, seluruh token user dihapus.

#### `DELETE /api/v1/auth/tokens`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `except_current=1` (opsional) — jika aktif, hanya mencabut token selain token yang sedang dipakai.

#### `POST /api/v1/auth/forgot-password`
- **Akses:** Publik (`throttle:login`)
- **Body:** `email` (required, email). Mengirim tautan reset password jika email terdaftar.

#### `POST /api/v1/auth/reset-password`
- **Akses:** Publik (`throttle:login`)
- **Body:** `token` (required), `email` (required, email), `password` (required, confirmed), `password_confirmation` (required). Mereset kata sandi dan mencabut seluruh token aktif user.

---

### 3.2 Pengguna & Role (Khusus `admin`)

Seluruh endpoint di bawah memerlukan middleware `auth:sanctum`, `active`, dan `role:admin`.

#### `GET /api/v1/roles`
Mengambil daftar role yang tersedia (`admin`, `user`).

#### `GET /api/v1/users`
- **Query:** `q` (cari `name`/`email`/`phone`), `role` (filter nama role), `is_active` (`1`/`0`), `per_page` (1–100, default `15`), `page`.

#### `POST /api/v1/users`
- **Body:**
  - `name` (required, max 255)
  - `email` (required, email, unique)
  - `password` (required)
  - `phone` (nullable, max 32)
  - `is_active` (boolean, default `true`)
  - `roles` (array min 1 berisi nama role di tabel `roles`, default `["user"]`)

#### `GET /api/v1/users/{user}`
Menampilkan detail pengguna beserta `roles`.

#### `PUT / PATCH /api/v1/users/{user}`
Memperbarui data pengguna (`name`, `email`, `password` opsional, `phone`, `is_active`, `roles`).
- Catatan keamanan: Admin tidak dapat menonaktifkan akunnya sendiri atau mencabut role `admin` dari dirinya sendiri (`422`). Menonaktifkan user (`is_active: false`) otomatis menghapus seluruh token aktifnya.

#### `DELETE /api/v1/users/{user}`
Menonaktifkan akun (`is_active = false`), mencabut seluruh token aktif, dan melakukan soft delete pada user. (Admin tidak dapat menghapus dirinya sendiri -> `403`).

---

### 3.3 Kategori (`/categories`)

#### `GET /api/v1/categories`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `q` (cari `name`/`description`), `is_active` (`1`/`0`), `per_page` (1–100, default `15`).
- Mengembalikan daftar kategori beserta `items_count`.

#### `GET /api/v1/categories/{category}`
- **Akses:** `auth:sanctum`, `active`

#### `POST /api/v1/categories` (Admin Only)
- **Body:** `name` (required, max 128), `slug` (nullable, max 160, unique; otomatis dibuat jika kosong), `description` (nullable, max 1000), `is_active` (boolean, default `true`).

#### `PUT / PATCH /api/v1/categories/{category}` (Admin Only)
- **Body:** field parsial sama dengan `POST`.

#### `DELETE /api/v1/categories/{category}` (Admin Only)
- Melakukan soft delete kategori.

---

### 3.4 Item (`/items`)

#### `GET /api/v1/items`
- **Akses:** `auth:sanctum`, `active`
- **Query:**
  - `q`: pencarian pada `name`, `code`, `description`
  - `category_id`: filter ID kategori
  - `status`: `active` | `draft` | `archived`
  - `stock_status`: `available` (`quantity > min_stock`) | `low_stock` (`1..min_stock`) | `out_of_stock` (`<= 0`)
  - `user_id`: filter pembuat item
  - `updated_after`: filter timestamp ISO 8601
  - `sort_by`: `id` | `name` | `code` | `status` | `quantity` | `price` | `created_at` | `updated_at` (default `updated_at`)
  - `sort_dir`: `asc` | `desc` (default `desc`)
  - `per_page`: `1`–`100` (default `15`)

#### `POST /api/v1/items`
- **Akses:** `auth:sanctum`, `active`
- **Body:**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `name` | string (max 255) | Ya | Nama item |
| `category_id` | integer | Tidak | Harus ada di `categories` (belum dihapus) |
| `code` | string (max 64) | Tidak | Kode unik / SKU |
| `description` | string (max 5000) | Tidak | Deskripsi |
| `status` | string | Tidak | `active` (default), `draft`, `archived` |
| `quantity` | integer (>= 0) | Tidak | Jumlah stok (default `0`) |
| `min_stock` | integer (>= 0) | Tidak | Ambang stok menipis (default `5`) |
| `unit` | string (max 32) | Tidak | Satuan (default `"pcs"`) |
| `price` | numeric (>= 0) | Tidak | Harga |
| `metadata` | object (JSON) | Tidak | Atribut tambahan fleksibel, mis. `{"location": "Gudang Lt. 2", "condition": "Baik"}` |
| `media_ids` | array\<int\> | Tidak | ID file media yang sudah diupload untuk langsung dilampirkan ke item |

#### `GET /api/v1/items/{item}`
Menampilkan detail item beserta relasi `category`, `user`, dan `media`.

#### `PUT / PATCH /api/v1/items/{item}`
- **Otorisasi:** Pemilik item (`item.user_id === user.id`) atau `admin`.

#### `DELETE /api/v1/items/{item}`
- **Otorisasi:** Pemilik item atau `admin`. Melakukan soft delete.

---

### 3.5 Upload & Pengelolaan Media (`/media`)

#### `GET /api/v1/media`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `q` (cari nama file/MIME), `mediable_type` (`item` / `user`), `mediable_id`, `collection`, `user_id`, `per_page` (`1`–`100`).
- Mengembalikan daftar file paginasi beserta `summary` (`total_files` dan `total_size_bytes`).

#### `POST /api/v1/media`
- **Akses:** `auth:sanctum`, `active`
- **Content-Type:** `multipart/form-data`
- **Form Data:**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `file` | file | Ya | Ekstensi/MIME diizinkan: `jpg, jpeg, png, webp, gif, pdf, doc, docx, xls, xlsx, csv, txt`. Maks: `10240` KB (10 MB) |
| `mediable_type` | string | Tidak | `item` atau `user` |
| `mediable_id` | integer | Jika `mediable_type` diisi | ID target resource (user harus punya akses ke target tsb.) |
| `collection` | string (max 64) | Tidak | Label koleksi, mis. `"thumbnail"`, `"document"` (default `"default"`) |

**Response `201`:**
```json
{
  "success": true,
  "message": "File berhasil diunggah.",
  "data": {
    "id": 1,
    "user_id": 1,
    "mediable_type": "Item",
    "mediable_id": 1,
    "disk": "public",
    "path": "media/2026/12/abcdef123456.jpg",
    "url": "http://localhost:8000/storage/media/2026/12/abcdef123456.jpg",
    "original_name": "foto-barang.jpg",
    "file_name": "abcdef123456.jpg",
    "mime_type": "image/jpeg",
    "size": 45120,
    "collection": "thumbnail",
    "created_at": "2026-12-22T05:15:00+00:00",
    "updated_at": "2026-12-22T05:15:00+00:00"
  }
}
```

#### `GET /api/v1/media/{media}`
Mengambil metadata media.

#### `DELETE /api/v1/media/{media}`
- **Otorisasi:** Pemilik media atau `admin`. Menghapus file fisik di storage dan record database.

---

### 3.6 Push Notification — FCM & Riwayat

#### `POST /api/v1/device-tokens`
- **Akses:** `auth:sanctum`, `active`
- **Body:**
  - `token` (required, string max 512) — FCM registration token dari Expo/Android/iOS
  - `platform` (required): `android` | `ios` | `web`
  - `device_name` (nullable, max 255)
  - `app_version` (nullable, max 64)
- **Perilaku:** Melakukan upsert berdasarkan hash SHA-256 token. Jika token sudah terdaftar, kepemilikan dan metadata diperbarui (`200` jika update, `201` jika baru).

#### `DELETE /api/v1/device-tokens/{deviceToken}`
- **Otorisasi:** Pemilik token atau `admin`.

#### `GET /api/v1/notifications`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `unread_only=1` (opsional), `per_page` (1–100, default `15`).
- Mengembalikan riwayat notifikasi pengguna aktif beserta field tambahan `unread_count` di level root response.

#### `POST /api/v1/notifications/{notification}/read`
- **Otorisasi:** Pemilik notifikasi (`notification.user_id === user.id`). Menandai `read_at` dengan waktu sekarang.

#### `POST /api/v1/notifications/read-all`
- **Akses:** `auth:sanctum`, `active`
- Menandai seluruh notifikasi belum dibaca milik pengguna aktif sekaligus (`data.marked_count`).

#### `GET /api/v1/admin/notifications` (Admin Only)
- **Query:** `per_page` (`1`–`100`), `page`.
- Mengembalikan riwayat batch pengiriman notifikasi admin (`target_label`, `recipients_count`, `sent_count`, `failed_count`, `status_label`) serta `summary` (`registered_devices_count`, `total_notifications_sent`).

#### `POST /api/v1/admin/notifications` (Admin Only)
- **Body:**
  - `title` (required, max 255)
  - `body` (required, max 2000)
  - `data` (nullable, object/array JSON untuk navigasi layar di mobile)
  - Target penerima (minimal salah satu harus diisi):
    - `user_ids`: array ID user aktif
    - `role`: nama role (`admin` / `user`)
    - `broadcast`: boolean (`true` untuk mengirim ke seluruh user aktif)
- **Response `202`:** Membuat record di tabel `notifications` dan menjadwalkan `SendPushNotificationJob` ke Laravel Queue. Token FCM yang invalid/tidak ditemukan otomatis dibersihkan saat job berjalan.

---

### 3.7 Sinkronisasi Mobile–Web (`/sync`)

#### `GET /api/v1/sync`
- **Akses:** `auth:sanctum`, `active`
- **Query:**
  - `updated_after` (nullable, tanggal ISO 8601). Jika dikosongkan, melakukan initial sync.
  - `types[]` (opsional): `items`, `categories` (default keduanya).
  - `limit` (integer `1`–`500`, default `100`).

**Response `200`:**
```json
{
  "success": true,
  "message": "Data sinkronisasi berhasil diambil.",
  "data": {
    "sync_timestamp": "2026-12-22T05:20:00+00:00",
    "updated_after": "2026-12-22T04:00:00+00:00",
    "changes": {
      "categories": {
        "upserted": [],
        "deleted_ids": [],
        "has_more": false
      },
      "items": {
        "upserted": [],
        "deleted_ids": [12],
        "has_more": false
      }
    }
  }
}
```
Simpan `data.sync_timestamp` di perangkat mobile sebagai cursor `updated_after` pada sinkronisasi berikutnya.

#### `POST /api/v1/sync`
- **Akses:** `auth:sanctum`, `active`
- **Strategi Konflik:** Timestamp-based (`client_updated_at`). Jika `item.updated_at` di server lebih baru daripada `client_updated_at`, mutasi tidak menimpa data server dan dikembalikan ke array `conflicts` beserta `server_record`.

**Request Body:**
```json
{
  "items": [
    {
      "client_id": "tmp-1",
      "action": "create",
      "payload": {
        "name": "Item dari Mobile",
        "category_id": 1,
        "quantity": 3,
        "unit": "pcs",
        "status": "active"
      }
    },
    {
      "client_id": "local-2",
      "action": "update",
      "id": 5,
      "client_updated_at": "2026-12-22T05:10:00+00:00",
      "payload": {
        "quantity": 8
      }
    }
  ]
}
```
- `items`: array (min `1`, max `100`)
- `action`: `create` | `update` | `delete`

**Response `200`:** Mengembalikan `sync_timestamp`, `applied`, `conflicts`, dan `errors`.

#### `GET /api/v1/sync/logs`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `direction` (`pull` | `push`), `status` (`success` | `partial` | `failed`), `per_page` (`1`–`100`).
- Mengembalikan riwayat sinkronisasi beserta `summary` (`success_24h`, `failed_24h`, `last_sync_at`).

#### `GET /api/v1/activities`
- **Akses:** `auth:sanctum`, `active`
- **Query:** `source` (`web` | `mobile` | `system`), `action`, `status`, `per_page` (`1`–`100`).
- Mengembalikan log aktivitas perubahan data. (Kirim header `X-Client-Source: mobile` dari aplikasi Expo agar sumber tercatat sebagai `mobile`).

---

### 3.8 Dashboard (`/dashboard`)

#### `GET /api/v1/dashboard`
- **Akses:** `auth:sanctum`, `active`
- **Fungsi:** Mengembalikan ringkasan statistik, grafik aktivitas 7 hari (Web vs Mobile), item terbaru, dan log aktivitas terbaru untuk web admin maupun mobile.

**Response `200`:**
```json
{
  "success": true,
  "message": "Ringkasan dashboard berhasil diambil.",
  "data": {
    "summary": {
      "total_items": 3,
      "low_stock_items": 0,
      "out_of_stock_items": 0,
      "new_items_this_week": 3,
      "total_categories": 3,
      "total_media": 0,
      "total_media_size_bytes": 0,
      "unread_notifications": 0,
      "registered_devices_count": 0,
      "notifications_sent_count": 0,
      "sync_today_count": 0,
      "sync_success_24h": 0,
      "sync_failed_24h": 0,
      "last_sync_at": null,
      "total_users": 2,
      "active_users": 2
    },
    "items_by_status": {
      "active": 2,
      "draft": 1
    },
    "items_by_category": [
      {
        "id": 1,
        "name": "Elektronik",
        "items_count": 1
      }
    ],
    "activity_chart_7_days": [],
    "recent_items": [],
    "recent_activities": []
  }
}
```
> Catatan: `total_users` dan `active_users` pada `summary` hanya disertakan apabila user login memiliki role `admin`.
