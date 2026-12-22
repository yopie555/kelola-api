# Dokumentasi REST API — Kelola (`v1`)

Backend REST API Laravel untuk aplikasi mobile **React Native (Expo)** dan **Web Admin**.

---

## 1. Informasi Umum & Akses Dokumentasi

| Item | Nilai / Lokasi |
|---|---|
| **Base URL (Lokal)** | `http://localhost:8000/api/v1` |
| **Versi API** | `1.0.0` |
| **Autentikasi** | Bearer Token (`Laravel Sanctum`) |
| **Swagger / OpenAPI UI** | `GET /docs/api` (aktif pada mode local/debug atau sesuai `RestrictedDocsAccess`) |
| **OpenAPI JSON (Live)** | `GET /docs/api.json` |
| **OpenAPI JSON (Statis)** | [openapi.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/openapi.json) |
| **Postman Collection** | [Kelola.postman_collection.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/Kelola.postman_collection.json) |
| **Postman Environment** | [Kelola.postman_environment.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/Kelola.postman_environment.json) |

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

### Akun Default Seeder (`php artisan db:seed`)

| Role | Email | Password |
|---|---|---|
| `admin` | `admin@kelola.test` | `password` |
| `user` | `user@kelola.test` | `password` |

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
  "message": "Validasi gagal.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  }
}
```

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
- **Fungsi:** Mengambil profil pengguna aktif beserta role dan jumlah token aktif (`meta.active_tokens_count`).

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
| `unit` | string (max 32) | Tidak | Satuan (default `"pcs"`) |
| `price` | numeric (>= 0) | Tidak | Harga |
| `metadata` | object (JSON) | Tidak | Atribut tambahan fleksibel sesuai domain |

#### `GET /api/v1/items/{item}`
Menampilkan detail item beserta relasi `category`, `user`, dan `media`.

#### `PUT / PATCH /api/v1/items/{item}`
- **Otorisasi:** Pemilik item (`item.user_id === user.id`) atau `admin`.

#### `DELETE /api/v1/items/{item}`
- **Otorisasi:** Pemilik item atau `admin`. Melakukan soft delete.

---

### 3.5 Upload & Pengelolaan Media (`/media`)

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

---

### 3.8 Dashboard (`/dashboard`)

#### `GET /api/v1/dashboard`
- **Akses:** `auth:sanctum`, `active`
- **Fungsi:** Mengembalikan ringkasan statistik untuk web admin dan mobile.

**Response `200`:**
```json
{
  "success": true,
  "message": "Ringkasan dashboard berhasil diambil.",
  "data": {
    "summary": {
      "total_items": 3,
      "total_categories": 3,
      "total_media": 0,
      "unread_notifications": 0,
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
    "recent_items": []
  }
}
```
> Catatan: `total_users` dan `active_users` pada `summary` hanya disertakan apabila user login memiliki role `admin`.
