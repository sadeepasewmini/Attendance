<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'leader_id',
        'created_by',
        'priority',
        'status',
        'start_date',
        'deadline',
        'actual_completion_date',
        'progress_percent',
        'estimated_total_hours',
        'is_archived',
    ];

    protected $casts = [
        'start_date' => 'date',
        'deadline' => 'date',
        'actual_completion_date' => 'date',
        'progress_percent' => 'integer',
        'estimated_total_hours' => 'decimal:2',
        'is_archived' => 'boolean',
    ];

    public function leader(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'leader_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'project_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function projectMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Generate the next sequential unique project code (e.g., PRJ-001).
     */
    public static function generateNextCode(): string
    {
        $maxNumber = 0;

        $existingCodes = static::query()
            ->where('code', 'like', 'PRJ-%')
            ->pluck('code');

        foreach ($existingCodes as $code) {
            if (preg_match('/^PRJ-(\d+)$/i', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        $candidate = sprintf('PRJ-%03d', $nextNumber);

        while (static::query()->where('code', $candidate)->exists()) {
            $nextNumber++;
            $candidate = sprintf('PRJ-%03d', $nextNumber);
        }

        return $candidate;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('is_archived', true);
    }

    public function isOverdue(): bool
    {
        if ($this->status === 'completed' || $this->status === 'cancelled') {
            return false;
        }

        return $this->deadline && $this->deadline->isPast() && ! $this->deadline->isToday();
    }

    public function getPriorityBadgeColorAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'bg-red-100 text-red-700 border-red-200',
            'high' => 'bg-amber-100 text-amber-700 border-amber-200',
            'medium' => 'bg-blue-100 text-blue-700 border-blue-200',
            'low' => 'bg-slate-100 text-slate-700 border-slate-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'in_progress' => 'bg-blue-100 text-blue-700 border-blue-200',
            'on_hold' => 'bg-amber-100 text-amber-700 border-amber-200',
            'planning' => 'bg-purple-100 text-purple-700 border-purple-200',
            'not_started' => 'bg-slate-100 text-slate-700 border-slate-200',
            'cancelled' => 'bg-rose-100 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
