<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Finance\EmployeeEpfPayment;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\User;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HistoricalPayrollSeeder extends Seeder
{
    /**
     * Seed payroll records for all 83 months: 2020 January to 2026 November.
     */
    public function run(): void
    {
        // 1. Delete test/temporary employees to guarantee only real employees are processed
        Employee::whereIn('employee_id', ['EMP-TEST-999', 'EMP-COND-001'])->delete();
        Employee::where('id', '>', 5)->delete();

        // 2. Clean up orphaned payroll items & employee salaries
        PayrollItem::whereNotIn('employee_id', [1, 2, 3, 4, 5])->delete();
        EmployeeSalary::whereNotIn('employee_id', [1, 2, 3, 4, 5])->delete();

        // 3. Ensure Ravindu's salary is exactly 100,000.00
        $ravinduSal = EmployeeSalary::where('employee_id', 1)->first();
        if ($ravinduSal && (float) $ravinduSal->basic_salary !== 100000.00) {
            $ravinduSal->update(['basic_salary' => 100000.00]);
        }

        $adminUser = User::where('role', 'super_admin')->first()
            ?? User::where('role', 'admin')->first()
            ?? User::first();
        $adminId = $adminUser?->id ?? 1;

        $payrollService = app(PayrollCalculationService::class);

        $startDate = Carbon::parse('2020-01-01');
        $endDate = Carbon::parse('2026-11-01');

        $current = $startDate->copy();
        $totalProcessed = 0;

        DB::beginTransaction();
        try {
            while ($current->lessThanOrEqualTo($endDate)) {
                $periodDateStr = $current->format('Y-m-d');
                $isCurrentMonth = ($current->format('Y-m') === '2026-11');

                // Generate / calculate payroll with real attendance, overtime, weekend, night, WFH, and 50% office shortfall reduction
                $payroll = $payrollService->calculateForMonth($periodDateStr);

                // Set status and payment details
                $payroll->update([
                    'status' => 'paid',
                    'approved_by' => $adminId,
                    'approved_at' => $isCurrentMonth ? Carbon::now() : $current->copy()->endOfMonth()->subDay(),
                    'paid_by' => $adminId,
                    'paid_at' => $isCurrentMonth ? Carbon::now() : $current->copy()->endOfMonth(),
                    'payment_reference' => 'BANK-PAY-'.$current->format('Ym'),
                    'notes' => 'Payroll for '.$current->format('F Y').' finalized and processed.',
                ]);

                // Create or update Employee EPF Payment (remittance to Central Bank / Dept of Labour)
                EmployeeEpfPayment::updateOrCreate(
                    [
                        'payroll_id' => $payroll->id,
                        'period_month' => $periodDateStr,
                    ],
                    [
                        'total_employee_epf_amount' => $payroll->total_employee_epf,
                        'amount_paid' => $payroll->total_employee_epf,
                        'payment_date' => $current->copy()->addMonth()->setDay(15)->format('Y-m-d'),
                        'payment_reference' => 'EPF-REMIT-'.$current->format('Ym'),
                        'submission_reference' => 'CBSL-EPF-SUB-'.$current->format('Ym').'-049',
                        'bank_name' => 'Bank of Ceylon - EPF Collection Account',
                        'status' => $isCurrentMonth ? 'pending' : 'settled',
                        'recorded_by' => $adminId,
                        'notes' => '8% Employee EPF remittance for '.$current->format('F Y'),
                    ]
                );

                $totalProcessed++;
                $current->addMonth();
            }

            DB::commit();
            $this->command?->info("Successfully seeded {$totalProcessed} monthly payrolls from January 2020 to November 2026.");
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
