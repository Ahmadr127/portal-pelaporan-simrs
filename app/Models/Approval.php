<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Approval extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_REVIEW = 'review';
    public const STATUS_REVISION = 'revision';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_IMPLEMENTATION = 'implementation';
    public const STATUS_GO_LIVE = 'go_live';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_REVIEW,
        self::STATUS_REVISION,
        self::STATUS_APPROVED,
        self::STATUS_IMPLEMENTATION,
        self::STATUS_GO_LIVE,
        self::STATUS_REJECTED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Diajukan',
        self::STATUS_REVIEW => 'Review',
        self::STATUS_REVISION => 'Revisi',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_IMPLEMENTATION => 'Implementasi',
        self::STATUS_GO_LIVE => 'Go Live',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    public const PRIORITY_LABELS = [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'critical' => 'Kritis',
    ];

    protected $fillable = [
        'complaint_report_id',
        'title',
        'unit_id',
        'unit_name',
        'requester_id',
        'status',
        'priority',
        'target_go_live',
        'harapan_solusi',
        'submitted_at',
        'reviewed_at',
        'approved_at',
        'go_live_at',
    ];

    protected function casts(): array
    {
        return [
            'complaint_report_id' => 'integer',
            'unit_id' => 'integer',
            'requester_id' => 'integer',
            'target_go_live' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'go_live_at' => 'datetime',
        ];
    }

    public function complaintReport(): BelongsTo
    {
        return $this->belongsTo(ComplaintReport::class, 'complaint_report_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(ApprovalTimeline::class)->orderBy('sequence')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class)->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function priorityLabel(): string
    {
        return self::PRIORITY_LABELS[$this->priority] ?? ucfirst((string) $this->priority);
    }

    /**
     * Approval masih dapat diperbarui (prioritas, target, timeline) selama
     * belum ditutup. Status `go_live` dan `rejected` bersifat final.
     */
    public function isEditable(): bool
    {
        return ! in_array($this->status, [self::STATUS_GO_LIVE, self::STATUS_REJECTED], true);
    }

    public function currentStage(): ?ApprovalTimeline
    {
        return $this->timelines
            ->first(fn (ApprovalTimeline $timeline) => $timeline->status !== ApprovalTimeline::STATUS_DONE)
            ?? $this->timelines->last();
    }

    public function progressPercent(): int
    {
        $total = $this->timelines->count();

        if ($total === 0) {
            return 0;
        }

        $done = $this->timelines
            ->where('status', ApprovalTimeline::STATUS_DONE)
            ->count();

        return (int) round($done / $total * 100);
    }

    public function daysToGoLive(): ?int
    {
        if (! $this->target_go_live) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->target_go_live->startOfDay(), false);
    }
}
