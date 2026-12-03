<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. General & Attendance Settings
        $settings = [
            ['key' => 'company_name', 'value' => 'INSCRIPT (PRIVATE) LIMITED', 'group' => 'general'],
            ['key' => 'company_email', 'value' => 'info@inscript.lk', 'group' => 'general'],
            ['key' => 'company_phone', 'value' => '+94 70 7000 101', 'group' => 'general'],
            ['key' => 'company_address', 'value' => 'Hudson Road, Waratanna, Halloluwa, Kandy, Sri Lanka', 'group' => 'general'],
            ['key' => 'company_website', 'value' => 'https://inscript.lk', 'group' => 'general'],
            ['key' => 'company_tagline', 'value' => 'Advanced Web Solutions. Custom Design. Proven Results.', 'group' => 'general'],
            ['key' => 'default_grace_period', 'value' => '15', 'group' => 'attendance'],
            ['key' => 'overtime_rate', 'value' => '1.5', 'group' => 'attendance'],
            ['key' => 'allow_employee_web_clock', 'value' => '1', 'group' => 'attendance'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 2. Finance Settings
        $financeSettings = [
            ['key' => 'currency', 'value' => 'LKR', 'group' => 'general', 'description' => 'Operating currency code'],
            ['key' => 'currency_symbol', 'value' => 'Rs.', 'group' => 'general', 'description' => 'Currency display symbol'],
            ['key' => 'fy_start_month', 'value' => '4', 'group' => 'general', 'description' => 'Sri Lankan FY starts in April (Month 4)'],
            ['key' => 'employee_epf_rate', 'value' => '8.00', 'group' => 'payroll', 'description' => 'Employee EPF deduction rate (8%)'],
            ['key' => 'employer_epf_rate', 'value' => '12.00', 'group' => 'payroll', 'description' => 'Employer EPF contribution rate (12%)'],
            ['key' => 'employee_etf_rate', 'value' => '0.00', 'group' => 'payroll', 'description' => 'Employee ETF deduction rate (None / 0%)'],
            ['key' => 'employer_etf_rate', 'value' => '3.00', 'group' => 'payroll', 'description' => 'Employer ETF contribution rate (3%)'],
            ['key' => 'office_reduction_penalty_percent', 'value' => '50.00', 'group' => 'payroll', 'description' => 'Office-time shortfall deduction penalty % on additional earnings'],
            ['key' => 'default_ot_hourly_rate', 'value' => '650.00', 'group' => 'payroll', 'description' => 'Default Overtime hourly rate in LKR'],
            ['key' => 'default_weekend_daily_rate', 'value' => '5000.00', 'group' => 'payroll', 'description' => 'Default Weekend daily rate in LKR'],
            ['key' => 'default_wfh_daily_allowance', 'value' => '2000.00', 'group' => 'payroll', 'description' => 'Default Work-from-Home daily allowance in LKR'],
            ['key' => 'default_overnight_hourly_rate', 'value' => '750.00', 'group' => 'payroll', 'description' => 'Default Overnight hourly rate in LKR'],
            ['key' => 'corporate_tax_rate', 'value' => '30.00', 'group' => 'tax', 'description' => 'Standard corporate income tax rate (%)'],
            ['key' => 'auto_lock_days', 'value' => '10', 'group' => 'general', 'description' => 'Days after month-end before period is eligible for auto-lock'],
        ];

        foreach ($financeSettings as $fSetting) {
            FinanceSetting::updateOrCreate(['key' => $fSetting['key']], $fSetting);
        }

        // 3. Leave Types
        $leaveTypes = [
            ['name' => 'Annual Leave', 'days_allowed' => 14, 'color' => '#3B82F6', 'is_paid' => true, 'description' => 'Paid yearly personal leave'],
            ['name' => 'Casual Leave', 'days_allowed' => 7, 'color' => '#10B981', 'is_paid' => true, 'description' => 'Short notice personal leave'],
            ['name' => 'Medical / Sick Leave', 'days_allowed' => 14, 'color' => '#EF4444', 'is_paid' => true, 'description' => 'Medical and sick leave'],
        ];

        foreach ($leaveTypes as $type) {
            LeaveType::firstOrCreate(['name' => $type['name']], $type);
        }

        // 4. Default Shifts
        $dayShift = Shift::firstOrCreate(
            ['name' => 'Day Shift'],
            [
                'type' => 'day',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'grace_period' => 15,
                'break_duration' => 0,
                'status' => 'active',
                'description' => 'Standard Day Shift (09:00 AM to 05:00 PM)',
            ]
        );

        Shift::firstOrCreate(
            ['name' => 'Night Shift'],
            [
                'type' => 'night',
                'start_time' => '20:00:00',
                'end_time' => '05:00:00',
                'grace_period' => 15,
                'break_duration' => 60,
                'status' => 'active',
                'description' => 'Standard Overnight Shift (08:00 PM to 05:00 AM Next Day)',
            ]
        );

        // 5. Standard Finance Categories
        $categories = [
            ['code' => 'REV-CLIENT', 'name' => 'Client Project Revenue', 'type' => 'income'],
            ['code' => 'EXP-SALARY', 'name' => 'Salaries & Wages', 'type' => 'expense'],
            ['code' => 'EXP-EPF', 'name' => 'EPF / ETF Remittance', 'type' => 'expense'],
            ['code' => 'EXP-HOST', 'name' => 'Cloud Hosting & Infrastructure', 'type' => 'expense'],
            ['code' => 'EXP-OFFICE', 'name' => 'Office Rent & Utilities', 'type' => 'expense'],
        ];

        foreach ($categories as $cat) {
            FinanceCategory::firstOrCreate(
                ['code' => $cat['code']],
                ['name' => $cat['name'], 'type' => $cat['type'], 'is_system' => true]
            );
        }

        // 6. Super Admin User
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@attendance.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'phone' => '+94 77 000 0001',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->is_super_admin = true;
        $superAdmin->role = 'super_admin';
        $superAdmin->save();

        // 7. Admin User
        $admin = User::updateOrCreate(
            ['email' => 'admin@attendance.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'phone' => '+94 77 100 0001',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $admin->is_super_admin = false;
        $admin->role = 'admin';
        $admin->save();

        // 8. Staff User
        $staffUser = User::updateOrCreate(
            ['email' => 'staff@attendance.com'],
            [
                'name' => 'Staff Monitor',
                'password' => Hash::make('password'),
                'role' => 'staff',
                'is_super_admin' => false,
                'phone' => '+94 77 200 0002',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // 9. Core 5 Employees from initial specification
        $coreEmployees = [
            ['name' => 'Ravindu', 'email' => 'ravindu@attendance.com', 'code' => 'EMP-001', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0001'],
            ['name' => 'Tharun',  'email' => 'tharun@attendance.com',  'code' => 'EMP-002', 'pos' => 'Web Dev',       'phone' => '+94 77 300 0002'],
            ['name' => 'Jerry',   'email' => 'jerry@attendance.com',   'code' => 'EMP-003', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0003'],
            ['name' => 'Saduka',  'email' => 'saduka@attendance.com',  'code' => 'EMP-004', 'pos' => 'Fullstack Dev', 'phone' => '+94 77 300 0004'],
            ['name' => 'Sadeepa', 'email' => 'sadeepa@attendance.com', 'code' => 'EMP-005', 'pos' => 'Web Dev',       'phone' => '+94 77 300 0005'],
        ];

        $seededCoreEmployees = [];

        foreach ($coreEmployees as $cEmp) {
            $u = User::updateOrCreate(
                ['email' => $cEmp['email']],
                [
                    'name' => $cEmp['name'],
                    'password' => Hash::make('password'),
                    'role' => 'employee',
                    'is_super_admin' => false,
                    'phone' => $cEmp['phone'],
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            $emp = Employee::updateOrCreate(
                ['employee_id' => $cEmp['code']],
                [
                    'user_id' => $u->id,
                    'full_name' => $cEmp['name'],
                    'email' => $cEmp['email'],
                    'phone' => $cEmp['phone'],
                    'address' => 'Colombo, Sri Lanka',
                    'job_position' => $cEmp['pos'],
                    'joining_date' => '2026-01-01',
                    'assigned_shift_id' => $dayShift->id,
                    'status' => 'active',
                    'annual_leave_quota' => 14,
                    'sick_leave_quota' => 14,
                    'casual_leave_quota' => 7,
                ]
            );

            EmployeeShift::updateOrCreate(
                ['employee_id' => $emp->id, 'shift_id' => $dayShift->id],
                [
                    'start_date' => '2026-01-01',
                    'is_active' => true,
                    'notes' => 'Assigned Day Shift (09:00 - 17:00)',
                ]
            );

            EmployeeSalary::updateOrCreate(
                ['employee_id' => $emp->id],
                [
                    'basic_salary' => 100000.00,
                    'ot_hourly_rate' => 650.00,
                    'weekend_daily_rate' => 5000.00,
                    'wfh_daily_allowance' => 2000.00,
                    'overnight_hourly_rate' => 750.00,
                    'bank_name' => 'Commercial Bank',
                    'account_number' => '1000'.$cEmp['code'],
                    'account_name' => $cEmp['name'],
                    'branch_name' => 'Colombo Fort',
                    'payment_method' => 'bank_transfer',
                    'is_active' => true,
                ]
            );

            $seededCoreEmployees[$cEmp['name']] = $emp;
        }

        // Weekend off-days for core employees
        foreach (['2026-09-26', '2026-09-27'] as $weekendDate) {
            foreach ($seededCoreEmployees as $emp) {
                Attendance::firstOrCreate(
                    ['employee_id' => $emp->id, 'attendance_date' => $weekendDate],
                    [
                        'shift_id' => $dayShift->id,
                        'worked_day_shift' => false,
                        'worked_night_shift' => false,
                        'check_in' => null,
                        'check_out' => null,
                        'working_hours' => 0.00,
                        'break_duration' => 0,
                        'overtime_hours' => 0.00,
                        'status' => 'off_day',
                        'late_minutes' => 0,
                        'early_departure_minutes' => 0,
                        'notes' => 'Weekend Off - Non-working day',
                    ]
                );
            }
        }

        // Core 2026-09-28 attendance
        foreach ($seededCoreEmployees as $name => $emp) {
            $isLate = ($name === 'Tharun');
            Attendance::firstOrCreate(
                ['employee_id' => $emp->id, 'attendance_date' => '2026-09-28'],
                [
                    'shift_id' => $dayShift->id,
                    'worked_day_shift' => true,
                    'worked_night_shift' => false,
                    'check_in' => $isLate ? '2026-09-28 12:30:00' : '2026-09-28 09:00:00',
                    'check_out' => '2026-09-28 17:00:00',
                    'working_hours' => $isLate ? 4.50 : 8.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'status' => $isLate ? 'late' : 'present',
                    'late_minutes' => $isLate ? 210 : 0,
                    'early_departure_minutes' => 0,
                    'notes' => $isLate ? 'Day Shift - Checked in late at 12:30 PM (+210m)' : 'Day Shift completed',
                ]
            );
        }

        // Core 2026-09-29 attendance
        foreach ($seededCoreEmployees as $name => $emp) {
            $isLate = in_array($name, ['Tharun', 'Jerry']);
            $checkIn = $name === 'Tharun' ? '2026-09-29 11:58:00' : ($name === 'Jerry' ? '2026-09-29 10:50:00' : '2026-09-29 09:00:00');
            $lateMin = $name === 'Tharun' ? 178 : ($name === 'Jerry' ? 110 : 0);
            Attendance::firstOrCreate(
                ['employee_id' => $emp->id, 'attendance_date' => '2026-09-29'],
                [
                    'shift_id' => $dayShift->id,
                    'worked_day_shift' => true,
                    'worked_night_shift' => false,
                    'check_in' => $checkIn,
                    'check_out' => '2026-09-29 17:00:00',
                    'working_hours' => 8.00,
                    'break_duration' => 0,
                    'overtime_hours' => 0.00,
                    'status' => $isLate ? 'late' : 'present',
                    'late_minutes' => $lateMin,
                    'early_departure_minutes' => 0,
                    'notes' => 'Day Shift completed',
                ]
            );
        }

        // 10. Additional Employee User & Profile (EMP-006)
        $employeeUser = User::updateOrCreate(
            ['email' => 'employee@attendance.com'],
            [
                'name' => 'Employee User',
                'password' => Hash::make('password'),
                'role' => 'employee',
                'is_super_admin' => false,
                'phone' => '+94 77 200 0001',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $employee = Employee::updateOrCreate(
            ['user_id' => $employeeUser->id],
            [
                'employee_id' => 'EMP-006',
                'full_name' => 'Employee User',
                'email' => 'employee@attendance.com',
                'phone' => '+94 77 200 0001',
                'address' => 'Colombo, Sri Lanka',
                'job_position' => 'Software Engineer',
                'joining_date' => '2026-01-01',
                'assigned_shift_id' => $dayShift->id,
                'status' => 'active',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 14,
                'casual_leave_quota' => 7,
            ]
        );

        // Assign Employee Shift
        EmployeeShift::updateOrCreate(
            ['employee_id' => $employee->id, 'shift_id' => $dayShift->id],
            [
                'start_date' => '2026-01-01',
                'is_active' => true,
                'notes' => 'Assigned Day Shift (09:00 - 17:00)',
            ]
        );

        // Assign Employee Salary
        EmployeeSalary::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'basic_salary' => 100000.00,
                'ot_hourly_rate' => 650.00,
                'weekend_daily_rate' => 5000.00,
                'wfh_daily_allowance' => 2000.00,
                'overnight_hourly_rate' => 750.00,
                'bank_name' => 'Commercial Bank',
                'account_number' => '1000123456',
                'account_name' => 'Employee User',
                'branch_name' => 'Colombo Fort',
                'payment_method' => 'bank_transfer',
                'is_active' => true,
            ]
        );
    }
}
