# Task Analisa: Modul Approval & Milestone Go Live

## 1. Latar Belakang
Portal saat ini berfokus pada pelaporan keluhan SIMRS. Kebutuhan berikutnya adalah modul **approval usulan** yang memiliki:
- input **usulan**,
- **timeline** bertahap sampai tahap terakhir **Go Live**,
- **note fundamental/alert** pada setiap timeline,
- permission, tabel, dan halaman Blade,
- dashboard yang berfokus pada **milestone setiap pengajuan/review**, bukan jumlah pelaporan keluhan.

## 2. Tujuan
1. Menyediakan modul approval yang lengkap: daftar, detail, create, edit, dan aksi review/approve.
2. Menyimpan usulan dan timeline implementasi sampai Go Live.
3. Mencatat note fundamental/alert per timeline.
4. Menyediakan permission dan menu yang konsisten dengan modul yang ada.
5. Mengubah dashboard menjadi ringkasan milestone approval.
6. Menjaga audit log, validasi, dan UI teal yang sudah ada.

## 3. Kondisi Saat Ini
- Dashboard menampilkan statistik pengguna/role/permission/pelaporan, chart 12 bulan per unit, recent pelaporan per unit per bulan, dan pelaporan terbaru.
- Permission yang ada: `manage_roles`, `view_dashboard`, `manage_users`, `view_activity_logs`, `manage_complaint_reports`, `manage_complaint_categories`, `view_all_complaint_reports`.
- Belum ada tabel, model, route, atau view approval.
- Unit dan user bersumber dari `db_user`; tabel `users` lokal menyimpan profil akses.
- Audit log otomatis tersedia melalui trait `Auditable`.
- Komponen UI yang dapat dipakai ulang: `x-card`, `x-table`, `x-searchable-select`, `x-chart`, `x-table-filter`.

## 4. Pemahaman Requirement
- **Approval** adalah pengajuan/usulan perubahan atau implementasi yang direview dan dilacak sampai go live.
- **Timeline** adalah rangkaian tahapan approval. Tahap terakhir wajib **Go Live**.
- **Note fundamental/alert** dicatat pada setiap timeline.
- **Dashboard** menampilkan kondisi milestone, misalnya jumlah approval per tahap, yang mendekati go live, dan yang terlambat.

## 5. Rancangan Data (Final — sudah diimplementasikan)

### 5.1 `approvals`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `title` | string(200) | Judul approval/usulan |
| `proposal` | text | Usulan yang diajukan |
| `unit_id` | bigint | ID unit dari `db_user.units`, wajib |
| `unit_name` | string nullable | Snapshot nama unit |
| `requester_id` | FK `users.id` nullOnDelete | Pembuat/pengusul |
| `status` | string(30) | `draft`, `submitted`, `review`, `approved`, `implementation`, `go_live`, `rejected`, `revision` |
| `priority` | string(20) | `low`, `medium`, `high`, `critical` (default `medium`) |
| `target_go_live` | date nullable | Target go live |
| `submitted_at` | timestamp nullable | Waktu diajukan |
| `reviewed_at` | timestamp nullable | Waktu mulai review |
| `approved_at` | timestamp nullable | Waktu disetujui |
| `go_live_at` | timestamp nullable | Waktu go live |
| timestamps | | |

Index: `unit_id`, `status`, `target_go_live`, `(unit_id, status)`, `(status, target_go_live)`.

Catatan: kolom `description` **tidak dipakai** — usulan cukup satu field `proposal` di header.

### 5.2 `approval_timelines`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `approval_id` | FK cascade | Relasi approval |
| `stage_name` | string(120) | Nama tahap, mis. Analisa/Desain/UAT/Go Live |
| `sequence` | integer | Urutan tahap (1-based) |
| `planned_date` | date nullable | Rencana tanggal |
| `actual_date` | date nullable | Realisasi tanggal |
| `status` | string(20) | `pending`, `in_progress`, `done`, `blocked` |
| `note_type` | string(20) | `fundamental` atau `alert` |
| `note` | text nullable | Satu catatan per timeline |
| timestamps | | |

Keputusan: **satu note per timeline**, dengan `note_type` sebagai penanda jenis. Tidak memakai dua kolom terpisah (`note_fundamental` + `note_alert`).

### 5.3 `approval_histories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | PK |
| `approval_id` | FK cascade | Relasi approval |
| `action` | string(30) | `submit`, `review`, `approve`, `reject`, `revision`, `implementation`, `go_live` |
| `from_status` | string(30) nullable | Status asal |
| `to_status` | string(30) nullable | Status tujuan |
| `note` | text nullable | Catatan aksi |
| `actor_id` | FK `users.id` nullOnDelete | Pelaku |
| timestamps | | |

### 5.4 Permission baru
- `manage_approvals` — membuat/mengubah approval dan timeline (hanya milik sendiri).
- `review_approvals` — melakukan review.
- `approve_approvals` — menyetujui/menolak/minta revisi/go live.
- `view_all_approvals` — melihat semua approval.

## 6. Alur Status (Final)
`draft` → `submitted` → `review` → `approved` → `implementation` → `go_live`

Cabang:
- `review` → `revision` — dikembalikan untuk diperbaiki (lalu `revision` → `submitted`).
- `review` → `rejected` — ditolak (final).

Aturan (dipusatkan di `ApprovalService`):
- Hanya `draft`/`revision` yang dapat diedit/dihapus.
- Transisi divalidasi lewat `allowedActions()`; aksi di luar daftar ditolak.
- Go Live hanya boleh jika **semua** tahap `done` **dan** ada tahap Go Live.
- Setiap transisi menulis `approval_histories` + audit log otomatis (trait `Auditable`).
- Timeline disinkronkan (`syncTimelines`): update yang ada, tambah baru, hapus yang tidak dikirim.
- `assertTimelineStructure` mewajibkan minimal 1 tahap dan tahap terakhir bernama Go Live.

## 7. Permission Matrix (Final)

| Aksi | manage_approvals | review_approvals | approve_approvals | view_all_approvals |
|---|---|---|---|---|
| Lihat approval sendiri | ya | ya | ya | ya |
| Lihat semua approval (`/approvals-all`) | tidak | ya | ya | ya |
| Buat/edit/hapus draft sendiri | ya | tidak | tidak | tidak |
| Submit | ya (pemilik) | tidak | tidak | tidak |
| Review | tidak | ya | tidak | tidak |
| Approve/reject/revision | tidak | tidak | ya | tidak |
| Implementasi | ya (pemilik) | tidak | tidak | tidak |
| Go Live | tidak | tidak | ya | tidak |
| Dashboard lihat semua data | tidak | ya | ya | ya |

Catatan implementasi:
- `User::canViewAllApprovals()` mengembalikan true untuk `view_all_approvals` **atau** `review_approvals` **atau** `approve_approvals`, karena reviewer/approver harus melihat pengajuan orang lain. Dipakai konsisten di route, controller, menu, dan dashboard.
- Middleware `CheckPermission` mendukung beberapa permission dengan semantik OR: `permission:a|b` atau `permission:a,b`.

## 8. Dashboard (Final)
- Filter: tahun, unit, status.
- Kartu ringkasan: total approval, dalam review, disetujui, sudah go live.
- Chart milestone: jumlah target Go Live per bulan pada tahun terpilih.
- Panel "Pengajuan per Tahap": distribusi approval berdasarkan tahap timeline saat ini.
- Tabel approval aktif: judul, unit, tahap saat ini, target, sisa hari.
- Daftar timeline terdekat yang belum selesai (menandai note `alert`).
- Scope data mengikuti `canViewAllApprovals()`.
- Widget pelaporan keluhan lama dihapus dari dashboard (modul pelaporan tetap utuh).

## 9. Keputusan yang Sudah Ditetapkan
1. Approval adalah **modul terpisah**; pelaporan keluhan tetap berjalan seperti sebelumnya.
2. Timeline **dinamis** (tambah/urutkan/hapus), bukan tahapan tetap.
3. Alur status **lengkap** dengan cabang revisi dan penolakan.
4. Permission **bertingkat** (4 permission) sesuai matrix di atas.
5. Usulan **satu field di header**; note **satu per timeline** dengan tipe fundamental/alert.
6. Dashboard memprioritaskan kartu ringkasan + chart milestone + tabel approval aktif.
7. Unit **wajib** dan bersumber dari `db_user.units` (schema `db_user` tidak diubah).

## 10. Asumsi dan Catatan Teknis
- Approval adalah modul baru dan pelaporan keluhan tetap ada.
- Unit wajib dipilih dari `db_user`; nama unit disimpan sebagai snapshot agar riwayat stabil.
- Setiap timeline memiliki rencana dan realisasi tanggal.
- Tahap terakhir wajib bernama Go Live (dideteksi case-insensitive: `go live` / `golive`).
- Approval memiliki riwayat aksi dan tercatat di audit log.
- Data approval dapat difilter per unit, tahun, status, prioritas, dan pencarian.
- Route `GET /approvals/{approval}` didaftarkan setelah `approvals/create` agar tidak tertangkap sebagai parameter.
- Reviewer/approver tanpa `view_all_approvals` tetap dapat membuka detail dan daftar semua approval lewat `canViewAllApprovals()`.

## 11. Acceptance Criteria (Final — terpenuhi)
- [x] Permission baru tersedia di seeder dan halaman Roles.
- [x] Menu Approval muncul sesuai permission.
- [x] CRUD approval berjalan dengan validasi.
- [x] Timeline dapat ditambah/diurutkan; tahap terakhir Go Live.
- [x] Note fundamental/alert tersimpan dan tampil per timeline.
- [x] Aksi submit/review/approve/reject/revision/implementation/go live berfungsi dan tercatat.
- [x] Pembuat hanya melihat approval miliknya; reviewer/approver dapat melihat semua.
- [x] Dashboard menampilkan milestone approval dan filter unit/tahun/status.
- [x] Audit log mencatat create/update/delete approval dan timeline.
- [x] Halaman responsif desktop/mobile.
- [x] Test backend lulus (alur status, aturan timeline, permission matrix, render halaman, smoke test route).
