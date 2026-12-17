# SIMAK MADRASAH

**Sistem Informasi Manajemen Administrasi dan Keuangan Madrasah**

Aplikasi web manajemen administrasi pembayaran siswa, penagihan berbasis invoice, cicilan, tunggakan, kas & pengeluaran madrasah, pelaporan keuangan (PDF/Excel), serta portal khusus orang tua/wali siswa.

---

## Teknologi Utama

- **Backend**: Laravel 13 (PHP 8.4+)
- **Admin Panel**: Filament 5
- **Database**: MySQL 8 (InnoDB, `DECIMAL(15,2)` untuk nilai keuangan)
- **Portal Orang Tua**: Laravel Blade + Livewire + Tailwind CSS 4 + Alpine.js
- **Autentikasi & Otorisasi**: Laravel Auth + Spatie Laravel Permission + Filament Shield
- **Ikon**: Lucide Icons (`filafly/filament-lucide-icons`)
- **Ekspor Dokumen**: `barryvdh/laravel-dompdf` (PDF) & `maatwebsite/excel` v4 (Excel)
- **Backup**: `spatie/laravel-backup` v10

---

## Role Pengguna

1. **Super Admin** — Akses penuh seluruh sistem, manajemen pengguna, role/permission, audit log, konfigurasi, dan backup.
2. **Bendahara** — Mengelola tagihan, pembayaran, cicilan, kas masuk/keluar, pengeluaran, rekonsiliasi, laporan, dan kuitansi.
3. **Petugas Pembayaran** — Melayani pencarian siswa, melihat tagihan, memproses transaksi pembayaran, dan mencetak kuitansi.
4. **Kepala Madrasah** — Monitoring dashboard, laporan pembayaran, tunggakan, pemasukan, pengeluaran, dan saldo kas (*read-only* terhadap transaksi).
5. **Orang Tua / Wali** — Portal terpisah untuk memantau profil anak, tagihan, status pembayaran, tunggakan, histori transaksi, kuitansi, dan notifikasi.

---

## Dokumentasi Proyek

- [SYSTEM_ARCHITECTURE.md](SYSTEM_ARCHITECTURE.md) — Arsitektur sistem, daftar dependensi, service layer, keamanan, dan desain UI/UX.
- [DATABASE_DESIGN.md](DATABASE_DESIGN.md) — Rancangan tabel MySQL 8, constraint, relasi ERD, dan rumus konsistensi keuangan.
- [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) — Rencana pembangunan bertahap Phase 1 s.d. Phase 9 beserta standar pengujian.
- [CHANGELOG.md](CHANGELOG.md) — Catatan perubahan per versi dan phase.

---

## Status Pembangunan

- [x] Analisis Kebutuhan & Verifikasi Lingkungan
- [x] Dokumentasi Arsitektur & Desain Database
- [x] Phase 1 — Project Foundation
- [x] Phase 2 — Data Master
- [x] Phase 3 — Konfigurasi Pembayaran
- [x] Phase 4 — Billing System
- [x] Phase 5 — Payment System
- [x] Phase 6 — Financial Management
- [x] Phase 7 — Parent Portal
- [x] Phase 8 — Reporting & Dashboard
- [x] Phase 9 — Finalization & Deployment

---

## Panduan Instalasi & Konfigurasi Lokal

### Prasyarat
- PHP `^8.4` dengan ekstensi `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `gd`
- Composer `2.x`
- MySQL `8.0+`
- Node.js `20+` & NPM

### Langkah Instalasi
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database MySQL 8 di `.env` (`APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION=mysql`), lalu jalankan:
```bash
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
```

> **Catatan Seeder Produksi**: `DatabaseSeeder` hanya mengisi role/permission (`RolePermissionSeeder`), pengaturan awal (`InitialSetupSeeder`), kategori & jenis pembayaran default (`PaymentDefaultSeeder`), serta akun kas & kategori pengeluaran awal (`FinanceDefaultSeeder`) tanpa data siswa atau transaksi dummy. Untuk akun admin awal di lingkungan produksi, tetapkan `SIMAK_ADMIN_EMAIL` dan `SIMAK_ADMIN_PASSWORD` di `.env` sebelum menjalankan `--seed`.

---

## Panduan Penggunaan Singkat

1. **Panel Administrasi (`/admin`)**:
   - **Data Master**: Kelola Tahun Ajaran aktif, Semester, Kelas, Data Siswa (termasuk Import/Export Excel & Naik Kelas massal), Data Orang Tua/Wali, Pengguna, serta Role & Permission.
   - **Pembayaran**: Konfigurasi Kategori, Jenis, Tarif bersejarah, Diskon/Beasiswa, Generate Tagihan massal anti-duplikasi, Transaksi Pembayaran lunas/cicilan (`TRX-YYYYMMDD-XXXX`), Kuitansi cetak/PDF, Pembatalan (Void), dan Pengembalian Dana (Refund).
   - **Keuangan**: Kelola Akun Kas/Bank, Kas Masuk Non-Siswa, Transfer Antar Kas, Pengeluaran + lampiran nota privat, Buku Kas saldo berjalan, dan Rekonsiliasi Kas periode.
   - **Laporan**: Akses 9 laporan terintegrasi (Transaksi, Pembayaran Siswa/Kelas/Jenis, Tunggakan, Pemasukan, Pengeluaran, Arus Kas, Tahunan) dengan filter *live*, Cetak Langsung, Unduh PDF ber-kop madrasah, dan Ekspor Excel.
   - **Pengaturan**: Lengkapi identitas & logo madrasah, format nomor transaksi, Audit Log, serta Backup & Pemulihan Database (khusus Super Admin).
2. **Portal Orang Tua / Wali (`/portal`)**:
   - Wali murid yang diaktifkan melalui **Data Orang Tua/Wali** dapat memantau ringkasan multi-anak, daftar tagihan, riwayat cicilan/pembayaran, mencetak/mengunduh PDF kuitansi, membaca notifikasi, dan memperbarui profil serta kata sandi secara mandiri (dilindungi verifikasi relasi `parent_student` di server).

---

## Panduan Deployment Produksi (VPS / Nginx)

### 1. Optimasi Laravel
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache
```

### 2. Konfigurasi Nginx
Arahkan `root` virtual host ke direktori `/var/www/simak-madrasah/public`, aktifkan HTTPS/TLS, dan pastikan `try_files $uri $uri/ /index.php?$query_string;` diteruskan ke PHP-FPM 8.4+.

### 3. Cron Scheduler & Backup Otomatis
Tambahkan entri crontab agar jadwal backup database harian (`02:00 WIB`) dan backup lengkap mingguan (`Ahad 03:00 WIB`) berjalan otomatis:
```cron
* * * * * cd /var/www/simak-madrasah && php artisan schedule:run >> /dev/null 2>&1
```

Backup manual via CLI kapan saja:
```bash
php artisan simak:backup --type=database
php artisan simak:backup --type=full
```

---

## Pengujian Otomatis

Konfigurasikan database pengujian pada `phpunit.xml` (default: `simak_madrasah_test` di MySQL), lalu jalankan:
```bash
php artisan test
```
