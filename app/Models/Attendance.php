<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'employee_id',
        'shift_id',
        'attendance_date',
        'check_in',
        'check_out',
        'working_hours',
        'break_duration',
        'overtime_hours',
        'status',
        'late_minutes',
        'early_departure_minutes',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'working_hours' => 'decimal:2',
        'break_duration' => 'integer',
        'overtime_hours' => 'decimal:2',
        'late_minutes' => 'integer',
        'early_departure_minutes' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function overtime(): HasOne
    {
        return $this->hasOne(Overtime::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getFormattedCheckInAttribute(): ?string
    {
        return $this->check_in ? $this->check_in->format('h:i A') : null;
    }

    public function getFormattedCheckOutAttribute(): ?string
    {
        return $this->check_out ? $this->check_out->format('h:i A') : null;
    }

    public function getFormattedDurationAttribute(): string
    {
        $hours = floor($this->working_hours);
        $minutes = round(($this->working_hours - $hours) * 60);

        return sprintf('%dh %02dm', $hours, $minutes);
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'present' => ['label' => 'Present', 'color' => 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/30 dark:text-emerald-400', 'icon' => '🟢'],
            'late' => ['label' => 'Late', 'color' => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/30 dark:text-amber-400', 'icon' => '🟠'],
            'absent' => ['label' => 'Absent', 'color' => 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-900/30 dark:text-rose-400', 'icon' => '🔴'],
            'half_day' => ['label' => 'Half Day', 'color' => 'bg-yellow-100 text-yellow-800 border-yellow-300 dark:bg-yellow-900/30 dark:text-yellow-400', 'icon' => '🟡'],
            'leave' => ['label' => 'Leave', 'color' => 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-900/30 dark:text-blue-400', 'icon' => '🔵'],
            'holiday' => ['label' => 'Holiday', 'color' => 'bg-purple-100 text-purple-800 border-purple-300 dark:bg-purple-900/30 dark:text-purple-400', 'icon' => '🎉'],
            'off_day' => ['label' => 'Weekend Off', 'color' => 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-400', 'icon' => '⚪'],
            default => ['label' => ucfirst($this->status), 'color' => 'bg-gray-100 text-gray-800 border-gray-300', 'icon' => '⚪'],
        };
    }

    public function isWeekend(): bool
    {
        return $this->attendance_date ? Carbon::parse($this->attendance_date)->isWeekend() : false;
    }
}
