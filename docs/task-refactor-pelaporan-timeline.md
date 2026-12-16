# Task: Refactor Pelaporan & Timeline Mandiri

Status: **SELESAI** — seluruh checklist sudah dikerjakan dan diuji.

## 1. Latar Belakang & Tujuan
- Memisahkan **pelaporan keluhan** dari **timeline** agar masing-masing modul berdiri sendiri.
- **Pelaporan**: form pengajuan → perubahan status oleh admin dengan catatan opsional.
  Tidak ada lagi timeline/approval yang menempel pada pelaporan.
- **Timeline mandiri**: dikelola per sistem/fitur, memiliki nama, kategori (master CRUD),
  deskripsi, dan tahapan dinamis (Hari H / Rentang tanggal, status tahap, tipe catatan
  fundamental/alert, catatan). Tidak ada field maupun validasi Go Live.
- **Dashboard**: kartu statistik pelaporan + **milestone biasa** dari timeline mandiri
  (daftar/kartu milestone, tanpa Gantt/kalender).
- Modul **Approval dihapus total**; status & riwayat pindah ke pelaporan.
- Data lama (approval + approval_timelines + approval_histories) dimigrasikan otomatis.

## 2. Keputusan Final (hasil klarifikasi)
1. Status awal pelaporan: **Baru / Diajukan** (`submitted`).
2. Catatan perubahan status: **opsional**.
3. Approval **dihapus total**; status & riwayat pindah ke pelaporan.
4. Timeline tetap memakai **tahapan dinamis** (bukan template tetap).
5. Kategori timeline: **master baru** (`timeline_categories`) + CRUD + menu sendiri.
6. Dashboard: **Gantt diganti milestone biasa** dari timeline mandiri (keputusan user).
7. Ubah status pelaporan: **khusus admin** lewat permission baru `decide_complaint_reports`.
   Target status: `in_progress` (In Progress), `rejected` (Reject), `selesai` (Selesai).
8. Timeline lama (dari approval) **dimigrasikan menjadi timeline mandiri** (hanya approval
   yang memiliki minimal satu tahap timeline).
9. `harapan_solusi` dipindahkan dari approval ke **form pelaporan**.
10. `priority` dan `target_go_live` dihapus dari konsep pelaporan/approval;
    timeline mandiri **tidak memiliki field/validasi Go Live** (kolom `target_go_live`
    dihapus lewat migration `000004`; tahap terakhir bebas, cukup minimal satu tahap).
11. Dashboard milestone: statistik pelaporan dari `complaint_reports` (scope
    `view_all_complaint_reports`); kartu milestone dari timeline mandiri dengan filter
    pencarian (`q`), kategori (`category_id`), dan tahun (`year`). Filter tahun dan
    overdue mengacu pada tanggal rencana tahap (`timeline_stages`).

### Pemetaan status lama → baru
| Status lama | Status baru |
|---|---|
| `draft`, `submitted` | `submitted` (Baru / Diajukan) |
| `review`, `revision`, `approved`, `implementation` | `in_progress` (In Progress) |
| `go_live` | `selesai` (Selesai) |
| `rejected` | `rejected` (Reject) |

### Permission baru & penghapusan permission lama
- Baru: `decide_complaint_reports`, `manage_timelines`, `manage_timeline_categories`.
- Admin: seluruh permission. Role `user`: `view_dashboard` + `manage_complaint_reports`.
- Dihapus (6): `manage_approvals`, `review_approvals`, `approve_approvals`,
  `view_all_approvals`, `manage_approval_timelines`, `decide_approvals`.

## 3. Skema Data Baru
- `timeline_categories`: `id`, `name` (unique, max 100), `is_active`, timestamps.
- `timelines`: `id`, `name` (max 200), `timeline_category_id` (FK nullable, nullOnDelete),
  `description` (text nullable), `created_by` (FK users nullable, nullOnDelete), timestamps.
  Kolom `target_go_live` yang dibuat di migration `000001` dihapus lewat migration `000004`.
- `timeline_stages`: `id`, `timeline_id` (FK cascade), `stage_name` (120), `sequence`,
  `planned_date`, `planned_start_date`, `planned_end_date`, `status`
  (`pending`/`in_progress`/`done`/`blocked`), `note_type` (`fundamental`/`alert`, default
  `fundamental`), `note`, timestamps. Kolom `actual_date` yang dibuat di migration `000001`
  dihapus lewat migration `000005`.
- `complaint_reports`: tambah `status` (default `submitted`, index) + `harapan_solusi` (text nullable).
- `complaint_report_status_histories`: `id`, `complaint_report_id` (FK cascade), `action`,
  `from_status`, `to_status`, `note`, `actor_id` (FK users nullOnDelete), timestamps.
- Tabel lama dihapus setelah migrasi data: `approval_histories`, `approval_timelines`, `approvals`.

## 4. Route & Permission
| Route | Permission | Keterangan |
|---|---|---|
| `GET /complaint-reports` (index/create/store/edit/update/destroy) | `manage_complaint_reports` | Pelaporan milik sendiri |
| `GET /complaint-reports/{complaintReport}` (`complaint-reports.show`) | `manage_complaint_reports\|view_all_complaint_reports\|decide_complaint_reports` | Detail pelaporan (+ guard pemilik di controller) |
| `POST /complaint-reports/{complaintReport}/status` (`complaint-reports.status`) | `decide_complaint_reports` | Ubah status + catatan opsional |
| `GET/POST/PUT/DELETE /timelines...` (`timelines.*`) | `manage_timelines` | CRUD timeline mandiri + detail |
| `POST /timelines/{timeline}/stages/{stage}/status` (`timelines.stages.status`) | `manage_timelines` | Ubah status tahap |
| `GET/POST/PUT/DELETE /timeline-categories...` (`timeline-categories.*`) | `manage_timeline_categories` | CRUD kategori timeline |
| `/report-complaints...` | `view_all_complaint_reports` | Tidak berubah |

## 5. Checklist Pengerjaan

### Tahap 1 — Database & Model
- [x] Migration `2026_12_16_000001_create_timeline_tables.php` (`timeline_categories`, `timelines`, `timeline_stages`).
- [x] Migration `2026_12_16_000002_add_status_and_harapan_solusi_to_complaint_reports_table.php` (+ `complaint_report_status_histories`).
- [x] Migration `2026_12_16_000003_migrate_approval_data_to_pelaporan_and_timelines.php` (migrasi data + hapus tabel/permission lama + down).
- [x] Migration `2026_12_16_000004_drop_target_go_live_from_timelines_table.php` (hapus kolom `target_go_live` + index, down menambah ulang).
- [x] Model `Timeline`, `TimelineStage`, `TimelineCategory` (relasi, label, cast, helper progres, Auditable; tanpa `target_go_live`, `daysToGoLive()`, `isGoLive()`).
- [x] Model `ComplaintReport` diperbarui (status, label, warna, `harapan_solusi`, relasi riwayat status).
- [x] Model `ComplaintReportStatusHistory` (label aksi baru + aksi lama hasil migrasi).
- [x] Model `User` (helper `canDecideComplaintReports`, `canManageTimelines`, `canManageTimelineCategories`; hapus helper approval).

### Tahap 2 — Service & Controller
- [x] `TimelineService` (`syncStages`, `assertTimelineStructure` ≥1 tahap tanpa aturan Go Live).
- [x] `TimelineController` (CRUD + `updateStageStatus` + validasi + filter pencarian/kategori + normalisasi urutan tahap).
- [x] `TimelineCategoryController` (CRUD, hapus diblokir bila dipakai timeline).
- [x] `ComplaintReportController` ditulis ulang: tanpa ApprovalService, simpan status awal + riwayat submit, `harapan_solusi` di form, `updateStatus` khusus admin (catatan opsional), guard akses detail.
- [x] `DashboardController` ditulis ulang: statistik dari `complaint_reports` (scope `view_all_complaint_reports`), kartu milestone dari timeline mandiri, filter pencarian/kategori/tahun berbasis tanggal tahap.
- [x] Hapus `ApprovalController`, `ApprovalService`, model `Approval`/`ApprovalTimeline`/`ApprovalHistory`.

### Tahap 3 — Route, Menu, Seeder
- [x] `routes/web.php`: hapus route approval, tambah route timeline, kategori timeline, status pelaporan, detail pelaporan.
- [x] `config/menu.php`: grup menu Timeline (Timeline + Kategori Timeline).
- [x] `database/seeders/RolePermissionSeeder.php`: permission baru, hapus permission lama, sinkron role admin/user.
- [x] `database/seeders/TimelineSeeder.php`: seeder mandiri berbagai skenario timeline (idempoten, dipanggil terpisah dengan `php artisan db:seed --class=TimelineSeeder`).

### Tahap 4 — Blade
- [x] Hapus view lama: `resources/views/approvals/`, `components/approvals/`, partial `approval-meta`, `approval-timeline`, `components/gantt-chart.blade.php` (tidak terpakai) + Alpine `ganttChart` di `resources/js/app.js`.
- [x] View `timelines/index`, `timelines/create`, `timelines/edit`, `timelines/show`, `components/timelines/form`, `timelines/partials/stages`.
- [x] View `timeline-categories/index`, `create`, `edit`.
- [x] Partial `complaint-reports/partials/status-meta` (Status + catatan terakhir).
- [x] Update `complaint-reports/index` & `report`: kolom status, catatan, aksi tanpa Persetujuan/approval.
- [x] Update `complaint-reports/show`: detail mandiri + kartu status + form ubah status khusus admin + riwayat status, tanpa timeline.
- [x] Update `complaint-reports/create` & `edit`: tambah field Harapan/Solusi, hapus narasi approval.
- [x] Update `dashboard.blade.php`: kartu statistik pelaporan + milestone biasa (kartu timeline dengan daftar tahap), filter cari/kategori/tahun, empty state "Belum ada timeline."; tanpa target/field Go Live.
- [x] Form & halaman timeline (`components/timelines/form`, `create`, `index`, `show`, `partials/stages`): hapus field Target Go Live, tombol "Tambah Go Live", badge Go Live, helper validasi Go Live, kolom Target Go Live, dan logika Alpine terkait.

### Tahap 5 — Pengujian & Build
- [x] Ganti `tests/Feature/ApprovalFromComplaintTest.php` dengan `tests/Feature/PelaporanStatusTest.php` (status, riwayat, permission, guard detail, harapan_solusi).
- [x] `tests/Feature/TimelineTest.php`: CRUD timeline + tahap + validasi minimal satu tahap (tanpa aturan Go Live) + rentang tanggal + status tahap + permission + filter + helper.
- [x] `tests/Feature/TimelineCategoryTest.php`: CRUD kategori timeline + blokir hapus saat dipakai + unique.
- [x] Ganti `tests/Feature/DashboardGanttTest.php` dengan `tests/Feature/DashboardMilestoneTest.php` (milestone timeline mandiri, statistik pelaporan, filter, overdue, hak tautan detail).
- [x] `tests/Feature/ApprovalMigrationTest.php`: migrasi data approval lama → pelaporan & timeline mandiri + sinkron permission.
- [x] `tests/Feature/TimelineSeederTest.php`: verifikasi seluruh skenario seeder timeline + idempotensi (seed dua kali tidak menggandakan data).
- [x] `php artisan test` lulus seluruhnya: **38 test, 483 assertion**.
- [x] `npm run build` sukses setelah perubahan kelas Tailwind/JS.
- [x] Verifikasi migration pada database uji (SQLite `:memory:` via test) + migrasi lokal `2026_12_16_000001` s.d. `000005` berstatus Ran.
- [x] Update dokumen ini.
- [ ] Commit perubahan (belum di-commit; menunggu konfirmasi user).

## 6. Catatan Implementasi
- Resource route `complaint-reports` tanpa `show`; route detail `complaint-reports.show` didaftarkan terpisah dengan middleware gabungan. Guard kepemilikan di `ComplaintReportController::authorizeView` (pemilik, `view_all_complaint_reports`, atau `decide_complaint_reports`).
- `updateStatus` mengabaikan perubahan bila status tujuan sama dengan status saat ini (tidak menulis riwayat ganda) dan mengembalikan flash sukses.
- `TimelineController::validated()` mengembalikan urutan indeks asli `timelines` (`ksort` + `array_values`) sebelum validasi struktur & sinkronisasi tahap. Ini mencegah urutan tahap kacau saat baris baru tidak mengirim key `id`.
- Halaman detail timeline (`timelines.show`) mengikuti permission `manage_timelines`; tautan detail pada kartu milestone dashboard hanya diisi (`detail_url`) untuk pemegang `manage_timelines`.
- Dashboard milestone: `DashboardController` mengembalikan `milestoneCards`, `stats`, `selectedYear`, `availableYears`, `categories`, `selectedCategoryId`, `selectedCategoryLabel`, `search`, `canSeeAll`. Tidak ada lagi data Gantt/periode/zoom.
- Filter tahun dashboard: timeline cocok bila salah satu tanggal rencana tahap (`planned_date`, `planned_start_date`, `planned_end_date`) menyentuh tahun terpilih; timeline yang belum memiliki tanggal tahap sama sekali selalu ditampilkan. `availableYears` juga diambil dari tanggal rencana tahap.
- Timeline mandiri tidak memiliki field/validasi Go Live; `target_go_live` dihapus lewat migration `000004` (migration `000003` tidak lagi mengisi kolom tersebut) dan helper `Timeline::daysToGoLive()` / `TimelineStage::isGoLive()` dihapus.
- Field realisasi (`actual_date`) beserta logic terlambat dihapus seluruhnya: kolom di-drop lewat migration `000005`, `TimelineStage::isOverdue()` dihapus, dan tidak ada lagi tampilan Realisasi/Terlambat di dashboard maupun detail timeline. Migration `000003` hanya mengisi `actual_date` bila kolom masih ada (kompatibel dengan kondisi sebelum `000005` jalan).
- Migrasi 3 memakai `DB::table` agar kompatibel SQLite (test) & PostgreSQL (produksi). Kategori timeline hasil migrasi dibuat dari `kategori_keluhan`/kategori/item pelaporan; bila kosong dibiarkan `null`.
- Riwayat status menyimpan aksi lama (`review`, `approve`, dst.) dengan label yang dipetakan di `ComplaintReportStatusHistory::ACTION_LABELS`.
- Audit log otomatis aktif untuk `ComplaintReport`, `Timeline`, `TimelineCategory`, `TimelineStage` (bukan riwayat status).
- Tampilan kartu milestone dashboard: kartu full-width satu kolom, hanya menampilkan nama timeline (tanpa deskripsi/pembuat). Tahap tampil sebagai timeline horizontal berbasis card: satu garis sumbu kontinu menghubungkan node berwarna sesuai status (Selesai teal `sp-primary`, Berjalan biru, Menunggu abu-abu, Terhambat merah), setiap milestone memiliki card putih minimalis (border tipis `#E2E8F0`, shadow sangat tipis) berisi nama tahap, tanggal rencana, badge status kecil, dan keterangan. Semua card memakai struktur internal identik dengan grid dua kolom 50:50: kolom kiri berisi tanggal rencana (rata kiri, font kecil, warna sekunder), kolom kanan berisi nama milestone dan badge status (rata kanan); bagian bawah berisi keterangan Fundamental/Alert yang dipisahkan garis tipis dan hanya dirender jika catatan tersedia. Posisi `start`/`between`/`end`/`single` hanya untuk penempatan card pada kolom timeline di bawah node, bukan untuk mengubah alignment konten. Tidak memakai nomor urut `#1/#2` maupun progress bar/persentase. Card memakai `flex-1` dengan lebar minimum dan container `overflow-x-auto` sehingga menyesuaikan ruang atau dapat digeser horizontal saat tahap banyak tanpa memotong card pertama/terakhir.
- `TimelineSeeder` membuat 4 kategori (SIMRS, Jaringan, Aplikasi Penunjang, Lainnya) dan 10 skenario timeline: selesai 100% (Pendaftaran Online SIMRS), berjalan (Rekam Medis Elektronik), terhambat (Upgrade Jaringan Backbone), belum mulai (Aplikasi Antrian Poliklinik), satu tahap tanpa tanggal (Dashboard Eksekutif), banyak tahap 43% (Integrasi LIS Laboratorium), lintas tahun (Transformasi Digital Lintas Tahun), tanpa kategori (Backup Server Terpusat), tanpa tahap (Timeline Belum Ada Tahap), dan konten panjang (Modernisasi Bridging SIMRS ke BPJS Kesehatan dan Aplikasi Eksternal). Seeder memakai `updateOrCreate` berdasarkan nama timeline/kategori, menghapus lalu membuat ulang tahap timeline terkelola, dan memakai user pertama sebagai `created_by` bila ada. `DatabaseSeeder` tidak memanggil seeder ini agar data contoh tidak masuk otomatis; jalankan manual: `php artisan db:seed --class=TimelineSeeder`.

## 7. File yang Dikerjakan
- Migrasi: `database/migrations/2026_12_16_000001_*` s.d. `000005_*`.
- Model: `app/Models/Timeline.php`, `TimelineStage.php`, `TimelineCategory.php`, `ComplaintReport.php`, `ComplaintReportStatusHistory.php`, `User.php`.
- Service: `app/Services/TimelineService.php` (baru), `ApprovalService.php` (dihapus).
- Controller: `TimelineController.php` (baru), `TimelineCategoryController.php` (baru), `ComplaintReportController.php`, `DashboardController.php`, `ApprovalController.php` (dihapus).
- View: `resources/views/timelines/*`, `resources/views/timeline-categories/*`, `resources/views/components/timelines/*`, `resources/views/complaint-reports/*`, `resources/views/dashboard.blade.php`; dihapus: `resources/views/approvals/*`, `resources/views/components/approvals/*`, `resources/views/components/gantt-chart.blade.php`, partial approval lama.
- Aset: `resources/js/app.js` (hapus `ganttChart`).
- Konfigurasi & seeder: `routes/web.php`, `config/menu.php`, `database/seeders/RolePermissionSeeder.php`, `database/seeders/TimelineSeeder.php`.
- Test: `tests/Feature/PelaporanStatusTest.php`, `tests/Feature/TimelineTest.php`, `tests/Feature/TimelineCategoryTest.php`, `tests/Feature/DashboardMilestoneTest.php`, `tests/Feature/ApprovalMigrationTest.php` (menggantikan test approval & Gantt lama), `tests/Feature/TimelineSeederTest.php`.
- Dokumen: `docs/task-refactor-pelaporan-timeline.md` (file ini).
