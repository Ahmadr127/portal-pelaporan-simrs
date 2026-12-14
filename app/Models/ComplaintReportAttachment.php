<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintReportAttachment extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    protected $fillable = [
        'complaint_report_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'complaint_report_id' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(ComplaintReport::class, 'complaint_report_id');
    }
}
