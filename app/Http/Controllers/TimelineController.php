<?php

namespace App\Http\Controllers;

use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use App\Services\TimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Timeline mandiri untuk sistem/fitur: CRUD timeline, tahapan dinamis, dan
 * perubahan status tahap. Kategori diambil dari master timeline_categories.
 */
class TimelineController extends Controller
{
    public function __construct(private readonly TimelineService $timelineService) {}

    public function index(Request $request)
    {
        $query = Timeline::query()
            ->with(['category', 'creator', 'stages'])
            ->latest('id');

        if ($request->filled('search')) {
            $term = '%'.trim((string) $request->input('search')).'%';
            $query->where(function ($q) use ($term) {
                $q->whereLike('name', $term)
                    ->orWhereLike('description', $term)
                    ->orWhereHas('category', fn ($cq) => $cq->whereLike('name', $term))
                    ->orWhereHas('creator', fn ($cq) => $cq->whereLike('name', $term)->orWhereLike('username', $term))
                    ->orWhereHas('stages', fn ($sq) => $sq->whereLike('stage_name', $term));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('timeline_category_id', (int) $request->input('category_id'));
        }

        $timelines = $query->paginate(15)->withQueryString();

        return view('timelines.index', [
            'timelines' => $timelines,
            'categories' => TimelineCategory::orderBy('name')->get(),
            'filters' => [
                'search' => $request->input('search'),
                'category_id' => $request->input('category_id'),
            ],
        ]);
    }

    public function create()
    {
        return view('timelines.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->timelineService->assertTimelineStructure($data['timelines']);

        $timeline = DB::transaction(function () use ($data) {
            $timeline = Timeline::create([
                'name' => trim($data['name']),
                'timeline_category_id' => $data['timeline_category_id'],
                'description' => filled($data['description'] ?? null) ? $data['description'] : null,
                'created_by' => auth()->id(),
            ]);

            $this->timelineService->syncStages($timeline, $data['timelines']);

            return $timeline;
        });

        return redirect()
            ->route('timelines.show', $timeline)
            ->with('success', 'Timeline berhasil dibuat.');
    }

    public function show(Timeline $timeline)
    {
        $timeline->load(['category', 'creator', 'stages']);

        return view('timelines.show', compact('timeline'));
    }

    public function edit(Timeline $timeline)
    {
        $timeline->load(['stages', 'category']);

        return view('timelines.edit', array_merge(
            ['timeline' => $timeline],
            $this->formData($timeline)
        ));
    }

    public function update(Request $request, Timeline $timeline)
    {
        $data = $this->validated($request, $timeline);
        $this->timelineService->assertTimelineStructure($data['timelines']);

        DB::transaction(function () use ($timeline, $data) {
            $timeline->update([
                'name' => trim($data['name']),
                'timeline_category_id' => $data['timeline_category_id'],
                'description' => filled($data['description'] ?? null) ? $data['description'] : null,
            ]);

            $this->timelineService->syncStages($timeline, $data['timelines']);
        });

        return redirect()
            ->route('timelines.show', $timeline)
            ->with('success', 'Timeline berhasil diperbarui.');
    }

    public function destroy(Timeline $timeline)
    {
        $timeline->delete();

        return redirect()
            ->route('timelines.index')
            ->with('success', 'Timeline berhasil dihapus.');
    }

    /**
     * Perbarui status satu tahap timeline dari halaman detail.
     */
    public function updateStageStatus(Request $request, Timeline $timeline, TimelineStage $stage)
    {
        abort_unless((int) $stage->timeline_id === (int) $timeline->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(TimelineStage::STATUSES)],
        ], [
            'status.required' => 'Status tahap wajib dipilih.',
            'status.in' => 'Status tahap tidak valid.',
        ]);

        $stage->update(['status' => $data['status']]);

        return redirect()
            ->route('timelines.show', $timeline)
            ->with('success', 'Status tahap "'.$stage->stage_name.'" diperbarui menjadi '.$stage->statusLabel().'.');
    }

    private function formData(?Timeline $timeline = null): array
    {
        $categories = TimelineCategory::where('is_active', true)
            ->when($timeline?->timeline_category_id, fn ($q) => $q->orWhere('id', $timeline->timeline_category_id))
            ->orderBy('name')
            ->get();

        return [
            'categories' => $categories,
            'noteTypes' => TimelineStage::NOTE_TYPE_LABELS,
        ];
    }

    private function validated(Request $request, ?Timeline $timeline = null): array
    {
        $categoryRule = Rule::exists('timeline_categories', 'id')
            ->where(function ($query) use ($timeline) {
                $query->where('is_active', true);

                if ($timeline?->timeline_category_id) {
                    $query->orWhere('id', $timeline->timeline_category_id);
                }
            });

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'timeline_category_id' => ['required', 'integer', $categoryRule],
            'description' => ['nullable', 'string', 'max:5000'],
            'timelines' => ['required', 'array', 'min:1'],
            'timelines.*.id' => ['nullable', 'integer'],
            'timelines.*.stage_name' => ['required', 'string', 'max:120'],
            'timelines.*.date_mode' => ['nullable', Rule::in(TimelineStage::DATE_MODES)],
            'timelines.*.planned_date' => ['nullable', 'date'],
            'timelines.*.planned_start_date' => ['nullable', 'date', 'required_with:timelines.*.planned_end_date'],
            'timelines.*.planned_end_date' => ['nullable', 'date', 'after_or_equal:timelines.*.planned_start_date', 'required_with:timelines.*.planned_start_date'],
            'timelines.*.actual_date' => ['nullable', 'date'],
            'timelines.*.status' => ['required', Rule::in(TimelineStage::STATUSES)],
            'timelines.*.note_type' => ['nullable', Rule::in(TimelineStage::NOTE_TYPES)],
            'timelines.*.note' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama sistem/fitur wajib diisi.',
            'timeline_category_id.required' => 'Kategori timeline wajib dipilih.',
            'timeline_category_id.exists' => 'Kategori timeline tidak valid/aktif.',
            'timelines.required' => 'Minimal satu tahap timeline harus diisi.',
            'timelines.min' => 'Minimal satu tahap timeline harus diisi.',
            'timelines.*.stage_name.required' => 'Nama tahap timeline wajib diisi.',
            'timelines.*.status.required' => 'Status tahap wajib dipilih.',
            'timelines.*.planned_start_date.required_with' => 'Tanggal mulai wajib diisi bila tanggal selesai diisi.',
            'timelines.*.planned_end_date.required_with' => 'Tanggal selesai wajib diisi bila tanggal mulai diisi.',
            'timelines.*.planned_end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        // Urutan hasil validasi wildcard bisa berbeda dari urutan baris yang dikirim
        // (mis. baris baru tanpa key id). Kembalikan ke urutan indeks asli agar
        // penomoran sequence tahap tetap sesuai form.
        if (isset($data['timelines']) && is_array($data['timelines'])) {
            ksort($data['timelines']);
            $data['timelines'] = array_values($data['timelines']);
        }

        return $data;
    }
}
