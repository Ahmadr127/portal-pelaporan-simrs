<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Models\ComplaintReport;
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

        $search = trim((string) $request->query('q', ''));
        $search = $search === '' ? null : Str::limit($search, 100, '');

        // Pola LIKE untuk pencarian teks bebas (case-insensitive di PostgreSQL).
        $like = $search !== null ? '%'.$search.'%' : null;

        $applyScope = function ($query) use ($canSeeAll, $user, $selectedUnitId, $like) {
            return $query
                ->when(! $canSeeAll, fn ($q) => $q->where('requester_id', $user->id))
                ->when($selectedUnitId, fn ($q) => $q->where('unit_id', $selectedUnitId))
                ->when($like, fn ($q) => $q->where(function ($q) use ($like) {
                    $q->whereLike('title', $like)
                        ->orWhereLike('unit_name', $like)
                        ->orWhereHas('requester', fn ($q) => $q->whereLike('name', $like))
                        ->orWhereHas('complaintReport', fn ($q) => $q->whereLike('keluhan', $like));
                }));
        };

        $availableYears = $applyScope(Approval::query())
            ->whereNotNull('target_go_live')
            ->pluck('target_go_live')
            ->map(fn ($date) => (int) Carbon::parse($date)->year)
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

        // Gantt Chart read-only: pelaporan -> approval -> timeline.
        // Tidak ada tabel/relasi baru; semua posisi dihitung dari tanggal existing.
        $ganttZoom = $this->resolveGanttZoom($request);
        $ganttAnchor = $this->resolveGanttAnchor($request, $selectedYear);
        $ganttPeriod = $this->buildGanttPeriod($ganttZoom, $ganttAnchor);

        $ganttReports = ComplaintReport::query()
            ->with([
                'creator:id,name',
                'items:id,complaint_report_id,keluhan,kategori_keluhan',
                'approval.requester:id,name',
                'approval.timelines',
            ])
            ->when(! $canSeeAll, fn ($query) => $query->where(function ($query) use ($user) {
                // Samakan dengan scope approval (requester_id) agar pelaporan milik
                // pengguna tetap muncul meski created_by berbeda/terisi kosong.
                $query->where('created_by', $user->id)
                    ->orWhereHas('approval', fn ($query) => $query->where('requester_id', $user->id));
            }))
            ->when($selectedUnitId, fn ($query) => $query->where('unit_id', $selectedUnitId))
            ->when($like, fn ($query) => $query->where(function ($query) use ($like) {
                // Pencarian mencakup keluhan, nama pelapor, dan unit pelaporan.
                $query->whereLike('keluhan', $like)
                    ->orWhereLike('unit_name', $like)
                    ->orWhereHas('creator', fn ($query) => $query->whereLike('name', $like))
                    ->orWhereHas('items', fn ($query) => $query->whereLike('keluhan', $like))
                    ->orWhereHas('approval', fn ($query) => $query
                        ->whereLike('title', $like)
                        ->orWhereLike('unit_name', $like)
                        ->orWhereHas('requester', fn ($query) => $query->whereLike('name', $like)));
            }))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (ComplaintReport $report) => $this->reportMatchesGanttYear($report, $selectedYear))
            ->values();

        $ganttRows = $this->buildGanttRows($ganttReports, $ganttPeriod, $user, $canSeeAll);
        $ganttNavigation = $this->buildGanttNavigation($request, $ganttPeriod, $ganttZoom);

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
            'selectedYear',
            'availableYears',
            'units',
            'selectedUnitId',
            'selectedUnitLabel',
            'search',
            'activeApprovals',
            'upcomingTimelines',
            'overdueCount',
            'canSeeAll',
            'ganttZoom',
            'ganttPeriod',
            'ganttRows',
            'ganttNavigation',
        ));
    }

    private function resolveGanttZoom(Request $request): string
    {
        $zoom = (string) $request->query('gantt_zoom', 'month');

        return in_array($zoom, ['year', 'month', 'week'], true) ? $zoom : 'month';
    }

    private function resolveGanttAnchor(Request $request, int $selectedYear): Carbon
    {
        $raw = trim((string) $request->query('gantt_date', ''));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            try {
                $date = Carbon::createFromFormat('!Y-m-d', $raw);

                // Saat filter tahun berubah, periode Gantt ikut kembali ke tahun itu.
                if ($date && $date->format('Y-m-d') === $raw && (int) $date->year === $selectedYear) {
                    return $date->startOfDay();
                }
            } catch (Throwable) {
                // Tanggal tidak valid: gunakan default di bawah.
            }
        }

        $today = now()->startOfDay();

        return $today->year === $selectedYear
            ? $today
            : Carbon::create($selectedYear, 1, 1)->startOfDay();
    }

    /**
     * Satu sistem koordinat kalender: daftar hari, lebar kolom, dan segmen header.
     * Header dan bar memakai array hari yang sama agar posisinya selalu sejajar.
     */
    private function buildGanttPeriod(string $zoom, Carbon $anchor): array
    {
        $monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $anchor = $anchor->copy()->startOfDay();

        if ($zoom === 'year') {
            $start = $anchor->copy()->startOfYear();
            $end = $anchor->copy()->endOfYear();
            $cellWidth = 36;
            $prev = $start->copy()->subYear()->startOfYear();
            $next = $start->copy()->addYear()->startOfYear();
            $label = 'Tahun '.$start->year;
        } elseif ($zoom === 'week') {
            $start = $anchor->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addDays(6);
            $cellWidth = 160;
            $prev = $start->copy()->subWeek();
            $next = $start->copy()->addWeek();
            $label = $start->format('d/m/Y').' – '.$end->format('d/m/Y');
        } else {
            $start = $anchor->copy()->startOfMonth();
            $end = $anchor->copy()->endOfMonth();
            $cellWidth = 96;
            $prev = $start->copy()->subMonthNoOverflow()->startOfMonth();
            $next = $start->copy()->addMonthNoOverflow()->startOfMonth();
            $label = $monthNames[$start->month - 1].' '.$start->year;
        }

        $days = [];
        $segments = [];
        $cursor = $start->copy();
        $index = 0;

        while ($cursor->lte($end)) {
            $days[] = [
                'date' => $cursor->toDateString(),
                'day' => $cursor->day,
                'weekday' => $dayNames[$cursor->dayOfWeekIso - 1],
                'is_weekend' => $cursor->isWeekend(),
                'is_today' => $cursor->isToday(),
                'month' => $cursor->month,
                'year' => $cursor->year,
            ];

            // Satu segmen per bulan. Bulan penuh memakai label "Bulan Tahun";
            // zoom tahun memakai nama bulan saja, zoom minggu bisa terpecah 2 bulan.
            $segmentKey = $cursor->format('Y-m');
            if (! isset($segments[$segmentKey])) {
                $segments[$segmentKey] = [
                    'label' => $zoom === 'year'
                        ? $monthNames[$cursor->month - 1]
                        : $monthNames[$cursor->month - 1].' '.$cursor->year,
                    'span' => 0,
                    'start_index' => $index,
                ];
            }
            $segments[$segmentKey]['span']++;

            $cursor->addDay();
            $index++;
        }

        $todayIndex = null;
        foreach ($days as $i => $day) {
            if ($day['is_today']) {
                $todayIndex = $i;
                break;
            }
        }

        return [
            'zoom' => $zoom,
            'anchor' => $anchor,
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'day_count' => count($days),
            'cell_width' => $cellWidth,
            'width' => count($days) * $cellWidth,
            'label' => $label,
            'segments' => array_values($segments),
            'today_index' => $todayIndex,
            'prev' => $prev,
            'next' => $next,
        ];
    }

    private function buildGanttNavigation(Request $request, array $period, string $zoom): array
    {
        $base = $request->only(['unit_id', 'q']);
        $base = array_filter($base, fn ($value) => $value !== null && $value !== '');

        $url = function (string $targetZoom, Carbon $date) use ($base): string {
            return route('dashboard', array_merge($base, [
                'year' => $date->year,
                'gantt_zoom' => $targetZoom,
                'gantt_date' => $date->toDateString(),
            ]));
        };

        return [
            'year' => $url('year', $period['anchor']),
            'month' => $url('month', $period['anchor']),
            'week' => $url('week', $period['anchor']),
            'prev' => $url($zoom, $period['prev']),
            'next' => $url($zoom, $period['next']),
            'today' => $url($zoom, now()),
        ];
    }

    private function reportMatchesGanttYear(ComplaintReport $report, int $year): bool
    {
        $approval = $report->approval;

        // Pelaporan tanpa approval tetap ditampilkan sebagai baris tanpa tahapan.
        if (! $approval) {
            return true;
        }

        $target = $approval->target_go_live;
        $hasDatedTimeline = false;

        foreach ($approval->timelines as $timeline) {
            if ($this->timelineTouchesYear($timeline, $year)) {
                return true;
            }

            if ($timeline->planned_date || $timeline->planned_start_date || $timeline->planned_end_date) {
                $hasDatedTimeline = true;
            }
        }

        if ($target && (int) $target->year === $year) {
            return true;
        }

        // Approval yang belum memiliki tanggal sama sekali tetap ditampilkan.
        return ! $target && ! $hasDatedTimeline;
    }

    private function timelineTouchesYear(ApprovalTimeline $timeline, int $year): bool
    {
        $start = $timeline->planned_start_date;
        $end = $timeline->planned_end_date;

        if ($start && $end) {
            if ($end->lt($start)) {
                return (int) $start->year === $year;
            }

            return (int) $start->year <= $year && (int) $end->year >= $year;
        }

        $date = $start ?? $end ?? $timeline->planned_date;

        return $date ? (int) $date->year === $year : false;
    }

    private function buildGanttRows($reports, array $period, User $user, bool $canSeeAll): array
    {
        $periodStart = $period['start']->copy()->startOfDay();
        $dayCount = $period['day_count'];

        return $reports->map(function (ComplaintReport $report) use ($periodStart, $dayCount, $user, $canSeeAll) {
            $approval = $report->approval;
            $timelines = $approval?->timelines ?? collect();
            $target = $approval?->target_go_live;
            $targetIndex = $target ? $this->ganttIndexForDate($target, $periodStart, $dayCount) : null;

            $title = trim((string) $report->keluhan);
            if ($title === '') {
                $title = trim((string) $report->items->first()?->keluhan);
            }
            if ($title === '') {
                $title = 'Keluhan #'.$report->id;
            }
            $title = Str::limit($title, 110);

            $detailUrl = null;
            if ($approval && ($canSeeAll || (int) $approval->requester_id === (int) $user->id)) {
                $detailUrl = route('approvals.show', $approval);
            } elseif (! $approval && $user->hasPermission('manage_complaint_reports')) {
                $detailUrl = route('complaint-reports.show', $report);
            }

            $stages = $timelines->map(function (ApprovalTimeline $timeline) use ($periodStart, $dayCount, $target, $title) {
                $schedule = $this->buildGanttTimelineSchedule($timeline, $periodStart, $dayCount);
                $overdue = $timeline->isOverdue();

                return [
                    'id' => $timeline->id,
                    'stage_name' => $timeline->stage_name,
                    'sequence' => $timeline->sequence,
                    'status' => $timeline->status,
                    'status_label' => $timeline->statusLabel(),
                    'is_overdue' => $overdue,
                    'is_go_live' => $timeline->isGoLive(),
                    'note_type' => $timeline->note_type,
                    'note' => $timeline->note,
                    'planned_label' => $timeline->plannedPeriodLabel(),
                    'schedule' => $schedule,
                    'tooltip' => [
                        'report' => $title,
                        'stage' => $timeline->stage_name,
                        'status' => $timeline->statusLabel(),
                        'start' => $schedule['start_label'],
                        'end' => $schedule['end_label'],
                        'target' => $target?->format('d/m/Y') ?? '—',
                        'note' => $timeline->note ?: '',
                        'overdue' => $overdue,
                    ],
                ];
            })->values()->all();

            return [
                'id' => $report->id,
                'title' => $title,
                'unit' => $report->unit_name ?: '—',
                'creator' => $report->creator?->name ?: ($approval?->requester?->name ?: '—'),
                'category' => $report->kategori_keluhan ?: '—',
                'created_at' => $report->created_at?->format('d/m/Y'),
                'status' => $approval?->status,
                'status_label' => $approval?->statusLabel() ?? 'Belum ada approval',
                'progress' => $approval?->progressPercent() ?? 0,
                'stage_count' => count($stages),
                'target_date' => $target?->format('d/m/Y'),
                'target_index' => $targetIndex,
                'detail_url' => $detailUrl,
                'stages' => $stages,
                'tooltip' => [
                    'report' => $title,
                    'stage' => 'Target Go Live',
                    'status' => 'Target',
                    'start' => '—',
                    'end' => '—',
                    'target' => $target?->format('d/m/Y') ?? '—',
                    'note' => 'Target Go Live approval',
                    'overdue' => false,
                ],
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildGanttTimelineSchedule(ApprovalTimeline $timeline, Carbon $periodStart, int $dayCount): array
    {
        $periodEnd = $periodStart->copy()->addDays($dayCount - 1);
        $rawStart = $timeline->planned_start_date?->copy()->startOfDay();
        $rawEnd = $timeline->planned_end_date?->copy()->startOfDay();
        $single = $timeline->planned_date?->copy()->startOfDay();

        $hasRange = $rawStart && $rawEnd && $rawEnd->gte($rawStart);
        $incompleteRange = ($rawStart && ! $rawEnd) || (! $rawStart && $rawEnd);
        $invalidRange = $rawStart && $rawEnd && $rawEnd->lt($rawStart);

        $from = null;
        $to = null;
        $mode = 'none';

        if ($hasRange) {
            $from = $rawStart;
            $to = $rawEnd;
            $mode = 'range';
        } elseif ($rawStart || $rawEnd) {
            $from = $rawStart ?? $rawEnd;
            $to = $from;
            $mode = 'single';
        } elseif ($single) {
            $from = $single;
            $to = $single;
            $mode = 'single';
        }

        if (! $from || ! $to) {
            return [
                'visible' => false,
                'mode' => 'none',
                'has_schedule' => false,
                'start_index' => null,
                'end_index' => null,
                'span' => 0,
                'marker_index' => null,
                'clipped_start' => false,
                'clipped_end' => false,
                'start_label' => '—',
                'end_label' => '—',
                'incomplete_range' => false,
                'invalid_range' => false,
            ];
        }

        $startLabel = $from->format('d/m/Y');
        $endLabel = $to->format('d/m/Y');
        $visible = ! ($to->lt($periodStart) || $from->gt($periodEnd));

        if (! $visible) {
            return [
                'visible' => false,
                'mode' => $mode,
                'has_schedule' => true,
                'start_index' => null,
                'end_index' => null,
                'span' => 0,
                'marker_index' => null,
                'clipped_start' => false,
                'clipped_end' => false,
                'start_label' => $startLabel,
                'end_label' => $endLabel,
                'incomplete_range' => $incompleteRange,
                'invalid_range' => $invalidRange,
            ];
        }

        $visibleStart = $from->lt($periodStart) ? $periodStart : $from;
        $visibleEnd = $to->gt($periodEnd) ? $periodEnd : $to;
        $startIndex = (int) $periodStart->diffInDays($visibleStart);
        $endIndex = (int) $periodStart->diffInDays($visibleEnd);

        return [
            'visible' => true,
            'mode' => $mode,
            'has_schedule' => true,
            'start_index' => $startIndex,
            'end_index' => $endIndex,
            'span' => $endIndex - $startIndex + 1,
            'marker_index' => $mode === 'single' ? $startIndex : null,
            'clipped_start' => $from->lt($periodStart),
            'clipped_end' => $to->gt($periodEnd),
            'start_label' => $startLabel,
            'end_label' => $endLabel,
            'incomplete_range' => $incompleteRange,
            'invalid_range' => $invalidRange,
        ];
    }

    private function ganttIndexForDate(Carbon $date, Carbon $periodStart, int $dayCount): ?int
    {
        $date = $date->copy()->startOfDay();
        $periodEnd = $periodStart->copy()->addDays($dayCount - 1);

        if ($date->lt($periodStart) || $date->gt($periodEnd)) {
            return null;
        }

        return (int) $periodStart->diffInDays($date);
    }
}
