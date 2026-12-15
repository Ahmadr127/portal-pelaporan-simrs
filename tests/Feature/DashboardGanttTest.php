<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard Gantt Chart: visualisasi read-only dari
 * complaint_reports -> approvals -> approval_timelines.
 */
class DashboardGanttTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(array $permissions): User
    {
        $role = Role::create([
            'name' => 'role-'.uniqid(),
            'display_name' => 'Role Uji',
            'is_active' => true,
        ]);

        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(
                ['name' => $name],
                ['display_name' => $name, 'description' => $name]
            );
            $role->permissions()->attach($permission->id);
        }

        return User::create([
            'name' => 'Pengguna '.uniqid(),
            'username' => 'user'.uniqid(),
            'email' => uniqid().'@example.test',
            'password' => 'password',
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function reportWithApproval(User $owner, string $title, array $approval = [], array $timelines = []): ComplaintReport
    {
        $category = ComplaintCategory::firstOrCreate(
            ['name' => 'Hardware'],
            ['description' => 'Keluhan perangkat', 'is_active' => true]
        );

        $report = ComplaintReport::create([
            'unit_id' => 23,
            'unit_name' => 'Instalasi Farmasi',
            'category_id' => $category->id,
            'kategori_keluhan' => 'Hardware',
            'keluhan' => $title,
            'created_by' => $owner->id,
        ]);

        $model = Approval::create(array_merge([
            'complaint_report_id' => $report->id,
            'title' => $title,
            'unit_id' => 23,
            'unit_name' => 'Instalasi Farmasi',
            'requester_id' => $owner->id,
            'status' => Approval::STATUS_IMPLEMENTATION,
            'priority' => 'medium',
        ], $approval));

        foreach ($timelines as $index => $timeline) {
            $model->timelines()->create(array_merge([
                'sequence' => $index + 1,
                'status' => ApprovalTimeline::STATUS_PENDING,
                'note_type' => 'fundamental',
            ], $timeline));
        }

        return $report;
    }

    public function test_dashboard_merender_gantt_dengan_zoom_default_bulan(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Timeline Pelaporan')
            ->assertSee('Gantt Chart')
            ->assertSee('Target Go Live')
            ->assertDontSee('Jadwal Go Live 2026');

        // Default zoom Month: header bulan + tanggal 1..31 (Juli = 31 hari).
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('Juli 2026')
            ->assertSee('31 hari');
    }

    public function test_zoom_year_week_dan_navigasi_periode(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'year', 'gantt_date' => '2026-03-10']))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('365 hari');

        // Tahun kabisat 2028 harus memakai jumlah hari aktual.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2028, 'gantt_zoom' => 'year', 'gantt_date' => '2028-02-10']))
            ->assertOk()
            ->assertSee('Tahun 2028')
            ->assertSee('366 hari');

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'week', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('7 hari')
            ->assertSee('13/07/2026')
            ->assertSee('19/07/2026');
    }

    public function test_pelaporan_tanpa_approval_dan_approval_tanpa_timeline_tetap_tampil(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        ComplaintReport::create([
            'unit_id' => 23,
            'unit_name' => 'Instalasi Farmasi',
            'kategori_keluhan' => 'Jaringan',
            'keluhan' => 'Pelaporan tanpa approval.',
            'created_by' => $user->id,
        ]);

        $this->reportWithApproval($user, 'Approval tanpa timeline.');

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('Pelaporan tanpa approval.')
            ->assertSee('Approval tanpa timeline.')
            ->assertSee('Belum ada tahapan')
            // Baris pelaporan hanya memuat keluhan, pembuat, dan unit.
            ->assertSee($user->name)
            ->assertSee('Instalasi Farmasi')
            // Pembuat dan unit diletakkan rata kanan pada baris pelaporan.
            ->assertSee('justify-end', false)
            // Judul keluhan dibatasi maksimal dua baris di panel kiri.
            ->assertSee('line-clamp-2', false)
            ->assertDontSee('truncate text-[13px]', false)
            // Informasi status/progress/target tidak lagi diulang di panel kiri.
            ->assertDontSee('Target Go Live:')
            ->assertDontSee('belum ditentukan')
            ->assertDontSee('Target Go Live belum ditentukan');
    }

    public function test_tahap_rentang_tanggal_tunggal_tanpa_tanggal_dan_overdue(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan banyak tahap.', [
            'status' => Approval::STATUS_IMPLEMENTATION,
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-07-10',
                'planned_end_date' => '2026-07-14',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
            [
                'stage_name' => 'Perbaikan',
                'planned_start_date' => '2026-07-12',
                'planned_end_date' => '2026-07-20',
                'status' => ApprovalTimeline::STATUS_BLOCKED,
                'note' => 'Menunggu vendor.',
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-07-18',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
            [
                'stage_name' => 'Dokumentasi',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
            [
                'stage_name' => 'Go Live',
                'planned_date' => '2026-07-30',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']));

        $response->assertOk()
            ->assertSee('Keluhan banyak tahap.')
            ->assertSee('Analisa')
            ->assertSee('Perbaikan')
            ->assertSee('Uji Coba')
            ->assertSee('Dokumentasi')
            ->assertSee('Go Live')
            ->assertSee('Jadwal belum ditentukan')
            ->assertSee('Target Go Live: 25/07/2026', false)
            ->assertSee('25/07/2026')
            ->assertSee('30/07/2026');

        // Target Go Live (25/07) dan tahap Go Live (30/07) tetap terpisah.
        $rows = $response->viewData('ganttRows');
        $this->assertCount(1, $rows);

        $row = $rows[0];
        $this->assertSame(20, $row['progress'], '1 dari 5 tahap done = 20% (logic Approval::progressPercent).');

        $stages = collect($row['stages'])->keyBy('stage_name');

        // Rentang: index 10..14 Juli (0-based dari 1 Juli) => span 5.
        $this->assertSame('range', $stages['Analisa']['schedule']['mode']);
        $this->assertSame(9, $stages['Analisa']['schedule']['start_index']);
        $this->assertSame(13, $stages['Analisa']['schedule']['end_index']);
        $this->assertSame(5, $stages['Analisa']['schedule']['span']);

        // Tahap blocked dengan rentang tumpang tindih.
        $this->assertSame('blocked', $stages['Perbaikan']['status']);
        $this->assertSame(11, $stages['Perbaikan']['schedule']['start_index']);
        $this->assertSame(19, $stages['Perbaikan']['schedule']['end_index']);
        $this->assertSame('Menunggu vendor.', $stages['Perbaikan']['tooltip']['note']);

        // Tanggal tunggal -> marker, bukan bar.
        $this->assertSame('single', $stages['Uji Coba']['schedule']['mode']);
        $this->assertSame(17, $stages['Uji Coba']['schedule']['marker_index']);
        $this->assertSame(17, $stages['Uji Coba']['schedule']['start_index']);
        $this->assertSame(1, $stages['Uji Coba']['schedule']['span']);

        // Tahap tanpa tanggal.
        $this->assertFalse($stages['Dokumentasi']['schedule']['has_schedule']);
        $this->assertFalse($stages['Dokumentasi']['schedule']['visible']);
        $this->assertNull($stages['Dokumentasi']['schedule']['marker_index']);

        // Tahap Go Live adalah tahap tersendiri, terpisah dari target approval.
        $this->assertTrue($stages['Go Live']['is_go_live']);
        $this->assertSame(29, $stages['Go Live']['schedule']['marker_index']);
        $this->assertSame(24, $row['target_index']);
        $this->assertSame('25/07/2026', $row['target_date']);
    }

    public function test_label_tahap_dan_target_tetap_tampil_pada_zoom_tahun(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan zoom tahun.', [
            'target_go_live' => '2026-12-25',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-03-01',
                'planned_end_date' => '2026-06-05',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-12-15',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'year', 'gantt_date' => '2026-06-15']))
            ->assertOk();

        $html = $response->getContent();

        // Zoom Tahun memakai sel 36px: label tidak muat di dalam bar/sel, jadi
        // dirender sebagai label di samping bar/sel (left-full) dan tetap ada.
        $this->assertSame(36, $response->viewData('ganttPeriod')['cell_width']);

        // Label bar rentang yang lebarnya cukup tetap tampil di dalam bar.
        $this->assertMatchesRegularExpression(
            '/text-white\/95">\s*Analisa\s*</s',
            $html,
            'Label bar rentang harus tetap tampil di dalam bar pada zoom Tahun.'
        );
        // Label tahap bertanggal tunggal & target: di samping sel.
        $this->assertMatchesRegularExpression(
            '/left-full[^>]*>\s*Uji Coba\s*</s',
            $html,
            'Label tahap bertanggal tunggal harus tetap tampil di zoom Tahun.'
        );
        $this->assertMatchesRegularExpression(
            '/left-full[^>]*>\s*25\/12\/2026\s*</s',
            $html,
            'Tanggal Target Go Live harus tetap tampil di zoom Tahun.'
        );
    }

    public function test_tahap_go_live_tanpa_target_dan_status_approval_tidak_berubah(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $report = $this->reportWithApproval($user, 'Keluhan tanpa target.', [
            'status' => Approval::STATUS_IMPLEMENTATION,
            'target_go_live' => null,
        ], [
            [
                'stage_name' => 'Go Live',
                'planned_date' => '2026-07-30',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']));

        $response->assertOk()
            // Target tanpa tanggal tidak dirender sebagai teks/marker di area timeline.
            ->assertDontSee('Target Go Live:')
            ->assertDontSee('Target Go Live belum ditentukan');

        $rows = $response->viewData('ganttRows');
        $this->assertNull($rows[0]['target_index']);
        $this->assertSame(29, $rows[0]['stages'][0]['schedule']['marker_index']);

        // Read-only: status approval tidak disentuh oleh visualisasi.
        $this->assertSame(Approval::STATUS_IMPLEMENTATION, $report->approval->refresh()->status);
    }

    public function test_filter_unit_pencarian_tahun_dan_reset_anchor(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);
        $other = $this->userWith(['manage_complaint_reports']);

        $this->reportWithApproval($user, 'Keluhan tahun 2026.', [
            'status' => Approval::STATUS_IMPLEMENTATION,
            'target_go_live' => '2026-07-25',
        ], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-07-10'],
        ]);

        $this->reportWithApproval($other, 'Keluhan status review.', [
            'status' => Approval::STATUS_REVIEW,
            'unit_id' => 99,
            'unit_name' => 'Unit Lain',
            'target_go_live' => '2026-08-05',
        ]);

        $this->reportWithApproval($user, 'Keluhan tahun 2025.', [
            'status' => Approval::STATUS_IMPLEMENTATION,
            'target_go_live' => '2025-05-05',
        ]);

        // Filter status sudah dihapus, diganti input pencarian.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026]))
            ->assertOk()
            ->assertDontSee('name="status"', false)
            ->assertSee('name="q"', false);

        // Pencarian berdasarkan teks keluhan.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'q' => 'review']))
            ->assertOk()
            ->assertSee('Keluhan status review.')
            ->assertDontSee('Keluhan tahun 2026.');

        // Pencarian berdasarkan nama unit.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'q' => 'Unit Lain']))
            ->assertOk()
            ->assertSee('Keluhan status review.')
            ->assertDontSee('Keluhan tahun 2026.');

        // Pencarian berdasarkan nama pembuat.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'q' => $other->name]))
            ->assertOk()
            ->assertSee('Keluhan status review.')
            ->assertDontSee('Keluhan tahun 2026.');

        // Pencarian tanpa hasil menampilkan keadaan kosong.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertSee('Belum ada pelaporan.');

        // Filter unit.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'unit_id' => 99]))
            ->assertOk()
            ->assertSee('Keluhan status review.')
            ->assertDontSee('Keluhan tahun 2026.');

        // Filter tahun: data 2025 tidak tampil di Gantt tahun 2026, dan anchor
        // dari tahun lain diabaikan (kembali ke tahun terpilih).
        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2025-05-05']))
            ->assertOk();

        $this->assertSame(2026, $response->viewData('ganttPeriod')['anchor']->year);
        $titles = collect($response->viewData('ganttRows'))->pluck('title');
        $this->assertTrue($titles->contains('Keluhan tahun 2026.'));
        $this->assertFalse($titles->contains('Keluhan tahun 2025.'));

        // Form filter mempertahankan state zoom dan anchor.
        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'week', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('name="gantt_zoom" value="week"', false)
            ->assertSee('name="gantt_date" value="2026-07-15"', false);
    }

    public function test_navigasi_periode_mempertahankan_filter_dan_tahun(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $response = $this->actingAs($user)
            ->get(route('dashboard', [
                'year' => 2026,
                'unit_id' => 23,
                'q' => 'server',
                'gantt_zoom' => 'month',
                'gantt_date' => '2026-07-15',
            ]))
            ->assertOk();

        $navigation = $response->viewData('ganttNavigation');

        $this->assertStringContainsString('unit_id=23', $navigation['next']);
        $this->assertStringContainsString('q=server', $navigation['next']);
        $this->assertStringContainsString('gantt_date=2026-08-01', $navigation['next']);
        $this->assertStringContainsString('year=2026', $navigation['next']);
        $this->assertStringContainsString('gantt_date=2026-06-01', $navigation['prev']);
        $this->assertStringContainsString('gantt_zoom=week', $navigation['week']);
    }

    public function test_tahap_overdue_ditandai_tetapi_tahap_done_tidak(): void
    {
        $this->travelTo('2026-07-16 09:00:00');

        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan overdue.', [
            'target_go_live' => '2026-07-10',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-07-01',
                'planned_end_date' => '2026-07-03',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
            [
                'stage_name' => 'Perbaikan',
                'planned_start_date' => '2026-07-05',
                'planned_end_date' => '2026-07-10',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
            [
                'stage_name' => 'Terhambat',
                'planned_date' => '2026-07-08',
                'status' => ApprovalTimeline::STATUS_BLOCKED,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-16']))
            ->assertOk();

        $stages = collect($response->viewData('ganttRows')[0]['stages'])->keyBy('stage_name');

        // Done tidak pernah dianggap overdue.
        $this->assertFalse($stages['Analisa']['is_overdue']);
        // In progress & blocked yang melewati deadline ditandai overdue.
        $this->assertTrue($stages['Perbaikan']['is_overdue']);
        $this->assertTrue($stages['Terhambat']['is_overdue']);

        // Warna mengikuti status aktual, bukan status baru.
        $this->assertSame(ApprovalTimeline::STATUS_IN_PROGRESS, $stages['Perbaikan']['status']);
        $this->assertSame(ApprovalTimeline::STATUS_BLOCKED, $stages['Terhambat']['status']);
    }

    public function test_tahap_dengan_satu_tanggal_rentang_saja_tidak_dianggap_rentang(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan rentang tidak lengkap.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Hanya Mulai',
                'planned_start_date' => '2026-07-09',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
            [
                'stage_name' => 'Hanya Selesai',
                'planned_end_date' => '2026-07-20',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-16']))
            ->assertOk();

        $stages = collect($response->viewData('ganttRows')[0]['stages'])->keyBy('stage_name');

        // Tidak mengasumsikan durasi: satu tanggal tersedia -> marker satu hari.
        $this->assertSame('single', $stages['Hanya Mulai']['schedule']['mode']);
        $this->assertSame(8, $stages['Hanya Mulai']['schedule']['marker_index']);
        $this->assertSame(1, $stages['Hanya Mulai']['schedule']['span']);
        $this->assertTrue($stages['Hanya Mulai']['schedule']['incomplete_range']);

        $this->assertSame('single', $stages['Hanya Selesai']['schedule']['mode']);
        $this->assertSame(19, $stages['Hanya Selesai']['schedule']['marker_index']);
        $this->assertSame(1, $stages['Hanya Selesai']['schedule']['span']);
    }

    public function test_header_kalender_tidak_mengulang_nama_bulan(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // "Juli 2026" hanya muncul sekali, yaitu pada header kalender.
        $this->assertSame(1, substr_count($html, 'Juli 2026'));

        // Toolbar tidak lagi mengulang rentang tanggal penuh maupun teks petunjuk gulir.
        $this->assertStringNotContainsString('01/07/2026 – 31/07/2026', $html);
        $this->assertStringNotContainsString('Gulir ke samping', $html);
        $this->assertStringContainsString('31 hari', $html);
    }

    public function test_area_timeline_tetap_dapat_di_scroll_horizontal(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan uji scroll.', [
            'target_go_live' => '2026-07-30',
        ], [
            [
                'stage_name' => 'Perbaikan',
                'planned_start_date' => '2026-07-27',
                'planned_end_date' => '2026-07-31',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // Kolom tanggal 28-31 dirender lengkap.
        foreach (['>28<', '>29<', '>30<', '>31<'] as $day) {
            $this->assertStringContainsString($day, $html);
        }

        // Container scroll horizontal + lebar grid penuh, dan header tetap sticky.
        $this->assertStringContainsString('overflow-auto', $html);
        $this->assertStringContainsString('sticky top-0', $html);
        $this->assertStringContainsString('width: 2976px', $html);
        $this->assertStringContainsString('repeat(31, 96px)', $html);

        // Baris laporan & baris tahap tidak boleh menyusut saat container sempit.
        $this->assertStringContainsString('shrink-0 self-stretch', $html);
        $this->assertSame(2, substr_count($html, 'shrink-0 self-stretch'));

        // Bar tanggal 27-31 tetap berada di dalam lebar grid (tidak terpotong).
        $this->assertStringContainsString('left: 2496px; width: 480px;', $html);
    }

    public function test_milestone_dirender_sebagai_sorotan_sel_penuh(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan milestone sel penuh.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-07-18',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
            [
                'stage_name' => 'Go Live',
                'planned_date' => '2026-07-30',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // Tidak ada lagi ikon/simbol kecil sebagai penanda milestone.
        $this->assertStringNotContainsString('rotate-45', $html);
        $this->assertStringNotContainsString('h-3.5 w-3.5 rounded-full', $html);

        // Milestone berupa kotak rounded pada sel tanggal, konsisten dengan bar rentang.
        // Target Go Live 25/07 => index 24 => left 2304px.
        $this->assertStringContainsString('left: 2304px; width: 96px;', $html);
        // Uji Coba 18/07 => index 17 => left 1632px; Go Live 30/07 => index 29 => left 2784px.
        $this->assertStringContainsString('left: 1632px; width: 96px;', $html);
        $this->assertStringContainsString('left: 2784px; width: 96px;', $html);

        $this->assertStringContainsString('top-1/2 z-10 flex h-6 -translate-y-1/2 items-center justify-center rounded-md border', $html);

        // Warna kotak memakai warna status yang sama dengan bar rentang;
        // target tetap memakai pola putus-putus khusus.
        $this->assertStringContainsString('bg-blue-500 border-blue-600', $html);
        $this->assertStringContainsString('bg-gray-400 border-gray-500', $html);
        $this->assertStringContainsString('rounded-md border border-dashed border-sp-primary bg-sp-primary/15', $html);
    }

    public function test_tahap_tanpa_tanggal_memiliki_indikator_informatif(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan tahap tanpa tanggal.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Dokumentasi',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('Jadwal belum ditentukan')
            // Teks "Belum dijadwalkan" di panel kiri sudah dihapus.
            ->assertDontSee('Belum dijadwalkan')
            // Garis pemandu putus-putus di sel timeline sudah dihapus.
            ->assertDontSee('border-t border-dashed');
    }

    public function test_panel_kiri_tahap_tidak_menampilkan_tanggal(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan tanpa tanggal di panel kiri.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-07-10',
                'planned_end_date' => '2026-07-14',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-07-18',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
            [
                'stage_name' => 'Go Live',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // Ambil hanya blok panel kiri baris tahap, lalu pastikan tidak memuat tanggal.
        $leftPanels = [];
        preg_match_all(
            '/sticky left-0 z-20 w-\[26rem\][^>]*bg-gray-50[^>]*>(.*?)<div class="relative min-h-10/s',
            $html,
            $leftPanels
        );

        $this->assertNotEmpty($leftPanels[1], 'Panel kiri baris tahap harus ditemukan.');

        $leftText = implode(' ', $leftPanels[1]);
        $this->assertStringNotContainsString('10/07/2026', $leftText);
        $this->assertStringNotContainsString('14/07/2026', $leftText);
        $this->assertStringNotContainsString('18/07/2026', $leftText);

        // Nama tahap dan status tetap ada; penanda "Belum dijadwalkan" sudah dihapus.
        $this->assertStringContainsString('Analisa', $leftText);
        $this->assertStringContainsString('Uji Coba', $leftText);
        $this->assertStringContainsString('Go Live', $leftText);
        $this->assertStringNotContainsString('Belum dijadwalkan', $leftText);

        // Nomor urut tahap tidak lagi ditampilkan; diganti ikon status.
        $this->assertStringNotContainsString('>1<', $leftText);
        $this->assertStringNotContainsString('>2<', $leftText);
        $this->assertStringNotContainsString('>3<', $leftText);
        $this->assertStringContainsString('bi-check-circle-fill', $leftText);
        $this->assertStringContainsString('bi-arrow-repeat', $leftText);
        $this->assertStringContainsString('bi-clock', $leftText);
    }

    public function test_panel_kiri_tanpa_legenda_dan_ringkasan_jumlah(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan tanpa legenda.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_date' => '2026-07-10',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // Ambil header panel kiri saja.
        $this->assertSame(
            1,
            preg_match('/data-gantt-left-panel[^>]*>(.*?)<\/div>/s', $html, $panel),
            'Header panel kiri harus ditemukan.'
        );

        $panelHtml = $panel[1];

        // Legenda status dan ringkasan jumlah tidak lagi tampil di panel kiri.
        foreach (['Selesai', 'Berjalan', 'Menunggu', 'Terhambat', 'Target Go Live'] as $label) {
            $this->assertStringNotContainsString($label, $panelHtml);
        }
        $this->assertStringNotContainsString('pelaporan ·', $panelHtml);
        $this->assertStringNotContainsString('tahap', $panelHtml);

        // Judul kolom tetap ada.
        $this->assertStringContainsString('Pelaporan / Tahap', $panelHtml);
    }

    public function test_klik_baris_panel_kiri_menggeser_timeline_ke_tanggal(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'view_all_approvals']);

        $this->reportWithApproval($user, 'Keluhan klik geser tanggal.', [
            'target_go_live' => '2026-07-25',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-07-10',
                'planned_end_date' => '2026-07-14',
                'status' => ApprovalTimeline::STATUS_DONE,
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-07-18',
                'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            ],
            [
                'stage_name' => 'Go Live',
                'status' => ApprovalTimeline::STATUS_PENDING,
            ],
        ]);

        $response = $this->actingAs($user)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk();

        $html = $response->getContent();

        // Area scroll timeline dan penanda panel kiri tersedia untuk perhitungan offset.
        $this->assertStringContainsString('data-gantt-scroller', $html);
        $this->assertStringContainsString('data-gantt-left-panel', $html);

        // Baris tahap Analisa (10/07 => index 9 => 864px) dan Uji Coba (18/07 => index 17 => 1632px).
        $this->assertStringContainsString('scrollToDate(864)', $html);
        $this->assertStringContainsString('scrollToDate(1632)', $html);

        // Baris pelaporan memakai target Go Live (25/07 => index 24 => 2304px).
        $this->assertStringContainsString('scrollToDate(2304)', $html);

        // Tahap tanpa tanggal tetap dapat diklik dan diarahkan ke tanggal pelaporannya.
        $this->assertSame(2, substr_count($html, 'scrollToDate(2304)'));

        // Baris yang dapat diklik ditandai kursor pointer.
        $this->assertStringContainsString('cursor-pointer', $html);

        // Tombol buka/tutup tahap tidak ikut memicu scroll.
        $this->assertStringContainsString('@click.stop="open = !open"', $html);
    }

    public function test_pengguna_tanpa_view_all_hanya_melihat_pelaporannya(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $other = $this->userWith(['manage_complaint_reports']);

        $this->reportWithApproval($owner, 'Keluhan milik pemilik.', [
            'target_go_live' => '2026-07-25',
        ], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-07-10'],
        ]);

        $this->reportWithApproval($other, 'Keluhan milik orang lain.', [
            'target_go_live' => '2026-07-26',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-07-15']))
            ->assertOk()
            ->assertSee('Keluhan milik pemilik.')
            ->assertDontSee('Keluhan milik orang lain.');
    }
}
