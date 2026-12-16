<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Timeline extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    protected $fillable = [
        'name',
        'timeline_category_id',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'timeline_category_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TimelineCategory::class, 'timeline_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(TimelineStage::class, 'timeline_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }

    public function currentStage(): ?TimelineStage
    {
        return $this->stages
            ->first(fn (TimelineStage $stage) => $stage->status !== TimelineStage::STATUS_DONE)
            ?? $this->stages->last();
    }

    public function progressPercent(): int
    {
        $total = $this->stages->count();

        if ($total === 0) {
            return 0;
        }

        $done = $this->stages
            ->where('status', TimelineStage::STATUS_DONE)
            ->count();

        return (int) round($done / $total * 100);
    }

    /**
     * Status ringkas timeline berdasarkan status tahap-tahapnya.
     */
    public function progressStatus(): ?string
    {
        if ($this->stages->isEmpty()) {
            return null;
        }

        if ($this->stages->every(fn (TimelineStage $stage) => $stage->status === TimelineStage::STATUS_DONE)) {
            return TimelineStage::STATUS_DONE;
        }

        if ($this->stages->contains(fn (TimelineStage $stage) => $stage->status === TimelineStage::STATUS_BLOCKED)) {
            return TimelineStage::STATUS_BLOCKED;
        }

        if ($this->stages->contains(fn (TimelineStage $stage) => in_array($stage->status, [
            TimelineStage::STATUS_IN_PROGRESS,
            TimelineStage::STATUS_DONE,
        ], true))) {
            return TimelineStage::STATUS_IN_PROGRESS;
        }

        return TimelineStage::STATUS_PENDING;
    }

    public function progressStatusLabel(): string
    {
        $status = $this->progressStatus();

        if ($status === null) {
            return 'Belum ada tahap';
        }

        return TimelineStage::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public function isCompleted(): bool
    {
        return $this->stages->isNotEmpty()
            && $this->stages->every(fn (TimelineStage $stage) => $stage->status === TimelineStage::STATUS_DONE);
    }
}
