<?php

namespace App\Models;

use App\Services\WorkTimeClassificationService;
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
        return $this->scopeScheduledWfh($query);
    }

    /**
     * Module 1: Scheduled Work From Home (genuine weekday 09:00-17:00 WFH, Half-Day WFH, Hybrid).
     * Strictly excludes weekend work, office location, and after-hours / overnight intervals.
     */
    public function scopeScheduledWfh(Builder $query): Builder
    {
        $isSqlite = $query->getConnection()->getDriverName() === 'sqlite';

        return $query->whereIn('work_type', ['remote_work', 'hybrid'])
            ->where(function (Builder $q) {
                $q->whereNull('day_type')
                    ->orWhereIn('day_type', ['full_day', 'half_day', 'hybrid', 'partial']);
            })
            ->where(function (Builder $q) {
                $q->whereNull('work_location')
                    ->orWhere('work_location', '!=', 'office');
            })
            ->where(function (Builder $q) use ($isSqlite) {
                if ($isSqlite) {
                    $q->whereRaw("strftime('%w', work_date) NOT IN ('0', '6')");
                } else {
                    $q->whereRaw('DAYOFWEEK(work_date) NOT IN (1, 7)');
                }
            })
            ->where(function (Builder $q) {
                $q->whereNull('start_time')
                    ->orWhereNull('end_time')
                    ->orWhere(function (Builder $t) {
                        $t->whereTime('start_time', '>=', '09:00:00')
                            ->whereTime('end_time', '<=', '17:00:00')
                            ->whereColumn('end_time', '>', 'start_time');
                    });
            });
    }

    /**
     * Module 2: Additional Work outside normal scheduled hours (AHR, AHO, WR, WO, OT, Night).
     * Also surfaces legacy misclassified remote_work rows that fall on weekends, at the office,
     * or outside 09:00-17:00 so they are never hidden or treated as normal WFH.
     */
    public function scopeAdditionalWork(Builder $query): Builder
    {
        $isSqlite = $query->getConnection()->getDriverName() === 'sqlite';

        return $query->where(function (Builder $q) use ($isSqlite) {
            $q->whereIn('work_type', [
                'after_hours_remote',
                'after_hours_office',
                'early_morning_remote',
                'early_morning_office',
                'weekend_remote',
                'weekend_office',
                'overtime',
                'night_work',
            ])
                ->orWhereIn('day_type', ['after_hours', 'early_morning', 'workday', 'weekend'])
                ->orWhere(function (Builder $mis) use ($isSqlite) {
                    $mis->whereIn('work_type', ['remote_work', 'hybrid'])
                        ->where(function (Builder $bad) use ($isSqlite) {
                            $bad->where('work_location', 'office');
                            if ($isSqlite) {
                                $bad->orWhereRaw("strftime('%w', work_date) IN ('0', '6')");
                            } else {
                                $bad->orWhereRaw('DAYOFWEEK(work_date) IN (1, 7)');
                            }
                            $bad->orWhere(function (Builder $t) {
                                $t->whereNotNull('start_time')
                                    ->whereNotNull('end_time')
                                    ->where(function (Builder $out) {
                                        $out->whereTime('start_time', '<', '09:00:00')
                                            ->orWhereTime('end_time', '>', '17:00:00')
                                            ->orWhereColumn('end_time', '<=', 'start_time');
                                    });
                            });
                        });
                });
        });
    }

    /**
     * Check whether a proposed [start_time, end_time] overlaps existing active ExtraWork records
     * or (for additional work) physical office Attendance timestamps on the same date.
     */
    public static function hasOverlappingInterval(
        int $employeeId,
        string $workDate,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null,
        bool $checkOfficeAttendance = false
    ): ?string {
        $dateStr = Carbon::parse($workDate)->toDateString();
        $reqStart = Carbon::parse($dateStr.' '.$startTime);
        $reqEnd = Carbon::parse($dateStr.' '.$endTime);
        if ($reqEnd->lessThanOrEqualTo($reqStart)) {
            $reqEnd->addDay();
        }

        $existing = self::where('employee_id', $employeeId)
            ->whereDate('work_date', $dateStr)
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($existing as $item) {
            if (! $item->start_time || ! $item->end_time) {
                continue;
            }
            $exStart = Carbon::parse($dateStr.' '.$item->start_time);
            $exEnd = Carbon::parse($dateStr.' '.$item->end_time);
            if ($exEnd->lessThanOrEqualTo($exStart)) {
                $exEnd->addDay();
            }

            if ($reqStart->lessThan($exEnd) && $reqEnd->greaterThan($exStart)) {
                return "Time interval overlaps with an existing {$item->type_badge['label']} record ({$item->formatted_start_time} – {$item->formatted_end_time}).";
            }
        }

        if ($checkOfficeAttendance) {
            $att = Attendance::where('employee_id', $employeeId)
                ->whereDate('attendance_date', $dateStr)
                ->whereNotNull('check_in')
                ->whereNotNull('check_out')
                ->first();

            if ($att && ($att->work_location ?? 'office') !== 'remote') {
                $attStart = Carbon::parse($att->check_in);
                $attEnd = Carbon::parse($att->check_out);
                if ($reqStart->lessThan($attEnd) && $reqEnd->greaterThan($attStart)) {
                    return "Time interval overlaps with recorded physical office attendance ({$attStart->format('h:i A')} – {$attEnd->format('h:i A')}).";
                }
            }
        }

        return null;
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
            'remote_work' => $this->day_type === 'half_day' ? [
                'label' => 'Half-Day WFH',
                'short' => 'Half-Day WFH',
                'icon' => '🌤️',
                'lucide_icon' => 'house',
                'bg' => 'bg-sky-50',
                'text' => 'text-sky-700',
                'border' => 'border-sky-200',
                'class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'text_color' => 'text-sky-700',
                'bg_color' => 'bg-sky-50',
            ] : [
                'label' => 'WFH',
                'short' => 'WFH',
                'icon' => '🏠',
                'lucide_icon' => 'house',
                'bg' => 'bg-blue-50',
                'text' => 'text-blue-700',
                'border' => 'border-blue-200',
                'class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'text_color' => 'text-blue-700',
                'bg_color' => 'bg-blue-50',
            ],
            'hybrid' => [
                'label' => 'Hybrid Work (HYB)',
                'short' => 'HYB',
                'icon' => '🔀',
                'lucide_icon' => 'git-branch',
                'bg' => 'bg-purple-50',
                'text' => 'text-purple-700',
                'border' => 'border-purple-200',
                'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'text_color' => 'text-purple-700',
                'bg_color' => 'bg-purple-50',
            ],
            'after_hours_remote' => [
                'label' => 'After-Hours Remote (AHR)',
                'short' => 'AHR',
                'icon' => '💻',
                'lucide_icon' => 'laptop',
                'bg' => 'bg-teal-50',
                'text' => 'text-teal-700',
                'border' => 'border-teal-200',
                'class' => 'bg-teal-50 text-teal-700 border-teal-200',
                'text_color' => 'text-teal-700',
                'bg_color' => 'bg-teal-50',
            ],
            'early_morning_remote' => [
                'label' => 'Early-Morning Remote (EMR)',
                'short' => 'EMR',
                'icon' => '🌅',
                'lucide_icon' => 'sunrise',
                'bg' => 'bg-cyan-50',
                'text' => 'text-cyan-700',
                'border' => 'border-cyan-200',
                'class' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                'text_color' => 'text-cyan-700',
                'bg_color' => 'bg-cyan-50',
            ],
            'early_morning_office' => [
                'label' => 'Early-Morning Office (EMO)',
                'short' => 'EMO',
                'icon' => '🌤️',
                'lucide_icon' => 'sun',
                'bg' => 'bg-indigo-50',
                'text' => 'text-indigo-700',
                'border' => 'border-indigo-200',
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'text_color' => 'text-indigo-700',
                'bg_color' => 'bg-indigo-50',
            ],
            'after_hours_office' => [
                'label' => 'Overtime (OT) • Historical AHO',
                'short' => 'OT (AHO)',
                'icon' => '🏢',
                'lucide_icon' => 'building-2',
                'bg' => 'bg-orange-50',
                'text' => 'text-orange-700',
                'border' => 'border-orange-200',
                'class' => 'bg-orange-50 text-orange-700 border-orange-200',
                'text_color' => 'text-orange-700',
                'bg_color' => 'bg-orange-50',
            ],
            'weekend_remote' => [
                'label' => 'Weekend Remote (WR)',
                'short' => 'WR',
                'icon' => '🏡',
                'lucide_icon' => 'calendar-clock',
                'bg' => 'bg-amber-50',
                'text' => 'text-amber-700',
                'border' => 'border-amber-200',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'text_color' => 'text-amber-700',
                'bg_color' => 'bg-amber-50',
            ],
            'weekend_office' => [
                'label' => 'Weekend Office (WO)',
                'short' => 'WO',
                'icon' => '🏭',
                'lucide_icon' => 'building',
                'bg' => 'bg-orange-100',
                'text' => 'text-orange-800',
                'border' => 'border-orange-300',
                'class' => 'bg-orange-100 text-orange-800 border-orange-300',
                'text_color' => 'text-orange-800',
                'bg_color' => 'bg-orange-100',
            ],
            'night_work' => [
                'label' => 'Night Work',
                'short' => 'Night',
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
                'label' => 'Overtime (OT)',
                'short' => 'OT',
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

    /**
     * Compute centralized classification metadata from date, location, start_time, and end_time.
     *
     * @return array{
     *     work_type: string,
     *     code: string,
     *     label: string,
     *     work_location: string,
     *     day_type: string,
     *     day_type_label: string,
     *     start_date: string,
     *     end_date: string,
     *     crosses_midnight: bool,
     *     duration_hours: float,
     *     duration_minutes: int,
     *     duration_formatted: string,
     *     is_weekend: bool,
     *     is_full_day_wfh: bool,
     *     is_additional_work: bool,
     *     requires_reason: bool,
     *     mismatch_reason: ?string
     * }
     */
    public function getEffectiveClassificationAttribute(): array
    {
        return app(WorkTimeClassificationService::class)->classifyExtraWorkInterval(
            $this->work_date ?? Carbon::today('Asia/Colombo'),
            $this->work_location,
            $this->start_time,
            $this->end_time,
            $this->work_type,
            $this->day_type,
        );
    }

    public function getDayTypeLabelAttribute(): string
    {
        if (! $this->start_time || ! $this->end_time || ! $this->work_date) {
            return ($this->day_type ?? 'full_day') === 'half_day' ? 'Half Day' : 'Full Day';
        }

        $c = $this->effective_classification;
        if ($c['crosses_midnight']) {
            $startShort = Carbon::parse($c['start_date'], 'Asia/Colombo')->format('M d');
            $endShort = Carbon::parse($c['end_date'], 'Asia/Colombo')->format('M d');

            return "{$c['day_type_label']} ({$startShort} → {$endShort})";
        }

        return $c['day_type_label'];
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

    public static function calculateDuration(string $startTime, string $endTime, ?string $workDate = null): float
    {
        $tz = 'Asia/Colombo';
        $dateStr = $workDate ? Carbon::parse($workDate, $tz)->toDateString() : Carbon::today($tz)->toDateString();
        $start = Carbon::parse($dateStr.' '.substr(trim($startTime), 0, 5).':00', $tz);
        $end = Carbon::parse($dateStr.' '.substr(trim($endTime), 0, 5).':00', $tz);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $minutes = $start->diffInMinutes($end);

        return round($minutes / 60, 2);
    }
}
