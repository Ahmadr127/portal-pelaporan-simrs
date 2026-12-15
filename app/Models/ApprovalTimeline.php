<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalTimeline extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_DONE = 'done';
    public const STATUS_BLOCKED = 'blocked';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_IN_PROGRESS,
        self::STATUS_DONE,
        self::STATUS_BLOCKED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu',
        self::STATUS_IN_PROGRESS => 'Berjalan',
        self::STATUS_DONE => 'Selesai',
        self::STATUS_BLOCKED => 'Terhambat',
    ];

    public const NOTE_TYPES = ['fundamental', 'alert'];

    public const NOTE_TYPE_LABELS = [
        'fundamental' => 'Fundamental',
        'alert' => 'Alert',
    ];

    public const DATE_MODE_SINGLE = 'single';
    public const DATE_MODE_RANGE = 'range';

    public const DATE_MODES = [
        self::DATE_MODE_SINGLE,
        self::DATE_MODE_RANGE,
    ];

    protected $fillable = [
        'approval_id',
        'stage_name',
        'sequence',
        'planned_date',
        'planned_start_date',
        'planned_end_date',
        'actual_date',
        'status',
        'note_type',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'approval_id' => 'integer',
            'sequence' => 'integer',
            'planned_date' => 'date',
            'planned_start_date' => 'date',
            'planned_end_date' => 'date',
            'actual_date' => 'date',
        ];
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function noteTypeLabel(): string
    {
        return self::NOTE_TYPE_LABELS[$this->note_type] ?? ucfirst((string) $this->note_type);
    }

    public function isGoLive(): bool
    {
        return str_contains(mb_strtolower((string) $this->stage_name), 'go live')
            || str_contains(mb_strtolower((string) $this->stage_name), 'golive');
    }

    /**
     * Apakah tahap memakai rentang tanggal (start-end) alih-alih hari H.
     */
    public function isDateRange(): bool
    {
        return $this->planned_start_date !== null || $this->planned_end_date !== null;
    }

    /**
     * Label rencana tanggal: satu tanggal (hari H) atau rentang start-end.
     */
    public function plannedPeriodLabel(): string
    {
        if ($this->isDateRange()) {
            $dates = array_filter([
                $this->planned_start_date?->format('d/m/Y'),
                $this->planned_end_date?->format('d/m/Y'),
            ]);

            return $dates !== [] ? implode(' – ', $dates) : '—';
        }

        return $this->planned_date?->format('d/m/Y') ?? '—';
    }

    public function isOverdue(): bool
    {
        $deadline = $this->planned_end_date ?? $this->planned_date ?? $this->planned_start_date;

        if (! $deadline || $this->status === self::STATUS_DONE) {
            return false;
        }

        return $deadline->isPast();
    }
}
