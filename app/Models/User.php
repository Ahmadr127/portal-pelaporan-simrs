<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'db_user_id',
        'name',
        'nik',
        'username',
        'email',
        'password',
        'role_id',
        'is_active',
        'must_change_password',
        'failed_attempts',
        'locked_until',
        'last_login_at',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'db_user_id' => 'integer',
        ];
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole($role): bool
    {
        if (is_string($role)) {
            return $this->role?->name === $role;
        }

        return $this->role?->id === $role->id;
    }

    public function hasPermission($permission): bool
    {
        return (bool) $this->role?->hasPermission($permission);
    }

    /**
     * Boleh melihat seluruh pengajuan approval lintas pengguna.
     *
     * Reviewer dan approver secara implisit melihat semua pengajuan
     * karena mereka harus memutuskan pengajuan milik orang lain.
     */
    public function canViewAllApprovals(): bool
    {
        return $this->hasPermission('view_all_approvals')
            || $this->hasPermission('review_approvals')
            || $this->hasPermission('approve_approvals');
    }

    /**
     * Boleh membuka modul approval (daftar/detail).
     *
     * Dipakai untuk menyembunyikan tautan approval pada halaman keluhan
     * agar pengguna tanpa akses approval tidak menabrak 403.
     */
    public function canAccessApprovals(): bool
    {
        return $this->hasPermission('manage_approvals') || $this->canViewAllApprovals();
    }
}
