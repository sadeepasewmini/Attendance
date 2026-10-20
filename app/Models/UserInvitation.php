<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'role',
        'employee_id',
        'invited_by',
        'token_hash',
        'status',
        'expires_at',
        'accepted_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->expires_at);
    }

    public function isValid(): bool
    {
        return $this->status === 'pending' && ! $this->isExpired();
    }

    public function getStatusBadgeAttribute(): string
    {
        if ($this->status === 'accepted') {
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        }

        if ($this->status === 'revoked') {
            return 'bg-slate-100 text-slate-600 border-slate-200';
        }

        if ($this->isExpired() || $this->status === 'expired') {
            return 'bg-red-50 text-red-600 border-red-200';
        }

        return 'bg-amber-50 text-amber-700 border-amber-200';
    }
}
