<?php

namespace App\Http\Controllers;

use App\Exports\ComplaintReportExport;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReport;
use App\Models\ComplaintReportStatusHistory;
use App\Services\Integration\DbUserService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ComplaintReportController extends Controller
{
    public function __construct(
        private readonly DbUserService $dbUsers,
    ) {}

    public function index(Request $request)
    {
        $query = ComplaintReport::with(['creator.role', 'category', 'items.category', 'latestStatusHistory'])
            ->where('created_by', auth()->id())
            ->latest();

        $this->applyFilters($query, $request);

        return view('complaint-reports.index', $this->indexData($query, $request));
    }

    public function report(Request $request)
    {
        $query = ComplaintReport::with(['creator.role', 'category', 'items.category', 'latestStatusHistory'])->latest();

        $this->applyFilters($query, $request);

        return view('complaint-reports.report', $this->indexData($query, $request));
    }

    public function exportExcel(Request $request)
    {
        $reports = $this->exportQuery($request)->get();

        return Excel::download(
            new ComplaintReportExport($this->exportRows($reports)),
            'laporan-keluhan-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $reports = $this->exportQuery($request)->get();
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $pdf = Pdf::loadView('complaint-reports.export-pdf', [
            'rows' => $this->exportRows($reports),
            'total' => $reports->count(),
            'period' => $dateFrom->format('d/m/Y').' - '.$dateTo->format('d/m/Y'),
            'unitLabel' => $this->unitLabel($request->input('unit_id')),
            'categoryLabel' => ComplaintCategory::find($request->input('category_id'))?->name,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape')
            ->setOption('enable_font_subsetting', true);

        return $pdf->download('laporan-keluhan-'.now()->format('Ymd-His').'.pdf');
    }

    private function exportQuery(Request $request)
    {
        $query = ComplaintReport::with(['creator', 'category', 'items', 'attachments'])
            ->orderBy('created_at')
            ->orderBy('id');

        $this->applyFilters($query, $request);

        return $query;
    }

    /**
     * Baris data bersama untuk export Excel dan PDF.
     *
     * @return array<int, array<int, mixed>>
     */
    private function exportRows($reports): array
    {
        return $reports->values()->map(function (ComplaintReport $report, int $index) {
            $categories = $report->items
                ->pluck('kategori_keluhan')
                ->filter()
                ->whenEmpty(fn () => collect([$report->kategori_keluhan ?: ($report->category->name ?? '')]))
                ->filter()
                ->unique()
                ->values();

            $complaints = $report->items->pluck('keluhan')->filter()->values();
            if ($complaints->isEmpty()) {
                $complaints = collect([(string) $report->keluhan]);
            }

            $complaintText = $complaints->count() > 1
                ? $complaints->map(fn (string $text, int $i) => ($i + 1).'. '.$text)->implode("\n")
                : (string) $complaints->first();

            return [
                $index + 1,
                $report->created_at?->format('d/m/Y H:i') ?? '-',
                $report->unit_name ?: '-',
                $categories->implode(', ') ?: '-',
                $complaintText,
                $complaints->count() ?: '0',
                $report->creator->name ?? $report->creator->username ?? '-',
                $report->attachments->count() ?: '0',
            ];
        })->all();
    }

    private function unitLabel(mixed $unitId): ?string
    {
        if (blank($unitId)) {
            return null;
        }

        try {
            $unit = $this->dbUsers->units()->firstWhere('id', (int) $unitId);

            return $unit ? $unit->nama_unit.($unit->kode_unit ? ' ('.$unit->kode_unit.')' : '') : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $like = "%{$s}%";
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
        }
        if ($request->filled('category_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('category_id', $request->category_id)
                    ->orWhereHas('items', fn ($iq) => $iq->where('category_id', $request->category_id));
            });
        }
        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }

        [$dateFrom, $dateTo] = $this->dateRange($request);
        $query->whereBetween('created_at', [$dateFrom, $dateTo]);
    }

    /**
     * Rentang tanggal filter. Default: awal sampai akhir bulan berjalan.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function dateRange(Request $request): array
    {
        $dateFrom = $this->parseDate($request->input('date_from')) ?? now()->startOfMonth();
        $dateTo = $this->parseDate($request->input('date_to')) ?? now()->endOfMonth();

        if ($dateFrom->gt($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [$dateFrom->copy()->startOfDay(), $dateTo->copy()->endOfDay()];
    }

    private function parseDate(mixed $value): ?Carbon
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

    private function indexData($query, Request $request): array
    {
        $reports = $query->paginate(15)->withQueryString();
        $categories = ComplaintCategory::orderBy('name')->get();

        $units = collect();
        try {
            $units = $this->dbUsers->units();
        } catch (Throwable) {
            $units = collect();
        }

        [$dateFrom, $dateTo] = $this->dateRange($request);

        return [
            'reports' => $reports,
            'categories' => $categories,
            'units' => $units,
            'filters' => [
                'search' => $request->input('search'),
                'category_id' => $request->input('category_id'),
                'unit_id' => $request->input('unit_id'),
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
            ],
        ];
    }

    public function create()
    {
        return view('complaint-reports.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $unitName = $this->resolveUnitName($data['unit_id'] ?? null);

        $report = DB::transaction(function () use ($request, $data, $unitName) {
            $category = ComplaintCategory::find($data['category_id']);

            $report = ComplaintReport::create([
                'keluhan' => $data['keluhan'],
                'category_id' => $category?->id,
                'kategori_keluhan' => $category?->name,
                'unit_id' => $data['unit_id'] ?: null,
                'unit_name' => $unitName,
                'created_by' => auth()->id(),
                'status' => ComplaintReport::STATUS_SUBMITTED,
                'harapan_solusi' => filled($data['harapan_solusi'] ?? null) ? $data['harapan_solusi'] : null,
            ]);

            // Satu keluhan = satu item (menjaga kompatibilitas export & tampilan lama).
            $report->items()->create([
                'category_id' => $category?->id,
                'kategori_keluhan' => $category?->name,
                'keluhan' => $data['keluhan'],
            ]);

            $this->storeAttachments($report, $request);

            ComplaintReportStatusHistory::create([
                'complaint_report_id' => $report->id,
                'action' => 'submit',
                'from_status' => null,
                'to_status' => ComplaintReport::STATUS_SUBMITTED,
                'note' => null,
                'actor_id' => auth()->id(),
            ]);

            return $report;
        });

        return redirect()
            ->route('complaint-reports.index')
            ->with('success', 'Pelaporan berhasil dikirim dengan status '.ComplaintReport::STATUS_LABELS[ComplaintReport::STATUS_SUBMITTED].'.');
    }

    public function show(ComplaintReport $complaintReport)
    {
        $this->authorizeView($complaintReport);

        $complaintReport->load([
            'creator.role',
            'category',
            'items.category',
            'attachments',
            'statusHistories.actor',
        ]);

        return view('complaint-reports.show', compact('complaintReport'));
    }

    public function edit(ComplaintReport $complaintReport)
    {
        $complaintReport->load(['items', 'attachments']);

        return view('complaint-reports.edit', array_merge(
            ['complaintReport' => $complaintReport],
            $this->formData()
        ));
    }

    public function update(Request $request, ComplaintReport $complaintReport)
    {
        $data = $this->validated($request);
        $unitName = $this->resolveUnitName($data['unit_id'] ?? null);

        DB::transaction(function () use ($request, $complaintReport, $data, $unitName) {
            $category = ComplaintCategory::find($data['category_id']);

            $complaintReport->update([
                'keluhan' => $data['keluhan'],
                'category_id' => $category?->id,
                'kategori_keluhan' => $category?->name,
                'unit_id' => $data['unit_id'] ?: null,
                'unit_name' => $unitName,
                'harapan_solusi' => filled($data['harapan_solusi'] ?? null) ? $data['harapan_solusi'] : null,
            ]);

            $complaintReport->items()->get()->each->delete();
            $complaintReport->items()->create([
                'category_id' => $category?->id,
                'kategori_keluhan' => $category?->name,
                'keluhan' => $data['keluhan'],
            ]);

            $this->storeAttachments($complaintReport, $request);
            $this->deleteMarkedAttachments($complaintReport, $request);
        });

        return redirect()->route('complaint-reports.index')->with('success', 'Pelaporan berhasil diperbarui.');
    }

    public function destroy(ComplaintReport $complaintReport)
    {
        foreach ($complaintReport->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }
        $complaintReport->delete();

        return redirect()->route('complaint-reports.index')->with('success', 'Pelaporan berhasil dihapus.');
    }

    /**
     * Ubah status pelaporan oleh admin pemegang permission decide_complaint_reports.
     * Status tujuan: in_progress, rejected, atau selesai. Catatan opsional.
     */
    public function updateStatus(Request $request, ComplaintReport $complaintReport)
    {
        abort_unless(auth()->user()->canDecideComplaintReports(), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(ComplaintReport::DECISION_STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $note = filled($data['note'] ?? null) ? trim((string) $data['note']) : null;

        DB::transaction(function () use ($complaintReport, $data, $note) {
            $from = $complaintReport->status;
            $to = $data['status'];

            if ($from === $to) {
                return;
            }

            $complaintReport->update(['status' => $to]);

            ComplaintReportStatusHistory::create([
                'complaint_report_id' => $complaintReport->id,
                'action' => 'status',
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'actor_id' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('complaint-reports.show', $complaintReport)
            ->with('success', 'Status pelaporan diperbarui menjadi '.$complaintReport->refresh()->statusLabel().'.');
    }

    private function authorizeView(ComplaintReport $complaintReport): void
    {
        $user = auth()->user();

        if ($user->hasPermission('view_all_complaint_reports') || $user->canDecideComplaintReports()) {
            return;
        }

        abort_unless((int) $complaintReport->created_by === (int) $user->id, 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'unit_id' => ['required', 'integer'],
            'category_id' => ['required', 'integer', Rule::exists('complaint_categories', 'id')->where('is_active', true)],
            'keluhan' => ['required', 'string', 'max:5000'],
            'harapan_solusi' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ], [
            'unit_id.required' => 'Unit wajib dipilih.',
            'category_id.required' => 'Kategori keluhan wajib dipilih.',
            'category_id.exists' => 'Kategori keluhan tidak valid/aktif.',
            'keluhan.required' => 'Keluhan wajib diisi.',
            'harapan_solusi.max' => 'Harapan/Solusi maksimal 5000 karakter.',
            'attachments.*.max' => 'Ukuran lampiran maksimal 5MB.',
            'attachments.*.mimes' => 'Format lampiran harus jpg, jpeg, png, atau pdf.',
        ]);
    }

    private function formData(): array
    {
        $units = collect();
        $unitsError = null;
        try {
            $units = $this->dbUsers->units();
        } catch (Throwable $e) {
            $unitsError = $e->getMessage();
        }

        return [
            'categories' => ComplaintCategory::where('is_active', true)->orderBy('name')->get(),
            'units' => $units,
            'unitsError' => $unitsError,
            'defaultUnitId' => $this->currentUserUnitId(),
        ];
    }

    private function currentUserUnitId(): ?int
    {
        $dbUserId = auth()->user()?->db_user_id;

        if (! $dbUserId) {
            return null;
        }

        try {
            $profile = $this->dbUsers->find($dbUserId);

            return $profile && $profile->unit_id !== null ? (int) $profile->unit_id : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function resolveUnitName($unitId): ?string
    {
        if (empty($unitId)) {
            return null;
        }

        try {
            $units = $this->dbUsers->units();
            $match = $units->firstWhere('id', (int) $unitId);

            return $match->nama_unit ?? null;
        } catch (Throwable) {
            return null;
        }
    }

    private function storeAttachments(ComplaintReport $report, Request $request): void
    {
        foreach ($request->file('attachments', []) as $file) {
            if (! $file) {
                continue;
            }
            $path = $file->store('complaint-attachments', 'public');
            $report->attachments()->create([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function deleteMarkedAttachments(ComplaintReport $report, Request $request): void
    {
        $ids = collect($request->input('remove_attachments', []))->filter()->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return;
        }

        $attachments = $report->attachments()->whereIn('id', $ids)->get();
        foreach ($attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
            $attachment->delete();
        }
    }
}
