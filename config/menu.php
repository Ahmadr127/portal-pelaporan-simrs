<?php

/*
|--------------------------------------------------------------------------
| Menu Sidebar
|--------------------------------------------------------------------------
|
| Struktur menu sidebar berbasis konfigurasi.
| Setiap grup punya 'title' + 'menus'.
| Item menu bisa berupa:
|   - Link tunggal  : 'permission' (string) + 'route' + 'route_pattern' + 'icon'
|   - Dropdown      : 'permissions' (array) + 'children' (array link tunggal)
|
| 'route_pattern' dipakai untuk menentukan status aktif (request()->routeIs).
| Ikon memakai Font Awesome tanpa prefix, contoh: 'fa-tachometer-alt'.
|
*/

return [
    [
        'title' => 'Menu Utama',
        'menus' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-fill',
                'route' => 'dashboard',
                'route_pattern' => 'dashboard',
                'permission' => 'view_dashboard',
            ],
        ],
    ],
    [
        'title' => 'Pengaturan',
        'menus' => [
          
        ],
    ],
    [
        'title' => 'Approval',
        'menus' => [
            [
                'label' => 'Pengajuan Approval',
                'icon' => 'bi-check2-square',
                'route' => 'approvals.index',
                'route_pattern' => 'approvals.*',
                'permission' => 'manage_approvals',
            ],
            [
                'label' => 'Semua Approval',
                'icon' => 'bi-clipboard-check',
                'route' => 'approvals-all.index',
                'route_pattern' => 'approvals-all.*',
                'permissions' => ['view_all_approvals', 'review_approvals', 'approve_approvals'],
            ],
        ],
    ],
    [
        'title' => 'Pelaporan',
        'menus' => [
            [
                'label' => 'Pelaporan Keluhan',
                'icon' => 'bi-clipboard2-pulse-fill',
                'route' => 'complaint-reports.index',
                'route_pattern' => 'complaint-reports.*',
                'permission' => 'manage_complaint_reports',
            ],
            [
                'label' => 'Report Pelaporan',
                'icon' => 'bi-file-earmark-bar-graph-fill',
                'route' => 'report-complaints.index',
                'route_pattern' => 'report-complaints.*',
                'permission' => 'view_all_complaint_reports',
            ],
            [
                'label' => 'Kategori Keluhan',
                'icon' => 'bi-tags-fill',
                'route' => 'complaint-categories.index',
                'route_pattern' => 'complaint-categories.*',
                'permission' => 'manage_complaint_categories',
            ],
        ],
    ],
    [
        'title' => 'Pengaturan',
        'menus' => [
            [
                'label' => 'Unit (db_user)',
                'icon' => 'bi-buildings-fill',
                'route' => 'units.index',
                'route_pattern' => 'units.*',
                'permission' => 'manage_users',
            ],
              [
                'label' => 'Pengguna (db_user)',
                'icon' => 'bi-people-fill',
                'route' => 'directory-users.index',
                'route_pattern' => 'directory-users.*',
                'permission' => 'manage_users',
            ],
            [
                'label' => 'Akses Pengguna',
                'icon' => 'bi-person-fill-gear',
                'route' => 'users.index',
                'route_pattern' => 'users.*',
                'permission' => 'manage_users',
            ],
            [
                'label' => 'Roles',
                'icon' => 'bi-person-fill-check',
                'route' => 'roles.index',
                'route_pattern' => 'roles.*',
                'permission' => 'manage_roles',
            ],
            [
                'label' => 'Audit Log',
                'icon' => 'bi-clock-history',
                'route' => 'activity-logs.index',
                'route_pattern' => 'activity-logs.*',
                'permission' => 'view_activity_logs',
            ],
        ],
    ],
    
];
