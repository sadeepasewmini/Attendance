<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FiveEmployeesAttendanceSeeder extends Seeder
{
    /**
     * Seed varied, realistic attendance records for EMP-001 through EMP-005
     * from January 1, 2020 to November 13, 2026.
     */
    public function run(): void
    {
        // 1. Ensure joining dates and shift assignment start dates for the 5 employees start 2020-01-01
        Employee::whereIn('id', [1, 2, 3, 4, 5])
            ->where(function ($q) {
                $q->whereNull('joining_date')->orWhere('joining_date', '>', '2020-01-01');
            })
            ->update(['joining_date' => '2020-01-01']);

        EmployeeShift::whereIn('employee_id', [1, 2, 3, 4, 5])
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '>', '2020-01-01');
            })
            ->update(['start_date' => '2020-01-01']);

        // 2. Ensure standard holidays exist for years 2020 through 2026
        $holidayTemplates = [
            ['name' => 'New Year Celebration', 'm' => 1, 'd' => 1],
            ['name' => 'National Day (Independence)', 'm' => 2, 'd' => 4],
            ['name' => 'Labor Day (May Day)', 'm' => 5, 'd' => 1],
            ['name' => 'Christmas Day', 'm' => 12, 'd' => 25],
        ];

        for ($y = 2020; $y <= 2026; $y++) {
            foreach ($holidayTemplates as $ht) {
                $hDate = sprintf('%04d-%02d-%02d', $y, $ht['m'], $ht['d']);
                Holiday::firstOrCreate(
                    ['date' => $hDate],
                    [
                        'name' => $ht['name'],
                        'description' => 'Sri Lanka Public Holiday',
                    ]
                );
            }
        }

        // 3. Generate attendance records from 2020-01-01 to 2026-11-30 (Full span through November 2026)
        $startDate = Carbon::parse('2020-01-01');
        $endDate = Carbon::parse('2026-11-30');

        $adminUserId = DB::table('users')->where('role', 'admin')->value('id') ?? 1;

        $batch = [];
        $chunkSize = 600;
        $totalInserted = 0;

        $current = $startDate->copy();

        while ($current->lessThanOrEqualTo($endDate)) {
            $dateStr = $current->format('Y-m-d');
            $year = $current->year;
            $month = $current->month;
            $day = $current->day;
            $dayOfWeek = (int) $current->dayOfWeek; // 0=Sunday, 1=Mon, ..., 6=Sat
            $isWeekend = ($dayOfWeek === 0 || $dayOfWeek === 6);
            $isSaturday = ($dayOfWeek === 6);
            $isSunday = ($dayOfWeek === 0);
            $monthDay = sprintf('%02d-%02d', $month, $day);

            // Check if day is holiday
            $isHoliday = in_array($monthDay, ['01-01', '02-04', '05-01', '12-25'], true);

            // EMPLOYEES 1 through 5
            for ($empId = 1; $empId <= 5; $empId++) {
                $record = $this->generateDailyRecord(
                    empId: $empId,
                    dateStr: $dateStr,
                    year: $year,
                    month: $month,
                    day: $day,
                    dayOfWeek: $dayOfWeek,
                    isWeekend: $isWeekend,
                    isSaturday: $isSaturday,
                    isSunday: $isSunday,
                    isHoliday: $isHoliday,
                    adminUserId: $adminUserId
                );

                $batch[] = $this->normalizeRecord($record);

                if (count($batch) >= $chunkSize) {
                    $this->upsertBatch($batch);
                    $totalInserted += count($batch);
                    $batch = [];
                }
            }

            $current->addDay();
        }

        if (! empty($batch)) {
            $this->upsertBatch($batch);
            $totalInserted += count($batch);
        }

        $this->command?->info("Successfully seeded {$totalInserted} attendance records for EMP-001 through EMP-005 from 2020-01-01 to 2026-11-13.");
    }

    /**
     * Normalize each row so all rows in the upsert batch have identical column keys.
     */
    private function normalizeRecord(array $d): array
    {
        return [
            'employee_id' => (int) $d['employee_id'],
            'shift_id' => (int) ($d['shift_id'] ?? 1),
            'work_location' => (string) ($d['work_location'] ?? 'office'),
            'worked_day_shift' => (int) ($d['worked_day_shift'] ?? 1),
            'worked_night_shift' => (int) ($d['worked_night_shift'] ?? 0),
            'attendance_date' => (string) $d['attendance_date'],
            'check_in' => $d['check_in'] ?? null,
            'check_out' => $d['check_out'] ?? null,
            'regular_hours' => number_format((float) ($d['regular_hours'] ?? 0.0), 2, '.', ''),
            'working_hours' => number_format((float) ($d['working_hours'] ?? 0.0), 2, '.', ''),
            'break_duration' => (int) ($d['break_duration'] ?? 0),
            'overtime_hours' => number_format((float) ($d['overtime_hours'] ?? 0.0), 2, '.', ''),
            'night_hours' => number_format((float) ($d['night_hours'] ?? 0.0), 2, '.', ''),
            'status' => (string) ($d['status'] ?? 'present'),
            'late_minutes' => (int) ($d['late_minutes'] ?? 0),
            'early_departure_minutes' => (int) ($d['early_departure_minutes'] ?? 0),
            'late_reason' => $d['late_reason'] ?? null,
            'notes' => $d['notes'] ?? null,
            'created_by' => $d['created_by'] ?? null,
            'created_at' => $d['created_at'],
            'updated_at' => $d['updated_at'],
        ];
    }

    /**
     * Generate daily attendance attributes for each employee based on their profile.
     */
    private function generateDailyRecord(
        int $empId,
        string $dateStr,
        int $year,
        int $month,
        int $day,
        int $dayOfWeek,
        bool $isWeekend,
        bool $isSaturday,
        bool $isSunday,
        bool $isHoliday,
        int $adminUserId
    ): array {
        $now = now()->toDateTimeString();

        // 1. If public holiday (not on weekend)
        if ($isHoliday && ! $isWeekend) {
            return [
                'employee_id' => $empId,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 0,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => null,
                'check_out' => null,
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'holiday',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Public Holiday',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // =========================================================================
        // EMPLOYEE 1: Ravindu (EMP-001) - Consistent High Performer & Overtime Worker
        // =========================================================================
        if ($empId === 1) {
            if ($isWeekend) {
                // Works 1st Saturday of every month (day <= 7)
                if ($isSaturday && $day <= 7) {
                    return [
                        'employee_id' => 1,
                        'shift_id' => 1,
                        'work_location' => 'office',
                        'worked_day_shift' => 1,
                        'worked_night_shift' => 0,
                        'attendance_date' => $dateStr,
                        'check_in' => "{$dateStr} 09:00:00",
                        'check_out' => "{$dateStr} 17:00:00",
                        'regular_hours' => 8.00,
                        'working_hours' => 8.00,
                        'break_duration' => 0,
                        'overtime_hours' => 0.00,
                        'night_hours' => 0.00,
                        'status' => 'present',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'late_reason' => null,
                        'notes' => 'Weekend Shift (1st Saturday) - Project Sprint',
                        'created_by' => $adminUserId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                return $this->weekendOffDayRecord(1, $dateStr, $now, $adminUserId);
            }

            // Every Tuesday (dayOfWeek == 2): Works 2.5h OT (~10.0h - 12.5h OT/month)
            if ($dayOfWeek === 2) {
                return [
                    'employee_id' => 1,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 1,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 08:55:00",
                    'check_out' => "{$dateStr} 19:30:00",
                    'regular_hours' => 8.00,
                    'working_hours' => 10.50,
                    'break_duration' => 0,
                    'overtime_hours' => 2.50,
                    'night_hours' => 0.00,
                    'status' => 'present',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Day Shift with 2.5h OT completed',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Normal weekday
            return [
                'employee_id' => 1,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 08:58:00",
                'check_out' => "{$dateStr} 17:02:00",
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Day Shift (09:00 - 17:00) on time',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // =========================================================================
        // EMPLOYEE 2: Tharun (EMP-002) - Shortfall Worker (Triggers 50% Reduction)
        // =========================================================================
        if ($empId === 2) {
            if ($isWeekend) {
                // Occasional 3rd Saturday worked (day 15-21)
                if ($isSaturday && $day >= 15 && $day <= 21) {
                    return [
                        'employee_id' => 2,
                        'shift_id' => 1,
                        'work_location' => 'office',
                        'worked_day_shift' => 1,
                        'worked_night_shift' => 0,
                        'attendance_date' => $dateStr,
                        'check_in' => "{$dateStr} 09:30:00",
                        'check_out' => "{$dateStr} 17:00:00",
                        'regular_hours' => 7.50,
                        'working_hours' => 7.50,
                        'break_duration' => 0,
                        'overtime_hours' => 0.00,
                        'night_hours' => 0.00,
                        'status' => 'present',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'late_reason' => null,
                        'notes' => 'Weekend Shift (Saturday)',
                        'created_by' => $adminUserId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                return $this->weekendOffDayRecord(2, $dateStr, $now, $adminUserId);
            }

            // 2nd Monday of month (day 8-14): Unpaid absence
            if ($dayOfWeek === 1 && $day >= 8 && $day <= 14) {
                return [
                    'employee_id' => 2,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 0,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => null,
                    'check_out' => null,
                    'regular_hours' => 0.00,
                    'working_hours' => 0.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'status' => 'absent',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Unexcused Absence',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 4th Friday of month (day 22-28): Unpaid absence
            if ($dayOfWeek === 5 && $day >= 22 && $day <= 28) {
                return [
                    'employee_id' => 2,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 0,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => null,
                    'check_out' => null,
                    'regular_hours' => 0.00,
                    'working_hours' => 0.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'status' => 'absent',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Unexcused Absence',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Every Thursday (dayOfWeek == 4): Arrives late at 10:30 AM (6.0h regular)
            if ($dayOfWeek === 4) {
                return [
                    'employee_id' => 2,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 1,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 10:30:00",
                    'check_out' => "{$dateStr} 16:30:00",
                    'regular_hours' => 6.00,
                    'working_hours' => 6.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'status' => 'late',
                    'late_minutes' => 90,
                    'early_departure_minutes' => 30,
                    'late_reason' => 'Traffic Congestion',
                    'notes' => 'Day Shift - Checked in late at 10:30 AM (+90m)',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 3rd Wednesday of month: Has 2.0h OT
            if ($dayOfWeek === 3 && $day >= 15 && $day <= 21) {
                return [
                    'employee_id' => 2,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 1,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 09:15:00",
                    'check_out' => "{$dateStr} 19:15:00",
                    'regular_hours' => 8.00,
                    'working_hours' => 10.00,
                    'break_duration' => 0,
                    'overtime_hours' => 2.00,
                    'night_hours' => 0.00,
                    'status' => 'present',
                    'late_minutes' => 15,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Day Shift with 2.0h OT',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Normal weekday: 7.0h regular
            return [
                'employee_id' => 2,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 09:30:00",
                'check_out' => "{$dateStr} 16:30:00",
                'regular_hours' => 7.00,
                'working_hours' => 7.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 30,
                'early_departure_minutes' => 30,
                'late_reason' => null,
                'notes' => 'Day Shift completed (7.0h)',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // =========================================================================
        // EMPLOYEE 3: Jerry (EMP-003) - Remote / WFH Specialist (Wed & Fri WFH)
        // =========================================================================
        if ($empId === 3) {
            if ($isWeekend) {
                return $this->weekendOffDayRecord(3, $dateStr, $now, $adminUserId);
            }

            // Every Wednesday (3) and Friday (5): Work From Home (WFH)
            if ($dayOfWeek === 3 || $dayOfWeek === 5) {
                return [
                    'employee_id' => 3,
                    'shift_id' => 1,
                    'work_location' => 'remote',
                    'worked_day_shift' => 1,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 09:00:00",
                    'check_out' => "{$dateStr} 17:00:00",
                    'regular_hours' => 8.00,
                    'working_hours' => 8.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'status' => 'present',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Remote Work (WFH) - Approved Allowance',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Other weekdays: In Office
            return [
                'employee_id' => 3,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 08:52:00",
                'check_out' => "{$dateStr} 17:01:00",
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Office Day Shift completed',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // =========================================================================
        // EMPLOYEE 4: Saduka (EMP-004) - Night Shift / Overnight Worker
        // =========================================================================
        if ($empId === 4) {
            if ($isWeekend) {
                // Works 2nd Saturday overnight shift (day 8-14)
                if ($isSaturday && $day >= 8 && $day <= 14) {
                    return [
                        'employee_id' => 4,
                        'shift_id' => 2,
                        'work_location' => 'office',
                        'worked_day_shift' => 0,
                        'worked_night_shift' => 1,
                        'attendance_date' => $dateStr,
                        'check_in' => "{$dateStr} 20:00:00",
                        'check_out' => Carbon::parse("{$dateStr} 20:00:00")->addHours(9)->toDateTimeString(),
                        'regular_hours' => 8.00,
                        'working_hours' => 8.00,
                        'break_duration' => 60,
                        'overtime_hours' => 0.00,
                        'night_hours' => 8.00,
                        'status' => 'present',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'late_reason' => null,
                        'notes' => 'Weekend Overnight Shift (08:00 PM - 05:00 AM)',
                        'created_by' => $adminUserId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                return $this->weekendOffDayRecord(4, $dateStr, $now, $adminUserId);
            }

            // Every Monday (dayOfWeek == 1): Works Scheduled Overnight Shift (8.0h Night)
            if ($dayOfWeek === 1) {
                return [
                    'employee_id' => 4,
                    'shift_id' => 2,
                    'work_location' => 'office',
                    'worked_day_shift' => 0,
                    'worked_night_shift' => 1,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 20:00:00",
                    'check_out' => Carbon::parse("{$dateStr} 20:00:00")->addHours(9)->toDateTimeString(),
                    'regular_hours' => 8.00,
                    'working_hours' => 8.00,
                    'break_duration' => 60,
                    'overtime_hours' => 0.00,
                    'night_hours' => 8.00,
                    'status' => 'present',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Scheduled Overnight Shift (8.0h Night)',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Other weekdays: Regular Day Shift
            return [
                'employee_id' => 4,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 08:57:00",
                'check_out' => "{$dateStr} 17:00:00",
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Standard Day Shift completed',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // =========================================================================
        // EMPLOYEE 5: Sadeepa (EMP-005) - Balanced Profile (Mixed OT & Occasional WFH)
        // =========================================================================
        if ($isWeekend) {
            // Works 4th Saturday on even months
            if ($isSaturday && $day >= 22 && $day <= 28 && ($month % 2 === 0)) {
                return [
                    'employee_id' => 5,
                    'shift_id' => 1,
                    'work_location' => 'office',
                    'worked_day_shift' => 1,
                    'worked_night_shift' => 0,
                    'attendance_date' => $dateStr,
                    'check_in' => "{$dateStr} 09:00:00",
                    'check_out' => "{$dateStr} 17:00:00",
                    'regular_hours' => 8.00,
                    'working_hours' => 8.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'status' => 'present',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'late_reason' => null,
                    'notes' => 'Saturday Maintenance Support',
                    'created_by' => $adminUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            return $this->weekendOffDayRecord(5, $dateStr, $now, $adminUserId);
        }

        // 2nd Tuesday of each month: WFH day
        if ($dayOfWeek === 2 && $day >= 8 && $day <= 14) {
            return [
                'employee_id' => 5,
                'shift_id' => 1,
                'work_location' => 'remote',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 09:00:00",
                'check_out' => "{$dateStr} 17:00:00",
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'break_duration' => 0,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Remote Work Day (Approved WFH)',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // 1st and 3rd Wednesday: 2.0h OT
        if ($dayOfWeek === 3 && (($day >= 1 && $day <= 7) || ($day >= 15 && $day <= 21))) {
            return [
                'employee_id' => 5,
                'shift_id' => 1,
                'work_location' => 'office',
                'worked_day_shift' => 1,
                'worked_night_shift' => 0,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 09:00:00",
                'check_out' => "{$dateStr} 19:00:00",
                'regular_hours' => 8.00,
                'working_hours' => 10.00,
                'break_duration' => 0,
                'overtime_hours' => 2.00,
                'night_hours' => 0.00,
                'status' => 'present',
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'late_reason' => null,
                'notes' => 'Day Shift with 2.0h Overtime',
                'created_by' => $adminUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Normal weekday
        return [
            'employee_id' => 5,
            'shift_id' => 1,
            'work_location' => 'office',
            'worked_day_shift' => 1,
            'worked_night_shift' => 0,
            'attendance_date' => $dateStr,
            'check_in' => "{$dateStr} 08:59:00",
            'check_out' => "{$dateStr} 17:00:00",
            'regular_hours' => 8.00,
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'night_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'late_reason' => null,
            'notes' => 'Day Shift (09:00 - 17:00)',
            'created_by' => $adminUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function weekendOffDayRecord(int $empId, string $dateStr, string $now, int $adminUserId): array
    {
        return [
            'employee_id' => $empId,
            'shift_id' => 1,
            'work_location' => 'office',
            'worked_day_shift' => 0,
            'worked_night_shift' => 0,
            'attendance_date' => $dateStr,
            'check_in' => null,
            'check_out' => null,
            'regular_hours' => 0.00,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'night_hours' => 0.00,
            'status' => 'off_day',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'late_reason' => null,
            'notes' => 'Weekend - Non-working day',
            'created_by' => $adminUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function upsertBatch(array $records): void
    {
        DB::table('attendance')->upsert(
            $records,
            ['employee_id', 'attendance_date'],
            [
                'shift_id',
                'work_location',
                'worked_day_shift',
                'worked_night_shift',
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
                'notes',
                'updated_at',
            ]
        );
    }
}
