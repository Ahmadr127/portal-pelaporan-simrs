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
            ['name' => 'manage_approvals', 'display_name' => 'Kelola Approval', 'description' => 'Membuat dan mengubah pengajuan approval beserta timeline'],
            ['name' => 'review_approvals', 'display_name' => 'Review Approval', 'description' => 'Melakukan review pengajuan approval'],
            ['name' => 'approve_approvals', 'display_name' => 'Setujui Approval', 'description' => 'Menyetujui, menolak, atau meminta revisi pengajuan approval'],
            ['name' => 'view_all_approvals', 'display_name' => 'Lihat Semua Approval', 'description' => 'Melihat seluruh pengajuan approval dari semua pengguna'],
            ['name' => 'manage_approval_timelines', 'display_name' => 'Kelola Timeline Approval', 'description' => 'Mengelola timeline tindak lanjut dan status tahap approval (khusus admin)'],
            ['name' => 'decide_approvals', 'display_name' => 'Putuskan Approval', 'description' => 'Menjalankan aksi Implementasi, Tolak, dan Selesai/Go Live pada approval (khusus admin)'],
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

        $adminRole->permissions()->syncWithoutDetaching(Permission::all());
        $userRole->permissions()->syncWithoutDetaching(
            Permission::whereIn('name', ['view_dashboard', 'manage_complaint_reports', 'manage_approvals'])->get()
        );
    }
}
