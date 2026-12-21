<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LateArrivalRequest extends Model
{
    use HasFactory;

    public const REASON_CATEGORIES = [
        'Traffic Congestion',
        'Public Transport Delay',
        'Vehicle Breakdown',
        'Medical Emergency',
        'Family Emergency',
        'Personal Emergency',
        'Unexpected Personal Matter',
        'Weather Conditions',
        'Other',
    ];

    protected $fillable = [
        'employee_id',
        'attendance_id',
        'attendance_date',
        'expected_arrival_time',
        'reason_category',
        'reason_explanation',
        'attachment_path',
        'status',
        'admin_notes',
        'actioned_by',
        'actioned_at',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'actioned_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function actionedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actioned_by');
    }

    public function getFormattedExpectedArrivalTimeAttribute(): string
    {
        if (! $this->expected_arrival_time) {
            return '--';
        }

        return Carbon::parse($this->expected_arrival_time)->format('h:i A');
    }

    /**
     * @return array{label: string, class: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'approved' => [
                'label' => 'Approved',
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            ],
            'rejected' => [
                'label' => 'Rejected',
                'class' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            ],
            'cancelled' => [
                'label' => 'Cancelled',
                'class' => 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700',
            ],
            default => [
                'label' => 'Pending',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
            ],
        };
    }
}
