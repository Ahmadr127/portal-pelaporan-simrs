<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintReportStatusHistory extends Model
{
    use HasFactory;

    public const ACTION_LABELS = [
        'submit' => 'Diajukan',
        'status' => 'Status Diubah',
        // Label aksi lama (hasil migrasi riwayat approval).
        'review' => 'Direview',
        'approve' => 'Disetujui',
        'reject' => 'Ditolak',
        'revision' => 'Diminta Revisi',
        'implementation' => 'Masuk Implementasi',
        'go_live' => 'Go Live',
        'update' => 'Diperbarui',
    ];

    protected $fillable = [
        'complaint_report_id',
        'action',
        'from_status',
        'to_status',
        'note',
        'actor_id',
    ];

    protected function casts(): array
    {
        return [
            'complaint_report_id' => 'integer',
            'actor_id' => 'integer',
        ];
    }

    public function complaintReport(): BelongsTo
    {
        return $this->belongsTo(ComplaintReport::class, 'complaint_report_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? ucfirst((string) $this->action);
    }

    public function toStatusLabel(): string
    {
        return $this->statusLabel($this->to_status);
    }

    public function fromStatusLabel(): ?string
    {
        return $this->from_status ? $this->statusLabel($this->from_status) : null;
    }

    public function statusLabel(?string $status): string
    {
        if ($status === null) {
            return '—';
        }

        return ComplaintReport::STATUS_LABELS[$status] ?? ucfirst($status);
    }
}
