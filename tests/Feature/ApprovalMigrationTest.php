<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migrasi data modul approval lama ke pelaporan + timeline mandiri.
 */
class ApprovalMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY_PERMISSIONS = [
        'manage_approvals',
        'review_approvals',
        'approve_approvals',
        'view_all_approvals',
        'manage_approval_timelines',
        'decide_approvals',
    ];

    private const NEW_PERMISSIONS = [
        'decide_complaint_reports',
        'manage_timelines',
        'manage_timeline_categories',
    ];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_16_000003_migrate_approval_data_to_pelaporan_and_timelines.php');
    }

    private function makeUser(string $name = 'Pelapor'): User
    {
        return User::create([
            'name' => $name,
            'username' => 'user'.uniqid(),
            'email' => uniqid().'@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    public function test_migrasi_approval_memindahkan_status_harapan_solusi_riwayat_dan_timeline(): void
    {
        $adminRole = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'is_active' => true,
        ]);

        $user = $this->makeUser('Budi');

        $migration = $this->migration();
        $migration->down();

        $this->assertTrue(Schema::hasTable('approvals'));
        $this->assertTrue(Schema::hasTable('approval_timelines'));
        $this->assertTrue(Schema::hasTable('approval_histories'));

        $legacyPermissions = DB::table('permissions')->whereIn('name', self::LEGACY_PERMISSIONS)->pluck('name')->all();
        sort($legacyPermissions);
        $expectedLegacy = self::LEGACY_PERMISSIONS;
        sort($expectedLegacy);
        $this->assertSame($expectedLegacy, $legacyPermissions);

        $now = '2026-06-01 09:00:00';
        $cases = [
            'draft' => 'submitted',
            'submitted' => 'submitted',
            'review' => 'in_progress',
            'revision' => 'in_progress',
            'approved' => 'in_progress',
            'implementation' => 'in_progress',
            'go_live' => 'selesai',
            'rejected' => 'rejected',
        ];

        $reportIds = [];
        $approvalIds = [];

        foreach ($cases as $legacyStatus => $expectedStatus) {
            $isMain = $legacyStatus === 'implementation';

            $reportId = DB::table('complaint_reports')->insertGetId([
                'keluhan' => $isMain ? 'Printer kasir rusak berat.' : 'Keluhan untuk status '.$legacyStatus,
                'kategori_keluhan' => 'Hardware',
                'unit_id' => 23,
                'unit_name' => 'Instalasi Farmasi',
                'created_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $approvalId = DB::table('approvals')->insertGetId([
                'complaint_report_id' => $reportId,
                'title' => $isMain ? 'Perbaikan Printer' : 'Approval '.$legacyStatus,
                'unit_id' => 23,
                'unit_name' => 'Instalasi Farmasi',
                'requester_id' => $user->id,
                'status' => $legacyStatus,
                'priority' => 'medium',
                'target_go_live' => $isMain ? '2026-07-25' : null,
                'harapan_solusi' => $isMain ? 'Printer segera diganti.' : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $reportIds[$legacyStatus] = $reportId;
            $approvalIds[$legacyStatus] = $approvalId;

            if (! $isMain) {
                continue;
            }

            DB::table('approval_timelines')->insert([
                [
                    'approval_id' => $approvalId,
                    'stage_name' => 'Analisa',
                    'sequence' => 1,
                    'planned_date' => null,
                    'planned_start_date' => '2026-07-01',
                    'planned_end_date' => '2026-07-05',
                    'actual_date' => '2026-07-04',
                    'status' => 'done',
                    'note_type' => 'fundamental',
                    'note' => 'Cek kabel dan driver.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'approval_id' => $approvalId,
                    'stage_name' => 'Go Live',
                    'sequence' => 2,
                    'planned_date' => '2026-07-25',
                    'planned_start_date' => null,
                    'planned_end_date' => null,
                    'actual_date' => null,
                    'status' => 'pending',
                    'note_type' => 'alert',
                    'note' => 'Siapkan ruang kasir.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            DB::table('approval_histories')->insert([
                [
                    'approval_id' => $approvalId,
                    'action' => 'review',
                    'from_status' => 'submitted',
                    'to_status' => 'review',
                    'note' => 'Sedang direview.',
                    'actor_id' => $user->id,
                    'created_at' => '2026-06-02 10:00:00',
                    'updated_at' => '2026-06-02 10:00:00',
                ],
                [
                    'approval_id' => $approvalId,
                    'action' => 'approve',
                    'from_status' => 'review',
                    'to_status' => 'approved',
                    'note' => null,
                    'actor_id' => $user->id,
                    'created_at' => '2026-06-03 11:00:00',
                    'updated_at' => '2026-06-03 11:00:00',
                ],
            ]);
        }

        $migration->up();

        // Tabel lama dihapus setelah migrasi data.
        $this->assertFalse(Schema::hasTable('approval_histories'));
        $this->assertFalse(Schema::hasTable('approval_timelines'));
        $this->assertFalse(Schema::hasTable('approvals'));

        // Pemetaan status approval -> status pelaporan.
        foreach ($cases as $legacyStatus => $expectedStatus) {
            $report = DB::table('complaint_reports')->where('id', $reportIds[$legacyStatus])->first();
            $this->assertSame($expectedStatus, $report->status, "Status {$legacyStatus} harus dipetakan ke {$expectedStatus}.");
        }

        // Harapan solusi hanya berpindah ke pelaporan yang mengisinya.
        $mainReport = DB::table('complaint_reports')->where('id', $reportIds['implementation'])->first();
        $this->assertSame('Printer segera diganti.', $mainReport->harapan_solusi);
        $draftReport = DB::table('complaint_reports')->where('id', $reportIds['draft'])->first();
        $this->assertNull($draftReport->harapan_solusi);

        // Riwayat approval -> riwayat status pelaporan dengan status terpetakan.
        $histories = DB::table('complaint_report_status_histories')
            ->where('complaint_report_id', $reportIds['implementation'])
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $histories);
        $this->assertSame('review', $histories[0]->action);
        $this->assertSame('submitted', $histories[0]->from_status);
        $this->assertSame('in_progress', $histories[0]->to_status);
        $this->assertSame('Sedang direview.', $histories[0]->note);
        $this->assertSame($user->id, (int) $histories[0]->actor_id);
        $this->assertSame('2026-06-02 10:00:00', $histories[0]->created_at);

        $this->assertSame('approve', $histories[1]->action);
        $this->assertSame('in_progress', $histories[1]->from_status);
        $this->assertSame('in_progress', $histories[1]->to_status);
        $this->assertNull($histories[1]->note);

        // Hanya approval dengan tahap timeline yang menjadi timeline mandiri.
        $this->assertSame(1, DB::table('timelines')->count());

        $category = DB::table('timeline_categories')->where('name', 'Hardware')->first();
        $this->assertNotNull($category);
        $this->assertSame(1, (int) $category->is_active);

        $timeline = DB::table('timelines')->first();
        $this->assertSame('Perbaikan Printer', $timeline->name);
        $this->assertSame($category->id, (int) $timeline->timeline_category_id);
        $this->assertSame('Printer kasir rusak berat.', $timeline->description);
        $this->assertFalse(Schema::hasColumn('timelines', 'target_go_live'));
        $this->assertSame($user->id, (int) $timeline->created_by);

        $stages = DB::table('timeline_stages')->where('timeline_id', $timeline->id)->orderBy('sequence')->get();
        $this->assertCount(2, $stages);

        $this->assertSame('Analisa', $stages[0]->stage_name);
        $this->assertSame(1, (int) $stages[0]->sequence);
        $this->assertNull($stages[0]->planned_date);
        $this->assertSame('2026-07-01', $stages[0]->planned_start_date);
        $this->assertSame('2026-07-05', $stages[0]->planned_end_date);
        $this->assertFalse(Schema::hasColumn('timeline_stages', 'actual_date'));
        $this->assertSame('done', $stages[0]->status);
        $this->assertSame('fundamental', $stages[0]->note_type);
        $this->assertSame('Cek kabel dan driver.', $stages[0]->note);

        $this->assertSame('Go Live', $stages[1]->stage_name);
        $this->assertSame(2, (int) $stages[1]->sequence);
        $this->assertSame('2026-07-25', $stages[1]->planned_date);
        $this->assertNull($stages[1]->planned_start_date);
        $this->assertSame('pending', $stages[1]->status);
        $this->assertSame('alert', $stages[1]->note_type);
        $this->assertSame('Siapkan ruang kasir.', $stages[1]->note);

        // Permission lama dihapus, permission baru dibuat dan diberikan ke admin.
        $legacyLeft = DB::table('permissions')->whereIn('name', self::LEGACY_PERMISSIONS)->count();
        $this->assertSame(0, $legacyLeft);

        foreach (self::NEW_PERMISSIONS as $name) {
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');
            $this->assertNotNull($permissionId, "Permission {$name} harus dibuat.");
            $this->assertTrue(
                DB::table('role_permission')
                    ->where('role_id', $adminRole->id)
                    ->where('permission_id', $permissionId)
                    ->exists(),
                "Permission {$name} harus diberikan ke role admin."
            );
        }

        $this->assertSame(0, DB::table('role_permission')->whereIn(
            'permission_id',
            DB::table('permissions')->whereIn('name', self::LEGACY_PERMISSIONS)->pluck('id')->all() ?: [0]
        )->count());
    }

    public function test_sinkron_permission_tetap_jalan_saat_tabel_approval_tidak_ada(): void
    {
        $adminRole = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'is_active' => true,
        ]);

        // RefreshDatabase sudah menjalankan migrasi 3 sehingga tabel approval tidak ada.
        $this->assertFalse(Schema::hasTable('approvals'));

        $legacyId = DB::table('permissions')->insertGetId([
            'name' => 'view_all_approvals',
            'display_name' => 'Lihat Approval',
            'description' => 'Legacy',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('role_permission')->insert([
            'role_id' => $adminRole->id,
            'permission_id' => $legacyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = $this->migration();
        $migration->up();
        $migration->up();

        $this->assertDatabaseMissing('permissions', ['name' => 'view_all_approvals']);

        foreach (self::NEW_PERMISSIONS as $name) {
            $permission = DB::table('permissions')->where('name', $name)->first();
            $this->assertNotNull($permission);
            $this->assertSame(1, DB::table('role_permission')
                ->where('role_id', $adminRole->id)
                ->where('permission_id', $permission->id)
                ->count());
        }

        $this->assertSame(3, DB::table('permissions')->whereIn('name', self::NEW_PERMISSIONS)->count());
    }
}
