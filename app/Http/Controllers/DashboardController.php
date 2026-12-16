<?php

namespace App\Http\Controllers;

use App\Models\ComplaintReport;
use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}
    public function index(Request $request)
    {
        $user = Auth::user();
        $canSeeAll = $user->hasPermission('view_all_complaint_reports');

        $baseReports = ComplaintReport::query()
            ->when(! $canSeeAll, fn ($query) => $query->where('created_by', $user->id));

        $stats = [
            [
                'label' => 'Total Pelaporan',
                'value' => (clone $baseReports)->count(),
                'icon' => 'bi-clipboard2-pulse',
                'color' => 'bg-sp-primary',
                'hint' => $canSeeAll ? 'Seluruh pelaporan' : 'Pelaporan Anda',
            ],
            [
                'label' => 'Baru / Diajukan',
                'value' => (clone $baseReports)->where('status', ComplaintReport::STATUS_SUBMITTED)->count(),
                'icon' => 'bi-inbox',
                'color' => 'bg-sky-500',
                'hint' => 'Menunggu tindak lanjut',
            ],
            [
                'label' => 'In Progress',
                'value' => (clone $baseReports)->where('status', ComplaintReport::STATUS_IN_PROGRESS)->count(),
                'icon' => 'bi-arrow-repeat',
                'color' => 'bg-blue-500',
                'hint' => 'Sedang ditindaklanjuti',
            ],
            [
                'label' => 'Reject',
                'value' => (clone $baseReports)->where('status', ComplaintReport::STATUS_REJECTED)->count(),
                'icon' => 'bi-x-circle',
                'color' => 'bg-red-500',
                'hint' => 'Ditolak',
            ],
            [
                'label' => 'Selesai',
                'value' => (clone $baseReports)->where('status', ComplaintReport::STATUS_SELESAI)->count(),
                'icon' => 'bi-check2-circle',
                'color' => 'bg-emerald-500',
                'hint' => 'Sudah selesai',
            ],
        ];

        // Filter laporan dashboard: pencarian, unit, dan rentang tanggal.
        // Default rentang 12 bulan terakhir agar diagram tidak hanya sebulan.
        $reportDateFrom = $this->parseReportDate($request->input('date_from')) ?? now()->subMonths(11)->startOfMonth();
        $reportDateTo = $this->parseReportDate($request->input('date_to')) ?? now()->endOfMonth();
        if ($reportDateFrom->gt($reportDateTo)) {
            [$reportDateFrom, $reportDateTo] = [$reportDateTo, $reportDateFrom];
        }
        $reportFrom = $reportDateFrom->copy()->startOfDay();
        $reportTo = $reportDateTo->copy()->endOfDay();

        $reportUnitId = $request->filled('report_unit_id') ? (int) $request->input('report_unit_id') : null;
        $reportSearch = trim((string) $request->input('report_search', ''));
        $reportSearch = $reportSearch === '' ? null : Str::limit($reportSearch, 100, '');

        $reportQuery = (clone $baseReports)
            ->when($reportUnitId, fn ($query) => $query->where('unit_id', $reportUnitId))
            ->when($reportSearch, function ($query) use ($reportSearch) {
                $like = '%'.$reportSearch.'%';
                $query->where(function ($q) use ($like) {
                    $q->whereLike('keluhan', $like)
                        ->orWhereLike('kategori_keluhan', $like)
                        ->orWhereLike('unit_name', $like)
                        ->orWhereHas('items', function ($iq) use ($like) {
                            $iq->whereLike('keluhan', $like)
                                ->orWhereLike('kategori_keluhan', $like);
                        })
                        ->orWhereHas('creator', function ($cq) use ($like) {
                            $cq->whereLike('name', $like)
                                ->orWhereLike('username', $like);
                        });
                });
            })
            ->whereBetween('created_at', [$reportFrom, $reportTo]);

        $unitMonthlyChart = $this->unitMonthlyChartData(clone $reportQuery, $reportFrom, $reportTo);

        $reportList = (clone $reportQuery)
            ->with(['creator:id,name,username', 'items.category'])
            ->latest('created_at')
            ->latest('id')
            ->take(10)
            ->get();

        $reportUnits = collect();
        try {
            $reportUnits = $this->dbUsers->units();
        } catch (Throwable) {
            $reportUnits = collect();
        }

        $reportFilters = [
            'search' => $reportSearch,
            'unit_id' => $reportUnitId,
            'date_from' => $reportFrom->toDateString(),
            'date_to' => $reportTo->toDateString(),
        ];

        $selectedYear = (int) $request->query('year', now()->year);
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = now()->year;
        }

        $selectedCategoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        if ($selectedCategoryId !== null && $selectedCategoryId <= 0) {
            $selectedCategoryId = null;
        }

        $categories = TimelineCategory::orderBy('name')->get();

        $search = trim((string) $request->query('q', ''));
        $search = $search === '' ? null : Str::limit($search, 100, '');

        // Pola LIKE untuk pencarian teks bebas (case-insensitive di PostgreSQL).
        $like = $search !== null ? '%'.$search.'%' : null;

        // Dashboard hanya bersumber dari timeline mandiri (tanpa data pelaporan/approval).
        $applyScope = function ($query) use ($selectedCategoryId, $like) {
            return $query
                ->when($selectedCategoryId, fn ($q) => $q->where('timeline_category_id', $selectedCategoryId))
                ->when($like, fn ($q) => $q->where(function ($q) use ($like) {
                    $q->whereLike('name', $like)
                        ->orWhereLike('description', $like)
                        ->orWhereHas('category', fn ($cq) => $cq->whereLike('name', $like))
                        ->orWhereHas('creator', fn ($cq) => $cq->whereLike('name', $like)->orWhereLike('username', $like))
                        ->orWhereHas('stages', fn ($sq) => $sq->whereLike('stage_name', $like)->orWhereLike('note', $like));
                }));
        };

        $availableYears = $applyScope(Timeline::query())
            ->with(['stages:id,timeline_id,planned_date,planned_start_date,planned_end_date'])
            ->get()
            ->flatMap(function (Timeline $timeline) {
                $years = [];

                foreach ($timeline->stages as $stage) {
                    foreach ([$stage->planned_date, $stage->planned_start_date, $stage->planned_end_date] as $date) {
                        if ($date) {
                            $years[] = (int) $date->year;
                        }
                    }
                }

                return $years;
            })
            ->push($selectedYear)
            ->unique()
            ->sortDesc()
            ->values();

        // Section Milestone Timeline hanya untuk pemegang manage_timelines,
        // konsisten dengan menu Timeline dan route CRUD timeline.
        $canViewMilestones = $user->canManageTimelines();

        $timelines = $canViewMilestones
            ? $applyScope(Timeline::query())
                ->with([
                    'category:id,name',
                    'creator:id,name,username',
                    'stages',
                ])
                ->orderByDesc('id')
                ->get()
                ->filter(fn (Timeline $timeline) => $this->timelineMatchesYear($timeline, $selectedYear))
                ->values()
            : collect();

        $milestoneCards = $canViewMilestones ? $this->buildMilestoneCards($timelines, $user) : [];

        $selectedCategoryLabel = null;
        if ($selectedCategoryId) {
            $selectedCategoryLabel = $categories->firstWhere('id', $selectedCategoryId)?->name;
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'selectedYear',
            'availableYears',
            'categories',
            'selectedCategoryId',
            'selectedCategoryLabel',
            'search',
            'canSeeAll',
            'unitMonthlyChart',
            'reportList',
            'reportUnits',
            'reportFilters',
            'canViewMilestones',
            'milestoneCards',
        ));
    }

    /**
     * Data diagram pengajuan per bulan per unit untuk dashboard.
     *
     * Query sudah difilter scope statistik dashboard (seluruh pelaporan untuk
     * pemegang view_all_complaint_reports, selain itu hanya pelaporan sendiri)
     * plus filter pencarian/unit/rentang laporan. Label bulan mengikuti
     * rentang terpilih, hanya unit yang pernah membuat pengajuan dalam
     * rentang tersebut yang menjadi seri, dan bulan tanpa pengajuan pada
     * suatu unit diisi 0.
     *
     * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>, period_label: ?string, unit_count: int, total: int}
     */
    private function unitMonthlyChartData($query, Carbon $periodStart, Carbon $periodEnd): array
    {
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthLabel = fn (Carbon $date): string => $monthNames[(int) $date->format('n') - 1].' '.$date->format('Y');

        $first = $periodStart->copy()->startOfMonth();
        $last = $periodEnd->copy()->startOfMonth();

        $rows = $query->get(['unit_id', 'unit_name', 'created_at']);
        if ($rows->isEmpty()) {
            $emptyMonthKeys = [];
            $emptyLabels = [];
            for ($cursor = $first->copy(); $cursor->lte($last); $cursor->addMonthNoOverflow()) {
                $emptyMonthKeys[] = $cursor->format('Y-m');
                $emptyLabels[] = $monthLabel($cursor);
            }

            return [
                'labels' => $emptyLabels,
                'datasets' => [],
                'period_label' => $monthLabel($first).' – '.$monthLabel($last),
                'unit_count' => 0,
                'total' => 0,
            ];
        }

        $monthKeys = [];
        $labels = [];
        for ($cursor = $first->copy(); $cursor->lte($last); $cursor->addMonthNoOverflow()) {
            $monthKeys[] = $cursor->format('Y-m');
            $labels[] = $monthLabel($cursor);
        }

        $groups = [];
        foreach ($rows as $row) {
            $unitId = $row->unit_id ? (int) $row->unit_id : null;
            $unitName = trim((string) ($row->unit_name ?? ''));
            $key = $unitId !== null
                ? 'unit-'.$unitId
                : 'name-'.mb_strtolower($unitName !== '' ? $unitName : 'tanpa-unit');

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'label' => $unitName !== '' ? $unitName : ($unitId !== null ? 'Unit #'.$unitId : 'Tanpa Unit'),
                    'counts' => array_fill_keys($monthKeys, 0),
                    'total' => 0,
                ];
            }

            $monthKey = $row->created_at->format('Y-m');
            if (isset($groups[$key]['counts'][$monthKey])) {
                $groups[$key]['counts'][$monthKey]++;
                $groups[$key]['total']++;
            }
        }

        // Seri terbesar lebih dulu agar legenda mudah dibaca.
        uasort($groups, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $palette = [
            ['bg' => 'rgba(0, 119, 116, 0.78)', 'border' => '#007774'],
            ['bg' => 'rgba(37, 99, 235, 0.72)', 'border' => '#2563eb'],
            ['bg' => 'rgba(217, 119, 6, 0.72)', 'border' => '#d97706'],
            ['bg' => 'rgba(5, 150, 105, 0.72)', 'border' => '#059669'],
            ['bg' => 'rgba(124, 58, 237, 0.72)', 'border' => '#7c3aed'],
            ['bg' => 'rgba(219, 39, 119, 0.72)', 'border' => '#db2777'],
            ['bg' => 'rgba(13, 148, 136, 0.72)', 'border' => '#0d9488'],
            ['bg' => 'rgba(234, 179, 8, 0.78)', 'border' => '#ca8a04'],
            ['bg' => 'rgba(100, 116, 139, 0.72)', 'border' => '#64748b'],
            ['bg' => 'rgba(220, 38, 38, 0.72)', 'border' => '#dc2626'],
            ['bg' => 'rgba(8, 145, 178, 0.72)', 'border' => '#0891b2'],
            ['bg' => 'rgba(101, 163, 13, 0.72)', 'border' => '#65a30d'],
        ];

        $datasets = [];
        foreach (array_values($groups) as $index => $group) {
            $color = $palette[$index % count($palette)];
            $datasets[] = [
                'label' => $group['label'],
                'data' => array_values($group['counts']),
                'backgroundColor' => $color['bg'],
                'borderColor' => $color['border'],
                'borderWidth' => 1,
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
            'period_label' => $monthLabel($first).' – '.$monthLabel($last),
            'unit_count' => count($groups),
            'total' => $rows->count(),
        ];
    }

    private function parseReportDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            return $date && $date->format('Y-m-d') === $value ? $date : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function timelineMatchesYear(Timeline $timeline, int $year): bool
    {
        $hasDatedStage = false;

        foreach ($timeline->stages as $stage) {
            if ($this->stageTouchesYear($stage, $year)) {
                return true;
            }

            if ($stage->planned_date || $stage->planned_start_date || $stage->planned_end_date) {
                $hasDatedStage = true;
            }
        }

        // Timeline yang belum memiliki tanggal tahap sama sekali tetap ditampilkan.
        return ! $hasDatedStage;
    }

    private function stageTouchesYear(TimelineStage $stage, int $year): bool
    {
        $start = $stage->planned_start_date;
        $end = $stage->planned_end_date;

        if ($start && $end) {
            if ($end->lt($start)) {
                return (int) $start->year === $year;
            }

            return (int) $start->year <= $year && (int) $end->year >= $year;
        }

        $date = $start ?? $end ?? $stage->planned_date;

        return $date ? (int) $date->year === $year : false;
    }

    /**
     * Bentuk data kartu milestone (timeline + tahapan) untuk dashboard.
     */
    private function buildMilestoneCards($timelines, User $user): array
    {
        $canManageTimelines = $user->canManageTimelines();

        return $timelines->map(function (Timeline $timeline) use ($canManageTimelines) {
            $name = trim((string) $timeline->name);
            if ($name === '') {
                $name = 'Timeline #'.$timeline->id;
            }

            $stages = $timeline->stages->map(function (TimelineStage $stage) {
                return [
                    'id' => $stage->id,
                    'sequence' => $stage->sequence,
                    'stage_name' => $stage->stage_name,
                    'status' => $stage->status,
                    'status_label' => $stage->statusLabel(),
                    'planned_label' => $stage->plannedPeriodLabel(),
                    'note_type' => $stage->note_type,
                    'note_type_label' => $stage->noteTypeLabel(),
                    'note' => $stage->note,
                ];
            })->values()->all();

            return [
                'id' => $timeline->id,
                'name' => $name,
                'category' => $timeline->category?->name ?: '—',
                'created_at' => $timeline->created_at?->format('d/m/Y'),
                'progress' => $timeline->progressPercent(),
                'status' => $timeline->progressStatus(),
                'status_label' => $timeline->progressStatusLabel(),
                'stage_count' => count($stages),
                'detail_url' => $canManageTimelines ? route('timelines.show', $timeline) : null,
                'stages' => $stages,
            ];
        })->values()->all();
    }
}
