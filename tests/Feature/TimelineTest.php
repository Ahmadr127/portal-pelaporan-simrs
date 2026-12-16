<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TimelineTest extends TestCase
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

    private function makeTimeline(User $creator, TimelineCategory $category, array $attributes = [], array $stages = []): Timeline
    {
        $timeline = Timeline::create(array_merge([
            'name' => 'Timeline Uji',
            'timeline_category_id' => $category->id,
            'description' => 'Deskripsi timeline uji.',
            'created_by' => $creator->id,
        ], $attributes));

        foreach (array_values($stages) as $index => $stage) {
            $timeline->stages()->create(array_merge([
                'sequence' => $index + 1,
                'stage_name' => 'Tahap '.($index + 1),
                'status' => TimelineStage::STATUS_PENDING,
                'note_type' => 'fundamental',
            ], $stage));
        }

        return $timeline->refresh();
    }

    public function test_pengguna_tanpa_permission_manage_timelines_tidak_dapat_mengakses(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $this->actingAs($user)->get(route('timelines.index'))->assertForbidden();
        $this->actingAs($user)->get(route('timelines.create'))->assertForbidden();
        $this->actingAs($user)->post(route('timelines.store'), [
            'name' => 'X',
            'timeline_category_id' => $category->id,
            'timelines' => [
                ['stage_name' => 'Analisa', 'status' => 'pending'],
            ],
        ])->assertForbidden();
    }

    public function test_admin_dapat_membuat_timeline_dengan_tahapan_dinamis(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('timelines.create'))
            ->assertOk()
            ->assertSee('Tambah Timeline Sistem / Fitur')
            ->assertSee('timelineForm', false)
            ->assertDontSee('Target Go Live')
            ->assertDontSee('Tambah Go Live')
            ->assertDontSee('target_go_live', false);

        $this->assertFalse(Schema::hasColumn('timelines', 'target_go_live'));

        $response = $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Aplikasi Antrian Poliklinik',
            'timeline_category_id' => $category->id,
            'description' => 'Digitalisasi antrian pendaftaran.',
            'timelines' => [
                [
                    'stage_name' => 'Analisa Kebutuhan',
                    'date_mode' => 'range',
                    'planned_start_date' => '2026-12-01',
                    'planned_end_date' => '2026-12-05',
                    'status' => 'done',
                    'note_type' => 'fundamental',
                    'note' => 'Hasil analisa disepakati.',
                ],
                [
                    'stage_name' => 'Uji Coba',
                    'date_mode' => 'single',
                    'planned_date' => '2026-12-15',
                    'status' => 'in_progress',
                    'note_type' => 'alert',
                    'note' => 'Server staging terbatas.',
                ],
                [
                    'stage_name' => 'Peluncuran',
                    'date_mode' => 'single',
                    'planned_date' => '2026-12-31',
                    'status' => 'pending',
                    'note_type' => 'fundamental',
                    'note' => '',
                ],
            ],
        ]);

        $timeline = Timeline::firstOrFail();
        $response->assertRedirect(route('timelines.show', $timeline));
        $response->assertSessionHas('success');

        $this->assertSame('Aplikasi Antrian Poliklinik', $timeline->name);
        $this->assertSame($category->id, $timeline->timeline_category_id);
        $this->assertSame('Digitalisasi antrian pendaftaran.', $timeline->description);
        $this->assertSame($admin->id, $timeline->created_by);

        $stages = $timeline->stages()->get();
        $this->assertCount(3, $stages);
        $this->assertSame([1, 2, 3], $stages->pluck('sequence')->all());

        $analisa = $stages[0];
        $this->assertSame('Analisa Kebutuhan', $analisa->stage_name);
        $this->assertNull($analisa->planned_date);
        $this->assertSame('2026-12-01', $analisa->planned_start_date->toDateString());
        $this->assertSame('2026-12-05', $analisa->planned_end_date->toDateString());
        $this->assertSame('done', $analisa->status);
        $this->assertSame('Hasil analisa disepakati.', $analisa->note);

        $ujiCoba = $stages[1];
        $this->assertSame('Uji Coba', $ujiCoba->stage_name);
        $this->assertSame('2026-12-15', $ujiCoba->planned_date->toDateString());
        $this->assertNull($ujiCoba->planned_start_date);
        $this->assertNull($ujiCoba->planned_end_date);
        $this->assertSame('in_progress', $ujiCoba->status);
        $this->assertSame('alert', $ujiCoba->note_type);
        $this->assertSame('Server staging terbatas.', $ujiCoba->note);

        $peluncuran = $stages[2];
        $this->assertSame('Peluncuran', $peluncuran->stage_name);

        $this->actingAs($admin)
            ->get(route('timelines.show', $timeline))
            ->assertOk()
            ->assertSee('Aplikasi Antrian Poliklinik')
            ->assertSee('SIMRS')
            ->assertSee('Digitalisasi antrian pendaftaran.')
            ->assertSee('Analisa Kebutuhan')
            ->assertSee('Uji Coba')
            ->assertSee('Peluncuran')
            ->assertDontSee('Target Go Live')
            ->assertSee('Server staging terbatas.')
            ->assertSee('01/12/2026 – 05/12/2026')
            ->assertSee('33%');
    }

    public function test_timeline_wajib_memiliki_minimal_satu_tahap(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Tanpa Tahap',
            'timeline_category_id' => $category->id,
            'timelines' => [],
        ])->assertSessionHasErrors('timelines');

        $this->assertSame(0, Timeline::count());

        // Nama tahap terakhir bebas; tidak ada kewajiban tahap "Go Live".
        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Dua Tahap Bebas',
            'timeline_category_id' => $category->id,
            'timelines' => [
                ['stage_name' => 'Analisa', 'status' => 'pending'],
                ['stage_name' => 'Uji Coba', 'status' => 'pending'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Timeline::count());
    }

    public function test_validasi_rentang_tanggal_harus_lengkap_dan_berurutan(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Rentang Tidak Lengkap',
            'timeline_category_id' => $category->id,
            'timelines' => [
                ['stage_name' => 'Tahap', 'date_mode' => 'range', 'planned_start_date' => '2026-12-01', 'status' => 'pending'],
                ['stage_name' => 'Tahap 2', 'status' => 'pending'],
            ],
        ])->assertSessionHasErrors('timelines.0.planned_end_date');

        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Rentang Lengkap',
            'timeline_category_id' => $category->id,
            'timelines' => [
                ['stage_name' => 'Tahap', 'date_mode' => 'range', 'planned_start_date' => '2026-12-01', 'planned_end_date' => '2026-12-05', 'status' => 'pending'],
                ['stage_name' => 'Tahap 2', 'status' => 'pending'],
            ],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => 'Urutan Salah',
            'timeline_category_id' => $category->id,
            'timelines' => [
                ['stage_name' => 'Tahap', 'date_mode' => 'range', 'planned_start_date' => '2026-12-10', 'planned_end_date' => '2026-12-05', 'status' => 'pending'],
                ['stage_name' => 'Tahap 2', 'status' => 'pending'],
            ],
        ])->assertSessionHasErrors('timelines.0.planned_end_date');

        $this->assertSame(1, Timeline::count());
    }

    public function test_validasi_nama_kategori_dan_status_tahap(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $inactive = TimelineCategory::create(['name' => 'Nonaktif', 'is_active' => false]);
        $active = TimelineCategory::create(['name' => 'Aktif', 'is_active' => true]);

        $this->actingAs($admin)->post(route('timelines.store'), [
            'name' => '',
            'timeline_category_id' => $inactive->id,
            'timelines' => [
                ['stage_name' => 'Analisa', 'status' => 'status-tidak-valid'],
            ],
        ])->assertSessionHasErrors(['name', 'timeline_category_id', 'timelines.0.status']);

        $this->assertSame(0, Timeline::count());

        // Update timeline lama yang kategorinya sudah dinonaktifkan tetap boleh memakai kategori tersebut.
        $timeline = $this->makeTimeline($admin, $active, ['name' => 'Timeline Lama'], [
            ['stage_name' => 'Tahap Awal', 'status' => 'pending'],
        ]);
        $active->update(['is_active' => false]);

        $this->actingAs($admin)->put(route('timelines.update', $timeline), [
            'name' => 'Timeline Lama Diperbarui',
            'timeline_category_id' => $active->id,
            'timelines' => [
                ['id' => $timeline->stages()->first()->id, 'stage_name' => 'Tahap Awal', 'status' => 'pending'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Timeline Lama Diperbarui', $timeline->refresh()->name);
    }

    public function test_update_timeline_menyinkronkan_tahap_ubah_tambah_dan_hapus(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $timeline = $this->makeTimeline($admin, $category, ['name' => 'Timeline Awal'], [
            ['stage_name' => 'Analisa', 'planned_date' => '2026-12-01', 'status' => 'pending'],
            ['stage_name' => 'Tahap Dihapus', 'planned_date' => '2026-12-05', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'planned_date' => '2026-12-31', 'status' => 'pending'],
        ]);

        [$analisa, $dihapus, $peluncuran] = $timeline->stages()->get()->all();

        $this->actingAs($admin)
            ->get(route('timelines.edit', $timeline))
            ->assertOk()
            ->assertSee('Edit Timeline')
            ->assertSee('Timeline Awal')
            ->assertSee('Analisa');

        $this->actingAs($admin)->put(route('timelines.update', $timeline), [
            'name' => 'Timeline Diperbarui',
            'timeline_category_id' => $category->id,
            'description' => 'Deskripsi baru.',
            'timelines' => [
                [
                    'id' => $analisa->id,
                    'stage_name' => 'Analisa Diperbarui',
                    'date_mode' => 'range',
                    'planned_start_date' => '2026-12-02',
                    'planned_end_date' => '2026-12-06',
                    'actual_date' => '2026-12-04',
                    'status' => 'done',
                    'note_type' => 'alert',
                    'note' => 'Catatan diperbarui.',
                ],
                [
                    'stage_name' => 'Uji Coba Baru',
                    'date_mode' => 'single',
                    'planned_date' => '2026-12-20',
                    'status' => 'in_progress',
                    'note_type' => 'fundamental',
                    'note' => 'Tahap baru.',
                ],
                [
                    'id' => $peluncuran->id,
                    'stage_name' => 'Peluncuran',
                    'date_mode' => 'single',
                    'planned_date' => '2027-01-15',
                    'status' => 'pending',
                    'note_type' => 'fundamental',
                ],
            ],
        ])->assertRedirect(route('timelines.show', $timeline));

        $timeline->refresh();
        $this->assertSame('Timeline Diperbarui', $timeline->name);
        $this->assertSame('Deskripsi baru.', $timeline->description);

        $this->assertDatabaseMissing('timeline_stages', ['id' => $dihapus->id]);

        $stages = $timeline->stages()->get();
        $this->assertCount(3, $stages);
        $this->assertSame([1, 2, 3], $stages->pluck('sequence')->all());

        $updated = $stages->firstWhere('id', $analisa->id);
        $this->assertSame('Analisa Diperbarui', $updated->stage_name);
        $this->assertSame('done', $updated->status);
        $this->assertSame('alert', $updated->note_type);
        $this->assertSame('Catatan diperbarui.', $updated->note);
        $this->assertNull($updated->planned_date);
        $this->assertSame('2026-12-02', $updated->planned_start_date->toDateString());
        $this->assertSame('2026-12-06', $updated->planned_end_date->toDateString());
        $this->assertSame('2026-12-04', $updated->actual_date->toDateString());

        $new = $stages->firstWhere('stage_name', 'Uji Coba Baru');
        $this->assertNotNull($new);
        $this->assertSame('2026-12-20', $new->planned_date->toDateString());
        $this->assertNull($new->planned_start_date);
        $this->assertNull($new->planned_end_date);

        $this->assertNotNull($stages->firstWhere('id', $peluncuran->id));
    }

    public function test_ubah_status_tahap_dan_validasi_relasi_timeline(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $timeline = $this->makeTimeline($admin, $category, [], [
            ['stage_name' => 'Analisa', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'status' => 'pending'],
        ]);
        $otherTimeline = $this->makeTimeline($admin, $category, ['name' => 'Lain'], [
            ['stage_name' => 'Peluncuran', 'status' => 'pending'],
        ]);

        $stage = $timeline->stages()->firstOrFail();
        $otherStage = $otherTimeline->stages()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('timelines.stages.status', [$timeline, $stage]), ['status' => 'in_progress'])
            ->assertRedirect(route('timelines.show', $timeline))
            ->assertSessionHas('success');

        $this->assertSame('in_progress', $stage->refresh()->status);

        $this->actingAs($admin)
            ->post(route('timelines.stages.status', [$timeline, $stage]), ['status' => 'invalid'])
            ->assertSessionHasErrors('status');

        $this->assertSame('in_progress', $stage->refresh()->status);

        // Tahap milik timeline lain tidak boleh diubah lewat timeline ini.
        $this->actingAs($admin)
            ->post(route('timelines.stages.status', [$timeline, $otherStage]), ['status' => 'done'])
            ->assertNotFound();

        $this->assertSame('pending', $otherStage->refresh()->status);
    }

    public function test_hapus_timeline_menghapus_seluruh_tahapannya(): void
    {
        $admin = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $timeline = $this->makeTimeline($admin, $category, [], [
            ['stage_name' => 'Analisa', 'status' => 'done'],
            ['stage_name' => 'Peluncuran', 'status' => 'pending'],
        ]);

        $this->actingAs($admin)
            ->delete(route('timelines.destroy', $timeline))
            ->assertRedirect(route('timelines.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('timelines', ['id' => $timeline->id]);
        $this->assertSame(0, TimelineStage::where('timeline_id', $timeline->id)->count());
    }

    public function test_index_timeline_dapat_difilter_pencarian_dan_kategori(): void
    {
        $admin = $this->userWith(['manage_timelines'], 'Budi Santoso');
        $categoryA = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);
        $categoryB = TimelineCategory::create(['name' => 'Jaringan', 'is_active' => true]);

        $this->makeTimeline($admin, $categoryA, ['name' => 'Antrian Poliklinik'], [
            ['stage_name' => 'Analisa Kebutuhan', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'status' => 'pending'],
        ]);
        $this->makeTimeline($admin, $categoryB, ['name' => 'Kasir Rawat Inap'], [
            ['stage_name' => 'Uji Beban', 'status' => 'pending'],
            ['stage_name' => 'Peluncuran', 'status' => 'pending'],
        ]);

        $this->actingAs($admin)
            ->get(route('timelines.index'))
            ->assertOk()
            ->assertSee('Antrian Poliklinik')
            ->assertSee('Kasir Rawat Inap');

        $this->actingAs($admin)
            ->get(route('timelines.index', ['search' => 'Antrian']))
            ->assertOk()
            ->assertSee('Antrian Poliklinik')
            ->assertDontSee('Kasir Rawat Inap');

        $this->actingAs($admin)
            ->get(route('timelines.index', ['search' => 'Uji Beban']))
            ->assertOk()
            ->assertSee('Kasir Rawat Inap')
            ->assertDontSee('Antrian Poliklinik');

        $this->actingAs($admin)
            ->get(route('timelines.index', ['category_id' => $categoryB->id]))
            ->assertOk()
            ->assertSee('Kasir Rawat Inap')
            ->assertDontSee('Antrian Poliklinik');
    }

    public function test_helper_progres_timeline_dan_tahap(): void
    {
        $user = $this->userWith(['manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        $today = now()->startOfDay();

        $timeline = $this->makeTimeline($user, $category, [], [
            [
                'stage_name' => 'Analisa',
                'planned_start_date' => $today->copy()->subDays(4)->toDateString(),
                'planned_end_date' => $today->copy()->subDays(2)->toDateString(),
                'status' => 'done',
                'actual_date' => $today->copy()->subDays(3)->toDateString(),
            ],
            [
                'stage_name' => 'Uji Coba',
                'planned_date' => $today->copy()->subDay()->toDateString(),
                'status' => 'in_progress',
            ],
            [
                'stage_name' => 'Integrasi',
                'status' => 'blocked',
            ],
            [
                'stage_name' => 'Peluncuran',
                'status' => 'pending',
            ],
        ]);

        $timeline->load('stages');
        $stages = $timeline->stages;

        $this->assertSame(25, $timeline->progressPercent());
        $this->assertSame('blocked', $timeline->progressStatus());
        $this->assertSame('Terhambat', $timeline->progressStatusLabel());
        $this->assertFalse(method_exists($timeline, 'daysToGoLive'));
        $this->assertFalse(method_exists($stages[3], 'isGoLive'));
        $this->assertFalse($timeline->isCompleted());
        $this->assertSame('Uji Coba', $timeline->currentStage()->stage_name);

        $dateRangeStage = $stages[0];
        $this->assertTrue($dateRangeStage->isDateRange());
        $this->assertSame(
            $today->copy()->subDays(4)->format('d/m/Y').' – '.$today->copy()->subDays(2)->format('d/m/Y'),
            $dateRangeStage->plannedPeriodLabel()
        );
        $this->assertFalse($dateRangeStage->isOverdue());

        $singleStage = $stages[1];
        $this->assertFalse($singleStage->isDateRange());
        $this->assertSame($today->copy()->subDay()->format('d/m/Y'), $singleStage->plannedPeriodLabel());
        $this->assertTrue($singleStage->isOverdue());

        $noDateStage = $stages[2];
        $this->assertSame('—', $noDateStage->plannedPeriodLabel());
        $this->assertFalse($noDateStage->isOverdue());
        $this->assertSame('Fundamental', $noDateStage->noteTypeLabel());
        $this->assertSame('Terhambat', $noDateStage->statusLabel());

        // Semua tahap selesai -> timeline selesai 100%.
        $timeline->stages()->update(['status' => 'done']);
        $timeline->load('stages');
        $this->assertSame(100, $timeline->progressPercent());
        $this->assertSame('done', $timeline->progressStatus());
        $this->assertSame('Selesai', $timeline->progressStatusLabel());
        $this->assertTrue($timeline->isCompleted());

        // Timeline tanpa tahap.
        $empty = Timeline::create([
            'name' => 'Kosong',
            'timeline_category_id' => $category->id,
            'created_by' => $user->id,
        ])->refresh();
        $this->assertSame(0, $empty->progressPercent());
        $this->assertNull($empty->progressStatus());
        $this->assertSame('Belum ada tahap', $empty->progressStatusLabel());
        $this->assertFalse($empty->isCompleted());
    }
}
