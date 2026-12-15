<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\ApprovalTimeline;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Approval adalah keputusan atas sebuah pelaporan keluhan.
 *
 * Approval dibuat otomatis saat keluhan dilaporkan. Daftar approval tidak
 * memiliki menu sendiri: pengguna membukanya dari daftar pelaporan keluhan
 * ("Pelaporan Keluhan" untuk milik sendiri, "Report Pelaporan" untuk semua).
 * Controller ini menangani detail persetujuan, input timeline, dan transisi
 * status. Aksi keputusan (Implementasi, Tolak, Go Live) khusus admin pemegang
 * decide_approvals; pengelolaan timeline khusus admin pemegang
 * manage_approval_timelines. Pemilik keluhan hanya melihat detail dan
 * mengedit pelaporannya sendiri.
 */
class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function show(Approval $approval)
    {
        $this->authorizeView($approval);

        $approval->load(['requester', 'timelines', 'histories.actor', 'complaintReport.items.category', 'complaintReport.attachments']);

        return view('approvals.show', [
            'approval' => $approval,
            'allowedActions' => $this->approvals->allowedActions($approval),
        ]);
    }

    public function edit(Approval $approval)
    {
        $this->authorizeManageTimeline();

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Approval pada status '.$approval->statusLabel().' tidak dapat diubah.');
        }

        $approval->load(['timelines', 'complaintReport']);

        return view('approvals.edit', array_merge(
            ['approval' => $approval],
            $this->formData()
        ));
    }

    public function update(Request $request, Approval $approval)
    {
        $this->authorizeManageTimeline();

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Approval pada status '.$approval->statusLabel().' tidak dapat diubah.');
        }

        $data = $this->validated($request);

        if (! empty($data['timelines'])) {
            $this->approvals->assertTimelineStructure($data['timelines']);
        }

        DB::transaction(function () use ($approval, $data) {
            $attributes = [];

            if (array_key_exists('priority', $data)) {
                $attributes['priority'] = $data['priority'] ?: 'medium';
            }

            if (array_key_exists('target_go_live', $data)) {
                $attributes['target_go_live'] = $data['target_go_live'] ?: null;
            }

            if (array_key_exists('harapan_solusi', $data)) {
                $attributes['harapan_solusi'] = $data['harapan_solusi'] ?: null;
            }

            if ($attributes !== []) {
                $approval->update($attributes);
            }

            if (! empty($data['timelines'])) {
                $this->approvals->syncTimelines($approval, $data['timelines']);
            }
        });

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Persetujuan dan timeline berhasil diperbarui.');
    }

    public function reject(Request $request, Approval $approval)
    {
        $this->authorizeDecide();

        return $this->runTransition($request, $approval, 'reject');
    }

    public function implementation(Request $request, Approval $approval)
    {
        $this->authorizeDecide();

        return $this->runTransition($request, $approval, 'implementation');
    }

    public function goLive(Request $request, Approval $approval)
    {
        $this->authorizeDecide();

        return $this->runTransition($request, $approval, 'go_live');
    }

    /**
     * Ubah status approval secara bebas (CRUD status) dari modal Aksi Tersedia.
     * Admin dapat memilih status apa pun, termasuk membuka kembali status final.
     */
    public function updateStatus(Request $request, Approval $approval)
    {
        $this->authorizeDecide();

        $data = $request->validate([
            'status' => ['required', Rule::in(Approval::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $this->approvals->setStatus($approval, $data['status'], auth()->user(), $data['note'] ?? null);

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Status approval diperbarui menjadi '.$approval->refresh()->statusLabel().'.');
    }

    /**
     * Perbarui status satu tahap timeline dari halaman detail.
     *
     * Status tahap tidak lagi diubah dari form edit; input status dipindahkan
     * ke halaman detail agar perubahan progres tercatat langsung saat dipantau.
     */
    public function updateTimelineStatus(Request $request, Approval $approval, ApprovalTimeline $timeline)
    {
        $this->authorizeManageTimeline();

        abort_unless((int) $timeline->approval_id === (int) $approval->id, 404);

        if (! $approval->isEditable()) {
            return redirect()
                ->route('approvals.show', $approval)
                ->with('error', 'Approval pada status '.$approval->statusLabel().' tidak dapat diubah.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(ApprovalTimeline::STATUSES)],
        ], [
            'status.required' => 'Status tahap wajib dipilih.',
        ]);

        $timeline->update(['status' => $data['status']]);

        return redirect()
            ->route('approvals.show', $approval)
            ->with('success', 'Status tahap "'.$timeline->stage_name.'" diperbarui menjadi '.$timeline->statusLabel().'.');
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
            ->with('success', 'Status approval diperbarui menjadi '.$approval->refresh()->statusLabel().'.');
    }

    private function authorizeView(Approval $approval): void
    {
        $user = auth()->user();

        if ($user->canViewAllApprovals() || $user->hasPermission('view_all_complaint_reports')) {
            return;
        }

        abort_unless((int) $approval->requester_id === (int) $user->id, 403);
    }

    /**
     * Kelola timeline (tombol Tindak Lanjut, ubah prioritas/target, dan status
     * tahap) khusus pemegang manage_approval_timelines. Pemilik keluhan hanya
     * dapat melihat detail dan mengedit pelaporannya sendiri.
     */
    private function authorizeManageTimeline(): void
    {
        abort_unless(auth()->user()->canManageApprovalTimelines(), 403);
    }

    /**
     * Aksi keputusan (Implementasi, Tolak, Go Live) khusus pemegang
     * decide_approvals.
     */
    private function authorizeDecide(): void
    {
        abort_unless(auth()->user()->canDecideApprovals(), 403);
    }

    private function formData(): array
    {
        return [
            'noteTypes' => ApprovalTimeline::NOTE_TYPE_LABELS,
            'priorities' => Approval::PRIORITY_LABELS,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'priority' => ['nullable', Rule::in(Approval::PRIORITIES)],
            'target_go_live' => ['nullable', 'date'],
            'harapan_solusi' => ['nullable', 'string', 'max:5000'],
            'timelines' => ['nullable', 'array'],
            'timelines.*.id' => ['nullable', 'integer'],
            'timelines.*.stage_name' => ['required', 'string', 'max:120'],
            'timelines.*.date_mode' => ['nullable', Rule::in(ApprovalTimeline::DATE_MODES)],
            'timelines.*.planned_date' => ['nullable', 'date'],
            'timelines.*.planned_start_date' => ['nullable', 'date', 'required_with:timelines.*.planned_end_date'],
            'timelines.*.planned_end_date' => ['nullable', 'date', 'after_or_equal:timelines.*.planned_start_date', 'required_with:timelines.*.planned_start_date'],
            'timelines.*.actual_date' => ['nullable', 'date'],
            'timelines.*.status' => ['required', Rule::in(ApprovalTimeline::STATUSES)],
            'timelines.*.note_type' => ['nullable', Rule::in(ApprovalTimeline::NOTE_TYPES)],
            'timelines.*.note' => ['nullable', 'string', 'max:2000'],
        ], [
            'harapan_solusi.max' => 'Harapan/Solusi maksimal 5000 karakter.',
            'timelines.*.stage_name.required' => 'Nama tahap timeline wajib diisi.',
            'timelines.*.status.required' => 'Status tahap wajib dipilih.',
            'timelines.*.planned_start_date.required_with' => 'Tanggal mulai wajib diisi bila tanggal selesai diisi.',
            'timelines.*.planned_end_date.required_with' => 'Tanggal selesai wajib diisi bila tanggal mulai diisi.',
            'timelines.*.planned_end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);
    }
}

