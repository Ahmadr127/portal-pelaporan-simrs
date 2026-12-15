<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalHistory extends Model
{
    use HasFactory;

    public const ACTION_LABELS = [
        'submit' => 'Diajukan',
        'review' => 'Direview',
        'approve' => 'Disetujui',
        'reject' => 'Ditolak',
        'revision' => 'Diminta Revisi',
        'implementation' => 'Masuk Implementasi',
        'go_live' => 'Go Live',
        'status' => 'Status Diubah',
        'update' => 'Diperbarui',
    ];

    protected $fillable = [
        'approval_id',
        'action',
        'from_status',
        'to_status',
        'note',
        'actor_id',
    ];

    protected function casts(): array
    {
        return [
            'approval_id' => 'integer',
            'actor_id' => 'integer',
        ];
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(Approval::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? ucfirst((string) $this->action);
    }
}
