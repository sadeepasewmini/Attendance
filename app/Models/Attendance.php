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
        'is_night_shift',
        'night_shift_marked_by',
        'night_shift_marked_at',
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
        'late_reason',
        'late_reason_notes',
        'late_reason_recorded_by',
        'late_reason_recorded_at',
        'late_review_status',
        'late_review_notes',
        'late_reviewed_by',
        'late_reviewed_at',
        'notes',
        'created_by',
    ];

    public const PREDEFINED_LATE_REASONS = [
        'Traffic Congestion',
        'Public Transport Delay',
        'Weather Conditions',
        'Personal Emergency',
        'Family Emergency',
        'Work-Related Assignment',
        'Other',
    ];

    /**
     * Normalize late reason string to standard Title Case enum value.
     */
    public static function normalizeLateReason(?string $reason): ?string
    {
        if (empty($reason)) {
            return null;
        }

        foreach (self::PREDEFINED_LATE_REASONS as $validReason) {
            if (strcasecmp(trim($reason), $validReason) === 0) {
                return $validReason;
            }
        }

        return trim($reason);
    }

    protected $casts = [
        'worked_day_shift' => 'boolean',
        'worked_night_shift' => 'boolean',
        'is_night_shift' => 'boolean',
        'night_shift_marked_at' => 'datetime',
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
        'late_reason_recorded_at' => 'datetime',
        'late_reviewed_at' => 'datetime',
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

    public function nightShiftMarkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'night_shift_marked_by');
    }

    public function nightShiftAuditLogs(): HasMany
    {
        return $this->hasMany(NightShiftAuditLog::class)->orderBy('action_date_time', 'desc');
    }

    /**
     * Record an audit log entry for manual night shift activation/deactivation.
     */
    public function recordNightShiftAudit(bool $previousStatus, bool $newStatus, ?int $userId = null, ?string $notes = null): NightShiftAuditLog
    {
        return NightShiftAuditLog::create([
            'attendance_id' => $this->id,
            'employee_id' => $this->employee_id,
            'attendance_date' => $this->attendance_date,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'action' => $newStatus ? 'activated' : 'deactivated',
            'user_id' => $userId ?? auth()->id(),
            'action_date_time' => now(),
            'ip_address' => request()?->ip(),
            'notes' => $notes,
        ]);
    }

    public function lateReasonRecordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'late_reason_recorded_by');
    }

    public function lateReviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'late_reviewed_by');
    }

    public function lateArrivalHistories(): HasMany
    {
        return $this->hasMany(LateArrivalHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Helper to log audit trail of late reason changes.
     */
    public function recordLateArrivalAudit(string $action, ?int $userId = null, ?string $reason = null, ?string $notes = null, ?string $reviewStatus = null, ?string $reviewNotes = null): LateArrivalHistory
    {
        return LateArrivalHistory::create([
            'attendance_id' => $this->id,
            'employee_id' => $this->employee_id,
            'action' => $action,
            'late_reason' => $reason ?? $this->late_reason,
            'late_reason_notes' => $notes ?? $this->late_reason_notes,
            'late_minutes' => $this->late_minutes ?? 0,
            'review_status' => $reviewStatus ?? $this->late_review_status,
            'review_notes' => $reviewNotes ?? $this->late_review_notes,
            'changed_by' => $userId ?? auth()->id(),
            'created_at' => now(),
        ]);
    }

    public function getLateReviewBadgeAttribute(): array
    {
        return match ($this->late_review_status) {
            'reviewed' => [
                'label' => 'Reviewed',
                'color' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                'bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'dot' => 'bg-emerald-500',
                'icon' => '✅',
            ],
            'follow_up_required' => [
                'label' => 'Follow-up Required',
                'color' => 'bg-purple-50 text-purple-800 border-purple-300',
                'bg' => 'bg-purple-50 text-purple-800 border-purple-200',
                'dot' => 'bg-purple-500',
                'icon' => '❓',
            ],
            default => [
                'label' => 'Pending Review',
                'color' => 'bg-amber-50 text-amber-900 border-amber-300',
                'bg' => 'bg-amber-50 text-amber-800 border-amber-200',
                'dot' => 'bg-amber-500',
                'icon' => '⏳',
            ],
        };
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
        if ($this->check_in && $this->check_out) {
            $seconds = max(0, $this->check_in->diffInSeconds($this->check_out, false));
            $breakMinutes = (int) ($this->break_duration ?? 0);
            $netMinutes = max(0, (int) round($seconds / 60) - $breakMinutes);

            return format_minutes_hm($netMinutes);
        }

        return format_hours_hm($this->working_hours);
    }

    public function getNightDaysAttribute(): int
    {
        if (($this->work_location ?? 'office') === 'remote' || ! $this->check_out) {
            return 0;
        }

        // Night Work is strictly an explicitly authorized, manually confirmed classification.
        // It is only recognized when is_night_shift is manually activated by an Admin/Super Admin.
        return $this->is_night_shift ? 1 : 0;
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
            'holiday_worked' => ['label' => 'Holiday Worked', 'color' => 'bg-teal-50 text-teal-800 border-teal-300', 'icon' => '★', 'lucide_icon' => 'star'],
            'hybrid' => ['label' => 'HYB', 'color' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🔀', 'lucide_icon' => 'git-branch'],
            'off_day' => ['label' => 'Weekend Off', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '⚪', 'lucide_icon' => 'calendar'],
            'wfh' => ['label' => 'WFH', 'color' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => '🏠', 'lucide_icon' => 'house'],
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

    /**
     * Determine if the Day shift attendance icon should display in its active yellow state.
     * The Day icon remains in its neutral/inactive color until the employee
     * successfully records BOTH a valid Punch In and Punch Out for this attendance entry.
     */
    public function getIsDayActiveAttribute(): bool
    {
        return (bool) ($this->is_day_shift && ! empty($this->check_in) && ! empty($this->check_out));
    }

    /**
     * Alias for is_day_active.
     */
    public function getIsDayIconActiveAttribute(): bool
    {
        return $this->is_day_active;
    }

    public function getIsNightShiftAttribute(): bool
    {
        return (bool) (($this->attributes['is_night_shift'] ?? false) || ($this->attributes['worked_night_shift'] ?? false));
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
                $q->where('is_night_shift', true)
                    ->orWhere('worked_night_shift', true)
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
