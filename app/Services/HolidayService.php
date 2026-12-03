<?php

namespace App\Services;

use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\Payroll;
use App\Models\Holiday;
use App\Models\User;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HolidayService
{
    /**
     * Get all active holiday dates (as YYYY-MM-DD strings) for a date range.
     *
     * @return array<int, string>
     */
    public function getHolidayDatesInRange(string|Carbon $startDate, string|Carbon $endDate): array
    {
        return Holiday::getActiveHolidayDatesInRange($startDate, $endDate);
    }

    /**
     * Get a map of active holiday dates ('YYYY-MM-DD' => Holiday) for a date range.
     *
     * @return array<string, Holiday>
     */
    public function getHolidayMapInRange(string|Carbon $startDate, string|Carbon $endDate): array
    {
        return Holiday::getActiveHolidayMapInRange($startDate, $endDate);
    }

    /**
     * Get statistics for the holiday dashboard for a given year.
     *
     * @return array<string, int>
     */
    public function getSummaryStats(int $year): array
    {
        $yearHolidays = Holiday::year($year)->get();
        $activeYearHolidays = $yearHolidays->where('status', Holiday::STATUS_ACTIVE);
        $today = Carbon::today()->toDateString();

        $upcomingCount = Holiday::active()
            ->where(function ($q) use ($today) {
                $q->where('start_date', '>=', $today)
                    ->orWhere('end_date', '>=', $today);
            })
            ->count();

        return [
            'total_holidays' => $yearHolidays->count(),
            'upcoming_holidays' => $upcomingCount,
            'public_holidays' => $activeYearHolidays->where('type', Holiday::TYPE_PUBLIC)->count(),
            'company_holidays' => $activeYearHolidays->where('type', Holiday::TYPE_COMPANY)->count(),
            'special_holidays' => $activeYearHolidays->where('type', Holiday::TYPE_SPECIAL)->count(),
        ];
    }

    /**
     * Get upcoming active holidays starting from today.
     *
     * @return Collection<int, Holiday>
     */
    public function getUpcomingHolidays(int $limit = 5): Collection
    {
        $today = Carbon::today()->toDateString();

        return Holiday::active()
            ->where(function ($q) use ($today) {
                $q->where('start_date', '>=', $today)
                    ->orWhere('end_date', '>=', $today);
            })
            ->orderBy('start_date', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Check if a proposed holiday period overlaps with an existing active holiday.
     */
    public function checkOverlap(string|Carbon $startDate, string|Carbon $endDate, ?int $excludeHolidayId = null): ?Holiday
    {
        $start = Carbon::parse($startDate)->startOfDay()->toDateString();
        $end = Carbon::parse($endDate)->endOfDay()->toDateString();

        $query = Holiday::active()
            ->where(function ($q) use ($start, $end) {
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

        if ($excludeHolidayId) {
            $query->where('id', '!=', $excludeHolidayId);
        }

        return $query->first();
    }

    /**
     * Calculate standard working weekdays and expected hours for a date range,
     * excluding weekends and active weekday holidays (avoiding double deduction for weekend holidays).
     *
     * Standard schedule: Mon-Fri, 9:00 AM - 5:00 PM (8.0 hours/day).
     *
     * @return array{
     *     total_days: int,
     *     working_days: int,
     *     holiday_weekdays: int,
     *     holiday_days: int,
     *     weekend_days: int,
     *     expected_hours: float
     * }
     */
    public function calculateWorkingDaysAndHours(string|Carbon $startDate, string|Carbon $endDate, float $dailyHours = 8.00): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        if ($end->lt($start)) {
            return [
                'total_days' => 0,
                'working_days' => 0,
                'holiday_weekdays' => 0,
                'holiday_days' => 0,
                'weekend_days' => 0,
                'expected_hours' => 0.0,
            ];
        }

        $holidayDates = $this->getHolidayDatesInRange($start, $end);
        $period = CarbonPeriod::create($start, $end->copy()->startOfDay());

        $workingDays = 0;
        $holidayWeekdays = 0;
        $holidayDays = 0;
        $weekendDays = 0;
        $totalDays = 0;

        foreach ($period as $date) {
            $totalDays++;
            $dStr = $date->toDateString();
            $isHoliday = in_array($dStr, $holidayDates, true);

            if ($isHoliday) {
                $holidayDays++;
            }

            if ($date->isWeekend()) {
                $weekendDays++;

                continue;
            }

            if ($isHoliday) {
                $holidayWeekdays++;

                continue;
            }

            $workingDays++;
        }

        return [
            'total_days' => $totalDays,
            'working_days' => $workingDays,
            'holiday_weekdays' => $holidayWeekdays,
            'holiday_days' => $holidayDays,
            'weekend_days' => $weekendDays,
            'expected_hours' => round($workingDays * $dailyHours, 2),
        ];
    }

    /**
     * Check whether any month spanned by this holiday has a finalized/approved/paid payroll
     * or a locked accounting period. Prevents unsafe deletion of historical holiday data.
     */
    public function hasFinalizedPayrollOrLockedPeriod(Holiday $holiday): ?string
    {
        $start = Carbon::parse($holiday->start_date ?? $holiday->date)->startOfMonth();
        $end = Carbon::parse($holiday->end_date ?? $start)->startOfMonth();

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        $cur = $start->copy();
        while ($cur->lte($end)) {
            $year = (int) $cur->year;
            $month = (int) $cur->month;
            $monthStartStr = $cur->copy()->startOfMonth()->toDateString();
            $monthLabel = $cur->format('F Y');

            if (AccountingPeriod::isPeriodLocked($year, $month)) {
                return "Cannot delete '{$holiday->name}' because {$monthLabel} belongs to a locked accounting period. Please reopen the accounting period through the Finance Portal first.";
            }

            $finalizedPayroll = Payroll::whereDate('payroll_month', $monthStartStr)
                ->whereIn('status', ['approved', 'paid'])
                ->first();

            if ($finalizedPayroll) {
                $statusLabel = ucfirst($finalizedPayroll->status);

                return "Cannot delete '{$holiday->name}' because it is referenced by a {$statusLabel} payroll for {$monthLabel}. Reopen or process an authorized payroll adjustment before removing this holiday.";
            }

            $cur->addMonth();
        }

        return null;
    }

    /**
     * Recalculate only existing DRAFT unlocked payrolls for months affected by holiday date ranges.
     * Approved, paid, and locked payrolls are strictly untouched.
     *
     * @param  array<int, array{0: string|Carbon, 1: string|Carbon}>  $ranges
     */
    public function recalculateDraftPayrollsForRanges(array $ranges): void
    {
        $monthsToCheck = [];

        foreach ($ranges as [$rangeStart, $rangeEnd]) {
            if (! $rangeStart) {
                continue;
            }
            $s = Carbon::parse($rangeStart)->startOfMonth();
            $e = Carbon::parse($rangeEnd ?: $rangeStart)->startOfMonth();
            if ($e->lt($s)) {
                $e = $s->copy();
            }

            $cur = $s->copy();
            while ($cur->lte($e)) {
                $monthsToCheck[$cur->format('Y-m-d')] = $cur->format('Y-m');
                $cur->addMonth();
            }
        }

        if (empty($monthsToCheck)) {
            return;
        }

        $payrollService = app(PayrollCalculationService::class);

        foreach ($monthsToCheck as $monthStartStr => $monthStr) {
            $draftPayroll = Payroll::whereDate('payroll_month', $monthStartStr)
                ->where('status', 'draft')
                ->first();

            if ($draftPayroll && ! $draftPayroll->isLocked()) {
                $payrollService->calculateForMonth($monthStr);
            }
        }
    }

    /**
     * Record an entry in the existing audit log infrastructure.
     */
    public function logAudit(
        string $actionType,
        Holiday $holiday,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $reason = null
    ): void {
        if (! Schema::hasTable('finance_audit_logs')) {
            return;
        }

        FinanceAuditLog::log(
            actionType: $actionType,
            module: 'holidays',
            recordId: $holiday->id,
            recordType: Holiday::class,
            oldValue: $oldValue,
            newValue: $newValue,
            reason: $reason
        );
    }

    /**
     * Broadcast notification to employees when an upcoming active holiday is created or updated.
     */
    public function notifyEmployeesForHoliday(Holiday $holiday, string $action = 'created'): void
    {
        if (! $holiday->isActive()) {
            return;
        }

        $endCheck = Carbon::parse($holiday->end_date ?? $holiday->start_date)->endOfDay();
        if ($endCheck->lt(Carbon::today())) {
            return;
        }

        $startStr = Carbon::parse($holiday->start_date)->format('d F Y');
        $endStr = Carbon::parse($holiday->end_date)->format('d F Y');

        $rangeStr = ($holiday->start_date->isSameDay($holiday->end_date))
            ? "from {$startStr} to {$startStr}"
            : "from {$startStr} to {$endStr}";

        $title = 'Upcoming Holiday Announcement';
        $message = "{$holiday->name} holiday period will be observed {$rangeStr}.";

        $userIds = User::whereIn('role', ['employee', 'staff'])->pluck('id');

        if ($userIds->isEmpty() || ! Schema::hasTable('system_notifications')) {
            return;
        }

        $now = Carbon::now();
        $rows = [];

        foreach ($userIds as $userId) {
            // Prevent duplicate notifications for the same change
            $alreadySent = DB::table('system_notifications')
                ->where('user_id', $userId)
                ->where('title', $title)
                ->where('message', $message)
                ->where('type', 'holiday_announcement')
                ->exists();

            if (! $alreadySent) {
                $rows[] = [
                    'user_id' => $userId,
                    'type' => 'holiday_announcement',
                    'title' => $title,
                    'message' => $message,
                    'icon' => 'calendar-range',
                    'is_read' => 0,
                    'data' => json_encode([
                        'holiday_id' => $holiday->id,
                        'action' => $action,
                        'start_date' => $holiday->start_date?->toDateString(),
                        'end_date' => $holiday->end_date?->toDateString(),
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($rows)) {
            DB::table('system_notifications')->insert($rows);
        }
    }
}
