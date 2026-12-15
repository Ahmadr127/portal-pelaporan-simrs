# Task Pengerjaan: Approval atas Keluhan & Dashboard Milestone

Status: **SELESAI** — seluruh tahap di bawah sudah dikerjakan dan diverifikasi.

## 1. Prasyarat
- [x] Keputusan fitur penting sudah disetujui (lihat `docs/task-analisa-approval.md`).
- [x] Backup database sebelum migration.
- [x] PostgreSQL lokal berjalan untuk pengujian.
- [x] `npm run build` dijalankan setelah perubahan view.

## 2. Urutan Pengerjaan

### Tahap 1 — Database & Model
- [x] Buat migration `approvals` (judul, unit snapshot, requester, status, prioritas, target go live, timestamp status).
- [x] Buat tabel `approval_timelines` dalam migration yang sama (stage, urutan, target/realisasi, status, `note_type`, `note`).
- [x] Buat tabel `approval_histories` (aksi, from/to status, catatan, pelaku).
- [x] Tambahkan index pada `status`, `unit_id`, `target_go_live`, dan index komposit.
- [x] Migrasi lanjutan: tambah `complaint_report_id` (unik, cascade) dan hapus kolom `proposal`.
- [x] Buat model `Approval`, `ApprovalTimeline`, `ApprovalHistory` beserta relasi, label, dan cast.
- [x] Terapkan trait `Auditable` pada `Approval` dan `ApprovalTimeline`.
- [x] Tambah relasi `ComplaintReport::approval()` (hasOne) dan `Approval::complaintReport()` (belongsTo).

### Tahap 2 — Permission, Menu, Role
- [x] Tambahkan 4 permission approval di `RolePermissionSeeder`.
- [x] Tambahkan 2 permission khusus admin: `manage_approval_timelines` (kelola timeline) dan `decide_approvals` (aksi Implementasi/Tolak/Go Live).
- [x] Sinkronkan permission ke role admin; role `user` mendapat `view_dashboard` + `manage_complaint_reports` + `manage_approvals` (tanpa permission khusus admin).
- [x] Hapus grup menu Approval dari `config/menu.php`; approval diakses dari halaman pelaporan keluhan.
- [x] Checkbox permission otomatis muncul di form Roles (mekanisme existing).
- [x] Tidak ada lagi menu "Approval Saya"/"Semua Approval".

### Tahap 3 — Route & Controller
- [x] Tambahkan route approval dengan middleware permission per aksi (tanpa create/store manual dan tanpa daftar terpisah).
- [x] Tambahkan route aksi: submit, review, approve, reject, revision, implementation.
- [x] Tambahkan route ubah status tahap timeline dari halaman detail (`approvals.timelines.status`).
- [x] Buat `ApprovalController` untuk show/edit/update + seluruh aksi status dan update status tahap.
- [x] `ApprovalService::createForComplaint` membuat approval otomatis (idempoten) dari keluhan.
- [x] Timeline ditangani lewat `ApprovalService::syncTimelines` (tambah/ubah/hapus/urutkan sekaligus).
- [x] Validasi:
  - prioritas dibatasi enum,
  - target go live berupa tanggal valid,
  - tahap terakhir wajib Go Live,
  - status tahap & tipe note dibatasi enum,
  - tipe catatan opsional (kosong menjadi fundamental),
  - mode tanggal dibatasi `single`/`range`; tanggal selesai tidak boleh sebelum mulai dan pasangan tanggal rentang wajib lengkap,
  - aksi divalidasi terhadap `allowedActions()`.
- [x] Scope data: "Pelaporan Keluhan" untuk milik sendiri, "Report Pelaporan" untuk semua.
- [x] Catat aksi status ke `approval_histories` dan audit log.
- [x] `CheckPermission` diperluas: dukung `a|b` / `a,b` dengan semantik OR.
- [x] Tambahkan `User::canViewAllApprovals()` sebagai satu sumber kebenaran scope data.
- [x] Tambahkan `User::canAccessApprovals()` untuk menyembunyikan tautan approval pada pengguna tanpa akses.

### Tahap 4 — Blade
- [x] `approvals/edit.blade.php`: konteks keluhan + prioritas, target go live, dan timeline dinamis (tanpa status tahap/realisasi).
- [x] `approvals/show.blade.php`: halaman detail gabungan — daftar keluhan + lampiran, status/progres, timeline vertikal, note fundamental/alert, input status tahap, riwayat aksi, tombol Tindak Lanjut di kartu timeline. Pada layar lebar (`xl`), kartu detail (kiri) dan Timeline Tindak Lanjut (kanan) tampil bersebelahan; Riwayat Aksi penuh di bawah.
- [x] `complaint-reports/partials/report-content.blade.php`: markup daftar keluhan + lampiran dipakai bersama detail gabungan dan detail pelaporan lama.
- [x] `complaint-reports/show.blade.php` menjadi view sederhana untuk pelaporan lama tanpa approval; detail dengan approval diarahkan ke halaman gabungan.
- [x] Komponen `components/approvals/action-modal.blade.php`: modal aksi Setujui/Minta Revisi/Tolak + alur status.
- [x] Komponen `components/approvals/form.blade.php`: tambah/hapus/naik/turun baris, tombol "Tambah Go Live", toggle **Hari H / Rentang** pada rencana tanggal, status/realisasi dipertahankan lewat hidden input.
- [x] Tampilkan badge alert/peringatan untuk timeline terlambat atau note `alert`.
- [x] `complaint-reports/create` & `edit`: disederhanakan menjadi satu keluhan per input.
- [x] `complaint-reports/index` & `report`: kolom status approval, tahap/progres, target, aksi Detail (detail gabungan) + Persetujuan (edit timeline).
- [x] `approvals/index.blade.php` dihapus.
- [x] Gunakan `x-card`, `x-table`, `x-searchable-select`, `x-chart` dan gaya teal yang konsisten.

### Tahap 5 — Dashboard Milestone
- [x] Ganti query dashboard dari jumlah pelaporan menjadi agregasi approval.
- [x] Kartu ringkasan: total, dalam review, disetujui, implementasi.
- [x] Chart milestone: jumlah target Go Live per bulan pada tahun terpilih.
- [x] Panel "Approval per Tahap" (distribusi tahap saat ini).
- [x] Tabel approval aktif: keluhan, tahap saat ini, target, sisa hari.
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
- [x] Feature test permanen `ApprovalFromComplaintTest` (22 skenario integrasi + permission).
- [x] Verifikasi approval otomatis dibuat saat keluhan disimpan, dan tidak duplikat.
- [x] Verifikasi alur status sampai `implementation` beserta riwayat.
- [x] Verifikasi aturan timeline: tanpa Go Live ditolak, Go Live bukan terakhir ditolak, sync tambah/ubah/hapus benar.
- [x] Verifikasi status tahap diubah dari halaman detail (termasuk penolakan non-pemilik).
- [x] Verifikasi form edit tidak lagi memuat Realisasi Tanggal/Status Tahap.
- [x] Verifikasi toggle Hari H/Rentang: mode rentang menyimpan start-end dan mengosongkan tanggal tunggal, mode hari H sebaliknya; validasi selesai ≥ mulai dan pasangan tanggal wajib lengkap.
- [x] Verifikasi permission matrix: reviewer tidak bisa approve (403), approver tidak bisa review (403), tanpa permission 403, scoping own-vs-other benar.
- [x] Verifikasi detail pelaporan dengan approval diarahkan ke detail gabungan; pembaca report juga diarahkan; pelaporan lama tanpa approval tetap dirender.
- [x] Verifikasi render halaman: dashboard, pelaporan, report, detail gabungan (keluhan + lampiran + timeline), edit, keluhan (200).
- [x] Verifikasi agregasi dashboard terisi dan zero-filled.
- [x] `php artisan test` lulus (24 test, 111 assertion).
- [x] Smoke test HTTP seluruh route GET utama: tidak ada error 5xx; pelaporan, roles, audit log, dan export tetap 200.
- [x] Data keluhan lama (tanpa approval) tetap tampil dan bisa diexport.

### Tahap 8 — Dokumentasi & Commit
- [x] Update `docs/task-analisa-approval.md` dengan keputusan final.
- [x] Update `docs/task-pengerjaan-approval.md` status checklist.
- [x] `npm run build` (aset Vite terbaru).
- [x] Commit dengan pesan yang jelas.

## 3. File yang Dikerjakan
- `database/migrations/2026_12_14_000001_create_approvals_table.php` (3 tabel)
- `database/migrations/2026_12_15_000001_link_approvals_to_complaint_reports.php` (relasi keluhan + hapus `proposal`)
- `database/migrations/2026_12_15_000002_add_planned_range_to_approval_timelines_table.php` (rentang tanggal timeline)
- `app/Models/Approval.php`
- `app/Models/ApprovalTimeline.php`
- `app/Models/ApprovalHistory.php`
- `app/Models/ComplaintReport.php` (relasi `approval`)
- `app/Models/User.php` (helper `canViewAllApprovals`, `canAccessApprovals`)
- `app/Http/Controllers/ApprovalController.php`
- `app/Http/Controllers/ComplaintReportController.php` (satu keluhan per input + approval otomatis)
- `app/Services/ApprovalService.php` (`createForComplaint`, transisi, sync timeline)
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Middleware/CheckPermission.php`
- `resources/views/approvals/edit.blade.php`
- `resources/views/approvals/show.blade.php`
- `resources/views/components/approvals/action-modal.blade.php`
- `resources/views/components/approvals/form.blade.php`
- `resources/views/complaint-reports/create.blade.php` (satu keluhan per input)
- `resources/views/complaint-reports/edit.blade.php` (satu keluhan per input)
- `resources/views/complaint-reports/index.blade.php` (status/tahap/target + aksi)
- `resources/views/complaint-reports/report.blade.php` (semua pelaporan + aksi)
- `resources/views/complaint-reports/partials/approval-meta.blade.php`
- `resources/views/complaint-reports/partials/report-content.blade.php` (daftar keluhan + lampiran bersama)
- `resources/views/complaint-reports/show.blade.php` (detail pelaporan lama tanpa approval)
- `resources/views/dashboard.blade.php`
- `routes/web.php`
- `config/menu.php`
- `database/seeders/RolePermissionSeeder.php`
- `tests/Feature/ApprovalFromComplaintTest.php`
- `docs/task-analisa-approval.md`
- `docs/task-pengerjaan-approval.md`

Catatan: `resources/views/approvals/create.blade.php` dan `resources/views/approvals/index.blade.php` **dihapus** karena approval tidak lagi dibuat manual dan tidak memiliki daftar terpisah.

## 4. Rencana Pengujian (hasil)
1. **Integrasi keluhan → approval** — lulus.
   - Simpan keluhan → approval otomatis terbentuk berstatus `submitted`.
   - Judul approval diturunkan dari kategori + teks keluhan.
   - `createForComplaint` idempoten: tetap 1 approval per keluhan.
   - Satu keluhan menghasilkan tepat 1 baris `complaint_report_items`.
   - Hapus keluhan → approval ikut terhapus (cascade).
2. **Permission** — lulus.
   - User tanpa permission: 403 dan menu tersembunyi.
   - Pembuat melihat pelaporan sendiri di "Pelaporan Keluhan".
   - Reviewer/approver/pembaca report melihat semua di "Report Pelaporan".
   - Non-pemilik tanpa `manage_approval_timelines` tidak bisa membuka edit/ubah status tahap (403).
   - Pemegang `manage_approval_timelines` bisa membuka edit dan mengubah status tahap (200).
   - Pemilik keluhan tidak bisa membuka edit/ubah status tahap (403) dan tidak melihat Aksi Tersedia.
3. **Approval** — lulus.
   - Update prioritas, target Go Live, dan timeline via form edit.
   - Submit → review → approve → implementasi.
   - Reject dan revision dengan catatan dari modal aksi.
   - Aksi Go Live dan route-nya sudah dihapus.
4. **Timeline** — lulus.
   - Tambah beberapa tahap, ubah urutan, hapus.
   - Tahap terakhir wajib Go Live (ditolak bila bukan).
   - Status tahap diubah dari halaman detail; perubahan tercatat.
   - Realisasi tanggal tidak lagi diinput dari form dan tidak ditampilkan.
   - Rencana tanggal mendukung mode Hari H dan Rentang (start-end) lewat toggle.
   - Note fundamental dan alert tampil di detail; tipe catatan opsional.
5. **Dashboard** — lulus.
   - Angka kartu sesuai data.
   - Chart milestone terisi dan zero-filled.
   - Filter unit/tahun/status bekerja; input tidak valid tidak error.
   - Kondisi kosong tampil rapi.
6. **Regresi** — lulus.
   - Pelaporan keluhan, roles, audit log, dan export tetap berjalan.
   - Keluhan lama tanpa approval tetap tampil dan bisa diexport (Excel 6.5KB, PDF 21KB).

## 5. Catatan
- Gunakan `db_user` sebagai sumber unit; jangan ubah skemanya.
- Ikuti pola controller/service/view yang sudah ada.
- Rebuild aset Vite sebelum verifikasi visual.
- Detail pelaporan & persetujuan (gabungan): `GET /approvals/{approval}`; edit timeline: `GET /approvals/{approval}/edit`.
- `GET /complaint-reports/{report}` dan `GET /report-complaints/{report}` mengarahkan ke detail gabungan bila approval ada dan pengguna berhak membukanya; tanpa approval, view detail pelaporan lama yang dipakai.
- Status tahap timeline diubah dari halaman detail melalui `POST /approvals/{approval}/timelines/{timeline}/status`.
- Rencana tanggal timeline: mode `single` memakai `planned_date`; mode `range` memakai `planned_start_date` + `planned_end_date`. Mode dipilih lewat toggle di form edit, dan tanggal mode lain dikosongkan saat disimpan.
- Approval dibuat otomatis; tidak ada route `approvals.create`/`approvals.store`/`approvals.destroy`.
- Edit timeline diizinkan hanya untuk pemegang `manage_approval_timelines` (khusus admin); pemilik keluhan hanya melihat detail dan mengedit pelaporannya.
- Aksi keputusan (Implementasi, Tolak, Selesai/Go Live) hanya untuk pemegang `decide_approvals` (khusus admin). Route `approvals.submit`, `approvals.review`, `approvals.approve`, dan `approvals.revision` sudah dihapus.
- Modal **Aksi Tersedia** kini berupa form ubah status bebas (`POST /approvals/{approval}/status`) berisi seluruh status; admin dapat mengubah ke status apa pun termasuk membuka kembali Go Live/Ditolak.
- Aksi keputusan berada dalam modal `components/approvals/action-modal.blade.php`.
- Verifikasi browser visual (desktop/mobile) masih disarankan sebelum rilis produksi.
