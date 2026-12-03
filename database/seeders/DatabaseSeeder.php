<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Settings
        $settings = [
            ['key' => 'company_name', 'value' => 'INSCRIPT (PRIVATE) LIMITED', 'group' => 'general'],
            ['key' => 'company_email', 'value' => 'info@inscript.lk', 'group' => 'general'],
            ['key' => 'company_phone', 'value' => '+94 70 7000 101', 'group' => 'general'],
            ['key' => 'company_address', 'value' => 'Hudson Road, Waratanna, Halloluwa, Kandy, Sri Lanka', 'group' => 'general'],
            ['key' => 'company_website', 'value' => 'https://inscript.lk', 'group' => 'general'],
            ['key' => 'company_tagline', 'value' => 'Advanced Web Solutions. Custom Design. Proven Results.', 'group' => 'general'],
            ['key' => 'default_grace_period', 'value' => '15', 'group' => 'attendance'],
            ['key' => 'overtime_rate', 'value' => '1.5', 'group' => 'attendance'],
            ['key' => 'allow_employee_web_clock', 'value' => '0', 'group' => 'attendance'],
        ];
        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 2. Leave Types
        $leaveTypes = [
            ['name' => 'Annual Leave', 'days_allowed' => 14, 'color' => '#3B82F6', 'is_paid' => true, 'description' => 'Paid yearly personal leave'],
            ['name' => 'Casual Leave', 'days_allowed' => 7, 'color' => '#10B981', 'is_paid' => true, 'description' => 'Short notice personal leave'],
            ['name' => 'Medical / Sick Leave', 'days_allowed' => 14, 'color' => '#EF4444', 'is_paid' => true, 'description' => 'Medical and sick leave'],
        ];
        $createdLeaveTypes = [];
        foreach ($leaveTypes as $type) {
            $createdLeaveTypes[$type['name']] = LeaveType::create($type);
        }

        // 3. Holidays
        $holidays = [
            ['name' => 'New Year Celebration', 'date' => '2026-01-01', 'description' => 'Public Holiday'],
            ['name' => 'Labor Day', 'date' => '2026-05-01', 'description' => 'May Day Holiday'],
        ];
        foreach ($holidays as $holiday) {
            Holiday::create($holiday);
        }

        // 4. Shifts: Day Shift (9:00 AM - 5:00 PM) & Night Shift (8:00 PM - 5:00 AM)
        $dayShift = Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'grace_period' => 15,
            'break_duration' => 0,
            'status' => 'active',
            'description' => 'Standard Day Shift (09:00 AM to 05:00 PM)',
        ]);

        $nightShift = Shift::create([
            'name' => 'Night Shift',
            'type' => 'night',
            'start_time' => '20:00:00',
            'end_time' => '05:00:00',
            'grace_period' => 15,
            'break_duration' => 60,
            'status' => 'active',
            'description' => 'Standard Overnight Shift (08:00 PM to 05:00 AM Next Day)',
        ]);

        // 5. Admin User
        $adminUser = User::create([
            'name' => 'System Admin',
            'email' => 'admin@attendance.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '+94 77 100 0001',
            'status' => 'active',
        ]);

        // 6. Staff User (Read-only monitoring)
        $staffUser = User::create([
            'name' => 'Staff Monitor',
            'email' => 'staff@attendance.com',
            'password' => Hash::make('password'),
            'role' => 'staff',
            'phone' => '+94 77 200 0002',
            'status' => 'active',
        ]);

        Staff::create([
            'user_id' => $staffUser->id,
            'staff_code' => 'STF-001',
            'phone' => '+94 77 200 0002',
            'designation' => 'Shift Supervisor & Attendance Monitor',
        ]);

        // 7. Exactly the 5 Employees from the spreadsheet
        $employeeData = [
            ['name' => 'Ravindu', 'email' => 'ravindu@attendance.com', 'code' => 'EMP-001', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0001'],
            ['name' => 'Tharun',  'email' => 'tharun@attendance.com',  'code' => 'EMP-002', 'pos' => 'Web Dev',       'phone' => '+94 77 300 0002'],
            ['name' => 'Jerry',   'email' => 'jerry@attendance.com',   'code' => 'EMP-003', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0003'],
            ['name' => 'Saduka',  'email' => 'saduka@attendance.com',  'code' => 'EMP-004', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0004'],
            ['name' => 'Sadeepa', 'email' => 'sadeepa@attendance.com', 'code' => 'EMP-005', 'pos' => 'Web Dev',       'phone' => '+94 77 300 0005'],
        ];

        $employees = [];

        foreach ($employeeData as $idx => $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'role' => 'employee',
                'phone' => $data['phone'],
                'status' => 'active',
            ]);

            $emp = Employee::create([
                'user_id' => $user->id,
                'employee_id' => $data['code'],
                'full_name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => 'Colombo, Sri Lanka',
                'job_position' => $data['pos'],
                'joining_date' => '2026-01-01',
                'assigned_shift_id' => $dayShift->id,
                'status' => 'active',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 14,
                'casual_leave_quota' => 7,
            ]);

            EmployeeShift::create([
                'employee_id' => $emp->id,
                'shift_id' => $dayShift->id,
                'start_date' => '2026-01-01',
                'is_active' => true,
                'notes' => 'Assigned Day Shift (09:00 - 17:00)',
            ]);

            $employees[$data['name']] = $emp;
        }

        // 8. Attendance Records Exactly Matching the Spreadsheet:
        //
        // Date: 28/09/2026 (2026-09-28)
        // - Ravindu: In 9.00 am, Out 5.00 pm, Day: Checked
        // - Tharun:  In 12.30 pm, Out 5.00 pm, Day: Checked (Late arrival at 12:30 PM)
        // - Jerry:   In 9.00 am, Out 5.00 pm, Day: Checked
        // - Saduka:  In 9.00 am, Out 5.00 pm, Day: Checked
        // - Sadeepa: In 9.00 am, Out 5.00 pm, Day: Checked
        //
        // Date: 29/09/2026 (2026-09-29) - Today
        // - Ravindu: In 9.00 am, Out (empty / in progress)
        // - Tharun:  In (empty), Out (empty) -> Absent
        // - Jerry:   In 10.50 am, Out (empty / in progress, Late)
        // - Saduka:  In 9.00 am, Out (empty / in progress)
        // - Sadeepa: In 9.00 am, Out (empty / in progress)

        // Weekend Off Days: 2026-09-26 (Saturday) and 2026-09-27 (Sunday)
        // All employees are not working on Saturdays and Sundays in all months
        // Weekend Off Days: 2026-09-26, 2026-09-27, 2026-10-03, 2026-10-04
        // All employees are not working on Saturdays and Sundays in all months
        foreach (['2026-09-26', '2026-09-27', '2026-10-03', '2026-10-04'] as $weekendDate) {
            $dayName = Carbon::parse($weekendDate)->format('l');
            foreach ($employees as $emp) {
                Attendance::create([
                    'employee_id' => $emp->id,
                    'shift_id' => $dayShift->id,
                    'worked_day_shift' => false,
                    'worked_night_shift' => false,
                    'attendance_date' => $weekendDate,
                    'check_in' => null,
                    'check_out' => null,
                    'working_hours' => 0.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'status' => 'off_day',
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'notes' => "Weekend ({$dayName}) - Non-working day",
                    'created_by' => null,
                ]);
            }
        }

        // Day 1: 2026-09-28 (Monday)
        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-28',
            'check_in' => '2026-09-28 09:00:00',
            'check_out' => '2026-09-28 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-28',
            'check_in' => '2026-09-28 12:30:00',
            'check_out' => '2026-09-28 17:00:00',
            'working_hours' => 4.50,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 210,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 12:30 PM (+210m)',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-28',
            'check_in' => '2026-09-28 09:00:00',
            'check_out' => '2026-09-28 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-28',
            'check_in' => '2026-09-28 09:00:00',
            'check_out' => '2026-09-28 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-28',
            'check_in' => '2026-09-28 09:00:00',
            'check_out' => '2026-09-28 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        // Day 2: 2026-09-29 (Tuesday) - Screenshot 5
        // Tharun: In 11:58 AM (+178m late), Out 05:00 PM, Day checked, Night unchecked, Dur: 5h 02m, Late
        // Jerry: In 10:50 AM (+110m late), Out 05:00 PM, Day checked, Night unchecked, Dur: 6h 10m, Late
        // Ravindu: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Saduka: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Sadeepa: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-29',
            'check_in' => '2026-09-29 11:58:00',
            'check_out' => '2026-09-29 17:00:00',
            'working_hours' => 5.03, // 5h 02m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 178,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 11:58 AM (+178m) - Shift completed at 05:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-29',
            'check_in' => '2026-09-29 10:50:00',
            'check_out' => '2026-09-29 17:00:00',
            'working_hours' => 6.17, // 6h 10m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 110,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 10:50 AM (+110m) - Shift completed at 05:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-29',
            'check_in' => '2026-09-29 09:00:00',
            'check_out' => '2026-09-29 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-29',
            'check_in' => '2026-09-29 09:00:00',
            'check_out' => '2026-09-29 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-29',
            'check_in' => '2026-09-29 09:00:00',
            'check_out' => '2026-09-29 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        // Day 3: 2026-09-30 (Wednesday) - Screenshot 4
        // Tharun: In 11:33 AM (+153m late), Out 05:00 PM, Day checked, Night unchecked, Dur: 5h 27m, Late
        // Jerry: In 11:10 AM (+130m late), Out 05:30 PM, Day checked, Night unchecked, Dur: 6h 20m, Late
        // Ravindu: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Saduka: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Sadeepa: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-30',
            'check_in' => '2026-09-30 11:33:00',
            'check_out' => '2026-09-30 17:00:00',
            'working_hours' => 5.45, // 5h 27m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 153,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 11:33 AM (+153m) - Shift completed at 05:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-30',
            'check_in' => '2026-09-30 11:10:00',
            'check_out' => '2026-09-30 17:30:00',
            'working_hours' => 6.33, // 6h 20m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 130,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 11:10 AM (+130m) - Shift completed at 05:30 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-30',
            'check_in' => '2026-09-30 09:00:00',
            'check_out' => '2026-09-30 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-30',
            'check_in' => '2026-09-30 09:00:00',
            'check_out' => '2026-09-30 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-09-30',
            'check_in' => '2026-09-30 09:00:00',
            'check_out' => '2026-09-30 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        // Day 4: 2026-10-01 (Thursday) - Screenshot 3
        // Tharun: In 12:15 PM (+195m late), Out 06:00 PM, Day checked, Night unchecked, Dur: 5h 45m, Late
        // Jerry: In 10:30 AM (+90m late), Out 06:00 PM, Day checked, Night unchecked, Dur: 7h 30m, Late
        // Ravindu: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Saduka: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Sadeepa: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-01',
            'check_in' => '2026-10-01 12:15:00',
            'check_out' => '2026-10-01 18:00:00',
            'working_hours' => 5.75, // 5h 45m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 195,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 12:15 PM (+195m) - Shift completed at 06:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-01',
            'check_in' => '2026-10-01 10:30:00',
            'check_out' => '2026-10-01 18:00:00',
            'working_hours' => 7.50, // 7h 30m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 90,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 10:30 AM (+90m) - Shift completed at 06:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-01',
            'check_in' => '2026-10-01 09:00:00',
            'check_out' => '2026-10-01 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-01',
            'check_in' => '2026-10-01 09:00:00',
            'check_out' => '2026-10-01 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-01',
            'check_in' => '2026-10-01 09:00:00',
            'check_out' => '2026-10-01 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        // Day 5: 2026-10-02 (Friday) - Screenshot 1
        // Tharun: In 01:11 PM (+251m late), Out 06:00 PM, Day checked, Night unchecked, Dur: 4h 49m, Late
        // Jerry: In 10:59 AM (+119m late), Out 06:00 PM, Day checked, Night unchecked, Dur: 7h 01m, Late
        // Ravindu: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Sadeepa: In 09:00 AM (On time), Out 05:00 PM, Day checked, Night unchecked, Dur: 8h 00m, Present
        // Saduka: No check-in, Out: —, Day: unchecked, Night: unchecked, Dur: —, Status: Leave (On Leave)
        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-02',
            'check_in' => '2026-10-02 13:11:00',
            'check_out' => '2026-10-02 18:00:00',
            'working_hours' => 4.82, // 4h 49m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 251,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 01:11 PM (+251m) - Shift completed at 06:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-02',
            'check_in' => '2026-10-02 10:59:00',
            'check_out' => '2026-10-02 18:00:00',
            'working_hours' => 7.02, // 7h 01m
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 119,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift - Checked in late at 10:59 AM (+119m) - Shift completed at 06:00 PM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-02',
            'check_in' => '2026-10-02 09:00:00',
            'check_out' => '2026-10-02 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-02',
            'check_in' => '2026-10-02 09:00:00',
            'check_out' => '2026-10-02 17:00:00',
            'working_hours' => 8.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift (09:00 AM - 05:00 PM) completed',
            'created_by' => $adminUser->id,
        ]);

        // Saduka: On Approved Leave (Casual Leave)
        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => false,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-02',
            'check_in' => null,
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'leave',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'On Approved Casual Leave',
            'created_by' => $adminUser->id,
        ]);

        // Approved Casual Leave for Saduka on 2026-10-02
        LeaveRequest::create([
            'employee_id' => $employees['Saduka']->id,
            'leave_type_id' => $createdLeaveTypes['Casual Leave']->id,
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-02',
            'days' => 1.0,
            'reason' => 'Personal urgent matter',
            'status' => 'approved',
            'actioned_by' => $adminUser->id,
        ]);

        // Day 6: 2026-10-05 (Monday - Today) - Screenshot 2
        // Tharun: In 12:08 PM (+188m late), Out: In progress, Day: in progress (●), Night: unchecked (☐), Dur: 0h 00m, Late, Punch Out
        // Jerry: In 10:50 AM (+110m late), Out: In progress, Day: in progress (●), Night: unchecked (☐), Dur: 0h 00m, Late, Punch Out
        // Ravindu: In 09:00 AM (On time), Out: In progress, Day: in progress (●), Night: unchecked (☐), Dur: 0h 00m, Present, Punch Out
        // Saduka: In 09:00 AM (On time), Out: In progress, Day: in progress (●), Night: unchecked (☐), Dur: 0h 00m, Present, Punch Out
        // Sadeepa: In 09:00 AM (On time), Out: In progress, Day: in progress (●), Night: unchecked (☐), Dur: 0h 00m, Present, Punch Out
        Attendance::create([
            'employee_id' => $employees['Tharun']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 12:08:00',
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 188,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift in progress - Checked in late at 12:08 PM (+188m)',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Jerry']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 10:50:00',
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'late',
            'late_minutes' => 110,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift in progress - Checked in late at 10:50 AM (+110m)',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Ravindu']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 09:00:00',
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift in progress - Checked in on time at 09:00 AM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Saduka']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 09:00:00',
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift in progress - Checked in on time at 09:00 AM',
            'created_by' => $adminUser->id,
        ]);

        Attendance::create([
            'employee_id' => $employees['Sadeepa']->id,
            'shift_id' => $dayShift->id,
            'worked_day_shift' => true,
            'worked_night_shift' => false,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 09:00:00',
            'check_out' => null,
            'working_hours' => 0.00,
            'break_duration' => 0,
            'overtime_hours' => 0.00,
            'status' => 'present',
            'late_minutes' => 0,
            'early_departure_minutes' => 0,
            'notes' => 'Day Shift in progress - Checked in on time at 09:00 AM',
            'created_by' => $adminUser->id,
        ]);

        // System Notification
        SystemNotification::create([
            'user_id' => $adminUser->id,
            'type' => 'attendance',
            'title' => 'Attendance Records Synchronized',
            'message' => 'Attendance records from September 28 to October 05, 2026 have been synchronized.',
            'is_read' => false,
        ]);

        // Ensure today's attendance records exist for all employees
        app(AttendanceService::class)->ensureDailyAttendanceRecords(Carbon::today());

        // Finance module seed data
        $this->call(FinanceSeeder::class);

        // Historical 2020 - 2026 varied attendance for the 5 employees
        $this->call(FiveEmployeesAttendanceSeeder::class);

        // Historical P&L statements: 2020 January - 2026 November
        $this->call(HistoricalProfitAndLossSeeder::class);

        // Historical Payroll: 2020 January - 2026 November
        $this->call(HistoricalPayrollSeeder::class);
    }
}
