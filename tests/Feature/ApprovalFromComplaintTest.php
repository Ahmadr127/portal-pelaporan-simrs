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

    public function test_alur_keputusan_sampai_go_live(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'review_approvals', 'approve_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Aplikasi sering logout sendiri.',
        ]);

        $approval = Approval::firstOrFail();
        $service = app(ApprovalService::class);

        $service->transition($approval, 'review', $user);
        $this->assertSame(Approval::STATUS_REVIEW, $approval->refresh()->status);

        $service->transition($approval, 'revision', $user, 'Lengkapi kronologi.');
        $this->assertSame(Approval::STATUS_REVISION, $approval->refresh()->status);

        $service->transition($approval, 'submit', $user);
        $service->transition($approval, 'review', $user);
        $service->transition($approval, 'approve', $user);
        $this->assertSame(Approval::STATUS_APPROVED, $approval->refresh()->status);

        $service->transition($approval, 'implementation', $user);
        $this->assertSame(Approval::STATUS_IMPLEMENTATION, $approval->refresh()->status);

        $service->syncTimelines($approval, [
            ['stage_name' => 'Perbaikan', 'status' => ApprovalTimeline::STATUS_DONE, 'note_type' => 'fundamental'],
            ['stage_name' => 'Go Live', 'status' => ApprovalTimeline::STATUS_DONE, 'note_type' => 'fundamental'],
        ]);

        $service->transition($approval, 'go_live', $user);
        $approval->refresh();

        $this->assertSame(Approval::STATUS_GO_LIVE, $approval->status);
        $this->assertNotNull($approval->go_live_at);
        $this->assertGreaterThanOrEqual(6, $approval->histories()->count());
    }

    public function test_go_live_ditolak_tanpa_timeline_selesai(): void
    {
        $user = $this->userWith(['manage_complaint_reports', 'approve_approvals']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Mesin antrian tidak menyala.',
        ]);

        $approval = Approval::firstOrFail();
        $approval->update(['status' => Approval::STATUS_IMPLEMENTATION]);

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

    public function test_pemilik_melihat_approval_sendiri_saja(): void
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

        $this->actingAs($owner)->get(route('approvals.index'))->assertOk();
        $this->actingAs($other)->get(route('approvals.index'))->assertOk();
        $this->actingAs($other)->get(route('approvals.show', $ownApproval))->assertForbidden();
    }

    public function test_reviewer_dan_approver_melihat_semua_approval(): void
    {
        $category = $this->category();
        $owner = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($owner)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Keluhan untuk direview.',
        ]);

        $approval = Approval::firstOrFail();

        foreach (['review_approvals', 'approve_approvals', 'view_all_approvals'] as $permission) {
            $viewer = $this->userWith([$permission]);
            $this->actingAs($viewer)->get(route('approvals-all.index'))->assertOk();
            $this->actingAs($viewer)->get(route('approvals.show', $approval))->assertOk();
        }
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

        $this->actingAs($outsider)->get(route('approvals.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('approvals-all.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('approvals.show', $approval))->assertForbidden();
    }
}
