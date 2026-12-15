# Task Analisa: Approval atas Keluhan & Timeline Tindak Lanjut

## 1. Latar Belakang
Portal saat ini berfokus pada pelaporan keluhan SIMRS. Keluhan yang masuk perlu **diputuskan** (disetujui, diminta revisi, atau ditolak) dan **ditindaklanjuti** sampai tuntas. Kebutuhan tersebut diwujudkan sebagai modul **approval atas keluhan** yang memiliki:
- keterkaitan langsung ke pelaporan keluhan (bukan pengajuan terpisah),
- **timeline** tindak lanjut bertahap sampai tahap terakhir **Go Live** (sebagai tahap timeline/target, bukan aksi status),
- **note fundamental/alert** pada setiap timeline,
- permission, tabel, dan halaman Blade,
- dashboard yang berfokus pada **milestone approval**, bukan jumlah pelaporan keluhan.

## 2. Tujuan
1. Menyediakan modul approval atas keluhan: detail, edit timeline, dan aksi review/approve.
2. Membuat approval **otomatis** saat keluhan dilaporkan, sehingga tidak ada keluhan yang lolos dari review.
3. Menyimpan timeline tindak lanjut sampai Go Live beserta catatan per tahap.
4. Mencatat note fundamental/alert per timeline (opsional).
5. Menyediakan permission dan akses yang konsisten dengan modul pelaporan keluhan.
6. Mengubah dashboard menjadi ringkasan milestone approval.
7. Menjaga audit log, validasi, dan UI teal yang sudah ada.

## 3. Kondisi Saat Ini
- Dashboard menampilkan statistik pengguna/role/permission/pelaporan, chart 12 bulan per unit, recent pelaporan per unit per bulan, dan pelaporan terbaru.
- Permission yang ada: `manage_roles`, `view_dashboard`, `manage_users`, `view_activity_logs`, `manage_complaint_reports`, `manage_complaint_categories`, `view_all_complaint_reports`.
- Modul pelaporan keluhan sudah berjalan dengan dukungan banyak item keluhan per pelaporan.
- Unit dan user bersumber dari `db_user`; tabel `users` lokal menyimpan profil akses.
- Audit log otomatis tersedia melalui trait `Auditable`.
- Komponen UI yang dapat dipakai ulang: `x-card`, `x-table`, `x-searchable-select`, `x-chart`, `x-table-filter`.

## 4. Pemahaman Requirement
- **Approval** adalah keputusan atas **satu pelaporan keluhan**. Satu keluhan memiliki tepat satu approval.
- Approval dibuat **otomatis** ketika keluhan disimpan; pengguna tidak membuat pengajuan manual.
- Pelaporan keluhan disederhanakan menjadi **satu keluhan per input**, agar relasi keluhan–approval bersifat satu-ke-satu dan mudah dilacak.
- **Timeline** adalah rangkaian tahapan tindak lanjut atas keluhan. Tahap terakhir wajib **Go Live**.
- **Note fundamental/alert** dicatat pada setiap timeline; tipe catatan **opsional** (kosong dianggap fundamental).
- **Go Live** memiliki aksi status **Selesai / Go Live** (dari status `implementation`), khusus admin. `target_go_live` dan tahap Go Live di timeline tetap ada dan tidak saling sinkron otomatis.
- **Dashboard** menampilkan kondisi milestone, misalnya jumlah approval per tahap, target Go Live per bulan, dan yang terlambat.

## 5. Rancangan Data (Final — sudah diimplementasikan)

### 5.1 `approvals`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `complaint_report_id` | FK `complaint_reports.id` unik | Keluhan yang diputuskan (satu keluhan = satu approval) |
| `title` | string(200) | Judul ringkas otomatis dari kategori + teks keluhan |
| `unit_id` | bigint | ID unit dari `db_user.units`, mengikuti keluhan |
| `unit_name` | string nullable | Snapshot nama unit |
| `requester_id` | FK `users.id` nullOnDelete | Pelapor keluhan |
| `status` | string(30) | `draft`, `submitted`, `review`, `approved`, `implementation`, `go_live`, `rejected`, `revision` |
| `priority` | string(20) | `low`, `medium`, `high`, `critical` (default `medium`) |
| `target_go_live` | date nullable | Target go live |
| `submitted_at` | timestamp nullable | Waktu diajukan |
| `reviewed_at` | timestamp nullable | Waktu mulai review |
| `approved_at` | timestamp nullable | Waktu disetujui |
| `go_live_at` | timestamp nullable | Waktu go live |
| timestamps | | |

Index: `complaint_report_id` (unik), `unit_id`, `status`, `target_go_live`, `(unit_id, status)`, `(status, target_go_live)`.

Catatan: kolom `proposal` **dihapus** — teks keluhan sudah menjadi dasar keputusan, sehingga tidak ada input usulan terpisah. `complaint_report_id` memakai `cascadeOnDelete`, jadi menghapus keluhan otomatis menghapus approval-nya.

### 5.2 `approval_timelines`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `approval_id` | FK cascade | Relasi approval |
| `stage_name` | string(120) | Nama tahap, mis. Analisa/Desain/UAT/Go Live |
| `sequence` | integer | Urutan tahap (1-based) |
| `planned_date` | date nullable | Rencana tanggal tunggal (mode Hari H) |
| `planned_start_date` | date nullable | Awal rentang tanggal (mode Rentang) |
| `planned_end_date` | date nullable | Akhir rentang tanggal (mode Rentang) |
| `actual_date` | date nullable | Realisasi tanggal (tidak lagi diinput dari UI; nilai lama dipertahankan) |
| `status` | string(20) | `pending`, `in_progress`, `done`, `blocked` |
| `note_type` | string(20) nullable | `fundamental` atau `alert`; opsional, kosong disimpan sebagai `fundamental` |
| `note` | text nullable | Satu catatan per timeline |
| timestamps | | |

Keputusan: **satu note per timeline**, dengan `note_type` sebagai penanda jenis. Tidak memakai dua kolom terpisah (`note_fundamental` + `note_alert`).

Rencana tanggal per tahap punya dua mode yang dipilih lewat toggle:
- **Hari H** — satu tanggal, disimpan di `planned_date` (perilaku lama).
- **Rentang** — tanggal mulai dan selesai, disimpan di `planned_start_date` dan `planned_end_date`.

Saat disimpan, tanggal dari mode yang tidak dipakai dikosongkan. Tanggal selesai tidak boleh sebelum tanggal mulai, dan bila salah satu tanggal rentang diisi maka pasangannya wajib diisi.

### 5.3 `approval_histories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `approval_id` | FK cascade | Relasi approval |
| `action` | string(30) | `implementation`, `reject`, `go_live` (nilai lama `submit`/`review`/`approve`/`revision` tetap dibaca untuk data historis) |
| `from_status` | string(30) nullable | Status asal |
| `to_status` | string(30) nullable | Status tujuan |
| `note` | text nullable | Catatan aksi |
| `actor_id` | FK `users.id` nullOnDelete | Pelaku |
| timestamps | | |

### 5.4 Permission
- `manage_approvals` — membuat/mengubah pengajuan approval milik sendiri.
- `review_approvals` — melakukan review (warisan, tidak lagi dipakai route).
- `approve_approvals` — menyetujui/menolak/minta revisi (warisan, tidak lagi dipakai route).
- `view_all_approvals` — melihat semua detail approval.
- `manage_approval_timelines` — **khusus admin**: mengelola timeline tindak lanjut (tombol Tindak Lanjut, ubah prioritas/target, dan status tahap).
- `decide_approvals` — **khusus admin**: menjalankan aksi Implementasi, Tolak, dan Selesai/Go Live.
- `view_all_complaint_reports` — melihat seluruh pelaporan keluhan (sekaligus detail persetujuannya).
- `manage_complaint_reports` — membuat dan melihat pelaporan keluhan milik sendiri.

## 6. Alur Status (Final)
`draft` → `submitted` → `review` → `approved` → `implementation` → `go_live`

Cabang: `rejected` — ditolak (final).

Aturan (dipusatkan di `ApprovalService`):
- Approval dibuat otomatis berstatus `submitted` saat keluhan disimpan (`createForComplaint`, idempoten).
- Approval dapat diperbarui (prioritas, target, timeline) selama **belum** `rejected`/`go_live`.
- Transisi divalidasi lewat `allowedActions()`; aksi di luar daftar ditolak.
- Modal **Aksi Tersedia** berisi satu form **Ubah Status** (dropdown semua status + catatan opsional) lewat `POST /approvals/{approval}/status` (`ApprovalService::setStatus`). Admin dapat memindahkan approval ke status apa pun, termasuk membuka kembali status final (Go Live/Ditolak). Perubahan dicatat di `approval_histories` dengan aksi `status`.
- Route aksi cepat `approvals.implementation`, `approvals.reject`, dan `approvals.go-live` tetap tersedia (dipakai test/backward-compat), tetapi tidak lagi ditampilkan sebagai tombol di modal.
- Setiap transisi menulis `approval_histories` + audit log otomatis (trait `Auditable`).
- Timeline disinkronkan (`syncTimelines`): update yang ada, tambah baru, hapus yang tidak dikirim.
- `assertTimelineStructure` mewajibkan minimal 1 tahap dan tahap terakhir bernama Go Live.

## 7. Permission & Akses (Final)

Tidak ada lagi menu "Approval Saya" / "Semua Approval". Approval diakses dari halaman pelaporan.
Pemisahan tegas antara menu/aksi **khusus admin** dan **khusus user** (pemilik keluhan):

| Kebutuhan | Pemilik keluhan (`user`) | Admin (`manage_approval_timelines` / `decide_approvals`) |
|---|---|---|
| Daftar pelaporan sendiri (`/complaint-reports`) | ya | ya |
| Daftar seluruh pelaporan (`/report-complaints`) | tidak | ya (`view_all_complaint_reports`) |
| Buka detail persetujuan milik sendiri | ya | ya |
| Buka detail persetujuan orang lain | tidak | ya |
| Edit Pelaporan miliknya | ya (`manage_complaint_reports`) | ya |
| Tindak Lanjut (edit timeline, prioritas, target) | **tidak** (403) | ya (`manage_approval_timelines`) |
| Status Tahap di kartu timeline | **tidak** (403) | ya (`manage_approval_timelines`) |
| Aksi Tersedia (Implementasi, Tolak, Selesai/Go Live) | **tidak** (403) | ya (`decide_approvals`) |
| Riwayat Aksi | ya (read-only) | ya (read-only) |
| Dashboard lihat semua data | tidak | ya |

Catatan implementasi:
- `User::canManageApprovalTimelines()` = `manage_approval_timelines`; `User::canDecideApprovals()` = `decide_approvals`. Keduanya khusus admin (role `user` tidak memilikinya).
- `User::canViewAllApprovals()` true untuk `view_all_approvals` **atau** `review_approvals` **atau** `approve_approvals` **atau** `decide_approvals` **atau** `manage_approval_timelines`. Dipakai konsisten di controller dan dashboard.
- `User::canAccessApprovals()` true untuk `manage_approvals`, `canViewAllApprovals()`, **atau** `view_all_complaint_reports`. Dipakai untuk menyembunyikan tautan approval pada halaman keluhan/report.
- Middleware `CheckPermission` mendukung beberapa permission dengan semantik OR: `permission:a|b` atau `permission:a,b`.
- Tombol **Persetujuan** pada "Pelaporan Keluhan"/"Report Pelaporan" hanya tampil untuk pemegang `manage_approval_timelines` saat approval masih editable.

## 8. Dashboard (Final)
- Filter: tahun, unit, status.
- Kartu ringkasan: total, dalam review, disetujui (hanya status `approved`), implementasi.
- Chart milestone: jumlah target Go Live per bulan pada tahun terpilih.
- Panel "Approval per Tahap": distribusi approval berdasarkan tahap timeline saat ini.
- Tabel approval aktif: keluhan, unit, tahap saat ini, target, sisa hari.
- Daftar timeline terdekat yang belum selesai (menandai note `alert`).
- Scope data mengikuti `canViewAllApprovals()`.
- Pintasan dashboard: "Buat Pelaporan", "Pelaporan Saya", "Report Pelaporan".
- Widget pelaporan keluhan lama dihapus dari dashboard (modul pelaporan tetap utuh).

## 9. Keputusan yang Sudah Ditetapkan
1. Approval **terhubung langsung ke keluhan**; bukan fitur pengajuan baru. Pelaporan keluhan tetap berjalan.
2. Satu pelaporan berisi **satu keluhan**, sehingga relasi keluhan–approval satu-ke-satu.
3. Approval dibuat **otomatis** saat keluhan disimpan.
4. Approval berisi **keputusan + timeline tindak lanjut** sampai Go Live.
5. Timeline **dinamis** (tambah/urutkan/hapus), bukan tahapan tetap.
6. Alur status **lengkap** dengan cabang revisi dan penolakan.
7. Permission **bertingkat** (4 permission) sesuai matrix di atas.
8. Note **satu per timeline** dengan tipe fundamental/alert; tipe catatan **tidak wajib** diisi.
9. Dashboard memprioritaskan kartu ringkasan + chart milestone + tabel approval aktif.
10. Unit mengikuti unit keluhan dan bersumber dari `db_user.units` (schema `db_user` tidak diubah).
11. **Menu "Approval Saya" dan "Semua Approval" dihapus**; approval diakses dari "Pelaporan Keluhan" (milik sendiri) dan "Report Pelaporan" (semua).
12. **Aksi keputusan dibatasi**: hanya Implementasi, Tolak, dan Selesai / Go Live, khusus admin (`decide_approvals`). Pengelolaan timeline khusus admin (`manage_approval_timelines`). Pemilik keluhan hanya melihat detail dan mengedit pelaporannya.

## 10. Asumsi dan Catatan Teknis
- Approval selalu berasal dari keluhan; tidak ada route create/store manual.
- Unit mengikuti unit keluhan; nama unit disimpan sebagai snapshot agar riwayat stabil.
- Timeline menyimpan rencana tanggal dalam mode Hari H (satu tanggal) atau Rentang (start-end), dipilih lewat toggle; realisasi tanggal tidak lagi diinput dari UI (nilai lama dipertahankan).
- Tahap terakhir wajib bernama Go Live (dideteksi case-insensitive: `go live` / `golive`).
- Approval memiliki riwayat aksi dan tercatat di audit log.
- Data approval dapat difilter per unit, tahun, status, prioritas, dan pencarian.
- Detail pelaporan & persetujuan (gabungan): `GET /approvals/{approval}`; edit timeline: `GET /approvals/{approval}/edit`.
- Reviewer/approver tanpa `view_all_approvals` tetap dapat membuka detail approval lewat `canViewAllApprovals()`.
- Data lama berstatus `go_live` tetap ditampilkan; status tersebut kini juga dihasilkan oleh aksi Selesai / Go Live (khusus admin).
- Pelaporan lama tanpa approval harus tetap tampil dan bisa diekspor.
- Form edit timeline hanya mengelola nama tahap, rencana tanggal (mode Hari H atau Rentang), tipe catatan, dan note. **Status tahap** diubah dari halaman detail melalui `POST /approvals/{approval}/timelines/{timeline}/status`.
- **Realisasi tanggal** tidak lagi diinput dari form edit dan tidak ditampilkan pada timeline detail; nilai lama tetap disimpan.
- Aksi keputusan (Setujui/Minta Revisi/Tolak) berada dalam komponen modal terpisah `components/approvals/action-modal.blade.php`.
- Tombol **Tindak Lanjut** (menuju edit timeline) diletakkan pada header kartu "Timeline Tindak Lanjut" di halaman detail.
- Halaman detail persetujuan adalah **detail gabungan**: menampilkan daftar keluhan, lampiran, status/progres, timeline, riwayat, dan aksi keputusan dalam satu halaman.
- Detail pelaporan (`complaint-reports.show` / `report-complaints.show`) **mengarahkan (redirect)** ke detail gabungan bila pengguna berhak membuka approval; pelaporan lama tanpa approval tetap dirender oleh view sederhana.
- Markup daftar keluhan + lampiran dipakai bersama lewat `complaint-reports/partials/report-content.blade.php`.

## 11. Acceptance Criteria (Final — terpenuhi)
- [x] Keluhan terhubung ke approval (satu keluhan = satu approval, unik).
- [x] Approval dibuat otomatis saat keluhan disimpan dan idempoten.
- [x] Satu pelaporan hanya berisi satu keluhan.
- [x] Menghapus keluhan menghapus approval-nya (cascade).
- [x] Permission tersedia di seeder dan halaman Roles.
- [x] Tidak ada menu Approval terpisah; akses lewat halaman pelaporan.
- [x] "Pelaporan Keluhan" menampilkan status approval, tahap/progres, target, aksi Detail + Persetujuan.
- [x] "Report Pelaporan" menampilkan kolom pelapor, status/tahap/progres/target, aksi Detail + Persetujuan.
- [x] Tombol **Detail** membuka halaman detail gabungan (pelaporan + persetujuan); tombol **Persetujuan** membuka halaman edit timeline.
- [x] Detail pelaporan diarahkan ke detail gabungan; pelaporan lama tanpa approval tetap tampil.
- [x] Approval dapat diperbarui (prioritas, target, timeline) dengan validasi.
- [x] Timeline dapat ditambah/diurutkan; tahap terakhir Go Live.
- [x] Rencana tanggal tiap tahap mendukung Hari H atau rentang start-end lewat toggle; tanggal selesai divalidasi tidak boleh sebelum tanggal mulai.
- [x] Note fundamental/alert tersimpan dan tampil per timeline; tipe catatan opsional.
- [x] Aksi implementasi/reject/go_live berfungsi dan tercatat.
- [x] Aksi dan route Go Live sudah dihapus.
- [x] Form edit tidak lagi memuat Realisasi Tanggal dan Status Tahap; status tahap diubah dari halaman detail.
- [x] Aksi keputusan tampil dalam modal terpisah; tombol Tindak Lanjut berada di kartu timeline.
- [x] Pemilik hanya melihat pelaporan/approval miliknya; reviewer/approver/pembaca report dapat melihat semua.
- [x] Dashboard menampilkan milestone approval dan filter unit/tahun/status.
- [x] Audit log mencatat create/update/delete approval dan timeline.
- [x] Halaman responsif desktop/mobile.
- [x] Test backend lulus (`ApprovalFromComplaintTest`, 22 test; total 24 test, 111 assertion) plus smoke test halaman/route.
