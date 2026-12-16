<div align="center">

<img src="public/images/logo/codebase-full-light.png" alt="Codebase Digital Solutions" width="360" />

# Codebase CRM

Internal CRM untuk Codebase Digital Solutions: mengelola klien, proyek, pipeline penjualan, follow-up, proposal, kontrak/SPK, pembayaran, invoice, retensi, dan aktivitas pasca-proyek dalam satu workspace.

</div>

---
## Ringkasan Teknologi

- **Backend:** Laravel 13, PHP 8.3+
- **Bridge:** Inertia.js 2
- **Frontend:** React 19, Vite 8, Tailwind CSS 4, JavaScript (JSX)
- **Komponen UI:** komponen lokal bergaya shadcn/ui di atas Radix UI, Lucide Icons, Sonner
- **Excel:** PhpSpreadsheet (XLSX)
- **Database:** MySQL 8 atau SQLite
- **Testing:** PHPUnit 12

Arsitektur aplikasi menggunakan Inertia: Laravel menangani routing, validasi, otorisasi, dan aturan bisnis; React merender halaman tanpa REST API terpisah.

## Struktur Proyek

```text
.
|-- app
|   |-- Enums
|   |-- Http
|   |   |-- Controllers
|   |   |-- Middleware
|   |   `-- Requests
|   |-- Models
|   |-- Policies
|   `-- Services
|-- blueprint
|-- database
|   |-- factories
|   |-- migrations
|   `-- seeders
|-- docs
|-- lang
|   |-- en
|   `-- id
|-- public
|   `-- images
|-- resources
|   |-- css
|   |-- js
|   |   |-- Components
|   |   |-- Layouts
|   |   |-- Pages
|   |   |-- hooks
|   |   |-- lib
|   |   `-- locales
|   `-- views
|-- routes
|   `-- web.php
|-- tests
|   |-- Feature
|   `-- Unit
|-- artisan
|-- composer.json
|-- package.json
`-- vite.config.js
```

## Memulai Pengembangan Lokal

### Prasyarat

- PHP 8.3 atau lebih baru dengan ekstensi `zip`, `fileinfo`, dan driver database (`pdo_sqlite` atau `pdo_mysql`)
- Composer 2.x
- Node.js 20.19+ dan npm
- MySQL 8 atau SQLite

### Instalasi

```bash
git clone https://github.com/GdeRyan/CRM-Codebase-Digital-Solutions.git
cd CRM-Codebase-Digital-Solutions

composer install
npm install

cp .env.example .env
# Windows PowerShell: Copy-Item .env.example .env

php artisan key:generate
```

Konfigurasi database:

- **SQLite (paling cepat):** pastikan `.env` memakai `DB_CONNECTION=sqlite`, lalu buat file database:

```bash
# macOS/Linux
touch database/database.sqlite
```

```powershell
# Windows PowerShell
New-Item database/database.sqlite -ItemType File -Force
```

- **MySQL:** ubah `DB_CONNECTION=mysql` beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai server lokal.

Jalankan migrasi dan seeder:

```bash
php artisan migrate --seed
```

Untuk mereset seluruh data lokal dan mengisi ulang data demo:

```bash
php artisan migrate:fresh --seed
```

### Menjalankan Aplikasi

Jalankan dua proses di terminal terpisah:

```bash
php artisan serve
```

```bash
npm run dev
```

Buka `http://localhost:8000`.

Untuk build aset produksi lokal:

```bash
npm run build
```

## Akun Seeder

| Peran | Email | Dataset |
| --- | --- | --- |
| Demo Superadmin | `admin@codebase.test` | Demo (`is_demo=true`) |

## Alur Demo Lokal

1. Jalankan `php artisan migrate:fresh --seed`, lalu login dengan akun Demo Superadmin.
2. Buka Dashboard: periksa kartu ringkasan, analitik pipeline, analisis sumber klien, panel Retensi & Monitoring, follow-up, dan aktivitas terbaru.
3. Buka Pipeline: coba geser kartu maju; coba perpindahan mundur tanpa alasan untuk melihat validasi.
4. Buka Klien: cari/filter klien, buka detail klien, tambah/edit PIC, dan klik nomor PIC untuk mencoba dialog WhatsApp.
5. Buka detail proyek contoh: lihat rincian fitur, estimasi biaya, PDF template proposal, tombol WhatsApp proposal, dan bagian retensi.
6. Buka Follow Up: filter tab Hari Ini, Terlambat, Mendatang, dan Riwayat; buka dialog WhatsApp dari PIC follow-up.
7. Buka Proposal: unduh PDF Template, buka dialog WhatsApp proposal, dan coba perubahan status.
8. Buka Kontrak: unduh PDF Template SPK dan NDA, kelola milestone, lalu buka detail kontrak untuk pembayaran dan invoice.
9. Buka Pembayaran dan Invoice: cek sinkronisasi status invoice saat pembayaran diverifikasi atau ditolak; unduh PDF invoice.
10. Buka Pusat Dokumen: filter jenis dan status dokumen.
11. Buka Retensi: catat aktivitas baru, lihat riwayat di detail klien/proyek, dan cek pengingat di Notifikasi.
12. Buka Export Excel: terapkan filter lalu unduh file XLSX enam sheet.
13. Buka Pengaturan: kelola sumber klien, tarif kompleksitas, template WhatsApp, bahasa, dan tema.
14. Ganti bahasa ke Inggris dan tema ke terang untuk memeriksa tampilan bilingual dan light mode.

## Pengujian & Pemeriksaan Kualitas

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

Catatan:

- Test menggunakan SQLite in-memory sesuai `phpunit.xml`.
- Pembuatan PDF (invoice, proposal, SPK, NDA) tidak membutuhkan dependency eksternal.
- Export XLSX membutuhkan ekstensi PHP `zip`.

## Lisensi

Dirilis di bawah [MIT License](LICENSE).
