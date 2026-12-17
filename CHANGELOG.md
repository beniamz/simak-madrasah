# CHANGELOG — SIMAK MADRASAH

Semua perubahan penting pada proyek **SIMAK MADRASAH** dicatat dalam berkas ini menggunakan format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]
### Fixed
- Rebuild bundle aset Vite + Tailwind CSS 4 (`npm run build`) agar seluruh utilitas tampilan halaman beranda dan portal termuat sempurna, serta perbaikan header responsif mobile (`375px`) tanpa horizontal overflow.
- Perbaikan `SchoolSetting::current()` untuk menyimpan array atribut di cache (mengatasi `__PHP_Incomplete_Class` saat `serializable_classes => false` aktif pada Laravel 13 database cache).
- Penetapan tema terang default (`ThemeMode::Light`) pada `AdminPanelProvider` agar konsisten dengan palet warna `#F8FAFC` / `#FFFFFF` / `#17365D`.
- Penambahan `@livewireStyles`, `@livewireScripts`, `[x-cloak]`, dan font lokal `Inter` pada layout portal & beranda.

## [0.5.0-phase4] - 2026-12-17
### Added
- **Phase 4 — Billing System (Tagihan & Tunggakan)**:
  - Migrasi dan model tagihan berbasis invoice: `invoices`, `invoice_items` (dengan *snapshot* nominal tarif & `billing_key` unik anti-duplikasi), dan `invoice_adjustments`.
  - Enum domain: `InvoiceStatus` (*Belum Bayar*, *Dibayar Sebagian*, *Lunas*, *Jatuh Tempo*, *Dibatalkan*) dan `AdjustmentType`.
  - Layanan `InvoiceService` (pembuatan tagihan manual, penomoran aman `INV-YYYYMM-XXXXX` dengan `lockForUpdate()`, penyesuaian disetujui, pembatalan dengan alasan wajib untuk tagihan yang belum dibayar) dan `BillingService` (generate bulanan/tahunan/sekali bayar untuk seluruh siswa aktif, per kelas, atau siswa tertentu tanpa duplikasi).
  - Kebijakan otorisasi `InvoicePolicy` dan halaman Filament 5: **Generate Tagihan** (`GenerateBillingPage`), **Daftar Tagihan** (`InvoiceResource` + rincian item & histori penyesuaian), serta **Tunggakan Siswa** (`ArrearsPage` berbasis sisa tagihan aktual dan lama keterlambatan).
  - Pembaruan `RolePermissionSeeder` dan widget `FoundationStatsWidget` (Total Tunggakan Aktif aktual).
  - Suite pengujian Phase 4 (`Phase4BillingSystemTest` — total 32 test, 156 assertions lulus).

## [0.4.0-phase3] - 2026-12-17
### Added
- **Phase 3 — Konfigurasi Pembayaran**:
  - Migrasi dan model konfigurasi pembayaran: `payment_categories`, `payment_types`, `payment_rules`, `payment_schedules`, `discounts`, dan `student_payment_exemptions`.
  - Enum domain: `PaymentFrequency`, `DiscountType`, dan `ExemptionType`.
  - Layanan `TariffCalculatorService` untuk resolusi tarif efektif berdasarkan tahun ajaran, target kelas, masa berlaku, serta kalkulasi potongan/pembebasan siswa secara presisi (`DECIMAL(15,2)` + `bcmath`).
  - Kebijakan otorisasi `BaseFinancialConfigPolicy` & Policy per entitas (akses penuh untuk `super_admin` dan `bendahara`; *read-only* bagi `petugas_pembayaran` dan `kepala_madrasah`) serta `PaymentRuleObserver`.
  - Seeder default `PaymentDefaultSeeder` (kategori awal: *Bulanan*, *Wajib/Rutin*, *Dapat Dicicil*; jenis awal: *SPP*, *Uang Buku*, *Uang PPDB*, *Uang Gedung*).
  - Resource Filament 5: **Kategori Pembayaran**, **Jenis Pembayaran**, **Pengaturan Tarif**, **Jadwal Pembayaran**, **Diskon & Keringanan**, dan **Pembebasan & Beasiswa Siswa**.
  - Suite pengujian Phase 3 (`Phase3PaymentConfigTest` — total 27 test, 123 assertions lulus).

## [0.3.0-phase2] - 2026-12-17
### Added
- **Phase 2 — Data Master**:
  - Migrasi dan model akademik & wali: `academic_years`, `semesters`, `classes` (`SchoolClass`), `students`, `student_enrollments`, `parents` (`ParentProfile`), dan `parent_student`.
  - Enum domain: `Gender`, `StudentStatus`, `EnrollmentStatus`, dan `GuardianRelationship`.
  - Kebijakan otorisasi (`AcademicYearPolicy`, `SemesterPolicy`, `SchoolClassPolicy`, `StudentPolicy`, `ParentProfilePolicy`), observer audit (`StudentObserver`, `ParentProfileObserver`, `AcademicYearObserver`), dan factory lengkap.
  - Layanan `StudentPlacementService` untuk penempatan kelas dan proses kenaikan kelas massal sambil menjaga histori kelas tahun ajaran sebelumnya.
  - Fitur Import & Export Excel data siswa (`StudentsExport`, `StudentsTemplateExport`, `StudentsImport`) lengkap dengan validasi unik NIS/NISN dan penempatan kelas otomatis.
  - Resource Filament 5 untuk **Data Siswa** (CRUD, detail infolist, nonaktifkan, filter kelas/tahun ajaran/status, riwayat kelas & wali, naik kelas massal, import/export Excel), **Data Orang Tua/Wali** (multi-anak, multi-wali, buat akun portal), **Data Kelas**, **Tahun Ajaran** (aktivasi tunggal atomik tersinkron dengan `school_settings`), dan **Semester**.
  - Pembaruan `RolePermissionSeeder` dan widget `FoundationStatsWidget` dengan statistik aktual siswa, kelas, wali, dan tahun ajaran aktif.
  - Suite pengujian Phase 2 (`Phase2DataMasterTest` — total 22 test, 87 assertions lulus).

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
