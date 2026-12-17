# IMPLEMENTATION PLAN — SIMAK MADRASAH

Dokumen ini menjadi panduan eksekusi bertahap (Phase 1 s.d. Phase 9). Setiap phase diselesaikan secara berurutan, diuji, dan diverifikasi sebelum melangkah ke phase berikutnya.

---

## Ringkasan Tahapan Pembangunan

### PHASE 1 — Project Foundation
**Tujuan**: Menyiapkan fondasi aplikasi Laravel 13 + Filament 5 + MySQL 8 + Tailwind CSS 4 + RBAC + Audit Log dasar + Identitas Madrasah & Dashboard Awal.
- **Tugas Teknis**:
  1. Instalasi Laravel 13 (`laravel/framework:^13.0`), konfigurasi `Asia/Jakarta`, `APP_LOCALE=id`, MySQL 8 (`simak_madrasah` & `simak_madrasah_test`).
  2. Instalasi dan integrasi paket inti: `filament/filament:^5.0`, `spatie/laravel-permission`, `bezhansalleh/filament-shield`, `filafly/filament-lucide-icons`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `spatie/laravel-backup`.
  3. Konfigurasi tema Filament 5 sesuai palet warna SIMAK MADRASAH (`#17365D`, `#2563EB`, `#16A34A`, `#F59E0B`, `#DC2626`, `#F8FAFC`), font Inter, ikon Lucide, dan grup navigasi Bahasa Indonesia (`Dashboard`, `Data Master`, `Pembayaran`, `Keuangan`, `Laporan`, `Pengaturan`).
  4. Migrasi & Model awal: `users` (dengan `username`, `phone`, `is_active`, `last_login_at`), tabel RBAC Spatie, `school_settings`, `system_settings`, `audit_logs`, `backup_histories`.
  5. Implementasi 5 role (`super_admin`, `bendahara`, `petugas_pembayaran`, `kepala_madrasah`, `orang_tua`), pembatasan `canAccessPanel()` (blokir `orang_tua` dan user nonaktif), serta resource Manajemen Pengguna, Role & Permission, Profil Madrasah, dan Audit Log dasar.
  6. Implementasi `AuditLogService` (pencatatan login, aktivitas CRUD awal, filter field sensitif) dan halaman awal Portal Orang Tua stub/redirect guard agar routing & otorisasi dasar terverifikasi.
  7. Rate limiting login & middleware aktif.
- **Pengujian Phase 1**:
  - Test login panel admin, penolakan role `orang_tua` ke `/admin` (403), penolakan user nonaktif, hak akses role awal, audit log tercatat, dan halaman admin & dashboard awal termuat sukses (HTTP 200).

---

### PHASE 2 — Data Master Akademik & Wali
**Tujuan**: Pengelolaan penuh data akademik, siswa, orang tua/wali, penempatan kelas, serta import/export Excel siswa.
- **Tugas Teknis**:
  1. Migrasi & Model: `academic_years`, `semesters`, `classes` (`SchoolClass`), `students`, `student_enrollments`, `parents` (`ParentProfile`), `parent_student`.
  2. Policy untuk seluruh model Data Master.
  3. Filament Resources:
     - Tahun Ajaran & Semester (mekanisme aktivasi tunggal tahun ajaran aktif).
     - Data Kelas (tingkat, nama, status aktif).
     - Data Siswa (NIS unik, filter kelas/tahun ajaran/status, nonaktifkan siswa, upload foto opsional, Import & Export Excel dengan validasi).
     - Data Orang Tua/Wali (relasi multi-anak & multi-wali melalui `parent_student`, pembuatan/tautan akun portal `orang_tua`).
     - Riwayat Penempatan Kelas / Kenaikan Kelas (`student_enrollments`) tanpa mengubah data historis.
- **Pengujian Phase 2**:
  - CRUD & Policy test, validasi unik NIS, penempatan/kenaikan kelas menjaga histori, tautan multi-anak/multi-wali, serta test import/export Excel siswa.

---

### PHASE 3 — Konfigurasi Pembayaran
**Tujuan**: Pengaturan dinamis kategori pembayaran, jenis pembayaran, tarif per tahun ajaran/kelas, jadwal jatuh tempo, diskon, dan pembebasan siswa.
- **Tugas Teknis**:
  1. Migrasi & Model: `payment_categories`, `payment_types`, `payment_rules`, `payment_schedules`, `discounts`, `student_payment_exemptions`.
  2. Seeder kategori awal (`Bulanan`, `Wajib/Rutin`, `Dapat Dicicil`) dan jenis awal (`SPP`, `Uang Buku`, `Uang PPDB`, `Uang Gedung`).
  3. Filament Resources & Policy (hanya `super_admin` dan `bendahara` sesuai kewenangan; `petugas_pembayaran` & `kepala_madrasah` tidak boleh mengubah tarif).
  4. Validasi tanggal berlaku & riwayat tarif per tahun ajaran.
- **Pengujian Phase 3**:
  - Test otorisasi (`petugas_pembayaran` gagal ubah tarif), validasi aturan tarif, kalkulasi diskon & pembebasan.

---

### PHASE 4 — Billing System (Tagihan & Invoice)
**Tujuan**: Sistem tagihan berbasis invoice dengan snapshot nominal, pencegahan duplikasi, pembatalan, penyesuaian, dan monitoring tunggakan.
- **Tugas Teknis**:
  1. Migrasi & Model: `invoices`, `invoice_items`, `invoice_adjustments`.
  2. Implementasi `BillingService` dan `InvoiceService` (manual, bulanan, tahunan, per kelas, seluruh siswa aktif, siswa tertentu).
  3. Constraint `billing_key` unik untuk mencegah duplikasi generate ganda.
  4. Filament Pages & Resources: Generate Tagihan, Daftar Tagihan, Detail Tagihan, Penyesuaian Tagihan, Pembatalan Tagihan (dengan alasan wajib), dan Halaman Khusus Tunggakan Siswa (rekap aktual per kelas/jenis/periode).
- **Pengujian Phase 4**:
  - Test generate massal idempoten (dijalankan 2x tidak duplikat), snapshot tarif kebal terhadap perubahan tarif baru, pembatalan tagihan belum dibayar, perhitungan tunggakan aktual.

---

### PHASE 5 — Payment System (Transaksi, Cicilan, Kuitansi, Pembatalan, Refund)
**Tujuan**: Pemrosesan pembayaran tunai/transfer/QRIS manual, cicilan bertahap, multi-tagihan, kuitansi PDF/print, void/reversal, dan refund.
- **Tugas Teknis**:
  1. Migrasi & Model: `payment_methods`, `payments`, `payment_allocations`, `payment_refunds`.
  2. Implementasi `PaymentService` & `RefundService` dengan `DB::transaction()`, `lockForUpdate()`, `idempotency_key`, penomoran aman `TRX-YYYYMMDD-XXXX`.
  3. Halaman Transaksi Pembayaran (pencarian cepat NIS/nama, pilih multi-tagihan, alokasi otomatis/manual, input cicilan, cetak/unduh PDF kuitansi).
  4. Halaman Riwayat Pembayaran, Cicilan Siswa, Pembatalan & Koreksi Transaksi (alasan wajib, membalik alokasi & kas), dan Pengembalian Dana.
- **Pengujian Phase 5**:
  - Seluruh 10 skenario pengujian pembayaran pada Bagian V (lunas, sebagian, cicilan berulang, multi-tagihan, tolak overpay, tolak nominal <= 0, void, refund, idempotensi transaksi ganda, konkurensi dua pembayaran bersamaan).

---

### PHASE 6 — Financial Management (Kas, Bank, Pengeluaran, Buku Kas, Rekonsiliasi)
**Tujuan**: Pengelolaan akun kas & bank, kas masuk otomatis & manual, pengeluaran, buku kas terpadu, dan rekonsiliasi saldo.
- **Tugas Teknis**:
  1. Migrasi & Model: `cash_accounts`, `expense_categories`, `expenses`, `cash_transactions`, `financial_periods`, `attachments`.
  2. Implementasi `CashService` dan `AttachmentController` (proteksi file bukti nota & transfer).
  3. Filament Resources & Pages: Dashboard Keuangan, Akun Kas & Bank, Kas Masuk, Kas Keluar/Data Pengeluaran, Kategori Pengeluaran, Buku Kas, Rekonsiliasi Kas.
- **Pengujian Phase 6**:
  - Seluruh 6 skenario pengujian kas pada Bagian V (pembayaran siswa -> kas masuk, pengeluaran mengurangi saldo, refund mengurangi saldo, void mengoreksi kas, saldo awal & saldo akhir == buku kas).

---

### PHASE 7 — Parent Portal (Blade + Livewire + Tailwind CSS 4)
**Tujuan**: Portal khusus orang tua/wali yang modern, mobile-first, responsif, dan terproteksi ketat dari IDOR.
- **Tugas Teknis**:
  1. Layout & halaman portal terpisah di `/portal`: Login, Dashboard, Data Anak (pemilih multi-anak), Daftar Tagihan, Detail Tagihan, Histori Pembayaran, Detail Pembayaran, Cetak/Unduh Kuitansi PDF, Notifikasi, Profil & Ubah Password.
  2. Implementasi `ParentPortalService` dan `PortalStudentPolicy` yang memvalidasi relasi `parent_student` aktif di setiap request & komponen Livewire.
  3. State UI lengkap: loading, empty, error, success state.
- **Pengujian Phase 7**:
  - Test login portal, orang tua hanya melihat anak sendiri, blokir IDOR siswa/invoice/payment/kuitansi anak lain, blokir akses orang tua ke `/admin`, verifikasi bukti transaksi terlindungi.

---

### PHASE 8 — Reporting & Admin Dashboard Lengkap
**Tujuan**: Laporan operasional & keuangan lengkap (PDF, Excel, Print) serta Dashboard Admin dengan grafik interaktif.
- **Tugas Teknis**:
  1. Implementasi `ReportService` dengan sumber data transaksi terposting (`posted`).
  2. Halaman & ekspor: Laporan Transaksi, Pembayaran Siswa, per Kelas, per Jenis, Tunggakan, Pemasukan, Pengeluaran, Arus Kas, Buku Kas, Tahunan (kop madrasah, periode, tanggal cetak, ruang tanda tangan dinamis).
  3. Dashboard Admin Filament Widgets: 7 statistik utama + 4 grafik (pemasukan vs pengeluaran bulanan, tren pembayaran, tunggakan per kelas, pembayaran per jenis) + tabel ringkasan terbaru + filter tahun ajaran & periode.
- **Pengujian Phase 8**:
  - Seluruh 6 skenario pengujian laporan pada Bagian V (bulanan, tahunan, per kelas, per jenis, tunggakan, rekonsiliasi angka laporan dengan transaksi aktual).

---

### PHASE 9 — Finalization, Backup, Optimasi & Deployment
**Tujuan**: Pengujian menyeluruh, optimasi query & mobile UI, sistem backup & verifikasi pemulihan, dan finalisasi dokumentasi deployment.
- **Tugas Teknis**:
  1. Halaman & fitur Backup Database + Lampiran (`BackupService`, penjadwalan otomatis, checksum verifikasi, riwayat backup, download berotorisasi, panduan pemulihan).
  2. Audit N+1 query, indexing, caching ringan untuk pengaturan madrasah, serta pemeriksaan responsivitas mobile di Admin Panel & Portal Orang Tua.
  3. Eksekusi seluruh suite pengujian PHPUnit/Pest (Pembayaran, Kas, Keamanan, Laporan) hingga 100% lulus.
  4. Dokumentasi instalasi & operasional Nginx/VPS pada `README.md` & `docs/`.
