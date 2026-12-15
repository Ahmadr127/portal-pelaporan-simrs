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
 * draft/submitted/review/revision/approved -> implementation -> go_live
 * Cabang: rejected (ditolak) dari status yang belum final.
 * Aksi keputusan (Implementasi, Tolak, Go Live) khusus pemegang
 * permission `decide_approvals`; pengelolaan timeline khusus
 * `manage_approval_timelines`.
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
     * Alur: status belum final -> Implementasi atau Tolak;
     * status implementasi -> Selesai / Go Live.
     *
     * @return array<int, string>
     */
    public function allowedActions(Approval $approval): array
    {
        return match ($approval->status) {
            Approval::STATUS_DRAFT,
            Approval::STATUS_SUBMITTED,
            Approval::STATUS_REVIEW,
            Approval::STATUS_REVISION,
            Approval::STATUS_APPROVED => ['implementation', 'reject'],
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
            'implementation' => Approval::STATUS_IMPLEMENTATION,
            'reject' => Approval::STATUS_REJECTED,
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

        return DB::transaction(function () use ($approval, $action, $target, $actor, $note) {
            $from = $approval->status;
            $attributes = ['status' => $target];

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
     * Ubah status approval secara bebas (CRUD status) oleh admin.
     *
     * Berbeda dengan transition(), method ini tidak dibatasi allowedActions():
     * admin dapat memindahkan approval ke status apa pun, termasuk membuka
     * kembali status final (Go Live / Ditolak).
     */
    public function setStatus(Approval $approval, string $status, User $actor, ?string $note = null): Approval
    {
        if (! in_array($status, Approval::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Status tidak valid.']);
        }

        return DB::transaction(function () use ($approval, $status, $actor, $note) {
            $from = $approval->status;

            if ($from === $status) {
                return $approval;
            }

            $attributes = ['status' => $status];

            if ($status === Approval::STATUS_GO_LIVE) {
                $attributes['go_live_at'] = now();
            } elseif ($from === Approval::STATUS_GO_LIVE) {
                $attributes['go_live_at'] = null;
            }

            $approval->update($attributes);

            ApprovalHistory::create([
                'approval_id' => $approval->id,
                'action' => 'status',
                'from_status' => $from,
                'to_status' => $status,
                'note' => $note,
                'actor_id' => $actor->id,
            ]);

            return $approval->refresh();
        });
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

            // Mode tanggal: "single" (hari H, kolom planned_date) atau "range"
            // (start-end, kolom planned_start_date/planned_end_date). Bila mode
            // tidak dikirim, inferensi dari ada/tidaknya tanggal rentang.
            $dateMode = $row['date_mode'] ?? null;
            if (! in_array($dateMode, ApprovalTimeline::DATE_MODES, true)) {
                $hasRange = ! empty($row['planned_start_date']) || ! empty($row['planned_end_date']);
                $dateMode = $hasRange
                    ? ApprovalTimeline::DATE_MODE_RANGE
                    : ApprovalTimeline::DATE_MODE_SINGLE;
            }
            $isRange = $dateMode === ApprovalTimeline::DATE_MODE_RANGE;

            $attributes = [
                'stage_name' => trim((string) ($row['stage_name'] ?? '')),
                'sequence' => $index + 1,
                'planned_date' => ! $isRange ? (($row['planned_date'] ?? null) ?: null) : null,
                'planned_start_date' => $isRange ? (($row['planned_start_date'] ?? null) ?: null) : null,
                'planned_end_date' => $isRange ? (($row['planned_end_date'] ?? null) ?: null) : null,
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
