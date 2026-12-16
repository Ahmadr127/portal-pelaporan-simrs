<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'manage_roles', 'display_name' => 'Kelola Roles', 'description' => 'Mengelola roles dan permissions'],
            ['name' => 'view_dashboard', 'display_name' => 'Lihat Dashboard', 'description' => 'Melihat halaman dashboard'],
            ['name' => 'manage_users', 'display_name' => 'Kelola Users', 'description' => 'Mengelola pengguna db_user dan akses aplikasi'],
            ['name' => 'view_activity_logs', 'display_name' => 'Lihat Audit Log', 'description' => 'Melihat audit log'],
            ['name' => 'manage_complaint_reports', 'display_name' => 'Kelola Pelaporan', 'description' => 'Membuat dan mengelola pelaporan keluhan'],
            ['name' => 'manage_complaint_categories', 'display_name' => 'Kelola Kategori Keluhan', 'description' => 'Mengelola kategori keluhan dinamis'],
            ['name' => 'view_all_complaint_reports', 'display_name' => 'Lihat Semua Pelaporan', 'description' => 'Melihat seluruh pelaporan keluhan dari semua pengguna'],
            ['name' => 'decide_complaint_reports', 'display_name' => 'Putuskan Pelaporan', 'description' => 'Mengubah status pelaporan keluhan (In Progress, Reject, Selesai) beserta catatan (khusus admin)'],
            ['name' => 'manage_timelines', 'display_name' => 'Kelola Timeline', 'description' => 'Mengelola timeline sistem/fitur beserta tahapan dan status tahap'],
            ['name' => 'manage_timeline_categories', 'display_name' => 'Kelola Kategori Timeline', 'description' => 'Mengelola kategori timeline dinamis'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['name' => $permission['name']], $permission);
        }

        $adminRole = Role::query()->updateOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'description' => 'Role dengan akses penuh ke sistem']
        );

        $userRole = Role::query()->updateOrCreate(
            ['name' => 'user'],
            ['display_name' => 'Pengguna', 'description' => 'Role untuk pengguna umum']
        );

        $adminRole->permissions()->sync(Permission::all());
        $userRole->permissions()->sync(
            Permission::whereIn('name', ['view_dashboard', 'manage_complaint_reports'])->get()
        );
    }
}
