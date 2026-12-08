<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class ExtraWork extends Model
{
    use HasFactory;

    protected $table = 'extra_works';

    protected $fillable = [
        'employee_id',
        'attendance_id',
        'work_date',
        'work_location',
        'day_type',
        'work_type',
        'start_time',
        'end_time',
        'duration_hours',
        'reason',
        'attachment_path',
        'status',
        'actioned_by',
        'actioned_at',
        'admin_notes',
    ];

    protected $casts = [
        'work_date' => 'date',
        'duration_hours' => 'decimal:2',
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

    /**
     * Hydrate the attendance relation by (employee_id, work_date) when attendance_id is missing.
     *
     * @param  Collection<int, self>  $works
     */
    public static function hydrateMissingAttendances(Collection $works): void
    {
        $missing = $works->filter(
            fn (self $work): bool => ! $work->attendance && $work->employee_id && $work->work_date
        );

        if ($missing->isEmpty()) {
            return;
        }

        $dateMap = Attendance::query()
            ->whereIn('employee_id', $missing->pluck('employee_id')->unique())
            ->whereIn('attendance_date', $missing->map(fn (self $w): string => $w->work_date->toDateString())->unique())
            ->get()
            ->keyBy(fn (Attendance $att): string => $att->employee_id.'|'.$att->attendance_date->toDateString());

        foreach ($missing as $work) {
            $matched = $dateMap->get($work->employee_id.'|'.$work->work_date->toDateString());
            if ($matched) {
                $work->setRelation('attendance', $matched);
            }
        }
    }

    public function actionedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actioned_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeRemoteWork(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('work_type', 'remote_work')
                ->orWhereIn('work_location', ['remote', 'office_remote']);
        });
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    public function scopeForDate(Builder $query, $date): Builder
    {
        return $query->whereDate('work_date', $date);
    }

    public function getFormattedStartTimeAttribute(): string
    {
        if (! $this->start_time) {
            return '--:--';
        }

        return Carbon::parse($this->start_time)->format('h:i A');
    }

    public function getFormattedEndTimeAttribute(): string
    {
        if (! $this->end_time) {
            return '--:--';
        }

        return Carbon::parse($this->end_time)->format('h:i A');
    }

    public function getFormattedDurationAttribute(): string
    {
        return format_hours_hm($this->duration_hours);
    }

    public function getHoursWorkedAttribute(): float
    {
        return (float) ($this->attributes['duration_hours'] ?? 0);
    }

    /**
     * @return array{label: string, icon: string, bg: string, text: string, border: string, class: string, text_color: string, bg_color: string}
     */
    public function getTypeBadgeAttribute(): array
    {
        return match ($this->work_type) {
            'remote_work' => [
                'label' => 'Remote Work',
                'icon' => '🏠',
                'lucide_icon' => 'house',
                'bg' => 'bg-sky-50',
                'text' => 'text-sky-700',
                'border' => 'border-sky-200',
                'class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'text_color' => 'text-sky-700',
                'bg_color' => 'bg-sky-50',
            ],
            'night_work' => [
                'label' => 'Night Work',
                'icon' => '🌙',
                'lucide_icon' => 'moon',
                'bg' => 'bg-indigo-50',
                'text' => 'text-indigo-700',
                'border' => 'border-indigo-200',
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'text_color' => 'text-indigo-700',
                'bg_color' => 'bg-indigo-50',
            ],
            default => [
                'label' => 'Overtime',
                'icon' => '⚡',
                'lucide_icon' => 'clock',
                'bg' => 'bg-purple-50',
                'text' => 'text-purple-700',
                'border' => 'border-purple-200',
                'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'text_color' => 'text-purple-700',
                'bg_color' => 'bg-purple-50',
            ],
        };
    }

    /**
     * @return array{label: string, icon: string, class: string, lucide_icon?: string}
     */
    public function getLocationBadgeAttribute(): array
    {
        return match ($this->work_location) {
            'remote' => [
                'label' => 'Remote / Home',
                'icon' => '🏠',
                'lucide_icon' => 'house',
                'class' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            'office_remote' => [
                'label' => 'Office + Remote',
                'icon' => '🏢🏠',
                'lucide_icon' => 'laptop',
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            ],
            default => [
                'label' => 'Office',
                'icon' => '🏢',
                'lucide_icon' => 'briefcase-business',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
            ],
        };
    }

    public function getDayTypeLabelAttribute(): string
    {
        return ($this->day_type ?? 'full_day') === 'half_day' ? 'Half Day' : 'Full Day';
    }

    /**
     * @return array{label: string, icon: string, bg: string, text: string, border: string, class: string, lucide_icon?: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'approved' => [
                'label' => 'Approved',
                'icon' => '✓',
                'lucide_icon' => 'badge-check',
                'bg' => 'bg-emerald-50',
                'text' => 'text-emerald-700',
                'border' => 'border-emerald-200',
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'rejected' => [
                'label' => 'Rejected',
                'icon' => '✕',
                'lucide_icon' => 'x',
                'bg' => 'bg-rose-50',
                'text' => 'text-rose-700',
                'border' => 'border-rose-200',
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
            ],
            default => [
                'label' => 'Pending Approval',
                'icon' => '⏳',
                'lucide_icon' => 'clock',
                'bg' => 'bg-amber-50',
                'text' => 'text-amber-700',
                'border' => 'border-amber-200',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
        };
    }

    public static function calculateDuration(string $startTime, string $endTime): float
    {
        $start = Carbon::parse($startTime);
        $end = Carbon::parse($endTime);

        if ($end->lessThan($start)) {
            $end->addDay();
        }

        $minutes = $start->diffInMinutes($end);

        return round($minutes / 60, 2);
    }
}
