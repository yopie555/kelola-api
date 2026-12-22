# Panduan Deploy Backend Kelola ke VPS dengan Coolify

Konfigurasi kontainer sudah disiapkan di [Dockerfile](file:///Users/n3ro555/Documents/project/htdocs/kelola/Dockerfile) (PHP 8.4-FPM + Nginx + Supervisor untuk Queue Worker & Scheduler).

---

## 1. Push Kode ke Repositori Git

Saat ini folder proyek belum menjadi repositori Git. Inisialisasi dan push ke GitHub / GitLab / Gitea terlebih dahulu:

```bash
git init
git add .
git commit -m "Initial Kelola Laravel API"
git branch -M main
git remote add origin <URL_REPO_GIT_ANDA>
git push -u origin main
```

> Pastikan `.env` dan file kredensial Firebase (`storage/app/firebase/*.json`) tidak ikut ter-commit (sudah terdaftar di [.gitignore](file:///Users/n3ro555/Documents/project/htdocs/kelola/.gitignore)).

---

## 2. Siapkan Database MySQL di Coolify

1. Buka dashboard Coolify -> pilih **Project** & **Environment** (mis. `production`).
2. Klik **+ New** -> **Database** -> pilih **MySQL** (atau **MariaDB**).
3. Catat kredensial internal yang muncul di Coolify:
   - `DB_HOST` (nama service/host internal Docker atau IP container di network yang sama)
   - `DB_PORT` (`3306`)
   - `DB_DATABASE` (mis. `kelola`)
   - `DB_USERNAME` & `DB_PASSWORD`
4. Klik **Start** pada database MySQL tersebut.

---

## 3. Buat Resource Aplikasi di Coolify

1. Di Project & Environment yang sama dengan MySQL, klik **+ New** -> **Application**.
2. Pilih sumber Git (**Public Repository** atau **GitHub App / Private Repo**), pilih repo dan branch `main`.
3. Pada **Build Pack**, pilih **Dockerfile** (otomatis membaca [Dockerfile](file:///Users/n3ro555/Documents/project/htdocs/kelola/Dockerfile)).
4. Pada **Ports Exposes**, isi `80`.
5. Pada **Domains**, isi domain API Anda dengan `https://`, misalnya:
   ```text
   https://api.domain-anda.com
   ```
   Coolify (Traefik) akan mengurus sertifikat SSL/HTTPS otomatis.

---

## 4. Konfigurasi Environment Variables di Coolify

Buka tab **Environment Variables** pada aplikasi di Coolify dan tambahkan variabel berikut.

Generate `APP_KEY` baru dari komputer lokal Anda:

```bash
php artisan key:generate --show
```

Lalu isi di Coolify:

```env
APP_NAME="Kelola"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_HASIL_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://api.domain-anda.com
API_VERSION=1.0.0

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=NAMA_HOST_MYSQL_INTERNAL_COOLIFY
DB_PORT=3306
DB_DATABASE=kelola
DB_USERNAME=USER_MYSQL_COOLIFY
DB_PASSWORD=PASSWORD_MYSQL_COOLIFY

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

FILESYSTEM_DISK=public
MEDIA_DISK=public
MEDIA_MAX_UPLOAD_KB=10240

# Opsional: tampilkan /docs/api secara publik (false = hanya admin/local)
SCRAMBLE_PUBLIC_DOCS=false

# Firebase Admin SDK: bisa diisi path file mount ATAU langsung isi JSON service account
FIREBASE_CREDENTIALS=
FIREBASE_PROJECT_ID=

# Otomatis jalankan migrasi saat container start
RUN_MIGRATIONS=true
# Ubah ke true hanya untuk deploy pertama kali jika ingin membuat akun seeder awal, lalu kembalikan ke false
RUN_SEEDER=false
```

> **Tips Firebase di Coolify:** [FirebaseMessagingService.php](file:///Users/n3ro555/Documents/project/htdocs/kelola/app/Services/Firebase/FirebaseMessagingService.php) mendukung nilai `FIREBASE_CREDENTIALS` berupa **isi JSON service account secara langsung** (diawali `{`) ataupun path file (`/var/www/html/storage/app/firebase/service-account.json`). Menempelkan isi JSON langsung sebagai secret environment variable di Coolify seringkali lebih praktis daripada mengelola mount file manual.

---

## 5. Konfigurasi Persistent Storage (Wajib untuk Upload Media)

Agar file upload pengguna pada endpoint `/api/v1/media` tidak hilang saat redeploy, buka tab **Storages** -> **+ Add** di Coolify:

- **Mount Path:** `/var/www/html/storage/app/public` (Volume name mis. `kelola-media`)
- *(Opsional)* **Mount Path:** `/var/www/html/storage/logs` (Volume name mis. `kelola-logs`)

Container entrypoint ([entrypoint.sh](file:///Users/n3ro555/Documents/project/htdocs/kelola/docker/entrypoint.sh)) otomatis mengatur permission `www-data` dan membuat symlink `public/storage`.

---

## 6. Konfigurasi Healthcheck di Coolify

Buka tab **Healthcheck** di Coolify:
- **Enabled:** Centang / Aktif
- **Path:** `/api/v1/health`
- **Port:** `80`
- **Method:** `GET`
- **Return Code:** `200`

---

## 7. Deploy & Verifikasi

1. Klik **Deploy** di Coolify dan pantau log build hingga status menjadi **Running (healthy)**.
2. Jika `RUN_SEEDER=false` saat deploy pertama, buka **Terminal** container di Coolify dan jalankan seeder sekali saja:
   ```bash
   php artisan db:seed --force
   ```
   > Segera ubah password akun default (`admin@kelola.test` & `user@kelola.test`) setelah login pertama kali.
3. Uji endpoint health melalui browser/curl/Postman:
   ```bash
   curl https://api.domain-anda.com/api/v1/health
   ```
4. Di Postman, ubah variable `base_url` pada [Kelola.postman_environment.json](file:///Users/n3ro555/Documents/project/htdocs/kelola/docs/Kelola.postman_environment.json) ke `https://api.domain-anda.com/api/v1` dan mulai pengujian.
