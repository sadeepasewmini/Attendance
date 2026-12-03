<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\View;
use Tests\TestCase;

class EmployeeSalariesTableLightTest extends TestCase
{
    public function test_salaries_table_light_renders_employee_rows_and_all_columns(): void
    {
        $employees = collect([
            (object) [
                'id' => 101,
                'name' => 'Ravindu Perera',
                'code' => 'EMP-001',
                'position' => 'Fullstack Developer',
                'status' => 'active',
                'basic_salary' => 85000.00,
                'required_hours' => 168.0,
                'actual_hours' => 144.0,
                'shortfall_hours' => 24.0,
                'ot_rate' => 650.00,
                'ot_worked' => 8.5,
                'ot_amount' => 5525.00,
                'weekend_rate' => 5000.00,
                'weekend_worked' => 2,
                'weekend_amount' => 10000.00,
                'wfh_rate' => 2000.00,
                'wfh_worked' => 0,
                'wfh_amount' => 0.00,
                'night_rate' => 750.00,
                'night_worked' => 1,
                'night_amount' => 750.00,
                'gross' => 101275.00,
                'epf' => 8102.00,
                'penalty' => 8137.50,
                'net' => 85035.50,
            ],
            (object) [
                'id' => 102,
                'name' => 'Tharun Silva',
                'code' => 'EMP-002',
                'position' => 'Web Developer',
                'status' => 'inactive',
                'basic_salary' => 70000.00,
                'required_hours' => 168.0,
                'actual_hours' => 168.0,
                'shortfall_hours' => 0.0,
                'ot_rate' => 650.00,
                'ot_worked' => 0,
                'ot_amount' => 0.00,
                'weekend_rate' => 5000.00,
                'weekend_worked' => 0,
                'weekend_amount' => 0.00,
                'wfh_rate' => 2000.00,
                'wfh_worked' => 0,
                'wfh_amount' => 0.00,
                'night_rate' => 750.00,
                'night_worked' => 0,
                'night_amount' => 0.00,
                'gross' => 70000.00,
                'epf' => 5600.00,
                'penalty' => 0.00,
                'net' => 64400.00,
            ],
        ]);

        $rendered = View::make('salaries._table_light', ['employees' => $employees])->render();

        // 1. Table structure & styling tokens
        $this->assertStringContainsString('class="st-wrapper"', $rendered);
        $this->assertStringContainsString('class="st-card"', $rendered);
        $this->assertStringContainsString('min-width: 1000px', $rendered);
        $this->assertStringContainsString('tabular-nums', $rendered);

        // 2. Column headers (Sentence case)
        $this->assertStringContainsString('<th>Employee</th>', $rendered);
        $this->assertStringContainsString('Basic salary', $rendered);
        $this->assertStringContainsString('Office hours', $rendered);
        $this->assertStringContainsString('Earnings', $rendered);
        $this->assertStringContainsString('Deductions', $rendered);
        $this->assertStringContainsString('Net salary', $rendered);
        $this->assertStringContainsString('Actions', $rendered);

        // 3. Employee 1 (Active, Shortfall, Chips, Penalty)
        $this->assertStringContainsString('Ravindu Perera', $rendered);
        $this->assertStringContainsString('EMP-001, Fullstack Developer', $rendered);
        $this->assertStringContainsString('st-avatar', $rendered);
        $this->assertStringContainsString('>R</div>', $rendered);
        $this->assertStringContainsString('st-pill-active', $rendered);
        $this->assertStringContainsString('Active', $rendered);
        $this->assertStringContainsString('Rs. 85,000.00', $rendered);

        // Office hours & shortfall
        $this->assertStringContainsString('144.0 / 168.0 h', $rendered);
        $this->assertStringContainsString('st-progress-red', $rendered);
        $this->assertStringContainsString('Shortfall: 24.0 h', $rendered);

        // 2x2 Earnings Chips
        $this->assertStringContainsString('Overtime', $rendered);
        $this->assertStringContainsString('#5b6bd6', $rendered);
        $this->assertStringContainsString('8.5 hrs at 650.00/hr', $rendered);
        $this->assertStringContainsString('Rs. 5,525.00', $rendered);

        $this->assertStringContainsString('Weekend', $rendered);
        $this->assertStringContainsString('#d99a0b', $rendered);
        $this->assertStringContainsString('2 days at 5,000.00/day', $rendered);
        $this->assertStringContainsString('Rs. 10,000.00', $rendered);

        // WFH has 0 amount -> dashed zero chip
        $this->assertStringContainsString('st-chip-zero', $rendered);
        $this->assertStringContainsString('WFH', $rendered);
        $this->assertStringContainsString('#1a8fc4', $rendered);

        // Deductions & Penalty
        $this->assertStringContainsString('Gross: Rs. 101,275.00', $rendered);
        $this->assertStringContainsString('EPF (8%): - Rs. 8,102.00', $rendered);
        $this->assertStringContainsString('Shortfall penalty (50%): - Rs. 8,137.50', $rendered);

        // Net Salary
        $this->assertStringContainsString('Rs. 85,035.50', $rendered);

        // Action Buttons
        $this->assertStringContainsString('Modify', $rendered);
        $this->assertStringContainsString('aria-label="Settings for Ravindu Perera"', $rendered);

        // 4. Employee 2 (Inactive, Hours Met, No Penalty)
        $this->assertStringContainsString('Tharun Silva', $rendered);
        $this->assertStringContainsString('st-pill-inactive', $rendered);
        $this->assertStringContainsString('Inactive', $rendered);
        $this->assertStringContainsString('st-progress-green', $rendered);
        $this->assertStringContainsString('Hours met', $rendered);
        $this->assertStringNotContainsString('Shortfall penalty (50%): - Rs. 0.00', $rendered);
        $this->assertStringContainsString('Rs. 64,400.00', $rendered);
    }

    public function test_salaries_table_light_renders_empty_state_when_no_employees(): void
    {
        $rendered = View::make('salaries._table_light', ['employees' => collect([])])->render();

        $this->assertStringContainsString('No employees found. Add an employee to see salary details here.', $rendered);
    }
}
