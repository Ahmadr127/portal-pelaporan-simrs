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

    protected $fillable = [
        'keluhan',
        'category_id',
        'kategori_keluhan',
        'unit_id',
        'unit_name',
        'created_by',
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

    /**
     * Keputusan approval atas keluhan ini (satu keluhan = satu approval).
     */
    public function approval(): HasOne
    {
        return $this->hasOne(Approval::class, 'complaint_report_id');
    }
}
