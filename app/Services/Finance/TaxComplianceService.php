<?php

namespace App\Services\Finance;

use App\Models\Finance\TaxApitRecord;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxIndirectTaxReturn;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxStatutoryParameter;
use App\Models\Finance\TaxWithholdingEntry;
use App\Models\SystemNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class TaxComplianceService
{
    public function __construct(
        protected AnnualTaxService $annualTaxService
    ) {}

    /**
     * Build the unified Tax Compliance Calendar & Sec. 159/179 Penalty/Interest Estimate for a Y/A.
     *
     * @return array<string, mixed>
     */
    public function buildCalendar(string $taxYear, ?Carbon $asOf = null): array
    {
        $now = ($asOf ?? Carbon::now())->copy()->startOfDay();
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $endYear = $range['end_year'];

        $interestRate = 1.50;
        $penaltyRate = 20.00;
        if (Schema::hasTable('tax_statutory_parameters')) {
            $params = TaxStatutoryParameter::where('tax_year', $shortYear)->pluck('value', 'param_key');
            $interestRate = (float) ($params['default_interest_monthly_rate'] ?? $interestRate);
            $penaltyRate = (float) ($params['late_payment_penalty_rate'] ?? $penaltyRate);
        }

        $items = [];

        // 1. CIT Quarterly Instalments
        $instalments = TaxInstalment::where('tax_year', $shortYear)->orderBy('instalment_number')->get();
        foreach ($instalments as $inst) {
            if (! $inst->due_date) {
                continue;
            }
            $due = $inst->due_date->copy()->startOfDay();
            $amtDue = round((float) $inst->calculated_amount, 2);
            $amtPaid = round((float) $inst->actual_paid_amount + (float) $inst->wht_ait_credit, 2);
            $outstanding = max(0.00, round($amtDue - $amtPaid, 2));
            $items[] = $this->buildObligationRow(
                'CIT',
                "Q{$inst->instalment_number} Quarterly Instalment",
                $due,
                $amtDue,
                $amtPaid,
                $outstanding,
                $inst->status === 'paid' || ($amtDue > 0 && $outstanding <= 0.01),
                $now,
                $interestRate,
                $penaltyRate
            );
        }

        // 2. CIT Final Payment (30 Sep) & Annual Return (30 Nov)
        $assessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $shortYear)
            ->first();
        if ($assessment) {
            $finalPayDue = Carbon::createFromDate($endYear, 9, 30)->startOfDay();
            $liability = round((float) ($assessment->final_tax_payable ?? $assessment->estimated_tax_payable ?? 0), 2);
            $paidAndCredits = round((float) $assessment->tax_payments + (float) $assessment->effective_tax_credits, 2);
            $outstanding = max(0.00, round($liability - $paidAndCredits, 2));

            $items[] = $this->buildObligationRow(
                'CIT',
                'Final Income Tax Balance Payment',
                $finalPayDue,
                $liability,
                $paidAndCredits,
                $outstanding,
                $assessment->status === 'paid' || ($liability > 0 && $outstanding <= 0.01),
                $now,
                $interestRate,
                $penaltyRate
            );

            $returnDue = Carbon::createFromDate($endYear, 11, 30)->startOfDay();
            $items[] = $this->buildObligationRow(
                'CIT Return',
                "Annual Corporate Tax Return Filing (Y/A {$shortYear})",
                $returnDue,
                0.00,
                0.00,
                0.00,
                in_array($assessment->status, ['confirmed', 'paid'], true),
                $now,
                $interestRate,
                $penaltyRate,
                isFilingOnly: true
            );
        }

        // 3. WHT Deducted by INSCRIPT (grouped by due_date)
        if (Schema::hasTable('tax_withholding_entries') && Schema::hasColumn('tax_withholding_entries', 'tax_year')) {
            $whtPayables = TaxWithholdingEntry::where('tax_year', $shortYear)
                ->where('direction', 'deducted_by_us')
                ->get()
                ->groupBy(fn ($w) => $w->due_date?->toDateString() ?? '');

            foreach ($whtPayables as $dueStr => $group) {
                if (! $dueStr) {
                    continue;
                }
                $due = Carbon::parse($dueStr)->startOfDay();
                $total = round((float) $group->sum('tax_amount'), 2);
                $paid = round((float) $group->where('status', 'remitted')->sum('tax_amount'), 2);
                $out = max(0.00, round($total - $paid, 2));
                $items[] = $this->buildObligationRow('WHT', 'WHT Remittance (15th)', $due, $total, $paid, $out, $out <= 0.01, $now, $interestRate, $penaltyRate);
            }
        }

        // 4. Payroll APIT Remittances (grouped by due_date)
        if (Schema::hasTable('tax_apit_records') && Schema::hasColumn('tax_apit_records', 'tax_year')) {
            $apitGroups = TaxApitRecord::where('tax_year', $shortYear)
                ->get()
                ->groupBy(fn ($a) => $a->due_date?->toDateString() ?? '');

            foreach ($apitGroups as $dueStr => $group) {
                if (! $dueStr) {
                    continue;
                }
                $due = Carbon::parse($dueStr)->startOfDay();
                $total = round((float) $group->sum('apit_amount'), 2);
                $paid = round((float) $group->where('status', 'remitted')->sum('apit_amount'), 2);
                $out = max(0.00, round($total - $paid, 2));
                $items[] = $this->buildObligationRow('APIT', 'Monthly Payroll APIT Remittance (15th)', $due, $total, $paid, $out, $out <= 0.01, $now, $interestRate, $penaltyRate);
            }
        }

        // 5. VAT & SSCL Return Schedules
        if (Schema::hasTable('tax_indirect_tax_returns') && Schema::hasColumn('tax_indirect_tax_returns', 'tax_year')) {
            $returns = TaxIndirectTaxReturn::where('tax_year', $shortYear)->get();
            foreach ($returns as $ret) {
                $due = $ret->due_date->copy()->startOfDay();
                $total = round((float) $ret->net_tax_payable, 2);
                $paid = round((float) $ret->amount_paid, 2);
                $out = max(0.00, round($total - $paid, 2));
                $items[] = $this->buildObligationRow(
                    strtoupper($ret->tax_type),
                    strtoupper($ret->tax_type)." Return & Payment ({$ret->period_label})",
                    $due,
                    $total,
                    $paid,
                    $out,
                    $ret->status === 'paid' || ($total > 0 && $out <= 0.01),
                    $now,
                    $interestRate,
                    $penaltyRate
                );
            }
        }

        usort($items, fn ($a, $b) => strcmp($a['due_date'], $b['due_date']));

        return [
            'as_of' => $now->toDateString(),
            'interest_rate_monthly' => $interestRate,
            'penalty_rate' => $penaltyRate,
            'items' => $items,
            'overdue_count' => collect($items)->where('status', 'overdue')->count(),
            'due_soon_count' => collect($items)->where('status', 'due_soon')->count(),
            'total_estimated_interest' => round((float) collect($items)->sum('estimated_interest'), 2),
            'total_estimated_penalty' => round((float) collect($items)->sum('estimated_penalty'), 2),
        ];
    }

    /**
     * Estimate Sec. 159 default interest (1.5% per month or part of a month) and Sec. 179 penalty (20%).
     *
     * @return array<string, mixed>
     */
    protected function buildObligationRow(
        string $taxType,
        string $title,
        Carbon $dueDate,
        float $amountDue,
        float $amountPaid,
        float $outstanding,
        bool $isSettled,
        Carbon $asOf,
        float $interestRate,
        float $penaltyRate,
        bool $isFilingOnly = false
    ): array {
        $daysUntil = $asOf->diffInDays($dueDate, false);
        $isOverdue = ! $isSettled && $daysUntil < 0 && ($outstanding > 0.01 || $isFilingOnly);
        $daysOverdue = $isOverdue ? abs((int) $daysUntil) : 0;

        // Sec. 159: 1.5% per month or part of a month overdue
        $monthsStarted = 0;
        if ($isOverdue && $outstanding > 0.01) {
            $cursor = $dueDate->copy();
            while ($cursor->lt($asOf)) {
                $monthsStarted++;
                $cursor->addMonthNoOverflow();
            }
        }

        $estimatedInterest = ($isOverdue && $outstanding > 0.01)
            ? round($outstanding * ($interestRate / 100.0) * $monthsStarted, 2)
            : 0.00;
        $estimatedPenalty = ($isOverdue && $outstanding > 0.01)
            ? round($outstanding * ($penaltyRate / 100.0), 2)
            : 0.00;

        $status = $isSettled
            ? 'paid'
            : ($isOverdue
                ? 'overdue'
                : ($daysUntil >= 0 && $daysUntil <= 14 ? 'due_soon' : 'upcoming'));

        return [
            'tax_type' => $taxType,
            'title' => $title,
            'due_date' => $dueDate->toDateString(),
            'amount_due' => $amountDue,
            'amount_paid' => $amountPaid,
            'outstanding' => $outstanding,
            'status' => $status,
            'days_overdue' => $daysOverdue,
            'months_started' => $monthsStarted,
            'estimated_interest' => $estimatedInterest,
            'estimated_penalty' => $estimatedPenalty,
            'is_filing_only' => $isFilingOnly,
        ];
    }

    /**
     * Send in-app database reminders to Super Admins for due-soon and overdue obligations.
     */
    public function sendUpcomingReminders(string $taxYear, ?Carbon $asOf = null): int
    {
        $calendar = $this->buildCalendar($taxYear, $asOf);
        $actionable = collect($calendar['items'])
            ->whereIn('status', ['due_soon', 'overdue'])
            ->values();

        if ($actionable->isEmpty()) {
            return 0;
        }

        $superAdmins = User::where('is_super_admin', true)->where('status', 'active')->get();
        if ($superAdmins->isEmpty()) {
            return 0;
        }

        foreach ($actionable as $item) {
            $statusLabel = $item['status'] === 'overdue' ? 'OVERDUE' : 'DUE SOON';
            foreach ($superAdmins as $admin) {
                SystemNotification::create([
                    'user_id' => $admin->id,
                    'type' => 'tax_compliance_reminder',
                    'title' => "[{$statusLabel}] {$item['title']}",
                    'message' => "Y/A {$taxYear} · Due {$item['due_date']} · Outstanding: LKR ".number_format((float) $item['outstanding'], 2),
                    'icon' => 'scale',
                    'is_read' => false,
                    'data' => [
                        'tax_year' => $taxYear,
                        'tax_type' => $item['tax_type'],
                        'due_date' => $item['due_date'],
                        'outstanding' => $item['outstanding'],
                        'url' => route('admin.finance.tax.index', ['tax_year' => $taxYear]),
                    ],
                ]);
            }
        }

        return $actionable->count();
    }
}
