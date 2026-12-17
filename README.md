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
- [ ] Phase 3 — Konfigurasi Pembayaran
- [ ] Phase 4 — Billing System
- [ ] Phase 5 — Payment System
- [ ] Phase 6 — Financial Management
- [ ] Phase 7 — Parent Portal
- [ ] Phase 8 — Reporting & Dashboard
- [ ] Phase 9 — Finalization & Deployment
