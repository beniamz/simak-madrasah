# CHANGELOG — SIMAK MADRASAH

Semua perubahan penting pada proyek **SIMAK MADRASAH** dicatat dalam berkas ini menggunakan format [Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]
### Changed
- **Pembaruan Template & Import Excel Siswa (Auto-Create Data Orang Tua/Wali)**:
  - Menambahkan kolom data wali & akses portal (`nama_orang_tua`, `hubungan_wali`, `no_hp_wali`, `email_wali`, `alamat_wali`, `pekerjaan_wali`, `akses_portal_wali`, `password_portal`) pada [StudentsTemplateExport.php](file:///d:/laragon/www/simak-madrasah/app/Exports/StudentsTemplateExport.php) dan panduan impor pada [ListStudents.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Resources/StudentResource/Pages/ListStudents.php).
  - Memperbarui [StudentsImport.php](file:///d:/laragon/www/simak-madrasah/app/Imports/StudentsImport.php) agar otomatis membuat/menautkan entri **Data Orang Tua/Wali** (`ParentProfile` + pivot `parent_student`) sekaligus akun **Data Pengguna** ber-role `orang_tua` setiap kali `email_wali` diisi (dengan `username` unik otomatis dan sandi bawaan `WaliSimak#2026`), serta menggabungkan keluarga multi-anak tanpa menduplikasi akun maupun menimpa sandi yang sudah diubah wali.
- **Pengingat Ganti Kata Sandi Bawaan di Portal Orang Tua**:
  - Menambahkan banner peringatan pada [PortalDashboardController.php](file:///d:/laragon/www/simak-madrasah/app/Http/Controllers/Portal/PortalDashboardController.php) dan [dashboard.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/portal/dashboard.blade.php) selama akun wali masih menggunakan `WaliSimak#2026`.
- **Card Info Panduan Menu Penagihan ([BillingGuideCard.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Support/BillingGuideCard.php)) & Rekonsiliasi Kas ([CashReconciliationPage.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Pages/CashReconciliationPage.php))**:
  - Menambahkan kartu info interaktif berbasis Filament `Callout` pada form pembuatan/generate menu **Pengaturan Tarif**, **Jadwal Pembayaran**, **Generate Tagihan**, dan **Daftar Tagihan** agar **Super Admin**, **Bendahara**, dan **Petugas** langsung memahami fungsi dan urutan alur kerja penagihan.
  - Menambahkan kartu info mendetail pada halaman **Rekonsiliasi Kas** terkait pengertian, rumus selisih (*variance*), fungsi kontrol akuntabilitas kas/bank, arsip audit, dan langkah penggunaan.
- **Kuitansi Pembayaran PDF & Cetak A4 Portrait ([ReceiptController.php](file:///d:/laragon/www/simak-madrasah/app/Http/Controllers/ReceiptController.php), [receipt.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/pdf/receipt.blade.php), [print.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/receipts/print.blade.php))**:
  - Mengubah ukuran kertas unduhan PDF dan cetak kuitansi pembayaran dari A5 *landscape* menjadi **A4 *portrait*** agar daftar rincian tagihan multi-item muat rapi dalam satu halaman, merapikan tata letak kop berlogo tanpa pembungkusan teks, dan meratakan kanan header kolom `Nominal`.
- Pengujian tambahan pada [RevisionGuardianImportAndGuidesTest.php](file:///d:/laragon/www/simak-madrasah/tests/Feature/RevisionGuardianImportAndGuidesTest.php).

## [1.0.0] - 2026-12-17
### Added
- **Phase 9 — Finalization & Deployment (Backup Terverifikasi, Penjadwalan, Audit Visual & Dokumentasi Produksi)**:
  - Sistem backup dan pemulihan terintegrasi: [BackupService.php](file:///d:/laragon/www/simak-madrasah/app/Services/BackupService.php) (dump SQL portabel MySQL 8 + opsional lampiran privat & logo, arsip ZIP terkompresi, verifikasi integritas `ZipArchive::CHECKCONS`, isi SQL non-kosong, dan checksum SHA-256).
  - Halaman Filament [BackupDatabasePage.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Pages/BackupDatabasePage.php) + [backup-database-page.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/filament/pages/backup-database-page.blade.php), [BackupHistoryPolicy.php](file:///d:/laragon/www/simak-madrasah/app/Policies/BackupHistoryPolicy.php), dan [BackupController.php](file:///d:/laragon/www/simak-madrasah/app/Http/Controllers/BackupController.php) khusus peran **Super Admin**.
  - Perintah CLI [RunBackupCommand.php](file:///d:/laragon/www/simak-madrasah/app/Console/Commands/RunBackupCommand.php) (`simak:backup`) serta penjadwalan otomatis di [console.php](file:///d:/laragon/www/simak-madrasah/routes/console.php) (harian database `02:00 WIB`, mingguan lengkap Ahad `03:00 WIB`).
  - Pemolesan tampilan Dashboard & widget operasional (`PaymentsByTypeChart` *empty state* aman, `TopArrearsStudentsWidget` & `UpcomingDueInvoicesWidget` *full-width* anti-terpotong), dokumentasi lengkap instalasi, penggunaan, dan *deployment* Nginx/VPS di [README.md](file:///d:/laragon/www/simak-madrasah/README.md).
  - Suite pengujian akhir [Phase9FinalizationTest.php](file:///d:/laragon/www/simak-madrasah/tests/Feature/Phase9FinalizationTest.php) (total 57 test, 421 assertions lulus).

## [0.9.0-phase8] - 2026-12-17
### Added
- **Phase 8 — Reporting & Dashboard (Laporan Keuangan, PDF/Excel/Print & Dashboard Admin)**:
  - Layanan terpusat [ReportService.php](file:///d:/laragon/www/simak-madrasah/app/Services/ReportService.php) untuk perhitungan akurat 9 laporan dan 4 seri grafik Dashboard Admin menggunakan transaksi sah (`posted`, `partially_refunded`, `refunded`) tanpa mencampurkan tagihan belum dibayar ke dalam pemasukan kas.
  - Ekspor seragam PDF ([report.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/pdf/report.blade.php) ber-kop madrasah & tanda tangan), Excel ([TabularReportExport.php](file:///d:/laragon/www/simak-madrasah/app/Exports/TabularReportExport.php)), dan *Print* ([print.blade.php](file:///d:/laragon/www/simak-madrasah/resources/views/reports/print.blade.php)) melalui [ReportExportController.php](file:///d:/laragon/www/simak-madrasah/app/Http/Controllers/ReportExportController.php) dengan proteksi otorisasi per peran dan pencatatan di `audit_logs`.
  - Seluruh 9 halaman menu **Laporan** berbasis [BaseReportPage.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Pages/Reports/BaseReportPage.php): **Laporan Transaksi**, **Laporan Pembayaran Siswa**, **Laporan Pembayaran per Kelas**, **Laporan Pembayaran per Jenis**, **Laporan Tunggakan**, **Laporan Pemasukan**, **Laporan Pengeluaran**, **Laporan Arus Kas**, dan **Laporan Tahunan**.
  - Peningkatan **Dashboard Admin** ([Dashboard.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Pages/Dashboard.php)) dengan filter Tahun Ajaran & rentang tanggal (`HasFiltersForm`), pembaruan [FoundationStatsWidget.php](file:///d:/laragon/www/simak-madrasah/app/Filament/Widgets/FoundationStatsWidget.php), 4 widget grafik Chart.js (`MonthlyIncomeExpenseChart`, `PaymentTrendChart`, `ArrearsByClassChart`, `PaymentsByTypeChart`), serta widget operasional (`RecentPaymentsWidget`, `TopArrearsStudentsWidget`, `UpcomingDueInvoicesWidget`, dan `RecentAuditLogsWidget`).
  - Penambahan permission `ViewAny:Report` pada `RolePermissionSeeder` dan suite pengujian [Phase8ReportingDashboardTest.php](file:///d:/laragon/www/simak-madrasah/tests/Feature/Phase8ReportingDashboardTest.php) (total 53 test, 386 assertions lulus).

## [0.8.0-phase7] - 2026-12-17
### Added
- **Phase 7 — Parent Portal (Portal Orang Tua / Wali)**:
  - Layanan terpusat [ParentPortalService.php](file:///d:/laragon/www/simak-madrasah/app/Services/ParentPortalService.php) untuk cakupan data terisolasi (`parent_student` dengan `can_access_portal = true`), agregasi multi-anak, filter tagihan & histori pembayaran, dan pembaruan profil/kata sandi mandiri.
  - Perluasan Policy (`StudentPolicy`, `InvoicePolicy`, `PaymentPolicy`) serta pembaruan `ReceiptController` agar orang tua dapat melihat, mencetak, dan mengunduh PDF kuitansi **hanya** untuk anak yang terhubung tanpa memodifikasi transaksi.
  - Notifikasi database otomatis: [InvoiceIssuedNotification.php](file:///d:/laragon/www/simak-madrasah/app/Notifications/InvoiceIssuedNotification.php) dan [PaymentRecordedNotification.php](file:///d:/laragon/www/simak-madrasah/app/Notifications/PaymentRecordedNotification.php) yang terpicu dari `InvoiceService` dan `PaymentService` sesuai konfigurasi `SystemSetting`.
  - Seluruh halaman Portal Orang Tua responsif (desktop sidebar, tablet/mobile drawer, serta kartu seluler): **Dashboard** (`/portal`), **Data Anak** (`/portal/children`), **Daftar & Detail Tagihan** (`/portal/invoices`, `/portal/invoices/{invoice}`), **Histori & Detail Pembayaran** (`/portal/payments`, `/portal/payments/{payment}`), **Cetak & Unduh PDF Kuitansi**, **Notifikasi** (`/portal/notifications`), serta **Profil & Ubah Kata Sandi** (`/portal/profile`).
  - Suite pengujian Phase 7 (`Phase7ParentPortalTest` — seluruh skenario multi-anak, multi-wali, notifikasi, pembaruan profil/sandi, dan perlindungan IDOR; total 51 test, 317 assertions lulus).

## [0.7.0-phase6] - 2026-12-17
### Added
- **Phase 6 — Financial Management (Kas, Pengeluaran, Buku Kas & Rekonsiliasi)**:
  - Migrasi dan model keuangan: `expense_categories`, `expenses`, `financial_periods`, dan `attachments`.
  - Enum domain: `ExpenseStatus`, `FinancialPeriodStatus`, serta penambahan `CashSourceType::ExpenseVoidReversal`.
  - Perluasan `CashService` (pemasukan non-siswa, transfer antar kas atomik, buku kas dengan saldo awal dan saldo berjalan, serta rekonsiliasi saldo periode) dan layanan baru `ExpenseService` (penomoran `EXP-YYYYMMDD-XXXX`, pemotongan saldo kas atomik, lampiran nota privat, dan pembatalan/void dengan koreksi kas).
  - Controller [AttachmentController.php](file:///d:/laragon/www/simak-madrasah/app/Http/Controllers/AttachmentController.php) untuk menyajikan bukti nota privat secara aman berbasis Policy.
  - Seluruh 8 menu grup **Keuangan**: **Dashboard Keuangan**, **Akun Kas dan Bank**, **Kas Masuk**, **Kas Keluar**, **Kategori Pengeluaran**, **Data Pengeluaran**, **Buku Kas**, dan **Rekonsiliasi Kas**.
  - Seeder 9 kategori pengeluaran awal di `FinanceDefaultSeeder`, Policy (`CashAccountPolicy`, `CashTransactionPolicy`, `ExpenseCategoryPolicy`, `ExpensePolicy`, `FinancialPeriodPolicy`), serta pembaruan `FoundationStatsWidget`.
  - Suite pengujian Phase 6 (`Phase6FinancialManagementTest` — seluruh 6 skenario uji kas Bagian V dan proteksi lampiran lulus; total 46 test, 256 assertions).

## [0.6.0-phase5] - 2026-12-17
### Added
- **Phase 5 — Payment System (Transaksi, Cicilan, Kuitansi, Void & Refund)**:
  - Migrasi dan model transaksi pembayaran & kas dasar: `cash_accounts`, `payment_methods`, `payments`, `payment_allocations`, `payment_refunds`, dan `cash_transactions`.
  - Enum domain: `CashAccountType`, `CashDirection`, `CashSourceType`, `PaymentStatus`, dan `RefundStatus`.
  - Layanan `PaymentService` (`DB::transaction()`, `lockForUpdate()`, `idempotency_key`, penomoran aman `TRX-YYYYMMDD-XXXX`, pembayaran lunas/sebagian/cicilan/multi-tagihan, void dengan alasan wajib & jurnal pembalik), `CashService` (kas masuk otomatis tanpa pencatatan ganda), dan `RefundService` (pengembalian dana dengan koreksi alokasi & kas).
  - Halaman dan Resource Filament 5: **Transaksi Pembayaran** (`PaymentTransactionPage`), **Riwayat Pembayaran** (`PaymentResource`), **Cicilan Siswa** (`InstallmentsPage`), **Pembatalan & Koreksi Transaksi** (`PaymentVoidPage`), **Pengembalian Dana** (`PaymentRefundResource`), dan **Metode Pembayaran** (`PaymentMethodResource`).
  - Kuitansi pembayaran siap cetak (`ReceiptController`, `receipts/print.blade.php`) dan unduh PDF (`pdf/receipt.blade.php` via DomPDF) lengkap dengan penghitung cetak ulang dan pencatatan audit log.
  - Seeder default `FinanceDefaultSeeder` (Kas Tunai, Rekening Bank Madrasah, metode Tunai, Transfer Bank, QRIS manual) dan pembaruan `FoundationStatsWidget`.
  - Suite pengujian Phase 5 (`Phase5PaymentSystemTest` — seluruh 10 skenario uji pembayaran Bagian V lulus; total 42 test, 217 assertions).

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
