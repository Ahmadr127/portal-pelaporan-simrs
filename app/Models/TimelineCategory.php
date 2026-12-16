<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimelineCategory extends Model
{
    use Auditable, HasFactory;

    protected static $autoAudit = true;

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class, 'timeline_category_id');
    }
}
