<?php

namespace App\Services;

use App\Models\Timeline;
use App\Models\TimelineStage;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tahapan timeline mandiri: sinkronisasi tahap dan validasi struktur
 * (minimal satu tahap).
 */
class TimelineService
{
    /**
     * Sinkronkan tahapan timeline: update yang ada, buat yang baru, hapus yang tidak dikirim.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function syncStages(Timeline $timeline, array $rows): void
    {
        $keepIds = [];

        foreach (array_values($rows) as $index => $row) {
            $stage = null;

            if (! empty($row['id'])) {
                $stage = $timeline->stages()->whereKey((int) $row['id'])->first();
            }

            // Mode tanggal: "single" (hari H, kolom planned_date) atau "range"
            // (start-end, kolom planned_start_date/planned_end_date). Bila mode
            // tidak dikirim, inferensi dari ada/tidaknya tanggal rentang.
            $dateMode = $row['date_mode'] ?? null;
            if (! in_array($dateMode, TimelineStage::DATE_MODES, true)) {
                $hasRange = ! empty($row['planned_start_date']) || ! empty($row['planned_end_date']);
                $dateMode = $hasRange
                    ? TimelineStage::DATE_MODE_RANGE
                    : TimelineStage::DATE_MODE_SINGLE;
            }
            $isRange = $dateMode === TimelineStage::DATE_MODE_RANGE;

            $attributes = [
                'stage_name' => trim((string) ($row['stage_name'] ?? '')),
                'sequence' => $index + 1,
                'planned_date' => ! $isRange ? (($row['planned_date'] ?? null) ?: null) : null,
                'planned_start_date' => $isRange ? (($row['planned_start_date'] ?? null) ?: null) : null,
                'planned_end_date' => $isRange ? (($row['planned_end_date'] ?? null) ?: null) : null,
                'actual_date' => ($row['actual_date'] ?? null) ?: null,
                'status' => ($row['status'] ?? null) ?: TimelineStage::STATUS_PENDING,
                'note_type' => ($row['note_type'] ?? null) ?: 'fundamental',
                'note' => ($row['note'] ?? null) ?: null,
            ];

            if ($stage) {
                $stage->update($attributes);
            } else {
                $stage = $timeline->stages()->create($attributes);
            }

            $keepIds[] = $stage->id;
        }

        $timeline->stages()->whereNotIn('id', $keepIds)->get()->each->delete();
    }

    /**
     * Validasi isi timeline: minimal satu tahap.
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
    }
}
