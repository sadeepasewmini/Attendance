<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    use HasFactory;

    public const TYPE_PUBLIC = 'public';

    public const TYPE_COMPANY = 'company';

    public const TYPE_SPECIAL = 'special';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'date',
        'type',
        'description',
        'status',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (Holiday $holiday) {
            if ($holiday->start_date) {
                $holiday->date = $holiday->start_date;
            } elseif ($holiday->date) {
                $holiday->start_date = $holiday->date;
            }

            if ($holiday->start_date && ! $holiday->end_date) {
                $holiday->end_date = $holiday->start_date;
            }

            if (empty($holiday->status)) {
                $holiday->status = self::STATUS_ACTIVE;
            }

            if (empty($holiday->type)) {
                $holiday->type = self::TYPE_PUBLIC;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeInRange(Builder $query, $startDate, $endDate): Builder
    {
        $start = Carbon::parse($startDate)->startOfDay()->toDateString();
        $end = Carbon::parse($endDate)->endOfDay()->toDateString();

        return $query->where(function ($q) use ($start, $end) {
            $q->where(function ($sub) use ($start, $end) {
                $sub->whereNotNull('start_date')
                    ->where('start_date', '<=', $end)
                    ->where(function ($sub2) use ($start) {
                        $sub2->where('end_date', '>=', $start)
                            ->orWhereNull('end_date');
                    });
            })->orWhere(function ($sub) use ($start, $end) {
                $sub->whereNull('start_date')
                    ->whereBetween('date', [$start, $end]);
            });
        });
    }

    public function scopeYear(Builder $query, int $year): Builder
    {
        return $query->where(function ($q) use ($year) {
            $q->whereYear('start_date', $year)
                ->orWhereYear('end_date', $year)
                ->orWhereYear('date', $year);
        });
    }

    public function getDurationAttribute(): int
    {
        $start = $this->start_date ?? $this->date;
        $end = $this->end_date ?? $start;

        if (! $start || ! $end) {
            return 1;
        }

        $s = Carbon::parse($start)->startOfDay();
        $e = Carbon::parse($end)->startOfDay();

        return (int) $s->diffInDays($e) + 1;
    }

    public function getFormattedPeriodAttribute(): string
    {
        $start = $this->start_date ?? $this->date;
        $end = $this->end_date ?? $start;

        if (! $start) {
            return '';
        }

        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        if ($s->isSameDay($e)) {
            return $s->format('d F Y');
        }

        if ($s->year === $e->year && $s->month === $e->month) {
            return $s->format('d').' – '.$e->format('d F Y');
        }

        if ($s->year === $e->year) {
            return $s->format('d M').' – '.$e->format('d M Y');
        }

        return $s->format('d M Y').' – '.$e->format('d M Y');
    }

    public function getTypeLabelAttribute(): string
    {
        return match (strtolower((string) $this->type)) {
            self::TYPE_COMPANY => 'Company Holiday',
            self::TYPE_SPECIAL => 'Special Holiday',
            default => 'Public Holiday',
        };
    }

    public function getTypeBadgeColorAttribute(): string
    {
        return match (strtolower((string) $this->type)) {
            self::TYPE_COMPANY => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            self::TYPE_SPECIAL => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800',
            default => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
        };
    }

    public function getCalendarDotColorAttribute(): string
    {
        return match (strtolower((string) $this->type)) {
            self::TYPE_COMPANY => '#10b981', // green
            self::TYPE_SPECIAL => '#a855f7', // purple
            default => '#3b82f6', // blue
        };
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Get a map of active holiday dates ('YYYY-MM-DD' => Holiday) overlapping a range.
     *
     * @return array<string, self>
     */
    public static function getActiveHolidayMapInRange($startDate, $endDate): array
    {
        $holidays = self::active()->inRange($startDate, $endDate)->orderBy('start_date')->get();

        $startLimit = Carbon::parse($startDate)->startOfDay();
        $endLimit = Carbon::parse($endDate)->endOfDay();

        $map = [];

        foreach ($holidays as $h) {
            $hStart = Carbon::parse($h->start_date ?? $h->date)->startOfDay();
            $hEnd = Carbon::parse($h->end_date ?? $hStart)->startOfDay();

            if ($hEnd->lt($hStart)) {
                $hEnd = $hStart->copy();
            }

            $periodStart = $hStart->gt($startLimit) ? $hStart : $startLimit->copy()->startOfDay();
            $periodEnd = $hEnd->lt($endLimit) ? $hEnd : $endLimit->copy()->startOfDay();

            if ($periodStart->lte($periodEnd)) {
                $period = CarbonPeriod::create($periodStart, $periodEnd);
                foreach ($period as $date) {
                    $dStr = $date->toDateString();
                    if (! isset($map[$dStr])) {
                        $map[$dStr] = $h;
                    }
                }
            }
        }

        ksort($map);

        return $map;
    }

    /**
     * Get all active holiday dates (as YYYY-MM-DD strings) overlapping a range.
     *
     * @return array<int, string>
     */
    public static function getActiveHolidayDatesInRange($startDate, $endDate): array
    {
        return array_keys(self::getActiveHolidayMapInRange($startDate, $endDate));
    }

    /**
     * Check if a specific date is an active holiday.
     */
    public static function isHoliday(string|Carbon $date): bool
    {
        $d = Carbon::parse($date)->toDateString();

        return ! empty(self::getActiveHolidayDatesInRange($d, $d));
    }

    /**
     * Get the active holiday model covering a specific date.
     */
    public static function getHolidayForDate(string|Carbon $date): ?self
    {
        $d = Carbon::parse($date)->toDateString();

        return self::active()->inRange($d, $d)->first();
    }
}
