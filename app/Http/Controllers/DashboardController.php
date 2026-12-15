<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $canSeeAll = $user->canViewAllApprovals();

        $base = Approval::query()
            ->when(! $canSeeAll, fn ($query) => $query->where('requester_id', $user->id));

        $stats = [
            [
                'label' => 'Total Approval',
                'value' => (clone $base)->count(),
                'icon' => 'bi-clipboard-check',
                'color' => 'bg-sp-primary',
                'hint' => $canSeeAll ? 'Seluruh keluhan' : 'Keluhan Anda',
            ],
            [
                'label' => 'Dalam Review',
                'value' => (clone $base)->whereIn('status', [Approval::STATUS_SUBMITTED, Approval::STATUS_REVIEW])->count(),
                'icon' => 'bi-search',
                'color' => 'bg-blue-500',
                'hint' => 'Menunggu keputusan',
            ],
            [
                'label' => 'Disetujui',
                'value' => (clone $base)->where('status', Approval::STATUS_APPROVED)->count(),
                'icon' => 'bi-check2-circle',
                'color' => 'bg-emerald-500',
                'hint' => 'Menunggu implementasi',
            ],
            [
                'label' => 'Implementasi',
                'value' => (clone $base)->where('status', Approval::STATUS_IMPLEMENTATION)->count(),
                'icon' => 'bi-gear-fill',
                'color' => 'bg-indigo-500',
                'hint' => 'Sedang ditindaklanjuti',
            ],
        ];

        $units = collect();
        try {
            $units = $this->dbUsers->units();
        } catch (Throwable) {
            $units = collect();
        }

        $selectedYear = (int) $request->query('year', now()->year);
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = now()->year;
        }

        $selectedUnitId = $request->filled('unit_id') ? (int) $request->query('unit_id') : null;
        if ($selectedUnitId !== null && $selectedUnitId <= 0) {
            $selectedUnitId = null;
        }

        $selectedStatus = $request->filled('status') && in_array($request->query('status'), Approval::STATUSES, true)
            ? (string) $request->query('status')
            : null;

        $applyScope = function ($query) use ($canSeeAll, $user, $selectedUnitId, $selectedStatus) {
            return $query
                ->when(! $canSeeAll, fn ($q) => $q->where('requester_id', $user->id))
                ->when($selectedUnitId, fn ($q) => $q->where('unit_id', $selectedUnitId))
                ->when($selectedStatus, fn ($q) => $q->where('status', $selectedStatus));
        };

        $availableYears = $applyScope(Approval::query())
            ->whereNotNull('target_go_live')
            ->selectRaw('EXTRACT(YEAR FROM target_go_live)::int as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year) => (int) $year)
            ->push($selectedYear)
            ->unique()
            ->sortDesc()
            ->values();

        // Milestone: jumlah approval per tahap saat ini.
        $stageRows = $applyScope(Approval::query())
            ->with('timelines')
            ->get()
            ->groupBy(fn (Approval $approval) => $approval->currentStage()?->stage_name ?? 'Belum ada timeline')
            ->map(fn ($group, $stage) => [
                'stage' => $stage,
                'total' => $group->count(),
            ])
            ->sortByDesc('total')
            ->values();

        $monthLabels = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        // Go Live per bulan pada tahun terpilih (dari target go live).
        $goLiveByMonth = array_fill(0, 12, 0);
        $yearStart = Carbon::create($selectedYear, 1, 1)->startOfYear();
        $yearEnd = Carbon::create($selectedYear, 12, 31)->endOfYear();

        $goLiveRows = $applyScope(Approval::query())
            ->whereBetween('target_go_live', [$yearStart->toDateString(), $yearEnd->toDateString()])
            ->selectRaw('EXTRACT(MONTH FROM target_go_live)::int as month_number')
            ->selectRaw('COUNT(*) as total')
            ->groupByRaw('EXTRACT(MONTH FROM target_go_live)')
            ->get();

        foreach ($goLiveRows as $row) {
            $index = (int) $row->month_number - 1;
            if ($index >= 0 && $index < 12) {
                $goLiveByMonth[$index] = (int) $row->total;
            }
        }

        $activeApprovals = $applyScope(Approval::query())
            ->with(['requester', 'timelines'])
            ->whereNotIn('status', [Approval::STATUS_GO_LIVE, Approval::STATUS_REJECTED])
            ->orderByRaw('target_go_live IS NULL')
            ->orderBy('target_go_live')
            ->limit(10)
            ->get();

        $overdueCount = $applyScope(Approval::query())
            ->whereNotIn('status', [Approval::STATUS_GO_LIVE, Approval::STATUS_REJECTED])
            ->whereNotNull('target_go_live')
            ->whereDate('target_go_live', '<', now()->toDateString())
            ->count();

        $upcomingTimelines = ApprovalTimeline::query()
            ->with('approval')
            ->whereHas('approval', fn ($q) => $applyScope($q))
            ->whereIn('status', [ApprovalTimeline::STATUS_PENDING, ApprovalTimeline::STATUS_IN_PROGRESS, ApprovalTimeline::STATUS_BLOCKED])
            ->where(function ($query) {
                $query->whereNotNull('planned_date')
                    ->orWhereNotNull('planned_start_date')
                    ->orWhereNotNull('planned_end_date');
            })
            ->orderByRaw('COALESCE(planned_date, planned_start_date, planned_end_date) asc')
            ->limit(8)
            ->get();

        $selectedUnitLabel = null;
        if ($selectedUnitId) {
            $selectedUnitLabel = $units->firstWhere('id', $selectedUnitId)?->nama_unit;
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'stageRows',
            'monthLabels',
            'goLiveByMonth',
            'selectedYear',
            'availableYears',
            'units',
            'selectedUnitId',
            'selectedUnitLabel',
            'selectedStatus',
            'activeApprovals',
            'upcomingTimelines',
            'overdueCount',
            'canSeeAll',
        ));
    }
}
