<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ComplaintReport extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SELESAI = 'selesai';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_REJECTED,
        self::STATUS_SELESAI,
    ];

    /**
     * Status yang dapat dipilih saat admin mengubah status pelaporan.
     */
    public const DECISION_STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_REJECTED,
        self::STATUS_SELESAI,
    ];

    public const STATUS_LABELS = [
        self::STATUS_SUBMITTED => 'Baru / Diajukan',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_REJECTED => 'Reject',
        self::STATUS_SELESAI => 'Selesai',
    ];

    protected $fillable = [
        'keluhan',
        'category_id',
        'kategori_keluhan',
        'unit_id',
        'unit_name',
        'created_by',
        'status',
        'harapan_solusi',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'unit_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'category_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ComplaintReportItem::class, 'complaint_report_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintReportAttachment::class, 'complaint_report_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ComplaintReportStatusHistory::class, 'complaint_report_id')
            ->latest('id');
    }

    public function latestStatusHistory(): HasOne
    {
        return $this->hasOne(ComplaintReportStatusHistory::class, 'complaint_report_id')
            ->latestOfMany('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'bg-sky-100 text-sky-800',
            self::STATUS_IN_PROGRESS => 'bg-blue-100 text-blue-800',
            self::STATUS_REJECTED => 'bg-red-100 text-red-800',
            self::STATUS_SELESAI => 'bg-emerald-100 text-emerald-800',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}
