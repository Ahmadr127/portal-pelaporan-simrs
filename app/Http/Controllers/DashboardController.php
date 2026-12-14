<?php

namespace App\Http\Controllers;

use App\Models\ComplaintReport;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        $stats = [
            ['label' => 'Pengguna', 'value' => User::count(), 'icon' => 'bi-people-fill', 'color' => 'bg-sp-primary'],
            ['label' => 'Roles', 'value' => Role::count(), 'icon' => 'bi-person-fill-check', 'color' => 'bg-blue-500'],
            ['label' => 'Permissions', 'value' => Permission::count(), 'icon' => 'bi-key-fill', 'color' => 'bg-purple-500'],
            ['label' => 'Total Pelaporan', 'value' => ComplaintReport::count(), 'icon' => 'bi-clipboard2-pulse-fill', 'color' => 'bg-emerald-500'],
        ];

        $units = collect();
        try {
            $units = $this->dbUsers->units();
        } catch (Throwable) {
            $units = collect();
        }
        $dbUnitCount = $units->count();

        // Tren bulanan pelaporan per unit pada tahun dan unit yang dipilih.
        $selectedYear = (int) $request->query('year', now()->year);
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = now()->year;
        }

        $selectedUnitId = $request->filled('unit_id') ? (int) $request->query('unit_id') : null;
        if ($selectedUnitId !== null && $selectedUnitId <= 0) {
            $selectedUnitId = null;
        }

        $availableYears = ComplaintReport::query()
            ->whereNotNull('created_at')
            ->when($selectedUnitId, fn ($query) => $query->where('unit_id', $selectedUnitId))
            ->selectRaw("EXTRACT(YEAR FROM created_at)::int as year")
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year) => (int) $year)
            ->push($selectedYear)
            ->unique()
            ->sortDesc()
            ->values();

        $monthLabels = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $yearStart = Carbon::create($selectedYear, 1, 1)->startOfYear();
        $yearEnd = Carbon::create($selectedYear, 12, 31)->endOfYear();

        $monthlyRows = ComplaintReport::query()
            ->selectRaw('COALESCE(unit_id, 0) as unit_key')
            ->selectRaw("MAX(COALESCE(NULLIF(TRIM(unit_name), ''), 'Tanpa Unit')) as unit_label")
            ->selectRaw('EXTRACT(MONTH FROM created_at)::int as month_number')
            ->selectRaw('COUNT(*) as total')
            ->whereBetween('created_at', [$yearStart, $yearEnd])
            ->when($selectedUnitId, fn ($query) => $query->where('unit_id', $selectedUnitId))
            ->groupByRaw('COALESCE(unit_id, 0), EXTRACT(MONTH FROM created_at)')
            ->get();

        $unitTrends = $monthlyRows
            ->groupBy('unit_key')
            ->map(function ($rows) {
                $data = array_fill(0, 12, 0);

                foreach ($rows as $row) {
                    $index = (int) $row->month_number - 1;
                    if ($index >= 0 && $index < 12) {
                        $data[$index] = (int) $row->total;
                    }
                }

                return [
                    'unit' => $rows->first()->unit_label,
                    'data' => $data,
                    'total' => array_sum($data),
                ];
            })
            ->sortBy([
                ['total', 'desc'],
                ['unit', 'asc'],
            ])
            ->values();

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

        $selectedUnitLabel = null;
        if ($selectedUnitId) {
            $selectedUnitLabel = $units->firstWhere('id', $selectedUnitId)?->nama_unit
                ?? ($unitTrends->first()['unit'] ?? null);
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'unitTrends',
            'monthLabels',
            'selectedYear',
            'availableYears',
            'units',
            'selectedUnitId',
            'selectedUnitLabel',
            'recentPerUnitMonth',
            'recentReports',
            'dbUnitCount'
        ));
    }
}
