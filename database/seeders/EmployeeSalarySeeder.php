<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Finance\EmployeeSalary;
use Illuminate\Database\Seeder;

class EmployeeSalarySeeder extends Seeder
{
    public function run(): void
    {
        $salaries = [
            'EMP-001' => ['basic' => 100000.00, 'ot' => 800.00, 'weekend' => 6000.00, 'wfh' => 2500.00, 'night' => 900.00, 'bank' => 'Commercial Bank', 'acc' => '8012345678', 'name' => 'R. Ravindu'],
            'EMP-002' => ['basic' => 115000.00, 'ot' => 650.00, 'weekend' => 5000.00, 'wfh' => 2000.00, 'night' => 750.00, 'bank' => 'Sampath Bank', 'acc' => '1023456789', 'name' => 'T. Tharun'],
            'EMP-003' => ['basic' => 135000.00, 'ot' => 750.00, 'weekend' => 5500.00, 'wfh' => 2200.00, 'night' => 850.00, 'bank' => 'Hatton National Bank', 'acc' => '0456789123', 'name' => 'J. Jerry'],
            'EMP-004' => ['basic' => 130000.00, 'ot' => 750.00, 'weekend' => 5500.00, 'wfh' => 2200.00, 'night' => 850.00, 'bank' => 'Commercial Bank', 'acc' => '8098765432', 'name' => 'S. Saduka'],
            'EMP-005' => ['basic' => 110000.00, 'ot' => 650.00, 'weekend' => 5000.00, 'wfh' => 2000.00, 'night' => 750.00, 'bank' => 'Nations Trust Bank', 'acc' => '0129876543', 'name' => 'S. Sadeepa'],
        ];

        foreach ($salaries as $code => $data) {
            $employee = Employee::where('employee_id', $code)->first();
            if ($employee) {
                EmployeeSalary::updateOrCreate(
                    ['employee_id' => $employee->id],
                    [
                        'basic_salary' => $data['basic'],
                        'ot_hourly_rate' => $data['ot'],
                        'weekend_daily_rate' => $data['weekend'],
                        'wfh_daily_allowance' => $data['wfh'],
                        'overnight_hourly_rate' => $data['night'],
                        'bank_name' => $data['bank'],
                        'account_number' => $data['acc'],
                        'account_name' => $data['name'],
                        'branch_name' => 'Kandy Branch',
                        'payment_method' => 'bank_transfer',
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
