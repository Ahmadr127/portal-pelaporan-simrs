# Task Pengerjaan: Modul Approval & Dashboard Milestone

Status: **SELESAI** — seluruh tahap di bawah sudah dikerjakan dan diverifikasi.

## 1. Prasyarat
- [x] Keputusan fitur penting sudah disetujui (lihat `docs/task-analisa-approval.md`).
- [x] Backup database sebelum migration.
- [x] PostgreSQL lokal berjalan untuk pengujian.
- [x] `npm run build` dijalankan setelah perubahan view.

## 2. Urutan Pengerjaan

### Tahap 1 — Database & Model
- [x] Buat migration `approvals` (judul, usulan, unit snapshot, requester, status, prioritas, target go live, timestamp status).
- [x] Buat tabel `approval_timelines` dalam migration yang sama (stage, urutan, target/realisasi, status, `note_type`, `note`).
- [x] Buat tabel `approval_histories` (aksi, from/to status, catatan, pelaku).
- [x] Tambahkan index pada `status`, `unit_id`, `target_go_live`, dan index komposit.
- [x] Buat model `Approval`, `ApprovalTimeline`, `ApprovalHistory` beserta relasi, label, dan cast.
- [x] Terapkan trait `Auditable` pada `Approval` dan `ApprovalTimeline`.

### Tahap 2 — Permission, Menu, Role
- [x] Tambahkan 4 permission baru di `RolePermissionSeeder`.
- [x] Sinkronkan permission ke role admin; role `user` mendapat `view_dashboard` + `manage_approvals`.
- [x] Tambahkan grup menu Approval di `config/menu.php` dengan permission yang benar.
- [x] Checkbox permission otomatis muncul di form Roles (mekanisme existing).
- [x] Menu "Semua Approval" memakai `permissions` array (OR) agar reviewer/approver juga melihat.

### Tahap 3 — Route & Controller
- [x] Tambahkan route approval dengan middleware permission per aksi.
- [x] Tambahkan route aksi: submit, review, approve, reject, revision, implementation, go-live.
- [x] Buat `ApprovalController` untuk index/all/create/store/show/edit/update/destroy.
- [x] Timeline ditangani lewat `ApprovalService::syncTimelines` (tambah/ubah/hapus/urutkan sekaligus).
- [x] Validasi:
  - judul dan usulan wajib,
  - unit wajib (integer, dari `db_user.units`),
  - minimal satu timeline,
  - tahap terakhir wajib Go Live,
  - status tahap & tipe note dibatasi enum,
  - aksi divalidasi terhadap `allowedActions()`.
- [x] Scope data: pembuat melihat miliknya (`/approvals`), reviewer/approver melihat semua (`/approvals-all`).
- [x] Catat aksi status ke `approval_histories` dan audit log.
- [x] `CheckPermission` diperluas: dukung `a|b` / `a,b` dengan semantik OR.
- [x] Tambahkan `User::canViewAllApprovals()` sebagai satu sumber kebenaran scope data.

### Tahap 4 — Blade
- [x] `approvals/index.blade.php`: filter search, unit, status, prioritas, tahun; tabel ringkas; badge status; pagination.
- [x] `approvals/create.blade.php` dan `edit.blade.php`: form usulan, unit searchable, prioritas, target go live, timeline dinamis.
- [x] `approvals/show.blade.php`: detail, timeline vertikal, note fundamental/alert, riwayat aksi, tombol aksi sesuai permission.
- [x] Komponen `components/approvals/form.blade.php`: tambah/hapus/naik/turun baris, tombol "Tambah Go Live", hint validasi tahap terakhir.
- [x] Tampilkan badge alert/peringatan untuk timeline terlambat atau note `alert`.
- [x] Gunakan `x-card`, `x-table`, `x-searchable-select`, `x-chart` dan gaya teal yang konsisten.

### Tahap 5 — Dashboard Milestone
- [x] Ganti query dashboard dari jumlah pelaporan menjadi agregasi approval.
- [x] Kartu ringkasan: total approval, dalam review, disetujui, sudah go live.
- [x] Chart milestone: jumlah target Go Live per bulan pada tahun terpilih.
- [x] Panel "Pengajuan per Tahap" (distribusi tahap saat ini).
- [x] Tabel approval aktif: tahap saat ini, target, sisa hari.
- [x] Daftar timeline terdekat yang belum selesai.
- [x] Filter tahun, unit, dan status.
- [x] Widget pelaporan keluhan lama dihapus dari dashboard (modul pelaporan tetap utuh).
- [x] Dashboard responsif dan aman terhadap filter tidak valid.

### Tahap 6 — Audit Log & Keamanan
- [x] Create/update/delete approval dan timeline tercatat otomatis.
- [x] Aksi approve/reject/revision tercatat dengan pelaku dan catatan.
- [x] 403 untuk pengguna tanpa permission (diverifikasi).
- [x] IDOR dicegah: user tanpa permission tidak bisa membuka/mengubah approval orang lain (diverifikasi).
- [x] Skema `db_user` tidak diubah.

### Tahap 7 — Pengujian
- [x] Verifikasi alur status penuh: draft → submitted → review → revision → submitted → review → approved → implementation → go_live (8 baris history).
- [x] Verifikasi aturan timeline: tanpa Go Live ditolak, Go Live bukan terakhir ditolak, Go Live dengan tahap belum selesai ditolak, sync tambah/ubah/hapus benar.
- [x] Verifikasi permission matrix: reviewer tidak bisa approve (403), approver tidak bisa review (403), tanpa permission 403, scoping own-vs-other benar.
- [x] Verifikasi render halaman: dashboard, index, all, show, create (200); edit non-editable redirect (302).
- [x] Verifikasi agregasi dashboard: `[0,1,0,2,0,0,1,0,0,0,0,0]`, total 4 target.
- [x] `php artisan test` lulus.
- [x] Smoke test HTTP seluruh route GET utama: tidak ada error 5xx; pelaporan, roles, audit log, dan export tetap 200.

### Tahap 8 — Dokumentasi & Commit
- [x] Update `docs/task-analisa-approval.md` dengan keputusan final.
- [x] Update `docs/task-pengerjaan-approval.md` status checklist.
- [x] `npm run build` (aset Vite terbaru).
- [ ] Commit dengan pesan yang jelas.

## 3. File yang Dikerjakan
- `database/migrations/2026_12_14_000001_create_approvals_table.php` (3 tabel)
- `app/Models/Approval.php`
- `app/Models/ApprovalTimeline.php`
- `app/Models/ApprovalHistory.php`
- `app/Models/User.php` (helper `canViewAllApprovals`)
- `app/Http/Controllers/ApprovalController.php`
- `app/Services/ApprovalService.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Middleware/CheckPermission.php`
- `resources/views/approvals/index.blade.php`
- `resources/views/approvals/create.blade.php`
- `resources/views/approvals/edit.blade.php`
- `resources/views/approvals/show.blade.php`
- `resources/views/components/approvals/form.blade.php`
- `resources/views/dashboard.blade.php`
- `routes/web.php`
- `config/menu.php`
- `database/seeders/RolePermissionSeeder.php`
- `docs/task-analisa-approval.md`
- `docs/task-pengerjaan-approval.md`

## 4. Rencana Pengujian (hasil)
1. **Permission** — lulus.
   - User tanpa permission: 403 dan menu tersembunyi.
   - Pembuat hanya melihat approval miliknya.
   - Reviewer/approver melihat semua (termasuk `/approvals-all`).
2. **Approval** — lulus.
   - Create draft dengan usulan dan unit.
   - Submit → review → approve → implementasi → go live.
   - Reject dan revision dengan catatan.
3. **Timeline** — lulus.
   - Tambah beberapa tahap, ubah urutan, hapus.
   - Tahap terakhir wajib Go Live.
   - Note fundamental dan alert tampil di detail.
4. **Dashboard** — lulus.
   - Angka kartu sesuai data.
   - Chart milestone terisi dan zero-filled.
   - Filter unit/tahun/status bekerja; input tidak valid tidak error.
   - Kondisi kosong tampil rapi.
5. **Regresi** — lulus.
   - Pelaporan keluhan, roles, audit log, dan export tetap berjalan.

## 5. Catatan
- Gunakan `db_user` sebagai sumber unit; jangan ubah skemanya.
- Ikuti pola controller/service/view yang sudah ada.
- Rebuild aset Vite sebelum verifikasi visual.
- Route `GET approvals/{approval}` didaftarkan setelah `approvals/create` agar tidak bentrok.
- Verifikasi browser visual (desktop/mobile) masih disarankan sebelum rilis produksi.
