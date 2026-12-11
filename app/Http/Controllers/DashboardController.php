<?php

namespace App\Http\Controllers;

use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index()
    {
        $user = Auth::user();

        $stats = [
            ['label' => 'Pengguna', 'value' => User::count(), 'icon' => 'bi-people-fill', 'color' => 'bg-sp-primary'],
            ['label' => 'Roles', 'value' => Role::count(), 'icon' => 'bi-person-fill-check', 'color' => 'bg-blue-500'],
            ['label' => 'Permissions', 'value' => Permission::count(), 'icon' => 'bi-key-fill', 'color' => 'bg-purple-500'],
            ['label' => 'Total Pelaporan', 'value' => ComplaintReport::count(), 'icon' => 'bi-clipboard2-pulse-fill', 'color' => 'bg-emerald-500'],
        ];

        // Jumlah pelaporan per unit
        $reportsPerUnit = ComplaintReport::select('unit_name', DB::raw('count(*) as total'))
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $unitChartLabels = $reportsPerUnit->map(fn ($r) => $r->unit_name ?: 'Tanpa Unit')->values()->all();
        $unitChartData = $reportsPerUnit->map(fn ($r) => (int) $r->total)->values()->all();

        // Recent pelaporan per unit per bulan (bulan ini & 2 bulan sebelumnya, per unit)
        $recentPerUnitMonth = ComplaintReport::select(
                DB::raw("to_char(created_at, 'YYYY-MM') as bulan"),
                'unit_name',
                DB::raw('count(*) as total')
            )
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(2))
            ->groupBy('bulan', 'unit_name')
            ->orderByDesc('bulan')
            ->orderByDesc('total')
            ->get();

        $recentReports = ComplaintReport::with(['creator', 'category', 'items.category'])
            ->latest()
            ->limit(10)
            ->get();

        $dbUnitCount = 0;
        try {
            $dbUnitCount = $this->dbUsers->units()->count();
        } catch (Throwable) {
            $dbUnitCount = 0;
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'unitChartLabels',
            'unitChartData',
            'recentPerUnitMonth',
            'recentReports',
            'dbUnitCount'
        ));
    }
}
