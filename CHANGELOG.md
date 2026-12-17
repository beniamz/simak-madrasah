# CHANGELOG — SIMAK MADRASAH

Semua perubahan penting pada proyek **SIMAK MADRASAH** dicatat dalam berkas ini menggunakan format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]

## [0.2.0-phase1] - 2026-12-17
### Added
- **Phase 1 — Project Foundation**:
  - Instalasi Laravel 13 (`v13.48.0`) dan Filament 5 (`v5.12.6`) beserta seluruh paket inti (`spatie/laravel-permission` v8.6.5, `bezhansalleh/filament-shield` v4.3.1, `filafly/filament-lucide-icons` v1.1.0, `barryvdh/laravel-dompdf` v3.1.2, `maatwebsite/excel` v4.0.7, `spatie/laravel-backup` v10.5.5).
  - Konfigurasi MySQL 8 (`simak_madrasah` & `simak_madrasah_test`), zona waktu `Asia/Jakarta`, lokalisasi Bahasa Indonesia (`id`), serta Tailwind CSS 4 + font `Inter` + palet warna resmi SIMAK MADRASAH.
  - Migrasi dan model fondasi: `users` (dengan `username`, `phone`, `is_active`, `last_login_at`, soft deletes), tabel RBAC Spatie, `school_settings`, `system_settings`, `audit_logs`, `backup_histories`, dan `notifications`.
  - Lima role utama (`super_admin`, `bendahara`, `petugas_pembayaran`, `kepala_madrasah`, `orang_tua`) beserta Policy (`UserPolicy`, `RolePolicy`, `AuditLogPolicy`, `SchoolSettingPolicy`, `SystemSettingPolicy`) dan middleware keamanan (`EnsureUserIsActive`, `EnsureUserIsGuardian`, rate limiter login).
  - Modul Admin Panel Filament 5: `Dashboard Utama` (dengan widget statistik database aktual dan aktivitas audit terbaru), `Data Pengguna`, `Role dan Permission`, `Profil & Logo Madrasah`, `Pengaturan Sistem & Format Nomor`, dan `Audit Log` (*read-only*).
  - Layanan `AuditLogService`, `UserObserver`, `SchoolSettingObserver`, dan `HandleAuthEvents` untuk pencatatan aktivitas otomatis dengan penyaringan field sensitif.
  - Halaman beranda (`/`) serta fondasi autentikasi Portal Orang Tua/Wali (`/portal/login`, `/portal`, `/portal/logout`).
  - Suite pengujian otomatis Phase 1 (`FormattersTest` & `Phase1FoundationTest`: 14 test, 48 assertions lulus).

## [0.1.0-alpha] - 2026-12-17
### Added
- Analisis spesifikasi sistem dan verifikasi kompatibilitas lingkungan pengembangan (PHP 8.4.15, Composer 2.8.4, MySQL 8.4.3, Node.js v22.12.0, npm 10.9.0, Laravel 13, Filament 5).
- Penyusunan dokumentasi awal: `SYSTEM_ARCHITECTURE.md`, `DATABASE_DESIGN.md`, `IMPLEMENTATION_PLAN.md`, `CHANGELOG.md`, dan `README.md`.
