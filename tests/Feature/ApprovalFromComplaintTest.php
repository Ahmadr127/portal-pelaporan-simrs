<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Approval adalah keputusan atas sebuah pelaporan keluhan.
 * Satu keluhan memiliki tepat satu approval, dibuat otomatis saat pelaporan.
 */
class ApprovalFromComplaintTest extends TestCase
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

    private function category(): ComplaintCategory
    {
        return ComplaintCategory::create([
            'name' => 'Hardware',
            'description' => 'Keluhan perangkat',
            'is_active' => true,
        ]);
    }

    public function test_keluhan_otomatis_membuat_approval(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $response = $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Printer ruang administrasi tidak bisa mencetak.',
        ]);

        $response->assertRedirect(route('complaint-reports.index'));

        $report = ComplaintReport::firstOrFail();
        $this->assertSame(1, $report->items()->count(), 'Satu keluhan harus menghasilkan satu item.');

        $approval = Approval::where('complaint_report_id', $report->id)->first();
        $this->assertNotNull($approval, 'Approval harus dibuat otomatis dari keluhan.');
        $this->assertSame(Approval::STATUS_SUBMITTED, $approval->status);
        $this->assertSame($user->id, $approval->requester_id);
        $this->assertStringContainsString('Printer ruang administrasi', $approval->title);
        $this->assertStringContainsString('Hardware', $approval->title);
    }

    public function test_satu_keluhan_hanya_punya_satu_approval(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Jaringan internet putus.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $service = app(ApprovalService::class);

        // Memanggil ulang tidak boleh menduplikasi approval.
        $service->createForComplaint($report);
        $service->createForComplaint($report);

        $this->assertSame(1, Approval::where('complaint_report_id', $report->id)->count());
    }

    public function test_alur_keputusan_implementasi_lalu_go_live(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi sering logout sendiri.',
        ]);

        $approval = Approval::firstOrFail();
        $service = app(ApprovalService::class);

        // Status belum final: hanya Implementasi atau Tolak.
        $this->assertSame(['implementation', 'reject'], $service->allowedActions($approval));

        $service->transition($approval, 'implementation', $user);
        $this->assertSame(Approval::STATUS_IMPLEMENTATION, $approval->refresh()->status);

        // Status implementasi: hanya Selesai / Go Live.
        $this->assertSame(['go_live'], $service->allowedActions($approval->refresh()));

        $service->transition($approval, 'go_live', $user);
        $this->assertSame(Approval::STATUS_GO_LIVE, $approval->refresh()->status);
        $this->assertNotNull($approval->go_live_at);

        // Go Live bersifat final: tidak ada transisi lanjutan.
        $this->assertSame([], $service->allowedActions($approval->refresh()));
        $this->assertGreaterThanOrEqual(2, $approval->histories()->count());
    }

    public function test_tolak_menjadi_status_final(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan yang ditolak.',
        ]);

        $approval = Approval::firstOrFail();

        $this->actingAs($user)
            ->post(route('approvals.reject', $approval), ['note' => 'Bukan kendala SIMRS.'])
            ->assertRedirect(route('approvals.show', $approval));

        $approval->refresh();
        $this->assertSame(Approval::STATUS_REJECTED, $approval->status);
        $this->assertFalse($approval->isEditable());
        $this->assertSame([], app(ApprovalService::class)->allowedActions($approval));
    }

    public function test_aksi_ajukan_review_dan_setujui_sudah_dihapus(): void
    {
        foreach (['approvals.submit', 'approvals.review', 'approvals.approve', 'approvals.revision'] as $routeName) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($routeName), $routeName.' seharusnya tidak ada.');
        }

        $this->assertTrue(\Illuminate\Support\Facades\Route::has('approvals.go-live'));

        $user = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Mesin antrian tidak menyala.',
        ]);

        $approval = Approval::firstOrFail();

        // Aksi di luar daftar (mis. go_live dari status submitted) ditolak.
        $this->expectException(ValidationException::class);
        app(ApprovalService::class)->transition($approval, 'go_live', $user);
    }

    public function test_timeline_wajib_diakhiri_go_live(): void
    {
        $this->expectException(ValidationException::class);

        app(ApprovalService::class)->assertTimelineStructure([
            ['stage_name' => 'Analisa'],
            ['stage_name' => 'Perbaikan'],
        ]);
    }

    public function test_edit_keluhan_menyinkronkan_judul_approval(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan awal.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();

        $this->actingAs($user)->put(route('complaint-reports.update', $report), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan setelah diperbaiki.',
        ])->assertRedirect(route('complaint-reports.index'));

        $this->assertSame(1, Approval::where('complaint_report_id', $report->id)->count());
        $this->assertStringContainsString('setelah diperbaiki', $approval->refresh()->title);
    }

    public function test_approval_final_tidak_diubah_saat_keluhan_diedit(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'approve_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan final.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();
        $approval->update(['status' => Approval::STATUS_GO_LIVE]);
        $originalTitle = $approval->title;

        $this->actingAs($user)->put(route('complaint-reports.update', $report), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan diubah setelah go live.',
        ]);

        $approval->refresh();
        $this->assertSame(Approval::STATUS_GO_LIVE, $approval->status);
        $this->assertSame($originalTitle, $approval->title);
    }

    public function test_menghapus_keluhan_menghapus_approval(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Monitor rusak.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approvalId = Approval::firstOrFail()->id;

        $report->delete();

        $this->assertNull(Approval::find($approvalId));
    }

    public function test_pemilik_melihat_pelaporan_sendiri_saja(): void
    {
        $category = $this->category();
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $other = $this->userWith(['manage_complaint_reports', 'manage_approvals']);

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan milik pemilik.',
        ]);

        $ownApproval = Approval::firstOrFail();

        $this->actingAs($owner)->get(route('complaint-reports.index'))
            ->assertOk()
            ->assertSee('Keluhan milik pemilik.');

        $this->actingAs($other)->get(route('complaint-reports.index'))
            ->assertOk()
            ->assertDontSee('Keluhan milik pemilik.');

        $this->actingAs($other)->get(route('approvals.show', $ownApproval))->assertForbidden();
    }

    public function test_reviewer_dan_approver_melihat_detail_persetujuan(): void
    {
        $category = $this->category();
        $owner = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan untuk direview.',
        ]);

        $approval = Approval::firstOrFail();

        foreach (['review_approvals', 'approve_approvals', 'view_all_approvals', 'decide_approvals', 'manage_approval_timelines'] as $permission) {
            $viewer = $this->userWith([$permission]);
            $this->actingAs($viewer)->get(route('approvals.show', $approval))->assertOk();
        }
    }

    public function test_report_pelaporan_menampilkan_aksi_persetujuan_dan_detail(): void
    {
        $category = $this->category();
        $owner = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Printer lantai dua macet.',
        ]);

        $approval = Approval::firstOrFail();
        $admin = $this->userWith(['view_all_complaint_reports', 'manage_approval_timelines']);

        $this->actingAs($admin)->get(route('report-complaints.index'))
            ->assertOk()
            ->assertSee('Printer lantai dua macet.')
            ->assertSee('Persetujuan')
            ->assertSee('Detail');

        $this->actingAs($admin)->get(route('approvals.edit', $approval))->assertOk();
        $this->actingAs($admin)->get(route('approvals.show', $approval))->assertOk();

        // Pemilik keluhan tidak lagi melihat tautan Persetujuan di daftar pelaporan.
        $this->actingAs($owner)->get(route('complaint-reports.index'))
            ->assertOk()
            ->assertDontSee('Persetujuan');
    }

    public function test_tipe_catatan_opsional(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Jaringan lambat.',
        ]);

        $approval = Approval::firstOrFail();

        $this->actingAs($user)->put(route('approvals.update', $approval), [
            'priority' => 'medium',
            'timelines' => [
                [
                    'id' => '',
                    'stage_name' => 'Analisa',
                    'planned_date' => '',
                    'actual_date' => '',
                    'status' => 'in_progress',
                    'note_type' => '',
                    'note' => 'Sedang dicek.',
                ],
                [
                    'id' => '',
                    'stage_name' => 'Go Live',
                    'planned_date' => '',
                    'actual_date' => '',
                    'status' => 'pending',
                    'note_type' => '',
                    'note' => '',
                ],
            ],
        ])->assertRedirect(route('approvals.show', $approval));

        $this->assertSame(2, $approval->timelines()->count());
        $this->assertDatabaseHas('approval_timelines', [
            'approval_id' => $approval->id,
            'stage_name' => 'Analisa',
            'note_type' => 'fundamental',
        ]);
    }

    public function test_edit_timeline_tidak_lagi_memuat_realisasi_dan_status_tahap(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi farmasi lambat.',
        ]);

        $approval = Approval::firstOrFail();
        app(ApprovalService::class)->syncTimelines($approval, [
            ['stage_name' => 'Analisa', 'status' => 'in_progress', 'planned_date' => now()->addDays(3)->toDateString()],
            ['stage_name' => 'Go Live', 'status' => 'pending', 'planned_date' => now()->addMonth()->toDateString()],
        ]);

        $this->actingAs($user)->get(route('approvals.edit', $approval))
            ->assertOk()
            ->assertSee('Rencana Tanggal')
            ->assertSee('Hari H')
            ->assertSee('Rentang')
            ->assertSee('Tipe Catatan')
            ->assertDontSee('Realisasi Tanggal')
            ->assertDontSee('Status Tahap');
    }

    public function test_rentang_tanggal_timeline_dan_mode_hari_h(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Server pelaporan error.',
        ]);

        $approval = Approval::firstOrFail();
        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(5)->toDateString();
        $single = now()->addMonth()->toDateString();

        $this->actingAs($user)->put(route('approvals.update', $approval), [
            'priority' => 'medium',
            'timelines' => [
                [
                    'id' => '',
                    'stage_name' => 'Perbaikan',
                    'date_mode' => 'range',
                    'planned_date' => $single, // diabaikan karena mode rentang
                    'planned_start_date' => $start,
                    'planned_end_date' => $end,
                    'actual_date' => '',
                    'status' => 'in_progress',
                    'note_type' => 'fundamental',
                    'note' => 'Dikerjakan bertahap.',
                ],
                [
                    'id' => '',
                    'stage_name' => 'Go Live',
                    'date_mode' => 'single',
                    'planned_date' => $single,
                    'planned_start_date' => $start, // diabaikan karena mode hari H
                    'planned_end_date' => $end,
                    'actual_date' => '',
                    'status' => 'pending',
                    'note_type' => 'fundamental',
                    'note' => '',
                ],
            ],
        ])->assertRedirect(route('approvals.show', $approval));

        $range = $approval->timelines()->where('stage_name', 'Perbaikan')->firstOrFail();
        $this->assertTrue($range->isDateRange());
        $this->assertSame($start, $range->planned_start_date?->toDateString());
        $this->assertSame($end, $range->planned_end_date?->toDateString());
        $this->assertNull($range->planned_date);

        $hariH = $approval->timelines()->where('stage_name', 'Go Live')->firstOrFail();
        $this->assertFalse($hariH->isDateRange());
        $this->assertSame($single, $hariH->planned_date?->toDateString());
        $this->assertNull($hariH->planned_start_date);
        $this->assertNull($hariH->planned_end_date);

        $this->actingAs($user)->get(route('approvals.edit', $approval))
            ->assertOk()
            ->assertSee('Hari H')
            ->assertSee('Rentang');

        $this->actingAs($user)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee($range->plannedPeriodLabel());

        // Beralih kembali ke Hari H akan membersihkan tanggal rentang.
        $this->actingAs($user)->put(route('approvals.update', $approval), [
            'priority' => 'medium',
            'timelines' => [
                [
                    'id' => $range->id,
                    'stage_name' => 'Perbaikan',
                    'date_mode' => 'single',
                    'planned_date' => $start,
                    'actual_date' => '',
                    'status' => 'in_progress',
                    'note_type' => 'fundamental',
                    'note' => 'Dikerjakan pada hari H.',
                ],
                [
                    'id' => $hariH->id,
                    'stage_name' => 'Go Live',
                    'date_mode' => 'single',
                    'planned_date' => $single,
                    'actual_date' => '',
                    'status' => 'pending',
                    'note_type' => 'fundamental',
                    'note' => '',
                ],
            ],
        ])->assertRedirect(route('approvals.show', $approval));

        $range->refresh();
        $this->assertFalse($range->isDateRange());
        $this->assertSame($start, $range->planned_date?->toDateString());
        $this->assertNull($range->planned_start_date);
        $this->assertNull($range->planned_end_date);
    }

    public function test_admin_dapat_mengisi_harapan_solusi(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Halaman login kurang bagus.',
        ]);

        $approval = Approval::firstOrFail();

        $this->actingAs($user)
            ->put(route('approvals.update', $approval), [
                'priority' => 'medium',
                'harapan_solusi' => 'Ubah tema login menjadi pink sesuai harapan pelapor.',
                'timelines' => [[
                    'id' => '',
                    'stage_name' => 'Go Live',
                    'date_mode' => 'single',
                    'planned_date' => now()->addDays(7)->toDateString(),
                    'actual_date' => '',
                    'status' => 'pending',
                    'note_type' => 'fundamental',
                    'note' => '',
                ]],
            ])
            ->assertRedirect(route('approvals.show', $approval));

        $approval->refresh();
        $this->assertSame('Ubah tema login menjadi pink sesuai harapan pelapor.', $approval->harapan_solusi);

        // Terisi kembali di form edit dan tampil di halaman detail.
        $this->actingAs($user)->get(route('approvals.edit', $approval))
            ->assertOk()
            ->assertSee('name="harapan_solusi"', false)
            ->assertSee('Ubah tema login menjadi pink sesuai harapan pelapor.');

        $this->actingAs($user)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Harapan / Solusi')
            ->assertSee('Ubah tema login menjadi pink sesuai harapan pelapor.');
    }

    public function test_validasi_rentang_tanggal_timeline(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi radiologi error.',
        ]);

        $approval = Approval::firstOrFail();
        $base = [
            'priority' => 'medium',
            'timelines' => [[
                'id' => '',
                'stage_name' => 'Go Live',
                'date_mode' => 'range',
                'planned_date' => '',
                'actual_date' => '',
                'status' => 'pending',
                'note_type' => 'fundamental',
                'note' => '',
            ]],
        ];

        // Tanggal selesai sebelum tanggal mulai ditolak.
        $this->actingAs($user)->put(route('approvals.update', $approval), array_merge($base, [
            'timelines' => [array_merge($base['timelines'][0], [
                'planned_start_date' => now()->addDays(5)->toDateString(),
                'planned_end_date' => now()->addDays(2)->toDateString(),
            ])],
        ]))->assertSessionHasErrors('timelines.0.planned_end_date');

        // Hanya mengisi tanggal mulai tanpa tanggal selesai ditolak.
        $this->actingAs($user)->put(route('approvals.update', $approval), array_merge($base, [
            'timelines' => [array_merge($base['timelines'][0], [
                'planned_start_date' => now()->addDays(2)->toDateString(),
                'planned_end_date' => '',
            ])],
        ]))->assertSessionHasErrors('timelines.0.planned_end_date');

        $this->assertSame(0, $approval->timelines()->count());
    }

    public function test_status_tahap_diperbarui_dari_halaman_detail(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $admin = $this->userWith(['manage_complaint_reports', 'manage_approval_timelines']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Server ruang rekam medis lambat.',
        ]);

        $approval = Approval::firstOrFail();
        $timeline = $approval->timelines()->create([
            'stage_name' => 'Analisa',
            'sequence' => 1,
            'status' => ApprovalTimeline::STATUS_PENDING,
        ]);

        // Admin (manage_approval_timelines): melihat Tindak Lanjut + Status Tahap.
        $this->actingAs($admin)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Status Tahap')
            ->assertSee('Tindak Lanjut');

        $this->actingAs($admin)
            ->post(route('approvals.timelines.status', [$approval, $timeline]), ['status' => ApprovalTimeline::STATUS_DONE])
            ->assertRedirect(route('approvals.show', $approval));

        $this->assertSame(ApprovalTimeline::STATUS_DONE, $timeline->refresh()->status);
    }

    public function test_pemilik_keluhan_tidak_bisa_mengelola_timeline(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Jaringan ruang tunggu putus.',
        ]);

        $approval = Approval::firstOrFail();
        $timeline = $approval->timelines()->create([
            'stage_name' => 'Analisa',
            'sequence' => 1,
            'status' => ApprovalTimeline::STATUS_PENDING,
        ]);

        // Pemilik keluhan hanya membaca: tanpa tombol Tindak Lanjut/Status Tahap.
        $this->actingAs($owner)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Timeline Tindak Lanjut')
            ->assertSee('Analisa')
            ->assertDontSee('Status Tahap')
            ->assertDontSee(route('approvals.edit', $approval));

        // Dan ditolak (403) bila memaksa akses.
        $this->actingAs($owner)->get(route('approvals.edit', $approval))->assertForbidden();
        $this->actingAs($owner)
            ->post(route('approvals.timelines.status', [$approval, $timeline]), ['status' => ApprovalTimeline::STATUS_DONE])
            ->assertForbidden();

        $this->assertSame(ApprovalTimeline::STATUS_PENDING, $timeline->refresh()->status);
    }

    public function test_status_tahap_tidak_bisa_diubah_pengguna_lain(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $other = $this->userWith(['manage_approvals']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Jaringan ruang tunggu putus.',
        ]);

        $approval = Approval::firstOrFail();
        $timeline = $approval->timelines()->create([
            'stage_name' => 'Analisa',
            'sequence' => 1,
            'status' => ApprovalTimeline::STATUS_PENDING,
        ]);

        $this->actingAs($other)
            ->post(route('approvals.timelines.status', [$approval, $timeline]), ['status' => ApprovalTimeline::STATUS_DONE])
            ->assertForbidden();

        $this->assertSame(ApprovalTimeline::STATUS_PENDING, $timeline->refresh()->status);
    }

    public function test_aksi_tersedia_hanya_untuk_admin_pemegang_decide_approvals(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $admin = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi kasir error.',
        ]);

        $approval = Approval::firstOrFail();

        // Pemilik tidak melihat Aksi Tersedia dan tidak bisa menjalankan aksi status.
        $this->actingAs($owner)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertDontSee('Aksi Tersedia');

        $this->actingAs($owner)
            ->post(route('approvals.status', $approval), ['status' => Approval::STATUS_IMPLEMENTATION])
            ->assertForbidden();
        $this->actingAs($owner)
            ->post(route('approvals.implementation', $approval))
            ->assertForbidden();
        $this->actingAs($owner)
            ->post(route('approvals.reject', $approval))
            ->assertForbidden();
        $this->actingAs($owner)
            ->post(route('approvals.go-live', $approval))
            ->assertForbidden();

        // Admin melihat form ubah status berisi semua status.
        $this->actingAs($admin)->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Aksi Tersedia')
            ->assertSee('Ubah Status')
            ->assertSee('Simpan Status');

        foreach (Approval::STATUS_LABELS as $label) {
            $this->actingAs($admin)->get(route('approvals.show', $approval))->assertSee($label);
        }
    }

    public function test_admin_dapat_mengubah_approval_ke_semua_status(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $admin = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi kasir error.',
        ]);

        $approval = Approval::firstOrFail();
        $service = app(ApprovalService::class);

        // Bebas berpindah status, termasuk membuka kembali status final.
        foreach ([
            Approval::STATUS_DRAFT,
            Approval::STATUS_REVIEW,
            Approval::STATUS_REVISION,
            Approval::STATUS_APPROVED,
            Approval::STATUS_IMPLEMENTATION,
            Approval::STATUS_GO_LIVE,
            Approval::STATUS_REJECTED,
            Approval::STATUS_SUBMITTED,
        ] as $status) {
            $this->actingAs($admin)
                ->post(route('approvals.status', $approval), ['status' => $status, 'note' => 'Ubah ke '.$status])
                ->assertRedirect(route('approvals.show', $approval));

            $approval->refresh();
            $this->assertSame($status, $approval->status);
        }

        // go_live_at diisi saat Go Live dan dikosongkan saat keluar dari Go Live.
        $service->setStatus($approval, Approval::STATUS_GO_LIVE, $admin);
        $this->assertNotNull($approval->refresh()->go_live_at);

        $service->setStatus($approval, Approval::STATUS_IMPLEMENTATION, $admin);
        $this->assertNull($approval->refresh()->go_live_at);

        // Perubahan status tercatat di riwayat aksi.
        $this->assertDatabaseHas('approval_histories', [
            'approval_id' => $approval->id,
            'action' => 'status',
            'to_status' => Approval::STATUS_IMPLEMENTATION,
        ]);
    }

    public function test_ubah_status_menolak_status_tidak_valid(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'manage_approvals']);
        $admin = $this->userWith(['manage_complaint_reports', 'decide_approvals']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi kasir error.',
        ]);

        $approval = Approval::firstOrFail();

        $this->actingAs($admin)
            ->post(route('approvals.status', $approval), ['status' => 'tidak-ada'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Approval::STATUS_SUBMITTED, $approval->refresh()->status);
    }

    public function test_tanpa_permission_approval_ditolak(): void
    {
        $category = $this->category();
        $owner = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan tanpa akses.',
        ]);

        $approval = Approval::firstOrFail();
        $outsider = $this->userWith([]);

        $this->actingAs($outsider)->get(route('approvals.show', $approval))->assertForbidden();
        $this->actingAs($outsider)->get(route('report-complaints.index'))->assertForbidden();
    }

    public function test_detail_pelaporan_diarahkan_ke_detail_gabungan(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Monitor ruang pendaftaran mati.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();

        // Pemilik dengan permission pelaporan saja tetap bisa membuka detail gabungan.
        $this->actingAs($owner)
            ->get(route('complaint-reports.show', $report))
            ->assertRedirect(route('approvals.show', $approval));

        $this->actingAs($owner)->get(route('approvals.show', $approval))->assertOk();
    }

    public function test_pembaca_report_diarahkan_ke_detail_gabungan(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $reader = $this->userWith(['view_all_complaint_reports']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Mouse ruang casemix rusak.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();

        $this->actingAs($reader)
            ->get(route('report-complaints.show', $report))
            ->assertRedirect(route('approvals.show', $approval));

        $this->actingAs($reader)
            ->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Detail Pelaporan &amp; Persetujuan', false)
            ->assertSee('Mouse ruang casemix rusak.');
    }

    public function test_detail_gabungan_menampilkan_keluhan_lampiran_dan_timeline(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi pendaftaran error saat jam sibuk.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();

        $report->attachments()->create([
            'file_path' => 'attachments/bukti-error.png',
            'file_name' => 'bukti-error.png',
            'mime_type' => 'image/png',
            'file_size' => 2048,
        ]);

        $approval->timelines()->create([
            'stage_name' => 'Analisa awal',
            'sequence' => 1,
            'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            'note_type' => 'alert',
            'note' => 'Perlu pengecekan log server.',
        ]);

        $this->actingAs($owner)
            ->get(route('approvals.show', $approval))
            ->assertOk()
            ->assertSee('Daftar Keluhan')
            ->assertSee('Aplikasi pendaftaran error saat jam sibuk.')
            ->assertSee('Lampiran (1)')
            ->assertSee('bukti-error.png')
            ->assertSee('Timeline Tindak Lanjut')
            ->assertSee('Analisa awal')
            ->assertSee('Perlu pengecekan log server.')
            ->assertSee('Tindak Lanjut');
    }

    public function test_detail_pelaporan_tanpa_approval_tetap_tampil(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $report = ComplaintReport::create([
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Pelaporan lama tanpa approval.',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertSee('Pelaporan lama tanpa approval.')
            // Kartu timeline tetap ada, dengan pesan kosong karena belum ada approval.
            ->assertSee('Timeline Tindak Lanjut')
            ->assertSee('Belum ada timeline.');
    }

    public function test_detail_pelaporan_menampilkan_timeline_tindak_lanjut(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        // Pengguna dengan izin pelaporan tetapi bukan pemilik: halaman detail
        // pelaporan dirender apa adanya (tidak diarahkan ke detail approval).
        $viewer = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Server ruang rekam medis lambat.',
        ]);

        $report = ComplaintReport::firstOrFail();
        $approval = Approval::firstOrFail();

        $approval->timelines()->create([
            'stage_name' => 'Analisa awal',
            'sequence' => 1,
            'status' => ApprovalTimeline::STATUS_IN_PROGRESS,
            'note_type' => 'fundamental',
            'note' => 'Pengecekan beban server.',
            'planned_date' => '2026-07-10',
        ]);

        $this->actingAs($viewer)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertSee('Timeline Tindak Lanjut')
            ->assertSee('Analisa awal')
            ->assertSee('Pengecekan beban server.')
            // Read-only: form ubah status tahap tidak ditampilkan di halaman ini.
            ->assertDontSee('Status Tahap');
    }
}
