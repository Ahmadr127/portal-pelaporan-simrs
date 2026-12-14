<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Services\ApprovalService;
use App\Services\Integration\DbUserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly DbUserService $dbUsers,
        private readonly ApprovalService $approvals,
    ) {}

    public function index(Request $request)
    {
        $query = Approval::with(['requester', 'timelines'])
            ->where('requester_id', auth()->id())
            ->latest('id');

        $this->applyFilters($query, $request);

        return view('approvals.index', $this->indexData($query, $request, 'approvals.index', true));
    }

    public function all(Request $request)
    {
        $query = Approval::with(['requester', 'timelines'])->latest('id');

        $this->applyFilters($query, $request);

        return view('approvals.index', $this->indexData($query, $request, 'approvals-all.index', false));
    }

    public function create()
    {
        return view('approvals.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->approvals->assertTimelineStructure($data['timelines']);

        $approval = DB::transaction(function () use ($data) {
            $approval = Approval::create([
                'title' => trim($data['title']),
                'proposal' => trim($data['proposal']),
                'unit_id' => (int) $data['unit_id'],
                'unit_name' => $this->resolveUnitName($data['unit_id']),
                'requester_id' => auth()->id(),
                'status' => Approval::STATUS_DRAFT,
                'priority' => $data['priority'] ?: 'medium',
                'target_go_live' => $data['target_go_live'] ?: null,
            ]);

            $this->approvals->syncTimelines($approval, $data['timelines']);

            return $approval;
        });

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Pengajuan approval berhasil dibuat.');
    }

    public function show(Approval $approval)
    {
        $this->authorizeView($approval);

        $approval->load(['requester', 'timelines', 'histories.actor']);

        return view('approvals.show', [
            'approval' => $approval,
            'allowedActions' => $this->approvals->allowedActions($approval),
        ]);
    }

    public function edit(Approval $approval)
    {
        $this->authorizeManage($approval);

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Pengajuan pada status '.$approval->statusLabel().' tidak dapat diubah.');
        }

        $approval->load(['timelines']);

        return view('approvals.edit', array_merge(
            ['approval' => $approval],
            $this->formData()
        ));
    }

    public function update(Request $request, Approval $approval)
    {
        $this->authorizeManage($approval);

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Pengajuan pada status '.$approval->statusLabel().' tidak dapat diubah.');
        }

        $data = $this->validated($request);
        $this->approvals->assertTimelineStructure($data['timelines']);

        DB::transaction(function () use ($approval, $data) {
            $approval->update([
                'title' => trim($data['title']),
                'proposal' => trim($data['proposal']),
                'unit_id' => (int) $data['unit_id'],
                'unit_name' => $this->resolveUnitName($data['unit_id']),
                'priority' => $data['priority'] ?: 'medium',
                'target_go_live' => $data['target_go_live'] ?: null,
            ]);

            $this->approvals->syncTimelines($approval, $data['timelines']);
        });

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Pengajuan approval berhasil diperbarui.');
    }

    public function destroy(Approval $approval)
    {
        $this->authorizeManage($approval);

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Hanya pengajuan draft/revisi yang dapat dihapus.');
        }

        $approval->delete();

        return redirect()
            ->route('approvals.index')
            ->with('success', 'Pengajuan approval berhasil dihapus.');
    }

    public function submit(Request $request, Approval $approval)
    {
        $this->authorizeManage($approval);

        return $this->runTransition($request, $approval, 'submit');
    }

    public function review(Request $request, Approval $approval)
    {
        return $this->runTransition($request, $approval, 'review');
    }

    public function approve(Request $request, Approval $approval)
    {
        return $this->runTransition($request, $approval, 'approve');
    }

    public function reject(Request $request, Approval $approval)
    {
        return $this->runTransition($request, $approval, 'reject');
    }

    public function revision(Request $request, Approval $approval)
    {
        return $this->runTransition($request, $approval, 'revision');
    }

    public function implementation(Request $request, Approval $approval)
    {
        $this->authorizeManage($approval);

        return $this->runTransition($request, $approval, 'implementation');
    }

    public function goLive(Request $request, Approval $approval)
    {
        return $this->runTransition($request, $approval, 'go_live');
    }

    private function runTransition(Request $request, Approval $approval, string $action)
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'note.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $this->approvals->transition($approval, $action, auth()->user(), $validated['note'] ?? null);

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Status pengajuan diperbarui menjadi '.$approval->refresh()->statusLabel().'.');
    }

    private function authorizeView(Approval $approval): void
    {
        $user = auth()->user();

        if ($user->canViewAllApprovals()) {
            return;
        }

        abort_unless((int) $approval->requester_id === (int) $user->id, 403);
    }

    private function authorizeManage(Approval $approval): void
    {
        abort_unless((int) $approval->requester_id === (int) auth()->id(), 403);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('proposal', 'ilike', "%{$search}%")
                    ->orWhere('unit_name', 'ilike', "%{$search}%")
                    ->orWhereHas('requester', function ($rq) use ($search) {
                        $rq->where('name', 'ilike', "%{$search}%")
                            ->orWhere('username', 'ilike', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), Approval::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority') && in_array($request->input('priority'), Approval::PRIORITIES, true)) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', (int) $request->input('unit_id'));
        }

        if ($request->filled('year')) {
            $year = (int) $request->input('year');
            if ($year >= 2000 && $year <= 2100) {
                $query->whereYear('target_go_live', $year);
            }
        }
    }

    private function indexData($query, Request $request, string $routeName, bool $ownOnly): array
    {
        $perPage = in_array((int) $request->input('per_page', 10), [5, 10, 25, 50, 100])
            ? (int) $request->input('per_page', 10)
            : 10;

        $approvals = $query->paginate($perPage)->withQueryString();

        $units = collect();
        try {
            $units = $this->dbUsers->units();
        } catch (Throwable) {
            $units = collect();
        }

        return [
            'approvals' => $approvals,
            'units' => $units,
            'ownOnly' => $ownOnly,
            'routeName' => $routeName,
            'filters' => [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
                'priority' => $request->input('priority'),
                'unit_id' => $request->input('unit_id'),
                'year' => $request->input('year'),
            ],
            'statuses' => Approval::STATUS_LABELS,
            'priorities' => Approval::PRIORITY_LABELS,
        ];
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
            'units' => $units,
            'unitsError' => $unitsError,
            'defaultUnitId' => $this->currentUserUnitId(),
            'statuses' => ApprovalTimeline::STATUS_LABELS,
            'noteTypes' => ApprovalTimeline::NOTE_TYPE_LABELS,
            'priorities' => Approval::PRIORITY_LABELS,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'proposal' => ['required', 'string', 'max:10000'],
            'unit_id' => ['required', 'integer'],
            'priority' => ['nullable', Rule::in(Approval::PRIORITIES)],
            'target_go_live' => ['nullable', 'date'],
            'timelines' => ['required', 'array', 'min:1'],
            'timelines.*.id' => ['nullable', 'integer'],
            'timelines.*.stage_name' => ['required', 'string', 'max:120'],
            'timelines.*.planned_date' => ['nullable', 'date'],
            'timelines.*.actual_date' => ['nullable', 'date'],
            'timelines.*.status' => ['required', Rule::in(ApprovalTimeline::STATUSES)],
            'timelines.*.note_type' => ['required', Rule::in(ApprovalTimeline::NOTE_TYPES)],
            'timelines.*.note' => ['nullable', 'string', 'max:2000'],
        ], [
            'title.required' => 'Judul pengajuan wajib diisi.',
            'proposal.required' => 'Usulan wajib diisi.',
            'unit_id.required' => 'Unit wajib dipilih.',
            'timelines.required' => 'Timeline wajib diisi.',
            'timelines.min' => 'Minimal satu tahap timeline harus diisi.',
            'timelines.*.stage_name.required' => 'Nama tahap timeline wajib diisi.',
            'timelines.*.status.required' => 'Status tahap wajib dipilih.',
            'timelines.*.note_type.required' => 'Tipe catatan wajib dipilih.',
        ]);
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

    private function resolveUnitName(mixed $unitId): ?string
    {
        if (empty($unitId)) {
            return null;
        }

        try {
            $unit = $this->dbUsers->units()->firstWhere('id', (int) $unitId);

            return $unit->nama_unit ?? null;
        } catch (Throwable) {
            return null;
        }
    }
}
