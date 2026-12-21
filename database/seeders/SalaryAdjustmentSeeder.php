<?php

namespace Database\Seeders;

use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Models\User;
use Illuminate\Database\Seeder;

class SalaryAdjustmentSeeder extends Seeder
{
    /**
     * Seed sample salary adjustment records linked to existing payroll items.
     */
    public function run(): void
    {
        $adjusterId = User::where('role', 'super_admin')->value('id')
            ?? User::where('role', 'admin')->value('id')
            ?? User::value('id');

        if (! $adjusterId) {
            return;
        }

        $samples = [
            [
                'employee_id' => 1,
                'payroll_id' => 4,
                'payroll_month' => '2026-12-01',
                'component' => 'bonus',
                'original_amount' => 0.00,
                'adjusted_amount' => 5000.00,
                'difference' => 5000.00,
                'reason' => 'Year-end sprint delivery performance bonus',
            ],
            [
                'employee_id' => 2,
                'payroll_id' => 3,
                'payroll_month' => '2026-11-01',
                'component' => 'ot',
                'original_amount' => 9308.00,
                'adjusted_amount' => 10500.00,
                'difference' => 1192.00,
                'reason' => 'Manual OT hour correction for server deployment',
            ],
            [
                'employee_id' => 3,
                'payroll_id' => 4,
                'payroll_month' => '2026-12-01',
                'component' => 'wfh',
                'original_amount' => 200.00,
                'adjusted_amount' => 1200.00,
                'difference' => 1000.00,
                'reason' => 'Approved remote weekend support allowance adjustment',
            ],
            [
                'employee_id' => 4,
                'payroll_id' => 4,
                'payroll_month' => '2026-12-01',
                'component' => 'deduction',
                'original_amount' => 0.00,
                'adjusted_amount' => 1500.00,
                'difference' => -1500.00,
                'reason' => 'Salary advance recovery instalment',
            ],
        ];

        foreach ($samples as $sample) {
            $item = PayrollItem::where('payroll_id', $sample['payroll_id'])
                ->where('employee_id', $sample['employee_id'])
                ->first()
                ?? PayrollItem::where('employee_id', $sample['employee_id'])->first();

            if (! $item) {
                continue;
            }

            SalaryAdjustment::updateOrCreate(
                [
                    'payroll_item_id' => $item->id,
                    'employee_id' => $sample['employee_id'],
                    'payroll_month' => $sample['payroll_month'],
                    'component' => $sample['component'],
                ],
                [
                    'original_amount' => $sample['original_amount'],
                    'adjusted_amount' => $sample['adjusted_amount'],
                    'difference' => $sample['difference'],
                    'reason' => $sample['reason'],
                    'adjusted_by' => $adjusterId,
                ]
            );
        }
    }
}
