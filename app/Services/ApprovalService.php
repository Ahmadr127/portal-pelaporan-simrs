<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalHistory;
use App\Models\ApprovalTimeline;
use App\Models\ComplaintReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan transisi status approval.
 *
 * Approval adalah keputusan atas sebuah pelaporan keluhan. Alur utama:
 * draft -> submitted -> review -> approved -> implementation -> go_live
 * Cabang: revision (dikembalikan) dan rejected (ditolak).
 */
class ApprovalService
{
    /**
     * Buat approval otomatis untuk sebuah pelaporan keluhan.
     *
     * Idempoten: bila approval sudah ada, data keluhan tetap disinkronkan
     * agar judul/unit selalu mengikuti keluhan aslinya. Approval yang sudah
     * final (go_live/rejected) tidak diubah lagi agar riwayat keputusan utuh.
     */
    public function createForComplaint(ComplaintReport $report): Approval
    {
        $approval = Approval::firstOrNew(['complaint_report_id' => $report->id]);

        if ($approval->exists && ! $approval->isEditable()) {
            return $approval;
        }

        $approval->fill([
            'title' => $this->complaintTitle($report),
            'unit_id' => $report->unit_id,
            'unit_name' => $report->unit_name,
            'requester_id' => $report->created_by,
        ]);

        if (! $approval->exists) {
            $approval->status = Approval::STATUS_SUBMITTED;
            $approval->priority = 'medium';
            $approval->submitted_at = now();
        }

        $approval->save();

        return $approval;
    }

    /**
     * Judul approval diturunkan dari teks keluhan agar mudah dikenali.
     */
    private function complaintTitle(ComplaintReport $report): string
    {
        $text = trim((string) $report->keluhan);
        $label = $report->kategori_keluhan ?: $report->category?->name;

        if ($text === '') {
            $text = 'Keluhan #'.$report->id;
        }

        $short = mb_strlen($text) > 120 ? mb_substr($text, 0, 117).'...' : $text;

        return $label ? $label.': '.$short : $short;
    }

    /**
     * Aksi yang boleh dilakukan pada status tertentu.
     *
     * @return array<int, string>
     */
    public function allowedActions(Approval $approval): array
    {
        return match ($approval->status) {
            Approval::STATUS_DRAFT => ['submit'],
            Approval::STATUS_SUBMITTED => ['review'],
            Approval::STATUS_REVIEW => ['approve', 'revision', 'reject'],
            Approval::STATUS_REVISION => ['submit'],
            Approval::STATUS_APPROVED => ['implementation'],
            Approval::STATUS_IMPLEMENTATION => ['go_live'],
            default => [],
        };
    }

    /**
     * Status tujuan untuk sebuah aksi.
     */
    public function targetStatus(string $action): string
    {
        return match ($action) {
            'submit' => Approval::STATUS_SUBMITTED,
            'review' => Approval::STATUS_REVIEW,
            'approve' => Approval::STATUS_APPROVED,
            'reject' => Approval::STATUS_REJECTED,
            'revision' => Approval::STATUS_REVISION,
            'implementation' => Approval::STATUS_IMPLEMENTATION,
            'go_live' => Approval::STATUS_GO_LIVE,
            default => throw ValidationException::withMessages(['action' => 'Aksi tidak dikenal.']),
        };
    }

    /**
     * Jalankan aksi transisi status beserta pencatatan riwayat.
     */
    public function transition(Approval $approval, string $action, User $actor, ?string $note = null): Approval
    {
        if (! in_array($action, $this->allowedActions($approval), true)) {
            throw ValidationException::withMessages([
                'action' => 'Aksi "'.$action.'" tidak dapat dilakukan pada status '.$approval->statusLabel().'.',
            ]);
        }

        $target = $this->targetStatus($action);

        if ($action === 'go_live') {
            $this->assertReadyForGoLive($approval);
        }

        return DB::transaction(function () use ($approval, $action, $target, $actor, $note) {
            $from = $approval->status;
            $attributes = ['status' => $target];

            if ($action === 'submit') {
                $attributes['submitted_at'] = now();
            }

            if ($action === 'review') {
                $attributes['reviewed_at'] = now();
            }

            if ($action === 'approve') {
                $attributes['approved_at'] = now();
            }

            if ($action === 'go_live') {
                $attributes['go_live_at'] = now();
            }

            $approval->update($attributes);

            ApprovalHistory::create([
                'approval_id' => $approval->id,
                'action' => $action,
                'from_status' => $from,
                'to_status' => $target,
                'note' => $note,
                'actor_id' => $actor->id,
            ]);

            return $approval->refresh();
        });
    }

    /**
     * Go Live hanya boleh jika semua tahap selesai dan tahap Go Live tersedia.
     */
    public function assertReadyForGoLive(Approval $approval): void
    {
        $timelines = $approval->timelines()->get();

        if ($timelines->isEmpty()) {
            throw ValidationException::withMessages([
                'action' => 'Timeline belum diisi, Go Live tidak dapat dilakukan.',
            ]);
        }

        if (! $timelines->contains(fn (ApprovalTimeline $timeline) => $timeline->isGoLive())) {
            throw ValidationException::withMessages([
                'action' => 'Timeline wajib memiliki tahap Go Live sebagai tahap terakhir.',
            ]);
        }

        $unfinished = $timelines->where('status', '!=', ApprovalTimeline::STATUS_DONE);

        if ($unfinished->isNotEmpty()) {
            throw ValidationException::withMessages([
                'action' => 'Semua tahap timeline harus selesai sebelum Go Live. Tahap belum selesai: '
                    .$unfinished->pluck('stage_name')->implode(', ').'.',
            ]);
        }
    }

    /**
     * Sinkronkan timeline: update yang ada, buat yang baru, hapus yang tidak dikirim.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function syncTimelines(Approval $approval, array $rows): void
    {
        $keepIds = [];

        foreach (array_values($rows) as $index => $row) {
            $timeline = null;

            if (! empty($row['id'])) {
                $timeline = $approval->timelines()->whereKey((int) $row['id'])->first();
            }

            $attributes = [
                'stage_name' => trim((string) ($row['stage_name'] ?? '')),
                'sequence' => $index + 1,
                'planned_date' => ($row['planned_date'] ?? null) ?: null,
                'actual_date' => ($row['actual_date'] ?? null) ?: null,
                'status' => ($row['status'] ?? null) ?: ApprovalTimeline::STATUS_PENDING,
                'note_type' => ($row['note_type'] ?? null) ?: 'fundamental',
                'note' => $row['note'] ?? null,
            ];

            if ($timeline) {
                $timeline->update($attributes);
            } else {
                $timeline = $approval->timelines()->create($attributes);
            }

            $keepIds[] = $timeline->id;
        }

        $approval->timelines()->whereNotIn('id', $keepIds)->get()->each->delete();
    }

    /**
     * Validasi isi timeline: minimal satu tahap dan tahap terakhir harus Go Live.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function assertTimelineStructure(array $rows): void
    {
        if ($rows === []) {
            throw ValidationException::withMessages([
                'timelines' => 'Minimal satu tahap timeline harus diisi.',
            ]);
        }

        $last = end($rows);
        $lastName = mb_strtolower(trim((string) ($last['stage_name'] ?? '')));

        if (! str_contains($lastName, 'go live') && ! str_contains($lastName, 'golive')) {
            throw ValidationException::withMessages([
                'timelines' => 'Tahap terakhir timeline wajib Go Live.',
            ]);
        }
    }
}
