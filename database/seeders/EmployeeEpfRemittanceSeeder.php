<?php

namespace Database\Seeders;

use App\Models\Finance\EmployeeEpfPayment;
use App\Models\Finance\Payroll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EmployeeEpfRemittanceSeeder extends Seeder
{
    /**
     * Seed sample statutory EPF remittance records for the EPF ledger history.
     */
    public function run(): void
    {
        $recorderId = User::where('role', 'super_admin')->value('id')
            ?? User::where('role', 'admin')->value('id')
            ?? User::value('id');

        $records = [
            [
                'period_month' => '2026-08-01',
                'total_employee_epf_amount' => 24000.00,
                'amount_paid' => 24000.00,
                'payment_date' => '2026-09-14',
                'payment_reference' => 'EPF-REMIT-202608',
                'submission_reference' => 'CBSL-EPF-SUB-202608-041',
                'bank_name' => 'Bank of Ceylon - EPF Collection Account',
                'status' => 'settled',
                'notes' => '8% Employee EPF remittance for August 2026',
            ],
            [
                'period_month' => '2026-09-01',
                'total_employee_epf_amount' => 28000.00,
                'amount_paid' => 28000.00,
                'payment_date' => '2026-10-14',
                'payment_reference' => 'EPF-REMIT-202609',
                'submission_reference' => 'CBSL-EPF-SUB-202609-044',
                'bank_name' => 'Bank of Ceylon - EPF Collection Account',
                'status' => 'settled',
                'notes' => '8% Employee EPF remittance for September 2026',
            ],
            [
                'period_month' => '2026-10-01',
                'total_employee_epf_amount' => 28000.00,
                'amount_paid' => 28000.00,
                'payment_date' => '2026-11-13',
                'payment_reference' => 'EPF-REMIT-202610',
                'submission_reference' => 'CBSL-EPF-SUB-202610-047',
                'bank_name' => 'Commercial Bank - Corporate EPF',
                'status' => 'settled',
                'notes' => '8% Employee EPF remittance for October 2026',
            ],
            [
                'period_month' => '2026-11-01',
                'total_employee_epf_amount' => 17744.22,
                'amount_paid' => 17744.22,
                'payment_date' => '2026-12-08',
                'payment_reference' => 'EPF-REMIT-202611',
                'submission_reference' => 'CBSL-EPF-SUB-202611-049',
                'bank_name' => 'Bank of Ceylon - EPF Collection Account',
                'status' => 'settled',
                'notes' => '8% Employee EPF remittance for November 2026',
            ],
        ];

        foreach ($records as $record) {
            $monthDate = Carbon::parse($record['period_month'])->toDateString();
            $payroll = Payroll::whereDate('payroll_month', $monthDate)->first();
            $epfAmount = $payroll ? (float) $payroll->total_employee_epf : $record['total_employee_epf_amount'];

            EmployeeEpfPayment::updateOrCreate(
                ['period_month' => $monthDate],
                [
                    'payroll_id' => $payroll?->id,
                    'total_employee_epf_amount' => $epfAmount,
                    'amount_paid' => $epfAmount,
                    'payment_date' => $record['payment_date'],
                    'payment_reference' => $record['payment_reference'],
                    'submission_reference' => $record['submission_reference'],
                    'bank_name' => $record['bank_name'],
                    'status' => $record['status'],
                    'recorded_by' => $recorderId,
                    'notes' => $record['notes'],
                ]
            );
        }
    }
}
