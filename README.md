<div align="center">

# CRM Codebase Digital Solutions

Aplikasi CRM internal untuk software house — dari prospek dan follow-up hingga proyek, pembayaran, dan monitoring pasca-proyek.

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![SQLite](https://img.shields.io/badge/SQLite-3.26%2B-003B57?style=for-the-badge&logo=sqlite&logoColor=white)](https://www.sqlite.org)
[![License](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)](https://opensource.org/licenses/MIT)
[![Status](https://img.shields.io/badge/Status-Fondasi%20Laravel%2013-orange?style=for-the-badge)](#ringkasan-dan-status)

[Ringkasan](#ringkasan-dan-status) · [Tech Stack](#tech-stack) · [Fitur](#fitur-utama) · [Database](#struktur-database-dan-entitas) · [Instalasi](#instalasi-lokal) · [API](#dokumentasi-api)

</div>

---

> **Status implementasi:** repositori ini masih berada pada tahap fondasi Laravel 13. Saat ini hanya tersedia landing page, health check, skema autentikasi dasar, dan konfigurasi session/cache/queue berbasis database. Belum ada modul CRM, halaman login, maupun endpoint API. Rencana produk dan alur bisnis lengkap tersedia di [`PRD.md`](PRD.md).

## Ringkasan dan Status

| Aspek | Keterangan |
| --- | --- |
| **Tujuan** | Menjadi satu tempat pengelolaan klien software house: prospek, follow-up, meeting, proposal, proyek, pembayaran, dan monitoring pasca-proyek. |
| **Status proyek** | Fondasi / skeleton. Modul CRM belum diimplementasikan. |
| **Backend** | Laravel 13.38, PHP 8.3. |
| **Frontend saat ini** | Blade + Tailwind CSS 4 + Vite 8. Belum menggunakan React/Vue/Livewire. |
| **Database** | SQLite pada `.env.example` dan test suite; MySQL 8.0+ didukung untuk pengembangan/produksi. |
| **Autentikasi** | Tabel `users`, `password_reset_tokens`, dan `sessions` sudah ada. Route dan tampilan login/register belum ada. |
| **API** | Belum tersedia. `routes/api.php` tidak ada dan API routing belum diaktifkan. |
| **Pengujian** | PHPUnit 12 dengan 2 tes contoh. |
| **Lisensi** | MIT sesuai `composer.json` (file `LICENSE` belum disertakan). |

### Apa yang sudah tersedia?

- Halaman awal Laravel 13 dengan Tailwind CSS.
- Health check `GET /up`.
- Migrasi dasar autentikasi, session, cache, dan queue.
- Model `User` dengan password hashing dan atribut tersembunyi.
- Asset pipeline Vite + Tailwind CSS.
- Perkakas pengembangan: Tinker, Pail, Laravel Boost, Pint, PHPUnit.

### Apa yang belum tersedia?

- Halaman login, logout, lupa password, dan registrasi.
- CRUD klien, kontak, follow-up, meeting, proposal, proyek, pembayaran, dan monitoring.
- Pipeline Kanban dan aturan perpindahan status.
- Export/import Excel.
- REST API `/api/v1` dan integrasi Sanctum untuk SPA.
- Dashboard, notifikasi, activity log, dan backup otomatis.

## Tech Stack

### Backend

| Teknologi | Versi terpasang | Keterangan |
| --- | --- | --- |
| PHP | 8.3.36 (minimum `^8.3`) | Runtime aplikasi. |
| Laravel Framework | 13.38.0 | Framework utama. |
| Laravel Sanctum | 4.3.3 | Terpasang, tetapi belum dikonfigurasi untuk API/SPA. |
| Inertia Laravel | 2.0.28 | Paket server terpasang; belum ada adapter frontend atau halaman Inertia. |
| Ziggy | 2.6.5 | Helper route Laravel untuk JavaScript; belum digunakan. |
| Laravel Tinker | 3.0.2 | REPL untuk eksplorasi aplikasi. |

### Frontend

| Teknologi | Versi terpasang | Keterangan |
| --- | --- | --- |
| Blade | Bawaan Laravel | Hanya `resources/views/welcome.blade.php`. |
| Tailwind CSS | 4.3.3 | Utility-first CSS melalui plugin Vite. |
| Vite | 8.3.5 | Build tool dan dev server. |
| Laravel Vite Plugin | 3.2.0 | Integrasi asset Laravel dengan Vite. |
| Instrument Sans | Bunny Fonts | Font default melalui konfigurasi Vite. |

> Tidak ada React, Vue, Livewire, Alpine.js, atau Filament di `package.json`/`composer.json` saat ini. PRD merencanakan React SPA, tetapi dependensinya belum dipasang.

### Database dan Infrastruktur

| Komponen | Konfigurasi |
| --- | --- |
| Database default | SQLite (`DB_CONNECTION=sqlite` pada `.env.example`). |
| Database yang disarankan | MySQL 8.0+ (target PRD; sesuaikan variabel `DB_*`). |
| Database test | SQLite in-memory (`phpunit.xml`). |
| Session | Driver `database`. |
| Cache | Store `database`. |
| Queue | Koneksi `database`. |
| Broadcast | Driver `log`. |
| Filesystem | Disk `local`. |
| Mail | Mailer `log` (email ditulis ke log, tidak dikirim). |

### Testing dan Tooling

| Tool | Versi | Fungsi |
| --- | --- | --- |
| PHPUnit | 12.5.40 | Test runner. |
| FakerPHP | 1.24.1 | Data palsu untuk factory/seeder. |
| Mockery | 1.6.15 | Mocking pada test. |
| Laravel Pint | 1.32.1 | Formatter kode PHP. |
| Laravel Pail | 1.2.7 | Pembaca log aplikasi. |
| Laravel Boost | 2.10.3 | MCP tooling untuk pengembangan berbantuan AI. |
| Laravel Breeze | 2.4.2 | Hanya dependensi `require-dev`; scaffolding Breeze belum dijalankan. |

## Fitur Utama

### Fitur yang benar-benar tersedia saat ini

| Fitur | Implementasi |
| --- | --- |
| **Landing page** | Route `GET /` mengembalikan `resources/views/welcome.blade.php`. |
| **Health check** | Route `GET /up` disediakan oleh `Illuminate\Foundation\HealthCheck`. |
| **Fondasi autentikasi** | Migrasi `users`, `password_reset_tokens`, dan `sessions`; model `User` dengan cast `password => hashed`. Belum ada UI/route login. |
| **Session database** | `SESSION_DRIVER=database`, tabel `sessions` tersedia. |
| **Cache database** | `CACHE_STORE=database`, tabel `cache` dan `cache_locks` tersedia. |
| **Queue database** | `QUEUE_CONNECTION=database`, tabel `jobs`, `job_batches`, dan `failed_jobs` tersedia. |
| **Asset bundling** | Vite 8, Tailwind CSS 4, dan font Instrument Sans. |
| **Contoh test** | Satu feature test memastikan `GET /` merespons 200; satu unit test dasar. |

### Roadmap modul CRM — belum diimplementasikan

Roadmap berikut diambil dari [`PRD.md`](PRD.md). **Belum ada kode, migrasi, controller, atau route untuk modul-modul ini.**

| Prioritas | Modul |
| --- | --- |
| **P0 — Inti** | Login/logout, data klien dan kontak, pipeline Kanban dengan status berurutan, follow-up, meeting, export Excel. |
| **P1** | Proposal, proyek dan milestone, pembayaran dasar, import Excel, notifikasi, dashboard. |
| **P2** | Monitoring pasca-proyek, analisis Lost, log perubahan, backup otomatis, durasi per tahap, penanda kualitas lead. |
| **Pasca-MVP** | Role sales/programmer, integrasi Google Calendar dan Zoom, WhatsApp otomatis, payment gateway, SLA, WebSocket, tampilan mobile. |

## Struktur Database dan Entitas

### Tabel yang sudah ada

| Tabel | Kolom penting | Fungsi | Relasi |
| --- | --- | --- | --- |
| `users` | `id`, `name`, `email` (unik), `email_verified_at`, `password`, `remember_token`, `timestamps` | Akun pengguna. | Belum ada relasi Eloquent yang didefinisikan. |
| `password_reset_tokens` | `email` (primary), `token`, `created_at` | Token reset password. | Tidak ada model/relasi. |
| `sessions` | `id` (primary), `user_id` (nullable, index), `ip_address`, `user_agent`, `payload`, `last_activity` | Session pengguna. | Relasi logis `sessions.user_id` ke `users.id`; tidak ada foreign key constraint. |
| `cache` | `key` (primary), `value`, `expiration` | Cache aplikasi. | — |
| `cache_locks` | `key` (primary), `owner`, `expiration` | Lock cache atomik. | — |
| `jobs` | `id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | Job queue. | — |
| `job_batches` | `id` (primary), `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `options`, `cancelled_at`, `created_at`, `finished_at` | Batch job. | — |
| `failed_jobs` | `id`, `uuid` (unik), `connection`, `queue`, `payload`, `exception`, `failed_at` | Job yang gagal. | — |

**Model Eloquent yang tersedia:** hanya `App\Models\User`.

- Mass assignment: `name`, `email`, `password`.
- Hidden: `password`, `remember_token`.
- Cast: `email_verified_at => datetime`, `password => hashed`.
- Tidak ada `HasApiTokens`, `SoftDeletes`, atau relasi domain CRM pada model ini.

### Entitas yang direncanakan di PRD

Daftar berikut berasal dari bagian 6 [`PRD.md`](PRD.md) dan **belum memiliki migrasi maupun model**:

| Kelompok | Entitas |
| --- | --- |
| Akses | `roles`, `permissions` |
| Klien | `companies`, `contacts`, `sources` |
| Aktivitas penjualan | `follow_ups`, `meetings`, `proposals` |
| Proyek | `projects`, `milestones`, `payments` |
| Pasca-proyek | `monitoring_items` |
| Pendukung | `status_histories`, `activity_logs`, `attachments` |

## Persyaratan Sistem

- **PHP 8.3 atau lebih baru** dengan ekstensi umum Laravel: BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PCRE, PDO, Tokenizer, dan XML.
- **PDO driver** sesuai database: `pdo_mysql` untuk MySQL atau `pdo_sqlite` untuk SQLite.
- **Composer 2.x**.
- **Node.js 20.19+ atau 22.12+** (mengikuti engine Vite 8).
- **npm** (versi yang dibundel dengan Node.js).
- **Git**.
- **Database:** MySQL 8.0+ (disarankan) atau SQLite 3.26+ untuk pengembangan cepat.
- **Redis (opsional):** hanya jika ingin mengganti cache/queue/session dari database ke Redis. Konfigurasi Redis sudah tersedia di `.env.example`, tetapi tidak wajib untuk menjalankan aplikasi.

## Instalasi Lokal

### 1. Clone repository

```bash
git clone https://github.com/GdeRyan/CRM-Codebase-Digital-Solutions.git
cd CRM-Codebase-Digital-Solutions
```

### 2. Install dependensi PHP dan JavaScript

```bash
composer install
npm install
```

### 3. Siapkan file environment

**Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

**macOS/Linux:**

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Siapkan database

#### Opsi A — SQLite (paling cepat, sesuai `.env.example`)

`.env.example` sudah memakai `DB_CONNECTION=sqlite`. Buat file database terlebih dahulu:

**Windows (PowerShell):**

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

**macOS/Linux:**

```bash
touch database/database.sqlite
```

#### Opsi B — MySQL

Buat database, lalu sesuaikan `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_codebase
DB_USERNAME=root
DB_PASSWORD=
```

Contoh membuat database:

```bash
mysql -u root -p -e "CREATE DATABASE crm_codebase CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Jalankan migrasi dan seeder

```bash
php artisan migrate --seed
```

Perintah ini membuat tabel dasar dan satu akun demo (lihat [Akun Demo](#akun-demo-seeder)).

### 6. Build asset atau jalankan mode development

Untuk build produksi:

```bash
npm run build
```

Untuk pengembangan, gunakan salah satu opsi berikut.

**Opsi 1 — semua proses sekaligus:**

```bash
composer run dev
```

Perintah ini menjalankan `php artisan dev`, yang secara default menjalankan server Laravel (`php artisan serve`), queue listener (`php artisan queue:listen --tries=1 --timeout=0`), dan Vite (`npm run dev`).

**Opsi 2 — terminal terpisah:**

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

Buka `http://127.0.0.1:8000` (atau sesuaikan dengan `APP_URL` di `.env`). Jika port 8000 sudah dipakai, jalankan `php artisan serve --port=8001` dan sesuaikan `APP_URL`.

> **Catatan:** `composer run setup` tersedia untuk otomatisasi `composer install`, penyalinan `.env`, `key:generate`, migrasi, `npm install`, dan `npm run build`. Perintah tersebut **tidak** menjalankan seeder. Setelahnya jalankan `php artisan db:seed` bila ingin membuat akun demo.

## Akun Demo (Seeder)

`DatabaseSeeder` membuat satu pengguna melalui `UserFactory`:

| Field | Nilai |
| --- | --- |
| Nama | `Test User` |
| Email | `test@example.com` |
| Password | `password` |
| Sumber | `database/seeders/DatabaseSeeder.php` + `database/factories/UserFactory.php` |

> Akun ini hanya dibuat setelah `php artisan migrate --seed`. Halaman login belum tersedia, jadi akun belum bisa dipakai lewat UI sampai modul autentikasi diimplementasikan. Jangan gunakan kredensial ini di lingkungan produksi.

## Dokumentasi API

**Saat ini tidak ada API aplikasi.**

- File `routes/api.php` tidak ada.
- `bootstrap/app.php` hanya mendaftarkan route web, console, dan health check; API routing belum diaktifkan.
- Package Sanctum terpasang, tetapi belum ada migrasi `personal_access_tokens`, middleware API, maupun endpoint autentikasi.
- Model `User` belum menggunakan trait `HasApiTokens`.

### Endpoint HTTP yang tersedia

| Method | URI | Handler | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/` | Closure di `routes/web.php` | Menampilkan `welcome` view. |
| `GET` | `/up` | `Illuminate\Foundation\HealthCheck` | Health check aplikasi. |

Route internal framework/development seperti `storage/{path}` dan `_boost/browser-logs` tidak termasuk API aplikasi.

### Rencana API (belum diimplementasikan)

PRD merencanakan REST API dengan prefix `/api/v1`, autentikasi Laravel Sanctum mode SPA (cookie), dan modul untuk klien, pipeline, follow-up, meeting, proposal, proyek, pembayaran, monitoring, export/import, serta dashboard. Semua ini masih berupa rencana.

## Konfigurasi Environment

Nilai default di bawah mengacu pada `.env.example`. Salin ke `.env` sebelum menjalankan aplikasi.

| Variabel | Default `.env.example` | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `Laravel` | Nama aplikasi; sesuaikan dengan nama proyek, misalnya `CRM Codebase`. |
| `APP_ENV` | `local` | Environment aplikasi. |
| `APP_KEY` | kosong | Wajib diisi melalui `php artisan key:generate`. |
| `APP_DEBUG` | `true` | Tampilkan detail error; matikan di produksi. |
| `APP_URL` | `http://localhost:8000` | URL dasar aplikasi. |
| `APP_LOCALE` | `en` | Locale utama. |
| `APP_FALLBACK_LOCALE` | `en` | Locale cadangan. |
| `APP_FAKER_LOCALE` | `en_US` | Locale Faker. |
| `APP_MAINTENANCE_DRIVER` | `file` | Driver maintenance mode. |
| `BCRYPT_ROUNDS` | `12` | Jumlah rounds hashing password. |
| `LOG_CHANNEL` | `stack` | Channel log utama. |
| `LOG_STACK` | `single` | Stack log. |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | Channel untuk deprecation. |
| `LOG_LEVEL` | `debug` | Level log. |
| `DB_CONNECTION` | `sqlite` | Driver database; ganti ke `mysql` bila memakai MySQL. |
| `DB_HOST` | dikomentari, contoh `127.0.0.1` | Host MySQL. |
| `DB_PORT` | dikomentari, contoh `3306` | Port MySQL. |
| `DB_DATABASE` | dikomentari, contoh `laravel` | Nama database MySQL. |
| `DB_USERNAME` | dikomentari, contoh `root` | User MySQL. |
| `DB_PASSWORD` | dikomentari, kosong | Password MySQL. |
| `SESSION_DRIVER` | `database` | Session disimpan di tabel `sessions`. |
| `SESSION_LIFETIME` | `120` | Masa hidup session dalam menit. |
| `SESSION_ENCRYPT` | `false` | Enkripsi payload session. |
| `SESSION_PATH` | `/` | Path cookie session. |
| `SESSION_DOMAIN` | `null` | Domain cookie session. |
| `BROADCAST_CONNECTION` | `log` | Driver broadcasting. |
| `FILESYSTEM_DISK` | `local` | Disk filesystem default. |
| `QUEUE_CONNECTION` | `database` | Queue disimpan di tabel `jobs`. |
| `CACHE_STORE` | `database` | Cache disimpan di tabel `cache`. |
| `MEMCACHED_HOST` | `127.0.0.1` | Host Memcached (tidak dipakai default). |
| `REDIS_CLIENT` | `phpredis` | Client Redis. |
| `REDIS_HOST` | `127.0.0.1` | Host Redis. |
| `REDIS_PASSWORD` | `null` | Password Redis. |
| `REDIS_PORT` | `6379` | Port Redis. |
| `MAIL_MAILER` | `log` | Email ditulis ke log, bukan dikirim. |
| `MAIL_SCHEME` | `null` | Skema mail. |
| `MAIL_HOST` | `127.0.0.1` | Host SMTP. |
| `MAIL_PORT` | `2525` | Port SMTP. |
| `MAIL_USERNAME` | `null` | User SMTP. |
| `MAIL_PASSWORD` | `null` | Password SMTP. |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Alamat pengirim default. |
| `MAIL_FROM_NAME` | `${APP_NAME}` | Nama pengirim default. |
| `AWS_ACCESS_KEY_ID` | kosong | Kredensial AWS (opsional). |
| `AWS_SECRET_ACCESS_KEY` | kosong | Secret AWS (opsional). |
| `AWS_DEFAULT_REGION` | `us-east-1` | Region AWS. |
| `AWS_BUCKET` | kosong | Bucket AWS. |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `false` | Path-style endpoint S3. |
| `VITE_APP_NAME` | `${APP_NAME}` | Nama aplikasi yang diekspos ke Vite. |

> Tidak ada API key pihak ketiga yang terisi di `.env.example`; placeholder AWS tersedia dan opsional. Semua kredensial database, mail, Redis, dan AWS harus diisi sendiri sesuai lingkungan.

## Struktur Proyek

```text
.
├── app/
│   ├── Http/Controllers/Controller.php
│   ├── Models/User.php
│   └── Providers/AppServiceProvider.php
├── bootstrap/
│   └── app.php                 # Konfigurasi routing, middleware, exception
├── config/                     # Konfigurasi Laravel
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   └── 0001_01_01_000002_create_jobs_table.php
│   └── seeders/DatabaseSeeder.php
├── public/                     # Document root
├── resources/
│   ├── css/app.css             # Tailwind CSS
│   ├── js/app.js               # Entry point JavaScript
│   └── views/welcome.blade.php
├── routes/
│   ├── console.php
│   └── web.php                 # Hanya route GET /
├── storage/                    # Log, cache, session, upload
├── tests/
│   ├── Feature/ExampleTest.php
│   └── Unit/ExampleTest.php
├── composer.json
├── package.json
├── PRD.md                      # Rencana produk CRM
├── vite.config.js
└── README.md
```

## Pengujian dan Kualitas Kode

```bash
# Menjalankan seluruh test
php artisan test --compact

# Menjalankan PHPUnit secara langsung
vendor/bin/phpunit

# Merapikan format kode PHP
vendor/bin/pint

# Merapikan hanya file yang berubah
vendor/bin/pint --dirty

# Melihat log aplikasi secara real-time
php artisan pail

# Melihat daftar route
php artisan route:list
```

Saat README ini dibuat, test suite berisi 2 tes contoh dan seluruhnya lulus. Belum ada test untuk fitur CRM karena fitur tersebut belum diimplementasikan.

## Catatan Arsitektur dan Keterbatasan

- **Frontend masih server-rendered.** Hanya ada satu Blade view. PRD menargetkan React SPA, tetapi dependensi React, React Router, TanStack Query, Zustand, Zod, dan shadcn/ui belum dipasang.
- **Inertia belum digunakan.** `inertiajs/inertia-laravel` terpasang di backend, tetapi tidak ada `HandleInertiaRequests`, halaman Inertia, atau adapter React/Vue.
- **Sanctum belum aktif.** Belum ada route API, middleware `auth:sanctum`, migrasi token, atau trait `HasApiTokens`.
- **Tidak ada starter kit yang di-scaffold.** Breeze hanya ada sebagai dependensi `require-dev`; route, controller, dan view autentikasinya tidak ada.
- **Konfigurasi database perlu disesuaikan.** `.env.example` memakai SQLite; jika ingin memakai MySQL, ubah `DB_CONNECTION` dan variabel `DB_*` sebelum menjalankan migrasi.
- **Zona waktu dan locale belum disesuaikan dengan PRD.** `config/app.php` memakai `UTC` dan `en`, sedangkan PRD menargetkan `Asia/Jakarta` serta tampilan dua bahasa.
- **Belum ada file `LICENSE`.** Lisensi MIT tercantum di `composer.json`.

## Kontribusi

1. Buat branch baru untuk setiap fitur atau perbaikan.
2. Ikuti alur bisnis dan prioritas yang tertulis di [`PRD.md`](PRD.md).
3. Tambahkan migrasi, model, validasi, route, dan test untuk setiap fitur baru.
4. Jalankan `php artisan test --compact` dan `vendor/bin/pint` sebelum mengirim perubahan.
5. Ajukan pull request dengan deskripsi perubahan yang jelas.

## Lisensi

Proyek ini menggunakan lisensi **MIT** sesuai yang tercantum pada `composer.json`. Karena file `LICENSE` belum tersedia di repositori, tambahkan file tersebut bila proyek akan didistribusikan secara publik.
