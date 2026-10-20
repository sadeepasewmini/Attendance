<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overtime extends Model
{
    use HasFactory;

    protected $table = 'overtime';

    protected $fillable = [
        'employee_id',
        'attendance_id',
        'shift_id',
        'work_location',
        'date',
        'regular_hours',
        'overtime_hours',
        'night_hours',
        'reason',
        'notes',
        'status',
        'actioned_by',
    ];

    protected $casts = [
        'date' => 'date',
        'regular_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'night_hours' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function actionedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actioned_by');
    }

    /**
     * Scope query to filter overtime by shift ID or shift type.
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
                $q->where('shift_id', $shift->id)
                    ->orWhereHas('shift', fn ($sq) => $sq->where('type', 'night'))
                    ->orWhereHas('attendance', fn ($aq) => $aq->where('worked_night_shift', true))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('assigned_shift_id', $shift->id));
            });
        }

        if ($shift->type === 'day') {
            return $query->where(function ($q) use ($shift) {
                $q->where('shift_id', $shift->id)
                    ->orWhereHas('shift', fn ($sq) => $sq->where('type', 'day'))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('assigned_shift_id', $shift->id));
            });
        }

        return $query->where('shift_id', $shift->id);
    }
}
