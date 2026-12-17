# DATABASE DESIGN — SIMAK MADRASAH

**Database Engine**: MySQL 8.4 (InnoDB)  
**Charset / Collation**: `utf8mb4` / `utf8mb4_unicode_ci`  
**Zona Waktu Aplikasi**: `Asia/Jakarta`  
**Presisi Moneter**: `DECIMAL(15,2)` pada seluruh kolom nilai uang (dilarang `FLOAT` atau `DOUBLE`).

---

## 1. Prinsip & Konvensi Desain Database

1. **Nama Tabel & Model PHP**:
   - Seluruh tabel mengikuti daftar kebutuhan Bagian R secara persis (`parents`, `parent_student`, `classes`, `students`, dll.).
   - Karena `Parent` dan `Class` merupakan kata kunci tercadang (*reserved keywords*) di PHP, model Eloquent diberi nama `ParentProfile` (memetakan tabel `parents`) dan `SchoolClass` (memetakan tabel `classes`).
2. **Snapshot Finansial**:
   - Setiap perubahan tarif di `payment_rules` hanya memengaruhi tagihan baru. Tagihan yang sudah terbit menyimpan rincian harga saat terbit di `invoice_items` (`unit_amount`, `discount_amount`, `final_amount`).
3. **Pencegahan Duplikasi**:
   - `students.nis` unik.
   - `invoices.invoice_number` unik.
   - `invoice_items.billing_key` unik (kombinasi terstruktur mis. `student:{id}|type:{id}|year:{id}|period:{YYYY-MM}` untuk tagihan berulang agar proses generate massal yang dijalankan dua kali tidak pernah menciptakan tagihan ganda).
   - `payments.transaction_number` unik (`TRX-YYYYMMDD-XXXX`) dan `payments.idempotency_key` unik.
   - `expenses.expense_number` unik.
4. **Immutable Financial Records**:
   - Tabel `payments`, `payment_allocations`, `payment_refunds`, `cash_transactions`, `invoices`, dan `expenses` menggunakan mekanisme pembatalan/koreksi (*void/reversal/refund*) dan tidak dihapus secara permanen (*hard delete* dilarang untuk transaksi yang sah).
5. **Hindari ENUM MySQL Berlebihan**:
   - Data yang dapat ditambah/diubah oleh admin (kategori pembayaran, jenis pembayaran, metode pembayaran, kategori pengeluaran, akun kas) disimpan pada tabel master.
   - Status sistem tetap menggunakan kolom `VARCHAR(30)` dengan PHP Backed Enums dan index di database agar fleksibel untuk migrasi masa depan.

---

## 2. Daftar Tabel Lengkap

### A. Pengguna & Hak Akses (RBAC)
1. `users`:
   - `id`, `name`, `username` (nullable, unique), `email` (unique), `phone` (nullable), `password`, `is_active` (boolean default true), `avatar_path` (nullable), `last_login_at` (timestamp nullable), `email_verified_at`, `remember_token`, `timestamps`, `softDeletes`.
2. `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`:
   - Skema standar `spatie/laravel-permission`.

### B. Orang Tua / Wali & Relasi Siswa
3. `parents`:
   - `id`, `user_id` (FK `users.id` nullable unique — terhubung jika memiliki akun portal), `name`, `nik` (nullable), `phone` (indexed), `email` (nullable), `address` (text nullable), `occupation` (nullable), `is_active` (boolean default true), `notes` (text nullable), `timestamps`, `softDeletes`.
4. `parent_student`:
   - `id`, `parent_id` (FK `parents.id` cascade), `student_id` (FK `students.id` cascade), `relationship` (string: `ayah`, `ibu`, `wali`, dll.), `is_primary` (boolean default false), `can_access_portal` (boolean default true), `timestamps`.
   - Unique constraint: `unique(['parent_id', 'student_id'])`.

### C. Akademik
5. `academic_years`:
   - `id`, `name` (mis. `2026/2027`, unique), `start_date` (date), `end_date` (date), `is_active` (boolean default false, indexed), `timestamps`.
6. `semesters`:
   - `id`, `academic_year_id` (FK `academic_years.id`), `name` (`Ganjil` / `Genap`), `code` (`1` / `2`), `start_date` (date), `end_date` (date), `is_active` (boolean default false), `timestamps`.
   - Unique: `unique(['academic_year_id', 'code'])`.
7. `classes`:
   - `id`, `code` (unique nullable), `name` (mis. `VII-A`, `X IPA 1`), `level` (tingkat mis. `7`, `8`, `9` atau `10`, `11`, `12`), `major` (nullable), `capacity` (int nullable), `is_active` (boolean default true), `timestamps`, `softDeletes`.
8. `students`:
   - `id`, `nis` (string unique — identitas internal unik), `nisn` (string nullable unique), `full_name` (indexed), `gender` (`L`/`P`), `birth_place` (nullable), `birth_date` (date nullable), `address` (text nullable), `phone` (nullable), `enrollment_date` (date nullable), `status` (string: `active`, `graduated`, `transferred`, `inactive`), `photo_path` (nullable), `notes` (text nullable), `timestamps`, `softDeletes`.
9. `student_enrollments`:
   - Menyimpan riwayat penempatan kelas siswa per tahun ajaran (mendukung kenaikan kelas tanpa mengubah data historis tahun ajaran lama).
   - `id`, `student_id` (FK `students.id`), `academic_year_id` (FK `academic_years.id`), `class_id` (FK `classes.id`), `roll_number` (nullable), `status` (`active`, `promoted`, `retained`, `graduated`, `transferred`), `enrolled_at` (date), `notes` (nullable), `timestamps`.
   - Unique: `unique(['student_id', 'academic_year_id'])`.

### D. Konfigurasi Pembayaran & Tarif
10. `payment_categories`:
    - `id`, `code` (unique), `name`, `description` (nullable), `is_active` (boolean default true), `sort_order` (int default 0), `timestamps`, `softDeletes`.
11. `payment_types`:
    - `id`, `payment_category_id` (FK `payment_categories.id`), `code` (unique), `name`, `description` (nullable), `default_frequency` (`monthly`, `yearly`, `one_time`, `custom`), `allow_installment` (boolean default false), `is_active` (boolean default true), `timestamps`, `softDeletes`.
12. `payment_rules`:
    - Menentukan tarif per jenis pembayaran, tahun ajaran, dan opsional target kelas (`class_id` nullable = berlaku semua kelas jika null).
    - `id`, `payment_type_id` (FK `payment_types.id`), `academic_year_id` (FK `academic_years.id`), `class_id` (FK `classes.id` nullable), `amount` (`DECIMAL(15,2)`), `frequency` (`monthly`, `yearly`, `one_time`, `custom`), `effective_from` (date), `effective_until` (date nullable), `default_due_day` (tinyint nullable), `default_due_date` (date nullable), `allow_installment` (boolean default false), `min_installment_amount` (`DECIMAL(15,2)` nullable), `max_installments` (int nullable), `is_active` (boolean default true), `notes` (text nullable), `timestamps`, `softDeletes`.
13. `payment_schedules`:
    - Jadwal jatuh tempo per tahun ajaran / bulan / aturan pembayaran.
    - `id`, `payment_rule_id` (FK `payment_rules.id`), `academic_year_id` (FK `academic_years.id`), `semester_id` (FK `semesters.id` nullable), `period_label` (mis. `Juli 2026`, `Semester Ganjil`), `period_month` (tinyint nullable), `period_year` (smallint nullable), `billing_date` (date), `due_date` (date), `is_generated` (boolean default false), `generated_at` (timestamp nullable), `timestamps`.
14. `discounts`:
    - Master jenis potongan/keringanan (mis. Yatim, Prestasi, Anak Guru).
    - `id`, `code` (unique), `name`, `discount_type` (`percentage`, `fixed`), `value` (`DECIMAL(15,2)`), `description` (nullable), `is_active` (boolean default true), `timestamps`, `softDeletes`.
15. `student_payment_exemptions`:
    - Pembebasan atau diskon khusus per siswa dan jenis pembayaran (atau semua jenis jika `payment_type_id` null) per tahun ajaran.
    - `id`, `student_id` (FK `students.id`), `academic_year_id` (FK `academic_years.id`), `payment_type_id` (FK `payment_types.id` nullable), `discount_id` (FK `discounts.id` nullable), `exemption_type` (`full_exempt`, `fixed_discount`, `percentage_discount`), `value` (`DECIMAL(15,2)` default 0), `valid_from` (date nullable), `valid_until` (date nullable), `reason` (text), `approved_by` (FK `users.id` nullable), `is_active` (boolean default true), `timestamps`.

### E. Billing / Tagihan
16. `invoices`:
    - `id`, `invoice_number` (unique, mis. `INV-202612-00001`), `student_id` (FK `students.id`), `academic_year_id` (FK `academic_years.id`), `class_id` (FK `classes.id` nullable — snapshot kelas saat tagihan dibuat), `semester_id` (FK `semesters.id` nullable), `title` (string), `issue_date` (date), `due_date` (date, indexed), `subtotal` (`DECIMAL(15,2)`), `discount_amount` (`DECIMAL(15,2)` default 0), `adjustment_amount` (`DECIMAL(15,2)` default 0), `total_amount` (`DECIMAL(15,2)`), `paid_amount` (`DECIMAL(15,2)` default 0), `remaining_amount` (`DECIMAL(15,2)`), `status` (`unpaid`, `partial`, `paid`, `overdue`, `cancelled` — indexed), `notes` (text nullable), `cancelled_at` (timestamp nullable), `cancelled_by` (FK `users.id` nullable), `cancellation_reason` (text nullable), `created_by` (FK `users.id` nullable), `timestamps`, `softDeletes`.
    - Index komposit: `index(['student_id', 'academic_year_id', 'status'])`.
17. `invoice_items`:
    - Snapshot item kewajiban pembayaran pada invoice.
    - `id`, `invoice_id` (FK `invoices.id` cascade), `student_id` (FK `students.id`), `academic_year_id` (FK `academic_years.id`), `payment_type_id` (FK `payment_types.id`), `payment_rule_id` (FK `payment_rules.id` nullable), `payment_schedule_id` (FK `payment_schedules.id` nullable), `billing_key` (string nullable unique — anti duplikasi generate), `item_name` (string — snapshot nama pembayaran), `period_label` (string nullable), `period_month` (tinyint nullable), `period_year` (smallint nullable), `original_amount` (`DECIMAL(15,2)`), `discount_amount` (`DECIMAL(15,2)` default 0), `adjustment_amount` (`DECIMAL(15,2)` default 0), `net_amount` (`DECIMAL(15,2)`), `paid_amount` (`DECIMAL(15,2)` default 0), `remaining_amount` (`DECIMAL(15,2)`), `allow_installment` (boolean default false), `min_installment_amount` (`DECIMAL(15,2)` nullable), `timestamps`.
18. `invoice_adjustments`:
    - Penyesuaian resmi pada invoice (koreksi tarif, keringanan susulan, denda/tambahan yang disetujui).
    - `id`, `invoice_id` (FK `invoices.id`), `invoice_item_id` (FK `invoice_items.id` nullable), `adjustment_type` (`discount`, `addition`, `correction`), `amount` (`DECIMAL(15,2)` — positif untuk penambahan, atau dipisahkan berdasarkan `adjustment_type`), `reason` (text), `approved_by` (FK `users.id`), `approved_at` (timestamp), `created_by` (FK `users.id`), `timestamps`.

### F. Transaksi Pembayaran & Pengembalian Dana
19. `payment_methods`:
    - `id`, `code` (unique: `cash`, `bank_transfer`, `qris`, dll.), `name`, `requires_reference` (boolean default false), `default_cash_account_id` (FK `cash_accounts.id` nullable), `is_active` (boolean default true), `sort_order` (int default 0), `timestamps`.
20. `payments`:
    - `id`, `transaction_number` (unique, mis. `TRX-20261217-0001`), `idempotency_key` (string nullable unique), `student_id` (FK `students.id`), `academic_year_id` (FK `academic_years.id`), `payment_method_id` (FK `payment_methods.id`), `cash_account_id` (FK `cash_accounts.id`), `payment_date` (date, indexed), `paid_at` (timestamp, indexed), `total_amount` (`DECIMAL(15,2)`), `refunded_amount` (`DECIMAL(15,2)` default 0), `reference_number` (string nullable), `payer_name` (string nullable), `notes` (text nullable), `status` (`posted`, `voided`, `partially_refunded`, `refunded` — indexed), `received_by` (FK `users.id`), `voided_at` (timestamp nullable), `voided_by` (FK `users.id` nullable), `void_reason` (text nullable), `receipt_printed_count` (int default 0), `timestamps`.
    -Catatan: Tidak menggunakan `softDeletes` agar transaksi sah tidak hilang dari buku besar; pembatalan memakai status `voided` dan entri pembalik.
21. `payment_allocations`:
    - Menghubungkan satu transaksi pembayaran ke satu atau beberapa `invoices` / `invoice_items` (mendukung cicilan bertahap dan pembayaran multi-tagihan).
    - `id`, `payment_id` (FK `payments.id`), `invoice_id` (FK `invoices.id`), `invoice_item_id` (FK `invoice_items.id` nullable), `allocated_amount` (`DECIMAL(15,2)`), `reversed_amount` (`DECIMAL(15,2)` default 0), `timestamps`.
    - Index: `index(['invoice_id', 'payment_id'])`.
22. `payment_refunds`:
    - `id`, `refund_number` (unique, mis. `RFD-20261217-0001`), `payment_id` (FK `payments.id`), `invoice_id` (FK `invoices.id` nullable), `cash_account_id` (FK `cash_accounts.id`), `refund_date` (date), `amount` (`DECIMAL(15,2)`), `reason` (text), `status` (`approved`, `completed`, `cancelled`), `requested_by` (FK `users.id`), `approved_by` (FK `users.id` nullable), `approved_at` (timestamp nullable), `timestamps`.

### G. Keuangan, Kas & Pengeluaran
23. `cash_accounts`:
    - `id`, `code` (unique, mis. `KAS-TUNAI`, `BANK-BSI`), `name`, `account_type` (`cash`, `bank`), `bank_name` (nullable), `account_number` (nullable), `account_holder` (nullable), `opening_balance` (`DECIMAL(15,2)` default 0), `opening_balance_date` (date), `is_active` (boolean default true), `notes` (text nullable), `timestamps`, `softDeletes`.
24. `expense_categories`:
    - `id`, `code` (unique), `name`, `description` (nullable), `is_active` (boolean default true), `timestamps`, `softDeletes`.
25. `expenses`:
    - `id`, `expense_number` (unique, mis. `EXP-20261217-0001`), `expense_category_id` (FK `expense_categories.id`), `cash_account_id` (FK `cash_accounts.id`), `academic_year_id` (FK `academic_years.id` nullable), `expense_date` (date, indexed), `description` (text), `recipient` (string), `amount` (`DECIMAL(15,2)`), `status` (`draft`, `posted`, `voided` — indexed), `created_by` (FK `users.id`), `approved_by` (FK `users.id` nullable), `voided_by` (FK `users.id` nullable), `voided_at` (timestamp nullable), `void_reason` (text nullable), `timestamps`.
26. `cash_transactions`:
    - Buku besar kas terpadu (Single Source of Truth untuk Buku Kas dan Saldo Akhir).
    - `id`, `reference_code` (unique, mis. `CSH-20261217-0001`), `cash_account_id` (FK `cash_accounts.id`), `transaction_date` (date, indexed), `posted_at` (timestamp), `direction` (`in`, `out`), `source_type` (`student_payment`, `other_income`, `expense`, `payment_void_reversal`, `refund`, `transfer_in`, `transfer_out`), `source_model_type` (string nullable — polymorphic), `source_model_id` (bigint nullable), `amount` (`DECIMAL(15,2)`), `description` (text), `status` (`posted`, `voided`), `created_by` (FK `users.id`), `timestamps`.
    - Index: `index(['cash_account_id', 'transaction_date', 'status'])`, `index(['source_model_type', 'source_model_id'])`.
27. `financial_periods`:
    - Periode tutup buku / rekonsiliasi kas.
    - `id`, `academic_year_id` (FK `academic_years.id` nullable), `cash_account_id` (FK `cash_accounts.id`), `period_start` (date), `period_end` (date), `system_opening_balance` (`DECIMAL(15,2)`), `system_closing_balance` (`DECIMAL(15,2)`), `actual_closing_balance` (`DECIMAL(15,2)` nullable), `variance_amount` (`DECIMAL(15,2)` default 0), `status` (`open`, `reconciled`, `closed`), `reconciled_by` (FK `users.id` nullable), `reconciled_at` (timestamp nullable), `notes` (text nullable), `timestamps`.

### H. Sistem, Lampiran, Notifikasi, Pengaturan & Audit
28. `school_settings`:
    - `id`, `school_name`, `foundation_name` (nullable), `npsn` (nullable), `nsm` (nullable), `address` (text nullable), `phone` (nullable), `email` (nullable), `website` (nullable), `logo_path` (nullable), `principal_name` (nullable), `principal_nip` (nullable), `treasurer_name` (nullable), `treasurer_nip` (nullable), `active_academic_year_id` (FK `academic_years.id` nullable), `bank_account_info` (json nullable), `receipt_footer_note` (text nullable), `timestamps`.
29. `system_settings`:
    - `id`, `group` (string indexed, mis. `transaction_format`, `notification`, `backup`), `key` (string), `value` (json nullable), `description` (nullable), `timestamps`.
    - Unique: `unique(['group', 'key'])`.
30. `notifications`:
    - Skema notifikasi Laravel (`id` UUID PK, `type`, `notifiable_type`, `notifiable_id`, `data` text/json, `read_at`, `timestamps`) untuk mendukung notifikasi portal orang tua & admin.
31. `attachments`:
    - Penyimpanan metadata file lampiran privat (bukti transfer, bukti nota pengeluaran, foto opsional non-publik).
    - `id`, `attachable_type` (string), `attachable_id` (bigint), `disk` (string default `local`), `path` (string), `original_name` (string), `mime_type` (string), `size` (bigint), `uploaded_by` (FK `users.id`), `timestamps`.
    - Index: `index(['attachable_type', 'attachable_id'])`.
32. `audit_logs`:
    - `id`, `user_id` (FK `users.id` nullable), `user_name` (string nullable — snapshot nama pelaku), `action` (string indexed, mis. `created`, `updated`, `voided`, `refunded`, `login`, `failed_login`, `backup_created`), `auditable_type` (string nullable), `auditable_id` (bigint nullable), `description` (text), `old_values` (json nullable), `new_values` (json nullable), `reason` (text nullable), `ip_address` (string 45 nullable), `user_agent` (text nullable), `created_at` (timestamp indexed).
33. `backup_histories`:
    - Riwayat verifikasi backup database dan lampiran (mendukung Bagian U).
    - `id`, `filename`, `disk`, `path`, `size_bytes` (bigint default 0), `checksum_sha256` (string nullable), `backup_type` (`database`, `full`), `status` (`running`, `verified`, `failed`), `verified_at` (timestamp nullable), `error_message` (text nullable), `created_by` (FK `users.id` nullable), `timestamps`.

---

## 3. Diagram Relasi Inti (ERD Ringkas)

```mermaid
erDiagram
    users ||--o| parents : "has_portal_account"
    parents ||--o{ parent_student : "linked_to"
    students ||--o{ parent_student : "watched_by"
    students ||--o{ student_enrollments : "placed_in"
    academic_years ||--o{ student_enrollments : "for_year"
    classes ||--o{ student_enrollments : "has_students"
    academic_years ||--o{ semesters : "has"
    payment_categories ||--o{ payment_types : "groups"
    payment_types ||--o{ payment_rules : "priced_by"
    payment_rules ||--o{ payment_schedules : "scheduled_on"
    students ||--o{ invoices : "billed"
    invoices ||--|{ invoice_items : "contains_snapshot"
    invoices ||--o{ invoice_adjustments : "adjusted_by"
    payments ||--|{ payment_allocations : "allocates_to"
    invoices ||--o{ payment_allocations : "settled_by"
    payments ||--o{ payment_refunds : "refunded_via"
    cash_accounts ||--o{ payments : "receives"
    cash_accounts ||--o{ expenses : "disburses"
    cash_accounts ||--o{ cash_transactions : "ledger_entries"
```

---

## 4. Rumus Konsistensi Keuangan

1. **Tagihan (`invoices`)**:
   - `total_amount = subtotal - discount_amount + adjustment_amount`
   - `remaining_amount = total_amount - paid_amount`
   - Status otomatis:
     - `cancelled`: dibatalkan sebelum ada pembayaran sah
     - `paid`: `remaining_amount == 0` dan `total_amount > 0`
     - `partial`: `paid_amount > 0` dan `remaining_amount > 0`
     - `overdue`: `paid_amount == 0` (atau `< total_amount` yang belum lunas) dan `due_date < today()` (atau penandaan jatuh tempo konsisten: belum lunas & melewati jatuh tempo)
     - `unpaid`: `paid_amount == 0` dan `due_date >= today()`
2. **Kas (`cash_accounts` + `cash_transactions`)**:
   - `Saldo Akhir = opening_balance + SUM(in [posted]) - SUM(out [posted])`
   - Pemasukan transaksi siswa (`student_payment`), pemasukan lain (`other_income`), pembalikan void (`payment_void_reversal`), pengeluaran (`expense`), dan pengembalian dana (`refund`) seluruhnya tercatat pada `cash_transactions` untuk menjamin **Saldo Akhir == Buku Kas**.
