<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NightShiftAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_id',
        'employee_id',
        'attendance_date',
        'previous_status',
        'new_status',
        'action',
        'user_id',
        'action_date_time',
        'ip_address',
        'notes',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'previous_status' => 'boolean',
        'new_status' => 'boolean',
        'action_date_time' => 'datetime',
    ];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
