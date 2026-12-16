<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelineCategoryTest extends TestCase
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

    public function test_pengguna_tanpa_permission_tidak_dapat_mengakses_kategori_timeline(): void
    {
        $user = $this->userWith(['manage_complaint_reports']);

        $this->actingAs($user)->get(route('timeline-categories.index'))->assertForbidden();
        $this->actingAs($user)->get(route('timeline-categories.create'))->assertForbidden();
        $this->actingAs($user)->post(route('timeline-categories.store'), ['name' => 'X'])->assertForbidden();
    }

    public function test_admin_dapat_menambah_dan_melihat_daftar_kategori_timeline(): void
    {
        $admin = $this->userWith(['manage_timeline_categories']);

        $this->actingAs($admin)
            ->get(route('timeline-categories.create'))
            ->assertOk()
            ->assertSee('Tambah Kategori Timeline');

        $this->actingAs($admin)
            ->post(route('timeline-categories.store'), [
                'name' => 'SIMRS',
                'is_active' => '1',
            ])
            ->assertRedirect(route('timeline-categories.index'))
            ->assertSessionHas('success');

        $category = TimelineCategory::where('name', 'SIMRS')->firstOrFail();
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)
            ->get(route('timeline-categories.index'))
            ->assertOk()
            ->assertSee('SIMRS')
            ->assertSee('Aktif');
    }

    public function test_nama_kategori_wajib_diisi_dan_unik(): void
    {
        $admin = $this->userWith(['manage_timeline_categories']);
        TimelineCategory::create(['name' => 'Jaringan', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('timeline-categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('timeline-categories.store'), ['name' => 'Jaringan'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, TimelineCategory::count());
    }

    public function test_admin_dapat_mengubah_kategori_termasuk_status_aktif(): void
    {
        $admin = $this->userWith(['manage_timeline_categories']);
        $category = TimelineCategory::create(['name' => 'Jaringan', 'is_active' => true]);
        $other = TimelineCategory::create(['name' => 'Hardware', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('timeline-categories.edit', $category))
            ->assertOk()
            ->assertSee('Edit Kategori Timeline')
            ->assertSee('Jaringan');

        // Nama sendiri tetap boleh saat update.
        $this->actingAs($admin)
            ->put(route('timeline-categories.update', $category), [
                'name' => 'Jaringan',
                'is_active' => '0',
            ])
            ->assertRedirect(route('timeline-categories.index'));

        $category->refresh();
        $this->assertSame('Jaringan', $category->name);
        $this->assertFalse($category->is_active);

        // Nama milik kategori lain ditolak.
        $this->actingAs($admin)
            ->put(route('timeline-categories.update', $category), [
                'name' => $other->name,
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_kategori_yang_sudah_dipakai_timeline_tidak_bisa_dihapus(): void
    {
        $admin = $this->userWith(['manage_timeline_categories', 'manage_timelines']);
        $category = TimelineCategory::create(['name' => 'SIMRS', 'is_active' => true]);

        Timeline::create([
            'name' => 'Aplikasi Antrian',
            'timeline_category_id' => $category->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('timeline-categories.index'))
            ->delete(route('timeline-categories.destroy', $category))
            ->assertRedirect(route('timeline-categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('timeline_categories', ['id' => $category->id]);
    }

    public function test_kategori_tanpa_timeline_dapat_dihapus(): void
    {
        $admin = $this->userWith(['manage_timeline_categories']);
        $category = TimelineCategory::create(['name' => 'Sementara', 'is_active' => true]);

        $this->actingAs($admin)
            ->delete(route('timeline-categories.destroy', $category))
            ->assertRedirect(route('timeline-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('timeline_categories', ['id' => $category->id]);
    }
}
