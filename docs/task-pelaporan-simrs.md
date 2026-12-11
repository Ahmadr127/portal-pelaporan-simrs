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
- [x] Blade index (list + filter unit/bulan/kategori)
- [x] Blade create (form keluhan, kategori dinamis, unit db_user)
- [x] Blade show/detail
- [x] Blade edit
- [x] Dashboard: kartu jumlah pelaporan per unit (chart)
- [x] Dashboard: chart/grafik pelaporan per unit
- [x] Dashboard: tabel recent pelaporan per unit per bulan
- [x] Smoke test create/list/dashboard (backend/data)

## Skema Data

### complaint_categories
- `id`
- `name` (string, unique)
- `is_active` (boolean)
- `created_at`, `updated_at`

### complaint_reports
- `id`
- `keluhan` (text) — keluhan utama
- `category_id` (FK nullable ke `complaint_categories.id`) — kategori dinamis
- `kategori_keluhan` (string) — snapshot nama kategori
- `unit_id` (unsignedBigInteger, nullable) — ID unit dari `db_user.units`
- `unit_name` (string, nullable) — snapshot nama unit
- `created_by` (FK nullable ke `users.id`) — user lokal pembuat
- `created_at`, `updated_at`

## Alur
1. User login (auth `db_user`).
2. User buat pelaporan: isi keluhan, pilih kategori, pilih unit (dari `db_user.units`).
3. Sistem simpan `unit_id` + snapshot `unit_name`, set `created_by` dari user login.
4. Dashboard menampilkan ringkasan jumlah pelaporan per unit dan recent pelaporan per unit per bulan.

## Catatan
- `db_user` adalah sumber kebenaran user/unit; jangan ubah skema `db_user`.
- Tabel `users` lokal hanya profil akses (role/status), bukan credential/master user.
- Unit lokal organisasi sudah dihapus; gunakan `db_user.units`.
