<?php

namespace App\Http\Controllers;

use App\Models\ComplaintReport;
use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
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

        $timelines = $applyScope(Timeline::query())
            ->with([
                'category:id,name',
                'creator:id,name,username',
                'stages',
            ])
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Timeline $timeline) => $this->timelineMatchesYear($timeline, $selectedYear))
            ->values();

        $milestoneCards = $this->buildMilestoneCards($timelines, $user);

        $overdueCount = $timelines
            ->filter(fn (Timeline $timeline) => $timeline->stages
                ->contains(fn (TimelineStage $stage) => $stage->isOverdue()))
            ->count();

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
            'overdueCount',
            'canSeeAll',
            'milestoneCards',
        ));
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
                    'actual_label' => $stage->actual_date?->format('d/m/Y'),
                    'is_overdue' => $stage->isOverdue(),
                    'note_type' => $stage->note_type,
                    'note_type_label' => $stage->noteTypeLabel(),
                    'note' => $stage->note,
                ];
            })->values()->all();

            return [
                'id' => $timeline->id,
                'name' => $name,
                'description' => $timeline->description,
                'category' => $timeline->category?->name ?: '—',
                'creator' => $timeline->creator?->name ?: ($timeline->creator?->username ?: '—'),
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
