<?php

namespace Tests\Feature;

use App\Models\ComplaintCategory;
use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard: statistik pelaporan (scope view_all_complaint_reports) dan
 * milestone biasa dari timeline mandiri (tanpa Gantt/kalender).
 */
class DashboardMilestoneTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(array $permissions, ?string $name = null): User
    {
        $role = Role::create([
            'name' => 'role-'.uniqid(),
            'display_name' => 'Role Uji',
            'is_active' => true,
        ]);

        foreach ($permissions as $namePermission) {
            $permission = Permission::firstOrCreate(
                ['name' => $namePermission],
                ['display_name' => $namePermission, 'description' => $namePermission]
            );
            $role->permissions()->attach($permission->id);
        }

        return User::create([
            'name' => $name ?? 'Pengguna '.uniqid(),
            'username' => 'user'.uniqid(),
            'email' => uniqid().'@example.test',
            'password' => 'password',
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function makeReport(User $owner, string $status, string $keluhan): ComplaintReport
    {
        $category = ComplaintCategory::firstOrCreate(
            ['name' => 'Hardware'],
            ['description' => 'Kategori uji', 'is_active' => true]
        );

        return ComplaintReport::create([
            'unit_id' => 23,
            'unit_name' => 'Instalasi Farmasi',
            'category_id' => $category->id,
            'kategori_keluhan' => $category->name,
            'keluhan' => $keluhan,
            'created_by' => $owner->id,
            'status' => $status,
        ]);
    }

    private function makeTimeline(User $creator, TimelineCategory $category, array $attributes = [], array $stages = []): Timeline
    {
        $timeline = Timeline::create(array_merge([
            'name' => 'Timeline Uji',
            'timeline_category_id' => $category->id,
            'created_by' => $creator->id,
        ], $attributes));

        foreach (array_values($stages) as $index => $stage) {
            $timeline->stages()->create(array_merge([
                'sequence' => $index + 1,
                'stage_name' => 'Tahap '.($index + 1),
                'status' => 'pending',
                'note_type' => 'fundamental',
            ], $stage));
        }

        return $timeline->refresh();
    }

    private function statsByLabel($response): array
    {
        return collect($response->viewData('stats'))->pluck('value', 'label')->all();
    }

    public function test_statistik_pelaporan_mengikuti_scope_view_all_complaint_reports(): void
    {
        $owner = $this->userWith(['manage_complaint_reports'], 'Pemilik');
        $other = $this->userWith(['manage_complaint_reports'], 'Orang Lain');
        $admin = $this->userWith(['view_all_complaint_reports', 'manage_timelines'], 'Admin');

        $this->makeReport($owner, ComplaintReport::STATUS_SUBMITTED, 'Laporan pemilik 1.');
        $this->makeReport($owner, ComplaintReport::STATUS_IN_PROGRESS, 'Laporan pemilik 2.');
        $this->makeReport($other, ComplaintReport::STATUS_REJECTED, 'Laporan orang lain 1.');
        $this->makeReport($other, ComplaintReport::STATUS_SELESAI, 'Laporan orang lain 2.');

        $response = $this->actingAs($owner)->get(route('dashboard'));
        $response->assertOk()->assertSee('Total Pelaporan')->assertSee('Baru / Diajukan')->assertSee('Belum ada timeline.');

        $this->assertFalse($response->viewData('canSeeAll'));
        $this->assertSame([
            'Total Pelaporan' => 2,
            'Baru / Diajukan' => 1,
            'In Progress' => 1,
            'Reject' => 0,
            'Selesai' => 0,
        ], $this->statsByLabel($response));

        $allResponse = $this->actingAs($admin)->get(route('dashboard'));
        $allResponse->assertOk();
        $this->assertTrue($allResponse->viewData('canSeeAll'));
        $this->assertSame([
            'Total Pelaporan' => 4,
            'Baru / Diajukan' => 1,
            'In Progress' => 1,
            'Reject' => 1,
            'Selesai' => 1,
        ], $this->statsByLabel($allResponse));
    }

    public function test_dashboard_menampilkan_milestone_dari_timeline_mandiri_bukan_gantt(): void
    {
        $admin = $this->userWith([
            'view_dashboard',
            'view_all_complaint_reports',
            'decide_complaint_reports',
            'manage_timelines',
        ]);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $timeline = $this->makeTimeline($admin, $category, [
            'name' => 'Aplikasi Antrian',
            'description' => 'Antrian digital pendaftaran.',
        ], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => '2026-12-01',
                'planned_end_date' => '2026-12-05',
                'actual_date' => '2026-12-04',
                'status' => 'done',
                'note_type' => 'fundamental',
                'note' => 'Kebutuhan disepakati.',
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => '2026-12-15',
                'status' => 'in_progress',
                'note_type' => 'alert',
                'note' => 'Server staging terbatas.',
            ],
            [
                'stage_name' => 'Peluncuran',
                'planned_date' => '2026-12-31',
                'status' => 'pending',
                'note_type' => 'fundamental',
            ],
        ]);

        // Data pelaporan tidak boleh muncul sebagai milestone.
        $this->makeReport($admin, ComplaintReport::STATUS_SUBMITTED, 'Keluhan pelaporan bukan milestone.');

        $response = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026]));
        $response->assertOk()
            ->assertSee('Milestone Timeline Sistem &amp; Fitur', false)
            ->assertSee('Aplikasi Antrian')
            ->assertDontSee('Antrian digital pendaftaran.')
            ->assertSee('SIMRS')
            ->assertSee('Analisa')
            ->assertSee('Uji Coba')
            ->assertSee('Peluncuran')
            ->assertDontSee('Target Go Live')
            ->assertSee('Kebutuhan disepakati.')
            ->assertSee('Server staging terbatas.')
            ->assertDontSee('33%')
            ->assertSee('01/12/2026 – 05/12/2026')
            ->assertSee('Realisasi: 04/12/2026')
            ->assertSee('Selesai')
            ->assertSee('Berjalan')
            ->assertSee('Menunggu')
            ->assertDontSee('#1')
            ->assertDontSee('#2')
            ->assertDontSee('#3')
            ->assertSee('overflow-x-auto', false)
            ->assertDontSee('data-align=', false)
            ->assertSeeInOrder([
                'data-milestone-position="start"',
                'data-milestone-position="between"',
                'data-milestone-position="end"',
            ], false)
            ->assertSee('Rencana: 01/12/2026 – 05/12/2026')
            ->assertSee('Terlambat')
            ->assertSee(route('timelines.show', $timeline))
            ->assertDontSee('Gantt Chart')
            ->assertDontSee('data-gantt-scroller', false)
            ->assertDontSee('Keluhan pelaporan bukan milestone.');

        $cards = $response->viewData('milestoneCards');
        $this->assertCount(1, $cards);
        $card = $cards[0];
        $this->assertSame('Aplikasi Antrian', $card['name']);
        $this->assertSame('SIMRS', $card['category']);
        $this->assertArrayNotHasKey('description', $card);
        $this->assertArrayNotHasKey('creator', $card);
        $this->assertArrayNotHasKey('target_date', $card);
        $this->assertSame(33, $card['progress']);
        $this->assertSame('in_progress', $card['status']);
        $this->assertSame('Berjalan', $card['status_label']);
        $this->assertSame(3, $card['stage_count']);
        $this->assertSame(route('timelines.show', $timeline), $card['detail_url']);

        $this->assertSame('Analisa', $card['stages'][0]['stage_name']);
        $this->assertSame('done', $card['stages'][0]['status']);
        $this->assertSame('Selesai', $card['stages'][0]['status_label']);
        $this->assertSame('01/12/2026 – 05/12/2026', $card['stages'][0]['planned_label']);
        $this->assertFalse($card['stages'][0]['is_overdue']);
        $this->assertArrayNotHasKey('is_go_live', $card['stages'][0]);

        $this->assertSame('Uji Coba', $card['stages'][1]['stage_name']);
        $this->assertSame('Berjalan', $card['stages'][1]['status_label']);
        $this->assertSame('Alert', $card['stages'][1]['note_type_label']);
        $this->assertSame('Server staging terbatas.', $card['stages'][1]['note']);

        $this->assertSame('Peluncuran', $card['stages'][2]['stage_name']);
        $this->assertArrayNotHasKey('is_go_live', $card['stages'][2]);

        $html = $response->getContent();
        // Semua card identik: grid dua kolom 50:50, kolom kiri rata kiri, kolom kanan rata kanan.
        $this->assertSame(3, substr_count($html, 'grid grid-cols-2 gap-3'));
        $this->assertSame(3, substr_count($html, 'min-w-0 text-left'));
        $this->assertSame(3, substr_count($html, 'min-w-0 text-right'));
        // Hanya tahap yang memiliki keterangan yang merender bagian bawah.
        $this->assertSame(2, substr_count($html, 'mt-2.5 border-t border-gray-200 pt-2'));

        // Statistik pelaporan tetap dihitung dari complaint_reports.
        $this->assertSame(1, $this->statsByLabel($response)['Total Pelaporan']);
    }

    public function test_struktur_card_milestone_konsisten_untuk_setiap_posisi(): void
    {
        $admin = $this->userWith(['view_dashboard', 'manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $this->makeTimeline($admin, $category, ['name' => 'Timeline Tiga Tahap'], [
            ['stage_name' => 'Tahap Awal', 'planned_date' => '2026-12-01', 'status' => 'done'],
            ['stage_name' => 'Tahap Tengah', 'planned_date' => '2026-12-10', 'status' => 'in_progress'],
            ['stage_name' => 'Tahap Akhir', 'planned_date' => '2026-12-20', 'status' => 'pending'],
        ]);
        $this->makeTimeline($admin, $category, ['name' => 'Timeline Satu Tahap'], [
            ['stage_name' => 'Tahap Tunggal', 'planned_date' => '2026-12-15', 'status' => 'done'],
        ]);

        $multi = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Timeline Tiga Tahap']));
        $multi->assertOk()
            ->assertDontSee('data-align=', false)
            ->assertSeeInOrder([
                'data-milestone-position="start"',
                'data-milestone-position="between"',
                'data-milestone-position="end"',
            ], false)
            ->assertSeeInOrder(['Tahap Awal', 'Tahap Tengah', 'Tahap Akhir']);

        $multiHtml = $multi->getContent();
        $this->assertSame(3, substr_count($multiHtml, 'grid grid-cols-2 gap-3'));
        $this->assertSame(3, substr_count($multiHtml, 'min-w-0 text-left'));
        $this->assertSame(3, substr_count($multiHtml, 'min-w-0 text-right'));

        $single = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Timeline Satu Tahap']));
        $single->assertOk()
            ->assertSee('data-milestone-position="single"', false)
            ->assertDontSee('data-milestone-position="start"', false)
            ->assertDontSee('data-milestone-position="end"', false)
            ->assertDontSee('data-align=', false)
            ->assertSeeInOrder(['Rencana: 15/12/2026', 'Tahap Tunggal'], false);

        $singleHtml = $single->getContent();
        $this->assertSame(1, substr_count($singleHtml, 'grid grid-cols-2 gap-3'));
        $this->assertSame(1, substr_count($singleHtml, 'min-w-0 text-left'));
        $this->assertSame(1, substr_count($singleHtml, 'min-w-0 text-right'));
        $this->assertSame(0, substr_count($singleHtml, 'mt-2.5 border-t border-gray-200 pt-2'));
    }

    public function test_tautan_detail_milestone_hanya_untuk_pemegang_manage_timelines(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $user = $this->userWith(['view_dashboard', 'manage_complaint_reports']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $timeline = $this->makeTimeline($admin, $category, [
            'name' => 'Timeline Publik',
        ], [
            ['stage_name' => 'Peluncuran', 'planned_date' => '2026-08-17', 'status' => 'pending'],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['year' => 2026]));
        $response->assertOk()
            ->assertSee('Timeline Publik')
            ->assertDontSee(route('timelines.show', $timeline));

        $card = $response->viewData('milestoneCards')[0];
        $this->assertNull($card['detail_url']);
        $this->assertSame(0, $card['progress']);
        $this->assertSame('pending', $card['status']);
        $this->assertSame('Menunggu', $card['status_label']);
    }

    public function test_filter_tahun_kategori_dan_pencarian_pada_milestone(): void
    {
        $admin = $this->userWith(['manage_timelines'], 'Admin Utama');
        $siti = $this->userWith(['manage_timelines'], 'Siti Aminah');

        $catX = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);
        $catY = TimelineCategory::create(['name' => 'Jaringan', 'is_active' => true]);

        $this->makeTimeline($admin, $catX, [
            'name' => 'Antrian Poli',
            'description' => 'Antrian pendaftaran pasien.',
        ], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-07-10', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2026-07-25', 'status' => 'pending'],
        ]);

        $this->makeTimeline($admin, $catY, [
            'name' => 'Kasir Rawat',
        ], [
            ['stage_name' => 'Uji Beban', 'planned_date' => '2025-04-01', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2025-05-05', 'status' => 'pending'],
        ]);

        $this->makeTimeline($admin, $catX, [
            'name' => 'Tanpa Tanggal',
        ], [
            ['stage_name' => 'Persiapan', 'status' => 'pending'],
        ]);

        // Tahap tersebar di 2026 dan 2027 -> tetap tampil di tahun 2026.
        $this->makeTimeline($siti, $catY, [
            'name' => 'Rekam Medis',
        ], [
            ['stage_name' => 'Migrasi Data', 'planned_date' => '2026-12-20', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2027-01-10', 'status' => 'pending'],
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026]));
        $response->assertOk()
            ->assertSee('Antrian Poli')
            ->assertSee('Tanpa Tanggal')
            ->assertSee('Rekam Medis')
            ->assertDontSee('Kasir Rawat');

        $names = collect($response->viewData('milestoneCards'))->pluck('name')->all();
        sort($names);
        $this->assertSame(['Antrian Poli', 'Rekam Medis', 'Tanpa Tanggal'], $names);

        $years = $response->viewData('availableYears')->all();
        foreach ([2027, 2026, 2025] as $year) {
            $this->assertContains($year, $years);
        }

        // Tahun 2025: timeline tanpa tanggal tetap tampil.
        $response2025 = $this->actingAs($admin)->get(route('dashboard', ['year' => 2025]));
        $names2025 = collect($response2025->viewData('milestoneCards'))->pluck('name')->all();
        sort($names2025);
        $this->assertSame(['Kasir Rawat', 'Tanpa Tanggal'], $names2025);

        // Filter kategori.
        $byCategory = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'category_id' => $catX->id]));
        $byCategory->assertOk()->assertSee('Antrian Poli')->assertSee('Tanpa Tanggal')->assertDontSee('Rekam Medis');
        $this->assertSame($catX->id, $byCategory->viewData('selectedCategoryId'));
        $this->assertSame('SIMRS', $byCategory->viewData('selectedCategoryLabel'));

        // Pencarian nama tahap.
        $byStage = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Analisa']));
        $this->assertSame(['Antrian Poli'], collect($byStage->viewData('milestoneCards'))->pluck('name')->all());

        // Pencarian nama sistem/fitur.
        $byName = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Rekam']));
        $this->assertSame(['Rekam Medis'], collect($byName->viewData('milestoneCards'))->pluck('name')->all());

        // Pencarian kategori.
        $byCategorySearch = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Jaringan']));
        $this->assertSame(['Rekam Medis'], collect($byCategorySearch->viewData('milestoneCards'))->pluck('name')->all());

        // Pencarian pembuat.
        $byCreator = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'Siti']));
        $this->assertSame(['Rekam Medis'], collect($byCreator->viewData('milestoneCards'))->pluck('name')->all());

        // Pencarian deskripsi.
        $byDescription = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'pendaftaran pasien']));
        $this->assertSame(['Antrian Poli'], collect($byDescription->viewData('milestoneCards'))->pluck('name')->all());

        // Pencarian tanpa hasil.
        $empty = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026, 'q' => 'tidak-ada-yang-cocok']));
        $empty->assertOk()->assertSee('Belum ada timeline.');
        $this->assertCount(0, $empty->viewData('milestoneCards'));
    }

    public function test_tahun_tidak_valid_kembali_ke_tahun_berjalan(): void
    {
        $user = $this->userWith(['view_dashboard']);

        $response = $this->actingAs($user)->get(route('dashboard', ['year' => 1999]));
        $response->assertOk();
        $this->assertSame((int) now()->year, $response->viewData('selectedYear'));

        $default = $this->actingAs($user)->get(route('dashboard'));
        $this->assertSame((int) now()->year, $default->viewData('selectedYear'));
    }

    public function test_overdue_count_menghitung_timeline_yang_memiliki_tahap_terlambat(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 15)->setTime(10, 0));

        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        // Tahap lewat tanggal rencana dan belum selesai -> timeline terhitung overdue.
        $this->makeTimeline($admin, $category, [
            'name' => 'Timeline Terlambat',
        ], [
            ['stage_name' => 'Uji Coba', 'planned_date' => '2026-07-10', 'status' => 'in_progress'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2026-08-01', 'status' => 'pending'],
        ]);

        // Tahap lewat tanggal tetapi sudah selesai -> tidak dihitung.
        $this->makeTimeline($admin, $category, [
            'name' => 'Timeline Selesai',
        ], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-07-01', 'status' => 'done'],
        ]);

        // Tahap masih di depan -> tidak dihitung.
        $this->makeTimeline($admin, $category, [
            'name' => 'Timeline Mendatang',
        ], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-08-01', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2026-09-01', 'status' => 'pending'],
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard', ['year' => 2026]));
        $response->assertOk()
            ->assertSee('1 timeline memiliki tahap terlambat.')
            ->assertDontSee('Target Go Live')
            ->assertSee('Timeline Terlambat')
            ->assertSee('Timeline Selesai')
            ->assertSee('Timeline Mendatang');

        $this->assertSame(1, $response->viewData('overdueCount'));
    }
}
