# SYSTEM ARCHITECTURE — SIMAK MADRASAH

**Sistem Informasi Manajemen Administrasi dan Keuangan Madrasah**

---

## 1. Ringkasan Sistem

**SIMAK MADRASAH** adalah aplikasi web manajemen administrasi pembayaran siswa, penagihan berbasis invoice, cicilan, tunggakan, pengelolaan kas & pengeluaran madrasah, pelaporan keuangan, serta portal pemantauan khusus orang tua/wali siswa.

Sistem dirancang untuk operasional jangka panjang dengan fokus utama pada:
1. **Integritas Data Keuangan**: Perhitungan eksak (`DECIMAL(15,2)`), penguncian baris (`lockForUpdate()`), transaksi atomik (`DB::transaction()`), buku besar kas yang tidak dapat dihapus permanen (*immutable ledger* dengan mekanisme *void/reversal* dan *refund*), serta *snapshot* nominal tagihan.
2. **Keamanan Multi-Role & Anti-IDOR**: Pemisahan tegas antara Panel Administrasi (Filament 5) dan Portal Orang Tua (Blade + Livewire), otorisasi berlapis melalui Spatie Laravel Permission, Policy, dan pengecekan relasi `parent_student` di server.
3. **Keterlacakan Penuh (Auditability)**: Pencatatan aktivitas perubahan data dan transaksi di `audit_logs` tanpa menyimpan kredensial sensitif.
4. **Kesiapan Pengembangan Lanjutan**: Struktur modular yang memungkinkan integrasi WhatsApp gateway, Payment Gateway, QRIS otomatis, notifikasi terjadwal, portal siswa, dan multi-madrasah di versi berikutnya tanpa merombak inti sistem.

---

## 2. Verifikasi Lingkungan & Kompatibilitas

Hasil pemeriksaan lingkungan pengembangan lokal:

| Komponen | Versi Terpasang | Kebutuhan Minimum | Status |
|---|---|---|---|
| PHP CLI | **8.4.15** (ZTS Win64) | PHP 8.3+ (Laravel 13), PHP 8.4+ (`spatie/laravel-backup` v10) | Memenuhi |
| Ekstensi PHP | `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `iconv`, `intl`, `mbstring`, `mysqli`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `sodium`, `xml`, `zip`, `zlib` | Seluruh ekstensi standar Laravel, Filament, DomPDF, Excel | Memenuhi |
| Composer | **2.8.4** | Composer 2.x | Memenuhi |
| MySQL Server | **8.4.3** (Community Server) | MySQL 8.0+ | Memenuhi |
| Node.js & npm | **v22.12.0** & **10.9.0** | Node 20+ (Vite & Tailwind CSS 4) | Memenuhi |
| Git | **2.52.0** | Git 2.x | Memenuhi |

### Matriks Kompatibilitas Framework & Package

| Package | Versi Target | Peran | Catatan Kompatibilitas |
|---|---|---|---|
| `laravel/framework` | `^13.0` | Backend Framework | Membutuhkan PHP >= 8.3 |
| `filament/filament` | `^5.0` | Admin Panel, Charts, Tables, Forms | Mendukung penuh Laravel 13, Livewire 4, Tailwind CSS 4 |
| `spatie/laravel-permission` | `^6.0` / `^7.0` | RBAC Roles & Permissions | Kompatibel Laravel 13 |
| `bezhansalleh/filament-shield` | `^4.1` | Integrasi Permission & Policy ke Filament 5 | Mendukung Filament 5.x |
| `filafly/filament-lucide-icons` | terbaru (`^1.x`/`^2.x`) | Lucide Icons untuk Filament 5 & Blade | Menggantikan Heroicons default Filament dengan Lucide |
| `barryvdh/laravel-dompdf` | `^3.1` | Generator Laporan & Kuitansi PDF | Kompatibel Laravel 13 |
| `maatwebsite/excel` | `^4.0` | Import & Export Excel (Siswa & Laporan) | v4.x mendukung `illuminate/support` ^13.0 & PHP 8.3+ |
| `spatie/laravel-backup` | `^10.0` | Backup Database & Lampiran | v10.x mendukung Laravel 13 & PHP 8.4+ |
| `tailwindcss` | `^4.0` | Utility-first CSS Framework | Digunakan oleh Filament 5 & Portal Orang Tua |

> Catatan teknis: Karena `php`, `composer`, `node`, `npm`, dan `mysql` di Laragon berada di `D:\laragon\bin\...`, seluruh eksekusi CLI dan konfigurasi `.env` memastikan pemanggilan binary Laragon secara konsisten dan aman.

---

## 3. Arsitektur Aplikasi & Layering

Aplikasi menerapkan arsitektur berlapis (*Layered Modular Architecture*) dengan prinsip **DRY**, **SOLID**, dan pemisahan tanggung jawab:

```
+-------------------------------------------------------------------+
|                        PRESENTATION LAYER                         |
|  1. Admin Panel (Filament 5 Resources, Pages, Widgets, Actions)   |
|  2. Parent Portal (Blade + Livewire + Tailwind CSS 4 + Alpine.js) |
|  3. Exports (PDF Templates via DomPDF, Excel Exports)             |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                     AUTHORIZATION & VALIDATION                    |
|  Middleware (Role, ActiveUser, PortalAccess) | FormRequests       |
|  Policies (Model & Action Policies)          | Spatie Permission  |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                    APPLICATION / SERVICE LAYER                    |
|  Actions (Single-responsibility orchestration units)              |
|  Services:                                                        |
|   - BillingService      - PaymentService     - CashService        |
|   - RefundService       - InvoiceService     - ReportService      |
|   - ParentPortalService - AuditLogService    - BackupService      |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                        DOMAIN & DATA LAYER                        |
|  Eloquent Models | Backed Enums | Observers | Scopes              |
|  MySQL 8 (InnoDB, DECIMAL(15,2), FK, Unique, Row-level Locking)   |
+-------------------------------------------------------------------+
```

### Tanggung Jawab 8 Service Inti

1. **`BillingService`**:
   - Menentukan tarif berlaku dari `payment_rules` sesuai tahun ajaran, kelas, tanggal berlaku, dan `student_payment_exemptions` / `discounts`.
   - Melakukan generate tagihan massal (bulanan, tahunan, per kelas, seluruh siswa aktif, atau per siswa) secara idempoten dengan pengecekan duplikasi unik (`billing_key`).
2. **`InvoiceService`**:
   - Membuat, memperbarui agregat (`subtotal`, `discount_amount`, `adjustment_amount`, `total_amount`, `paid_amount`, `remaining_amount`, `status`), menambahkan `invoice_adjustments`, serta membatalkan tagihan yang belum memiliki pembayaran.
   - Menghasilkan nomor invoice unik berurutan berbasis kunci transaksi aman.
3. **`PaymentService`**:
   - Memproses pembayaran lunas, sebagian/cicilan, maupun multi-tagihan sekaligus dalam `DB::transaction()`.
   - Menggunakan `lockForUpdate()` pada baris `invoices` dan `cash_accounts` untuk mencegah *race condition* ketika dua transaksi bersamaan mengenai tagihan yang sama.
   - Memvalidasi nominal (`> 0`, tidak melebihi sisa tagihan), mekanisme idempotensi (`idempotency_key`), menghasilkan nomor `TRX-YYYYMMDD-XXXX`, membuat `payment_allocations`, memperbarui status invoice, memicu `CashService::recordIncomeFromPayment()`, dan mencatat ke `AuditLogService`.
   - Menangani pembatalan/void transaksi dengan alasan wajib dan koreksi terbalik (reversal) pada alokasi dan kas.
4. **`CashService`**:
   - Mengelola akun kas/bank, kas masuk (otomatis dari pembayaran siswa maupun pemasukan non-siswa), kas keluar (pengeluaran), rekonsiliasi saldo, serta perhitungan buku kas dengan rumus:
     $$\text{Saldo Akhir} = \text{Saldo Awal} + \text{Total Penerimaan} - \text{Total Pengeluaran} - \text{Pengembalian Dana}$$
5. **`RefundService`**:
   - Memproses pengembalian dana (*refund*) atas pembayaran yang sah dengan alasan terdokumentasi, memvalidasi batas maksimal refund terhadap alokasi/pembayaran, memperbarui status pembayaran & tagihan terkait, serta mencatat arus kas keluar khusus refund melalui `CashService`.
6. **`ReportService`**:
   - Query terpusat untuk laporan transaksi, pembayaran per siswa/kelas/jenis/kategori, tunggakan aktual (`remaining_amount > 0`), pemasukan, pengeluaran, buku kas, arus kas, dan laporan tahunan — hanya menghitung transaksi sah berstatus `posted` (`confirmed/completed`).
7. **`ParentPortalService`**:
   - Mengambil seluruh data anak, tagihan, histori transaksi, kuitansi, dan notifikasi **hanya** setelah memverifikasi kepemilikan relasi aktif di tabel `parent_student` untuk `parent` milik `Auth::user()`. Mencegah kebocoran lintas akun dan IDOR.
8. **`AuditLogService`**:
   - Mencatat setiap operasi sensitif (create, update, void, refund, adjustment, login/logout, ekspor sensitif, perubahan pengaturan & role) beserta nilai sebelum/sesudah (`old_values`, `new_values`), IP, user agent, dan alasan perubahan. Menyaring field rahasia (`password`, `remember_token`, dsb.).

---

## 4. Arsitektur Keamanan & Hak Akses

### Role Utama (5 Role)

| Role Key | Nama Tampilan | Akses Panel Admin | Akses Portal Orang Tua | Ringkasan Wewenang |
|---|---|---|---|---|
| `super_admin` | Super Admin | Ya | Tidak | Akses penuh seluruh modul, konfigurasi, role/permission, audit log, backup & pemulihan |
| `bendahara` | Bendahara | Ya | Tidak | Dashboard keuangan, tagihan, transaksi pembayaran, cicilan, kas masuk/keluar, pengeluaran, rekonsiliasi, refund, laporan & cetak kuitansi |
| `petugas_pembayaran` | Petugas Pembayaran | Ya | Tidak | Pencarian siswa, lihat tagihan, proses transaksi pembayaran, cetak kuitansi, lihat histori transaksi sesuai izin; dilarang ubah tarif, kelola pengeluaran, atau ubah pengaturan |
| `kepala_madrasah` | Kepala Madrasah | Ya | Tidak | Akses *read-only* monitoring dashboard, laporan pembayaran, tunggakan, pemasukan, pengeluaran, saldo kas, dan cetak laporan; dilarang ubah transaksi |
| `orang_tua` | Orang Tua/Wali | **Ditolak (403)** | Ya | Monitoring multi-anak terhubung, lihat tagihan, tunggakan, histori pembayaran, unduh/cetak kuitansi, notifikasi, profil & ubah password |

### Kontrol Keamanan Teknis
- **Panel Access Guard**: `User::canAccessPanel(Panel $panel)` menolak user nonaktif (`is_active === false`) dan user yang hanya memiliki role `orang_tua`.
- **Active User Enforcement**: Middleware + event login menolak user berstatus nonaktif di semua guard.
- **Rate Limiting**: Pembatasan percobaan login (5 percobaan/menit per kombinasi email/username & IP) pada panel admin dan portal orang tua.
- **Perlindungan File Lampiran**: Bukti nota pengeluaran dan bukti transfer/kuitansi disimpan di disk `local` (`storage/app/private/...`), tidak di `public`, dan hanya disajikan melalui controller berotorisasi Policy.
- **CSRF, XSS & SQL Injection**: Blade escaping otomatis `{{ }}`, Eloquent parameterized queries, serta Form Request validation ketat.

---

## 5. Identitas Visual & Desain UI/UX

- **Konsep**: *Modern Minimalist Education Financial Management Dashboard*
- **Palet Warna Resmi**:
  - Primary Navy: `#17365D`
  - Primary Blue: `#2563EB`
  - Success Green (Lunas): `#16A34A`
  - Warning Amber (Dibayar Sebagian): `#F59E0B`
  - Danger Red (Jatuh Tempo / Tunggakan): `#DC2626`
  - Neutral Gray (Belum Bayar): `#64748B` / `#94A3B8`
  - Background: `#F8FAFC`
  - Surface: `#FFFFFF`
  - Text Primary: `#1E293B`
  - Text Secondary: `#64748B`
- **Tipografi**: `Inter` (sans-serif) dengan angka tabular (`tabular-nums`) untuk seluruh nominal keuangan.
- **Lokalisasi**: Bahasa Indonesia 100%, zona waktu `Asia/Jakarta`, format tanggal `DD-MM-YYYY`, format mata uang `Rp 1.000.000` (atau `Rp1.000.000,00` sesuai konteks tabel/kuitansi).
- **Responsivitas**: Mendukung penuh Desktop (sidebar permanen), Tablet (sidebar collapsible), dan Mobile (drawer navigation, horizontal scroll / card view untuk tabel, tombol ramah sentuhan).

---

## 6. Struktur Direktori Proyek

```text
simak-madrasah/
├── app/
│   ├── Actions/
│   │   ├── Billing/
│   │   ├── Cash/
│   │   └── Payment/
│   ├── Console/Commands/
│   ├── Enums/
│   │   ├── CashTransactionType.php
│   │   ├── DiscountType.php
│   │   ├── ExpenseStatus.php
│   │   ├── Gender.php
│   │   ├── InvoiceStatus.php
│   │   ├── PaymentFrequency.php
│   │   ├── PaymentStatus.php
│   │   ├── RefundStatus.php
│   │   ├── StudentStatus.php
│   │   └── UserRole.php
│   ├── Exports/
│   ├── Filament/
│   │   ├── Pages/
│   │   ├── Resources/
│   │   └── Widgets/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AttachmentController.php
│   │   │   ├── Portal/
│   │   │   └── ReportPrintController.php
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Imports/
│   ├── Jobs/
│   ├── Livewire/
│   │   └── Portal/
│   ├── Models/
│   ├── Notifications/
│   ├── Observers/
│   ├── Policies/
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── Filament/
│   │       └── AdminPanelProvider.php
│   └── Services/
│       ├── AuditLogService.php
│       ├── BackupService.php
│       ├── BillingService.php
│       ├── CashService.php
│       ├── InvoiceService.php
│       ├── ParentPortalService.php
│       ├── PaymentService.php
│       ├── RefundService.php
│       └── ReportService.php
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── filament/
│       ├── layouts/
│       ├── livewire/portal/
│       ├── pdf/
│       └── portal/
├── routes/
│   ├── console.php
│   └── web.php
├── tests/
│   ├── Feature/
│   │   ├── Auth/
│   │   ├── Billing/
│   │   ├── Cash/
│   │   ├── Payment/
│   │   ├── Portal/
│   │   ├── Report/
│   │   └── Security/
│   └── Unit/
├── CHANGELOG.md
├── DATABASE_DESIGN.md
├── IMPLEMENTATION_PLAN.md
├── README.md
└── SYSTEM_ARCHITECTURE.md
```

---

## 7. Arsitektur Siap Ekspansi (Future-Ready)

1. **Integrasi WhatsApp & Notifikasi**: Kolom `phone` terstandarisasi pada `parents` dan tabel `notifications` + interface `NotificationChannel` siap dihubungkan ke queue job pengiriman WhatsApp.
2. **Payment Gateway & QRIS Otomatis**: Tabel `payment_methods` dan `payments` memiliki kolom metadata/referensi eksternal (`reference_number`, `gateway_payload`, `idempotency_key`) untuk callback webhook tanpa mengubah skema alokasi.
3. **Portal Siswa & Multi-Madrasah**: Pemisahan `students.user_id` opsional dan `school_settings` terstruktur memudahkan penambahan login siswa maupun `madrasah_id` scoping di masa depan.
