<?php

use App\Http\Controllers\DashboardController;
use App\Models\Approval;
use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$previewViews = storage_path('framework/views-preview');
if (! is_dir($previewViews)) {
    mkdir($previewViews, 0777, true);
}
config(['view.compiled' => $previewViews]);

DB::beginTransaction();

try {
    $role = Role::create(['name' => 'dash-preview-'.uniqid(), 'display_name' => 'Dash Preview', 'is_active' => true]);
    foreach (['manage_complaint_reports', 'view_all_approvals'] as $name) {
        $perm = Permission::firstOrCreate(['name' => $name], ['display_name' => $name, 'description' => $name]);
        $role->permissions()->attach($perm->id);
    }

    $user = User::create([
        'name' => 'Administrator',
        'username' => 'preview'.uniqid(),
        'email' => uniqid().'@preview.test',
        'password' => bcrypt('password'),
        'role_id' => $role->id,
        'is_active' => true,
    ]);

    $report = ComplaintReport::create([
        'unit_id' => 23,
        'unit_name' => 'Instalasi Farmasi',
        'kategori_keluhan' => 'Hardware',
        'keluhan' => 'Printer kasir error',
        'created_by' => $user->id,
    ]);

    $model = Approval::create([
        'complaint_report_id' => $report->id,
        'title' => 'Printer kasir error',
        'unit_id' => 23,
        'unit_name' => 'Instalasi Farmasi',
        'requester_id' => $user->id,
        'status' => Approval::STATUS_IMPLEMENTATION,
        'priority' => 'medium',
        'target_go_live' => '2026-12-25',
    ]);

    $model->timelines()->create(['sequence' => 1, 'stage_name' => 'Analisa', 'planned_start_date' => '2026-12-01', 'planned_end_date' => '2026-12-05', 'status' => 'done', 'note_type' => 'fundamental']);
    $model->timelines()->create(['sequence' => 2, 'stage_name' => 'Uji Coba', 'planned_date' => '2026-12-15', 'status' => 'in_progress', 'note_type' => 'fundamental']);
    $model->timelines()->create(['sequence' => 3, 'stage_name' => 'Go Live', 'planned_date' => '2026-12-25', 'status' => 'pending', 'note_type' => 'fundamental']);

    Auth::login($user);
    view()->share('errors', new Illuminate\Support\ViewErrorBag);

    $request = Request::create('/dashboard', 'GET', ['year' => 2026, 'gantt_zoom' => 'month', 'gantt_date' => '2026-12-15']);
    $request->setLaravelSession(app('session.store'));
    app()->instance('request', $request);

    $html = app(DashboardController::class)->index($request)->render();

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $css = 'file:///C:/programming/portal-pelaporan-simrs/public/build/'.$manifest['resources/css/app.css']['file'];
    $js = 'file:///C:/programming/portal-pelaporan-simrs/public/build/'.$manifest['resources/js/app.js']['file'];

    $html = preg_replace('#<script[^>]*src="http://\[::1\]:5173/@vite/client"[^>]*></script>#', '', $html);
    $html = preg_replace('#<link[^>]*href="http://\[::1\]:5173/resources/css/app\.css"[^>]*>#', '<link rel="stylesheet" href="'.$css.'">', $html);
    $html = preg_replace('#<script[^>]*src="http://\[::1\]:5173/resources/js/app\.js"[^>]*></script>#', '<script type="module" src="'.$js.'"></script>', $html);

    echo 'cell 96: '.(str_contains($html, 'repeat(31, 96px)') ? 'ya' : 'tidak')."\n";
    echo 'label di dalam sel (Uji Coba): '.(preg_match('#truncate[^>]*>\s*Uji Coba\s*#', $html) ? 'ya' : 'tidak')."\n";
    echo 'label target di dalam sel: '.(preg_match('#truncate[^>]*>\s*25/12/2026\s*#', $html) ? 'ya' : 'tidak')."\n";

    file_put_contents(__DIR__.'/preview_dashboard.html', $html);
} finally {
    DB::rollBack();
}
