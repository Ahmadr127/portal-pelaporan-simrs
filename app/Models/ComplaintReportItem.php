<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintReportItem extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    protected $fillable = [
        'complaint_report_id',
        'category_id',
        'kategori_keluhan',
        'keluhan',
    ];

    protected function casts(): array
    {
        return [
            'complaint_report_id' => 'integer',
            'category_id' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(ComplaintReport::class, 'complaint_report_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'category_id');
    }
}
