<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UnitDirectoryController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DirectoryUserController;
use App\Http\Controllers\ComplaintCategoryController;
use App\Http\Controllers\ComplaintReportController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\TimelineCategoryController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will be
| assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect('/login');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Profile routes
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile.index');

    // User Management routes (profil akses lokal)
    Route::middleware('permission:manage_users')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'edit', 'update']);

        // CRUD penuh pengguna db_user (sumber kebenaran).
        Route::get('directory-users', [DirectoryUserController::class, 'index'])->name('directory-users.index');
        Route::get('directory-users/create', [DirectoryUserController::class, 'create'])->name('directory-users.create');
        Route::post('directory-users', [DirectoryUserController::class, 'store'])->name('directory-users.store');
        Route::get('directory-users/{directoryUser}', [DirectoryUserController::class, 'show'])->name('directory-users.show')->whereNumber('directoryUser');
        Route::get('directory-users/{directoryUser}/edit', [DirectoryUserController::class, 'edit'])->name('directory-users.edit')->whereNumber('directoryUser');
        Route::put('directory-users/{directoryUser}', [DirectoryUserController::class, 'update'])->name('directory-users.update')->whereNumber('directoryUser');
        Route::delete('directory-users/{directoryUser}', [DirectoryUserController::class, 'destroy'])->name('directory-users.destroy')->whereNumber('directoryUser');
    });

    // Audit Log routes
    Route::middleware('permission:view_activity_logs')->group(function () {
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
        Route::get('activity-logs/subject/{type}/{id}', [ActivityLogController::class, 'forSubject'])->name('activity-logs.subject');
    });

    // Role Management routes
    Route::middleware('permission:manage_roles')->group(function () {
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    // Permission Management routes
    // Dihapus: permission dikelola lewat matriks di halaman Roles.

    // Unit (read-only, sumber: db_user.units)
    Route::middleware('permission:manage_users')->group(function () {
        Route::get('units', [UnitDirectoryController::class, 'index'])->name('units.index');
        Route::get('units/{unit}', [UnitDirectoryController::class, 'show'])->name('units.show')->whereNumber('unit');
    });

    // Kategori keluhan (dinamis)
    Route::middleware('permission:manage_complaint_categories')->group(function () {
        Route::resource('complaint-categories', ComplaintCategoryController::class)->except(['show']);
    });

    // Pelaporan keluhan (CRUD milik sendiri; tanpa timeline).
    Route::middleware('permission:manage_complaint_reports')->group(function () {
        Route::resource('complaint-reports', ComplaintReportController::class)->except(['show']);
    });

    // Detail pelaporan: pemilik pelaporan, pembaca seluruh pelaporan, atau admin pemutus status.
    Route::middleware('permission:manage_complaint_reports|view_all_complaint_reports|decide_complaint_reports')->group(function () {
        Route::get('complaint-reports/{complaintReport}', [ComplaintReportController::class, 'show'])
            ->name('complaint-reports.show')
            ->whereNumber('complaintReport');
    });

    // Ubah status pelaporan (In Progress / Reject / Selesai) + catatan opsional: khusus admin.
    Route::middleware('permission:decide_complaint_reports')->group(function () {
        Route::post('complaint-reports/{complaintReport}/status', [ComplaintReportController::class, 'updateStatus'])
            ->name('complaint-reports.status')
            ->whereNumber('complaintReport');
    });

    // Timeline mandiri sistem/fitur + tahapan dinamis (khusus admin).
    Route::middleware('permission:manage_timelines')->group(function () {
        Route::post('timelines/{timeline}/stages/{stage}/status', [TimelineController::class, 'updateStageStatus'])
            ->name('timelines.stages.status')
            ->whereNumber(['timeline', 'stage']);
        Route::resource('timelines', TimelineController::class);
    });

    // Kategori timeline (master data).
    Route::middleware('permission:manage_timeline_categories')->group(function () {
        Route::resource('timeline-categories', TimelineCategoryController::class)->except(['show']);
    });

    // Report semua pelaporan (read-only untuk pemegang permission report)
    Route::middleware('permission:view_all_complaint_reports')->group(function () {
        Route::get('report-complaints/export/excel', [ComplaintReportController::class, 'exportExcel'])
            ->name('report-complaints.export.excel');
        Route::get('report-complaints/export/pdf', [ComplaintReportController::class, 'exportPdf'])
            ->name('report-complaints.export.pdf');
        Route::get('report-complaints', [ComplaintReportController::class, 'report'])->name('report-complaints.index');
        Route::get('report-complaints/{complaintReport}', [ComplaintReportController::class, 'show'])
            ->name('report-complaints.show')
            ->whereNumber('complaintReport');
    });

});
