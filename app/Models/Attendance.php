<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'employee_id',
        'shift_id',
        'work_location',
        'worked_day_shift',
        'worked_night_shift',
        'attendance_date',
        'check_in',
        'check_out',
        'regular_hours',
        'working_hours',
        'break_duration',
        'overtime_hours',
        'night_hours',
        'status',
        'late_minutes',
        'early_departure_minutes',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'worked_day_shift' => 'boolean',
        'worked_night_shift' => 'boolean',
        'attendance_date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'regular_hours' => 'decimal:2',
        'working_hours' => 'decimal:2',
        'break_duration' => 'integer',
        'overtime_hours' => 'decimal:2',
        'night_hours' => 'decimal:2',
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

    public function extraWorks(): HasMany
    {
        return $this->hasMany(ExtraWork::class);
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

    public function getNightDaysAttribute(): int
    {
        if (($this->work_location ?? 'office') === 'remote' || ! $this->check_out) {
            return 0;
        }

        $otEnd = \Carbon\Carbon::parse($this->attendance_date)->setTime(19, 0, 0);

        return \Carbon\Carbon::parse($this->check_out)->greaterThan($otEnd) ? 1 : 0;
    }

    public function getIsNightDayAttribute(): bool
    {
        return $this->night_days > 0;
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'present' => ['label' => 'Present', 'color' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => '🟢', 'lucide_icon' => 'calendar-check'],
            'late' => ['label' => 'Late', 'color' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => '🟠', 'lucide_icon' => 'clock-alert'],
            'absent' => ['label' => 'Absent', 'color' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => '🔴', 'lucide_icon' => 'calendar-x'],
            'half_day' => ['label' => 'Half Day', 'color' => 'bg-yellow-50 text-yellow-800 border-yellow-200', 'icon' => '🟡', 'lucide_icon' => 'clock'],
            'leave' => ['label' => 'Leave', 'color' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => '🔵', 'lucide_icon' => 'calendar-days'],
            'holiday' => ['label' => 'Holiday', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎉', 'lucide_icon' => 'calendar-range'],
            'off_day' => ['label' => 'Weekend Off', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '⚪', 'lucide_icon' => 'calendar'],
            default => ['label' => ucfirst($this->status), 'color' => 'bg-gray-100 text-gray-800 border-gray-200', 'icon' => '⚪', 'lucide_icon' => 'calendar'],
        };
    }

    public function isWeekend(): bool
    {
        return $this->attendance_date ? Carbon::parse($this->attendance_date)->isWeekend() : false;
    }

    public function getIsDayShiftAttribute(): bool
    {
        if ($this->worked_day_shift !== null) {
            return (bool) $this->worked_day_shift;
        }

        return $this->shift?->type === 'day';
    }

    public function getIsNightShiftAttribute(): bool
    {
        if ($this->worked_night_shift !== null) {
            return (bool) $this->worked_night_shift;
        }

        return $this->shift?->type === 'night';
    }

    public function getIsBothShiftsAttribute(): bool
    {
        return $this->is_day_shift && $this->is_night_shift;
    }

    /**
     * Scope query to filter attendances by shift ID or shift type.
     */
    public function scopeFilterByShift($query, $shiftId)
    {
        if (! $shiftId) {
            return $query;
        }

        $shift = is_numeric($shiftId) ? Shift::find($shiftId) : Shift::where('type', $shiftId)->first();

        if (! $shift) {
            return $query->where('shift_id', $shiftId);
        }

        if ($shift->type === 'night') {
            return $query->where(function ($q) use ($shift) {
                $q->where('worked_night_shift', true)
                    ->orWhere('shift_id', $shift->id)
                    ->orWhereHas('shift', fn ($sq) => $sq->where('type', 'night'))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('assigned_shift_id', $shift->id));
            });
        }

        if ($shift->type === 'day') {
            return $query->where(function ($q) use ($shift) {
                $q->where('worked_day_shift', true)
                    ->orWhere(function ($sq) use ($shift) {
                        $sq->where('worked_night_shift', false)
                            ->where(function ($ssq) use ($shift) {
                                $ssq->where('shift_id', $shift->id)
                                    ->orWhereHas('shift', fn ($s) => $s->where('type', 'day'))
                                    ->orWhereHas('employee', fn ($e) => $e->where('assigned_shift_id', $shift->id));
                            });
                    });
            });
        }

        return $query->where('shift_id', $shift->id);
    }
}
