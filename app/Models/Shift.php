<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'start_time',
        'end_time',
        'grace_period',
        'break_duration',
        'status',
        'description',
    ];

    protected $casts = [
        'grace_period' => 'integer',
        'break_duration' => 'integer',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'assigned_shift_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function isNightShift(): bool
    {
        return $this->type === 'night' || $this->crossesMidnight();
    }

    public function crossesMidnight(): bool
    {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);

        return $end->lessThanOrEqualTo($start);
    }

    public function getFormattedStartTimeAttribute(): string
    {
        return Carbon::parse($this->start_time)->format('h:i A');
    }

    public function getFormattedEndTimeAttribute(): string
    {
        return Carbon::parse($this->end_time)->format('h:i A');
    }

    public function getExpectedWorkHoursAttribute(): float
    {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }
        $totalMinutes = $end->diffInMinutes($start, true) - ($this->break_duration ?? 0);

        return round(max(0, $totalMinutes) / 60, 2);
    }
}
