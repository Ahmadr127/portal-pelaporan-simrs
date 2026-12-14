# Task: Portal Pelaporan SIMRS

## Tujuan
Membuat fitur pelaporan keluhan SIMRS yang terintegrasi dengan `db_user` (unit & user), lengkap sampai bisa dipakai.

## Status
- [x] Integrasi `db_user` (koneksi, service, auth login, auto-provision profil akses)
- [x] CRUD penuh user ke `db_user` (`/directory-users`)
- [x] Hapus organisasi lokal (tipe unit/unit organisasi) dan ganti unit read-only dari `db_user` (`/units`)
- [x] Migration tabel `complaint_reports`
- [x] Migration tabel `complaint_categories` (kategori dinamis)
- [x] Model `ComplaintReport` + `ComplaintCategory`
- [x] CRUD kategori keluhan (dinamis, master data)
- [x] Controller CRUD pelaporan (`ComplaintReportController`)
- [x] Request validation (store/update)
- [x] Routes pelaporan
- [x] Permission + menu pelaporan
- [x] Halaman pelaporan saya (`/complaint-reports`, hanya data milik user login)
- [x] Halaman report semua pelaporan (`/report-complaints`, hanya pemegang `view_all_complaint_reports`)
- [x] Multi-item keluhan per pelaporan
- [x] Lampiran banyak file (jpg/jpeg/png/pdf, maksimal 5MB per file)
- [x] Filter rentang tanggal (default awal–akhir bulan berjalan) + filter unit searchable
- [x] Dashboard: kartu line chart per unit, 12 bulan, filter tahun/unit
- [x] Dashboard: tabel recent pelaporan per unit per bulan
- [x] Roles: CRUD sederhana (index/create/edit + submit), tanpa matriks AJAX
- [x] Export PDF & Excel pada `/report-complaints` (mengikuti filter aktif)
- [x] Audit log otomatis untuk create/update/delete model pelaporan
- [x] Smoke test create/list/dashboard/export/audit log (backend + browser)

## Skema Data

### complaint_categories
- `id`
- `name` (string, unique)
- `is_active` (boolean)
- `created_at`, `updated_at`

### complaint_reports
- `id`
- `keluhan` (text) — snapshot keluhan pertama
- `category_id` (FK nullable ke `complaint_categories.id`) — kategori dinamis
- `kategori_keluhan` (string) — snapshot nama kategori
- `unit_id` (unsignedBigInteger, nullable) — ID unit dari `db_user.units`
- `unit_name` (string, nullable) — snapshot nama unit
- `created_by` (FK nullable ke `users.id`) — user lokal pembuat
- `created_at`, `updated_at`

### complaint_report_items
- `id`
- `complaint_report_id` (FK cascade)
- `category_id` (FK nullable)
- `kategori_keluhan` (snapshot)
- `keluhan` (text)
- `created_at`, `updated_at`

### complaint_report_attachments
- `id`
- `complaint_report_id` (FK cascade)
- `file_path`, `file_name`, `mime_type`, `file_size`
- `created_at`, `updated_at`

### activity_logs
- `log_name`, `event` (`created`/`updated`/`deleted`), `description`
- `subject_type`, `subject_id`, `causer_type`, `causer_id`
- `properties` (JSON: `old`, `new`, `attributes`, `diff`)
- `ip_address`, `user_agent`, `batch_uuid`

## Alur
1. User login (auth `db_user`).
2. User buat pelaporan: pilih unit (default unit user login, searchable), lalu isi satu atau lebih kategori + keluhan.
3. Sistem simpan `unit_id` + snapshot `unit_name`, `created_by` dari user login, item keluhan, dan lampiran.
4. `/complaint-reports` menampilkan pelaporan milik user login.
5. `/report-complaints` menampilkan seluruh pelaporan dan menyediakan export PDF/Excel sesuai filter.
6. Dashboard menampilkan line chart jumlah pelaporan per unit (12 bulan) dan recent pelaporan per unit per bulan.
7. Perubahan data pelaporan otomatis tercatat di Audit Log.

## Route & Permission

| Route | Permission | Keterangan |
|---|---|---|
| `/complaint-reports` | `manage_complaint_reports` | CRUD pelaporan milik sendiri |
| `/report-complaints` | `view_all_complaint_reports` | Read-only semua pelaporan |
| `/report-complaints/export/pdf` | `view_all_complaint_reports` | Export PDF (filter aktif) |
| `/report-complaints/export/excel` | `view_all_complaint_reports` | Export Excel (filter aktif) |
| `/complaint-categories` | `manage_complaint_categories` | CRUD kategori |
| `/roles` | `manage_roles` | CRUD role + checkbox permission |
| `/activity-logs` | `view_activity_logs` | Audit log |
| `/users`, `/directory-users`, `/units` | `manage_users` | Manajemen akses & data `db_user` |

## Filter Pelaporan
- `search` — keluhan/kategori/unit/pelapor (termasuk item keluhan).
- `category_id` — kategori utama atau kategori item.
- `unit_id` — searchable select, opsi kosong = semua unit.
- `date_from` / `date_to` — default awal dan akhir bulan berjalan; tanggal terbalik/validasi gagal dinormalisasi dengan aman.
- Export PDF/Excel memakai filter yang sama dan hanya bisa diakses pemegang `view_all_complaint_reports`.

## Export PDF & Excel
- Excel: `app/Exports/ComplaintReportExport.php`, satu baris per pelaporan, kolom No/Waktu/Unit/Kategori/Keluhan/Jumlah Keluhan/Pelapor/Lampiran.
- PDF: `resources/views/complaint-reports/export-pdf.blade.php`, A4 landscape, header teal, font subsetting aktif.
- Nama file: `laporan-keluhan-YYYYmmdd-HHiiss.(xlsx|pdf)`.
- Data multi-item digabung dengan penomoran; kategori unik digabung dengan koma.

## Audit Log
- Trait `App\Traits\Auditable` mendaftarkan event Eloquent `created`, `updated`, dan `deleted`.
- Aktif pada model `ComplaintCategory`, `ComplaintReport`, `ComplaintReportItem`, dan `ComplaintReportAttachment` melalui `$autoAudit = true`.
- `ActivityLogService` menyimpan snapshot (`old`/`new`/`attributes`/`diff`), causer, IP, dan user agent.
- `RoleService` mencatat create/update/delete role; `UserService` mencatat perubahan akses user.
- Field sensitif (`password`, `remember_token`, `email_verified_at`) tidak disimpan.
- Diff mengabaikan timestamp (`created_at`, `updated_at`, `deleted_at`) agar tidak menghasilkan perubahan palsu.
- Halaman audit log menampilkan badge CREATE/UPDATE/DELETE dan detail snapshot sesuai event.

## Catatan
- `db_user` adalah sumber kebenaran user/unit; jangan ubah skema `db_user`.
- Tabel `users` lokal hanya profil akses (role/status), bukan credential/master user.
- Unit lokal organisasi sudah dihapus; gunakan `db_user.units`.
- Lampiran disimpan di disk `public` (`storage/app/public/complaint-attachments`) dan perlu `php artisan storage:link`.
- Aset Vite harus di-rebuild (`npm run build`) setelah menambah kelas Tailwind baru.
- Perubahan pada data `db_user` (directory users/units) belum masuk audit log model lokal karena berada di database eksternal.

## Sisa / Operasional
- [ ] Aktifkan HTTPS produksi: set `APP_URL=https://...` dan `FORCE_HTTPS=true` di `.env` server, lalu `php artisan config:clear`.
