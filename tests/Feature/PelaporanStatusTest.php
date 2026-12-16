<?php

namespace Tests\Feature;

use App\Models\ComplaintCategory;
use App\Models\ComplaintReport;
use App\Models\ComplaintReportStatusHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur pelaporan keluhan tanpa approval:
 * form pengajuan -> status awal Baru / Diajukan -> admin ubah status + catatan opsional.
 */
class PelaporanStatusTest extends TestCase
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

    private function category(string $name = 'Hardware'): ComplaintCategory
    {
        return ComplaintCategory::firstOrCreate(
            ['name' => $name],
            ['description' => 'Kategori uji', 'is_active' => true]
        );
    }

    private function makeReport(User $owner, array $attributes = []): ComplaintReport
    {
        $category = $this->category($attributes['kategori_keluhan'] ?? 'Hardware');

        $report = ComplaintReport::create(array_merge([
            'unit_id' => 23,
            'unit_name' => 'Instalasi Farmasi',
            'category_id' => $category->id,
            'kategori_keluhan' => $category->name,
            'keluhan' => 'Printer kasir tidak bisa mencetak.',
            'created_by' => $owner->id,
            'status' => ComplaintReport::STATUS_SUBMITTED,
        ], $attributes));

        $report->items()->create([
            'category_id' => $category->id,
            'kategori_keluhan' => $category->name,
            'keluhan' => $report->keluhan,
        ]);

        return $report;
    }

    public function test_pengajuan_pelaporan_menyimpan_status_awal_riwayat_dan_harapan_solusi(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $response = $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Printer kasir error saat cetak resep.',
            'harapan_solusi' => 'Printer segera diperbaiki atau diganti.',
        ]);

        $response->assertRedirect(route('complaint-reports.index'));
        $response->assertSessionHas('success');

        $report = ComplaintReport::firstOrFail();
        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $report->status);
        $this->assertSame('Printer segera diperbaiki atau diganti.', $report->harapan_solusi);
        $this->assertSame($user->id, $report->created_by);

        $history = ComplaintReportStatusHistory::firstOrFail();
        $this->assertSame($report->id, $history->complaint_report_id);
        $this->assertSame('submit', $history->action);
        $this->assertNull($history->from_status);
        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $history->to_status);
        $this->assertSame($user->id, $history->actor_id);
    }

    public function test_pengajuan_tanpa_harapan_solusi_tetap_berhasil(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);
        $category = $this->category();

        $this->actingAs($user)->post(route('complaint-reports.store'), [
            'unit_id' => 23,
            'category_id' => $category->id,
            'keluhan' => 'Jaringan lambat di ruang pendaftaran.',
        ])->assertRedirect(route('complaint-reports.index'));

        $report = ComplaintReport::firstOrFail();
        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $report->status);
        $this->assertNull($report->harapan_solusi);
    }

    public function test_admin_dapat_mengubah_status_dengan_catatan_dan_riwayat(): void
    {
        $admin = $this->userWith(['manage_complaint_reports', 'decide_complaint_reports', 'view_all_complaint_reports']);
        $owner = $this->userWith(['manage_complaint_reports']);
        $report = $this->makeReport($owner);

        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_IN_PROGRESS,
                'note' => 'Sedang dicek oleh tim IT.',
            ])
            ->assertRedirect(route('complaint-reports.show', $report))
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame(ComplaintReport::STATUS_IN_PROGRESS, $report->status);

        $history = $report->statusHistories()->firstOrFail();
        $this->assertSame('status', $history->action);
        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $history->from_status);
        $this->assertSame(ComplaintReport::STATUS_IN_PROGRESS, $history->to_status);
        $this->assertSame('Sedang dicek oleh tim IT.', $history->note);
        $this->assertSame($admin->id, $history->actor_id);

        // Catatan opsional: perubahan kedua tanpa catatan tetap tercatat.
        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_SELESAI,
            ])
            ->assertRedirect(route('complaint-reports.show', $report));

        $report->refresh();
        $this->assertSame(ComplaintReport::STATUS_SELESAI, $report->status);
        $this->assertSame(2, $report->statusHistories()->count());

        $latest = $report->statusHistories()->firstOrFail();
        $this->assertSame(ComplaintReport::STATUS_IN_PROGRESS, $latest->from_status);
        $this->assertSame(ComplaintReport::STATUS_SELESAI, $latest->to_status);
        $this->assertNull($latest->note);
    }

    public function test_perubahan_ke_status_yang_sama_tidak_menulis_riwayat_ganda(): void
    {
        $admin = $this->userWith(['decide_complaint_reports']);
        $owner = $this->userWith(['manage_complaint_reports']);
        $report = $this->makeReport($owner, ['status' => ComplaintReport::STATUS_REJECTED]);

        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_REJECTED,
                'note' => 'Catatan ganda.',
            ])
            ->assertRedirect(route('complaint-reports.show', $report))
            ->assertSessionHas('success');

        $this->assertSame(ComplaintReport::STATUS_REJECTED, $report->refresh()->status);
        $this->assertSame(0, $report->statusHistories()->count());
    }

    public function test_status_tujuan_hanya_in_progress_reject_selesai(): void
    {
        $admin = $this->userWith(['decide_complaint_reports']);
        $report = $this->makeReport($admin);

        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_SUBMITTED,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => 'tidak-ada',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_SELESAI,
                'note' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('note');

        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $report->refresh()->status);
        $this->assertSame(0, $report->statusHistories()->count());
    }

    public function test_permission_ubah_status_hanya_untuk_pemegang_decide_complaint_reports(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $viewer = $this->userWith(['view_all_complaint_reports']);
        $report = $this->makeReport($owner);

        $this->actingAs($owner)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_IN_PROGRESS,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('complaint-reports.status', $report), [
                'status' => ComplaintReport::STATUS_IN_PROGRESS,
            ])
            ->assertForbidden();

        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $report->refresh()->status);
        $this->assertSame(0, $report->statusHistories()->count());
    }

    public function test_detail_pelaporan_guard_kepemilikan_dan_hak_akses(): void
    {
        $owner = $this->userWith(['manage_complaint_reports']);
        $other = $this->userWith(['manage_complaint_reports']);
        $viewer = $this->userWith(['view_all_complaint_reports']);
        $admin = $this->userWith(['decide_complaint_reports']);

        $report = $this->makeReport($owner, [
            'harapan_solusi' => 'Harapan yang diisi pelapor.',
        ]);

        $this->actingAs($owner)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertSee('Detail Pelaporan')
            ->assertSee('Harapan yang diisi pelapor.')
            ->assertSee('Status Pelaporan')
            ->assertSee('Riwayat Status')
            ->assertSee('Belum ada riwayat status.')
            ->assertDontSee('Ubah Status');

        $this->actingAs($other)
            ->get(route('complaint-reports.show', $report))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertDontSee('Ubah Status');

        $this->actingAs($viewer)
            ->get(route('report-complaints.show', $report))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertSee('Ubah Status')
            ->assertSee('Simpan Status');
    }

    public function test_detail_menampilkan_riwayat_status_dan_catatan(): void
    {
        $admin = $this->userWith(['decide_complaint_reports']);
        $owner = $this->userWith(['manage_complaint_reports']);
        $report = $this->makeReport($owner);

        ComplaintReportStatusHistory::create([
            'complaint_report_id' => $report->id,
            'action' => 'submit',
            'from_status' => null,
            'to_status' => ComplaintReport::STATUS_SUBMITTED,
            'note' => null,
            'actor_id' => $owner->id,
        ]);

        $this->actingAs($admin)->post(route('complaint-reports.status', $report), [
            'status' => ComplaintReport::STATUS_REJECTED,
            'note' => 'Bukan kewenangan tim IT.',
        ]);

        $this->actingAs($admin)
            ->get(route('complaint-reports.show', $report))
            ->assertOk()
            ->assertSee('Bukan kewenangan tim IT.')
            ->assertSee('Reject')
            ->assertSee('Baru / Diajukan')
            ->assertSee('Diajukan')
            ->assertSee('Status Diubah');
    }

    public function test_halaman_pelaporan_tidak_lagi_menampilkan_kolom_approval(): void
    {
        $owner = $this->userWith(['manage_complaint_reports', 'view_all_complaint_reports']);
        $report = $this->makeReport($owner, [
            'keluhan' => 'Keluhan tampil di tabel pelaporan.',
            'status' => ComplaintReport::STATUS_IN_PROGRESS,
        ]);

        ComplaintReportStatusHistory::create([
            'complaint_report_id' => $report->id,
            'action' => 'status',
            'from_status' => ComplaintReport::STATUS_SUBMITTED,
            'to_status' => ComplaintReport::STATUS_IN_PROGRESS,
            'note' => 'Catatan terakhir untuk tabel.',
            'actor_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('complaint-reports.index'))
            ->assertOk()
            ->assertSee('Keluhan tampil di tabel pelaporan.')
            ->assertSee('In Progress')
            ->assertSee('Catatan terakhir untuk tabel.')
            ->assertDontSee('Status Approval')
            ->assertDontSee('Tahap & Progres')
            ->assertDontSee('Target Go Live')
            ->assertDontSee('Persetujuan')
            ->assertDontSee('approvals');

        $this->actingAs($owner)
            ->get(route('report-complaints.index'))
            ->assertOk()
            ->assertSee('Keluhan tampil di tabel pelaporan.')
            ->assertSee('In Progress')
            ->assertSee('Catatan terakhir untuk tabel.')
            ->assertDontSee('Status Approval')
            ->assertDontSee('Tahap & Progres')
            ->assertDontSee('Target Go Live')
            ->assertDontSee('Persetujuan')
            ->assertDontSee('approvals');
    }

    public function test_form_pelaporan_memuat_field_harapan_solusi(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($user)
            ->get(route('complaint-reports.create'))
            ->assertOk()
            ->assertSee('Harapan / Solusi')
            ->assertSee('name="harapan_solusi"', false)
            ->assertDontSee('approval');
    }

    public function test_edit_pelaporan_dapat_memperbarui_harapan_solusi(): void
    {
        $admin = $this->userWith(['manage_complaint_reports']);
        $report = $this->makeReport($admin, ['harapan_solusi' => 'Harapan lama.']);
        $category = $this->category();

        $this->actingAs($admin)
            ->get(route('complaint-reports.edit', $report))
            ->assertOk()
            ->assertSee('Harapan / Solusi')
            ->assertSee('Harapan lama.');

        $this->actingAs($admin)
            ->put(route('complaint-reports.update', $report), [
                'unit_id' => 23,
                'category_id' => $category->id,
                'keluhan' => 'Keluhan diperbarui.',
                'harapan_solusi' => 'Harapan baru yang diperbarui.',
            ])
            ->assertRedirect(route('complaint-reports.index'));

        $report->refresh();
        $this->assertSame('Keluhan diperbarui.', $report->keluhan);
        $this->assertSame('Harapan baru yang diperbarui.', $report->harapan_solusi);
        $this->assertSame(ComplaintReport::STATUS_SUBMITTED, $report->status);
    }
}
