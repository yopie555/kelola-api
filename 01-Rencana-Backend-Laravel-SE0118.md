# Rencana Pengembangan Backend — Pemrograman Mobile Lanjut (SE0118)

## 1. Tujuan
Membangun backend REST API Laravel sebagai pusat data untuk aplikasi mobile React Native + Expo dan web admin. Backend mencakup autentikasi/otorisasi, pengelolaan data, file/media, push notification, dan sinkronisasi mobile-web.

> Domain aplikasi belum dikunci. `items` dan inventaris di dokumen ini hanya contoh resource/placeholder, bukan ketetapan nama proyek. Sesuaikan setelah domain proyek ditentukan.

## 2. Stack Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel (versi kompatibel dengan PHP di VPS) |
| Database | MySQL |
| Autentikasi API | Laravel Sanctum |
| Push notification | Firebase Cloud Messaging (FCM) |
| Integrasi Firebase | Firebase Admin integration untuk PHP, misalnya Kreait Firebase PHP |
| File | Laravel Filesystem |
| Background jobs | Laravel Queue |
| Dokumentasi API | OpenAPI / Swagger |
| Pengujian | Postman |
| Server | VPS, Nginx, PHP-FPM, HTTPS |

## 3. Modul Backend

### 3.1 Fondasi proyek
- Inisialisasi Laravel dan konfigurasi `.env`.
- Koneksi MySQL.
- Migration, model, factory, dan seeder.
- Format response API yang konsisten.
- Validasi request dan penanganan error.
- Endpoint health check.

### 3.2 Autentikasi
Fitur: login, logout, profil pengguna, ubah profil, ubah password, dan pencabutan token aktif.

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/v1/auth/login` | Login |
| POST | `/api/v1/auth/logout` | Logout |
| GET | `/api/v1/auth/me` | Profil pengguna aktif |
| PUT | `/api/v1/auth/profile` | Perbarui profil |
| PUT | `/api/v1/auth/password` | Perbarui password |

Gunakan Laravel Sanctum untuk token API.

### 3.3 Pengguna, role, dan otorisasi
- CRUD pengguna oleh admin.
- Role minimum `admin` dan `user`.
- Pembatasan akses endpoint berdasarkan role/permission.
- Aktivasi atau penonaktifan akun.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/v1/users` | Daftar pengguna |
| POST | `/api/v1/users` | Tambah pengguna |
| GET | `/api/v1/users/{id}` | Detail pengguna |
| PUT | `/api/v1/users/{id}` | Ubah pengguna |
| DELETE | `/api/v1/users/{id}` | Nonaktifkan/hapus pengguna |
| GET | `/api/v1/roles` | Daftar role |

### 3.4 Resource utama aplikasi
Contoh berikut menggunakan resource `items`; ganti dengan entitas domain proyek yang disepakati.

- Daftar data dengan pagination.
- Detail data.
- Tambah, ubah, dan hapus data.
- Pencarian dan filter.
- Timestamp `created_at` dan `updated_at`.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/v1/items` | Daftar data |
| POST | `/api/v1/items` | Tambah data |
| GET | `/api/v1/items/{id}` | Detail data |
| PUT/PATCH | `/api/v1/items/{id}` | Ubah data |
| DELETE | `/api/v1/items/{id}` | Hapus data |

Kategori dibuat hanya jika dibutuhkan domain:

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/v1/categories` | Daftar kategori |
| POST | `/api/v1/categories` | Tambah kategori |
| PUT | `/api/v1/categories/{id}` | Ubah kategori |
| DELETE | `/api/v1/categories/{id}` | Hapus kategori |

### 3.5 Upload dan pengelolaan file/media
- Upload gambar atau dokumen.
- Validasi MIME type dan ukuran file.
- Simpan metadata file di database dan file melalui Laravel Storage.
- Hubungkan file dengan resource terkait.
- Hapus file sesuai hak akses.

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/v1/media` | Upload file |
| GET | `/api/v1/media/{id}` | Metadata/detail file |
| DELETE | `/api/v1/media/{id}` | Hapus file |

### 3.6 Push notification — Firebase Cloud Messaging
- Aplikasi mobile memperoleh token FCM.
- Mobile mengirim token ke Laravel setelah login.
- Laravel menyimpan token per pengguna/perangkat.
- Laravel mengirim pesan melalui FCM.
- Laravel menyimpan riwayat notifikasi.
- Token invalid/kedaluwarsa dibersihkan.
- Pengiriman dapat diproses melalui Laravel Queue.

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/v1/device-tokens` | Daftarkan/perbarui token perangkat |
| DELETE | `/api/v1/device-tokens/{id}` | Hapus token perangkat |
| GET | `/api/v1/notifications` | Riwayat notifikasi pengguna |
| POST | `/api/v1/notifications/{id}/read` | Tandai notifikasi dibaca |
| POST | `/api/v1/admin/notifications` | Admin mengirim notifikasi |

Payload minimal: `title`, `body`, dan `data` opsional untuk konteks/navigasi aplikasi.

**Keamanan:** kredensial service account Firebase hanya disimpan di server. Jangan memasukkannya ke aplikasi React Native atau repository publik.

### 3.7 Sinkronisasi mobile dan web
- Mobile dan web menggunakan backend/database yang sama.
- Data memiliki timestamp perubahan.
- Mobile mengambil perubahan sejak sinkronisasi terakhir.
- Perubahan dari web dapat ditarik oleh mobile.
- Perubahan dari mobile dapat disimpan dan terlihat di web.
- Tentukan strategi konflik sebelum menjanjikan sinkronisasi offline dua arah penuh.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/v1/sync?updated_after=...` | Ambil perubahan sejak waktu tertentu |
| POST | `/api/v1/sync` | Kirim perubahan mobile jika diperlukan |

Tahap awal dapat menggunakan sinkronisasi online berbasis `updated_at`. Strategi konflik, penghapusan, retry, dan perubahan offline perlu dirancang terpisah jika memang dibutuhkan.

### 3.8 Dashboard/ringkasan (opsional)
- Ringkasan jumlah data.
- Aktivitas terbaru.
- Ringkasan berdasarkan kategori/status jika relevan.

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/v1/dashboard` | Ringkasan dashboard |

## 4. Tabel Database Awal

| Tabel | Kegunaan |
|---|---|
| `users` | Akun pengguna |
| `roles` | Role, jika menggunakan tabel terpisah |
| `role_user` | Relasi many-to-many jika diperlukan |
| `items` | Contoh resource utama |
| `categories` | Kategori jika diperlukan |
| `media` | Metadata file |
| `device_tokens` | Token FCM perangkat |
| `notifications` | Riwayat notifikasi aplikasi |
| `personal_access_tokens` | Token Sanctum |
| `jobs`, `failed_jobs` | Queue jika memakai database queue |

Skema final ditentukan setelah domain, atribut, dan relasi data disepakati. Jangan membuat tabel yang tidak digunakan.

## 5. Standar API
- Prefix versi `/api/v1`.
- JSON untuk request/response; `multipart/form-data` untuk upload.
- HTTP status code konsisten.
- Pagination pada endpoint daftar.
- Validasi server-side.
- Middleware autentikasi dan otorisasi.
- Jangan mengembalikan password, secret, atau kredensial internal.
- Gunakan format waktu yang konsisten.
- Sediakan error message yang aman dan informatif.

Contoh response sukses:
```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": []
}
```

## 6. Struktur Direktori Awal

```text
app/
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Services/
│   ├── Firebase/
│   └── Sync/
├── Jobs/
├── Notifications/
└── Policies/
database/
├── migrations/
├── factories/
└── seeders/
routes/
└── api.php
```

Gunakan Form Request untuk validasi, API Resource untuk response, Service untuk integrasi eksternal, dan Job untuk pekerjaan asynchronous.

## 7. Urutan Implementasi
1. Setup Laravel dan MySQL.
2. Migration, model, dan seeder.
3. Autentikasi Sanctum.
4. Role dan otorisasi.
5. CRUD resource/domain utama.
6. Upload dan pengelolaan media.
7. Registrasi token perangkat dan integrasi FCM.
8. Riwayat notifikasi dan queue.
9. Endpoint sinkronisasi.
10. Dashboard jika dibutuhkan.
11. Dokumentasi OpenAPI dan Postman.
12. Pengujian integrasi mobile-web.
13. Deployment ke VPS dengan HTTPS.

## 8. Kriteria Selesai dan Pengujian
- Login/logout berfungsi.
- Endpoint terlindungi menolak request tanpa token.
- Role membatasi akses sesuai aturan.
- CRUD berjalan dan tervalidasi.
- Upload memvalidasi tipe dan ukuran.
- Token FCM dapat didaftarkan/diperbarui.
- Notifikasi uji diterima perangkat Android.
- Riwayat notifikasi dapat diambil.
- Perubahan dari web dapat dibaca mobile.
- Endpoint terdokumentasi dan dapat diuji melalui Postman.
- `.env` dan kredensial tidak terekspos.

## 9. Deployment VPS
- HTTPS aktif.
- Nginx mengarah ke direktori `public` Laravel.
- PHP-FPM dan ekstensi PHP sesuai versi Laravel.
- Database dan user MySQL dengan hak akses minimum.
- Queue Worker dikelola Supervisor/process manager.
- Scheduler dikonfigurasi bila digunakan.
- Backup database dan file.
- Jangan membuka MySQL ke publik tanpa alasan yang jelas.
- Simpan secret Firebase di environment server/secret manager.

## 10. Keputusan Sebelum Coding
- Domain dan nama aplikasi.
- Resource utama beserta atributnya.
- Role yang diperlukan.
- Web admin dibuat dengan Laravel atau frontend terpisah.
- Sinkronisasi online saja atau mendukung perubahan offline.
- Jenis file yang diizinkan.
- Peristiwa pemicu notifikasi.
- Spesifikasi VPS, domain, dan deployment.

Dokumen ini merupakan rencana lingkup backend. Endpoint dan skema tabel dapat disesuaikan setelah domain proyek ditentukan.
