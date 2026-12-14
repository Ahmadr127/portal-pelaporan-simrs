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
use App\Http\Controllers\ApprovalController;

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

    // Pelaporan keluhan
    Route::middleware('permission:manage_complaint_reports')->group(function () {
        Route::resource('complaint-reports', ComplaintReportController::class);
    });

    // Approval (pengajuan + timeline sampai Go Live)
    Route::middleware('permission:manage_approvals')->group(function () {
        Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('approvals/create', [ApprovalController::class, 'create'])->name('approvals.create');
        Route::post('approvals', [ApprovalController::class, 'store'])->name('approvals.store');
        Route::get('approvals/{approval}/edit', [ApprovalController::class, 'edit'])->name('approvals.edit');
        Route::put('approvals/{approval}', [ApprovalController::class, 'update'])->name('approvals.update');
        Route::delete('approvals/{approval}', [ApprovalController::class, 'destroy'])->name('approvals.destroy');
        Route::post('approvals/{approval}/submit', [ApprovalController::class, 'submit'])->name('approvals.submit');
        Route::post('approvals/{approval}/implementation', [ApprovalController::class, 'implementation'])->name('approvals.implementation');
    });

    // Semua approval (reviewer/approver) — daftar lintas pengguna
    Route::middleware('permission:view_all_approvals|review_approvals|approve_approvals')->group(function () {
        Route::get('approvals-all', [ApprovalController::class, 'all'])->name('approvals-all.index');
    });

    // Detail approval: boleh dibuka pemegang permission approval mana pun
    Route::middleware('permission:manage_approvals|view_all_approvals|review_approvals|approve_approvals')->group(function () {
        Route::get('approvals/{approval}', [ApprovalController::class, 'show'])->name('approvals.show');
    });
    // Aksi transisi status approval
    Route::middleware('permission:review_approvals')->group(function () {
        Route::post('approvals/{approval}/review', [ApprovalController::class, 'review'])->name('approvals.review');
    });

    Route::middleware('permission:approve_approvals')->group(function () {
        Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
        Route::post('approvals/{approval}/revision', [ApprovalController::class, 'revision'])->name('approvals.revision');
        Route::post('approvals/{approval}/go-live', [ApprovalController::class, 'goLive'])->name('approvals.go-live');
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
