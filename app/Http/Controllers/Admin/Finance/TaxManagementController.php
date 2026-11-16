<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxPayment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxManagementController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $monthDate = Carbon::parse($selectedMonth.'-01')->toDateString();

        // Sri Lankan Year of Assessment (1 April to 31 March of following year)
        $assessmentRange = TaxConfiguration::getAssessmentYearRange($monthDate);
        $taxYearShort = $assessmentRange['label_short'];
        $taxYearFull = $assessmentRange['label_full'];

        $config = TaxConfiguration::where('tax_year', $taxYearShort)
            ->orWhere('tax_year', $taxYearFull)
            ->first() ?: (TaxConfiguration::where('is_active', true)->first() ?: TaxConfiguration::latest()->first());

        // Monthly tax assessments
        $assessments = TaxAssessment::with(['adjustments', 'payments'])
            ->orderByDesc('period_month')
            ->take(12)
            ->get();

        $statement = MonthlyPlStatement::where('year', Carbon::parse($monthDate)->year)
            ->where('month', Carbon::parse($monthDate)->month)
            ->first();

        $currentAssessment = TaxAssessment::where('period_month', $monthDate)->first();

        if (! $currentAssessment && $statement) {
            $taxRate = $config ? (float) $config->standard_rate_percent : 30.00;
            $estimatedTax = $statement->net_profit > 0 ? round($statement->net_profit * ($taxRate / 100), 2) : 0.00;

            $currentAssessment = TaxAssessment::create([
                'financial_year' => $config ? $config->tax_year : $taxYearShort,
                'period_month' => $monthDate,
                'accounting_profit_before_tax' => $statement->net_profit,
                'net_tax_adjustments' => 0.00,
                'taxable_profit' => $statement->net_profit,
                'applicable_tax_rate' => $taxRate,
                'estimated_tax_payable' => $estimatedTax,
                'tax_credits' => 0.00,
                'tax_payments' => 0.00,
                'outstanding_tax' => $estimatedTax,
                'status' => 'estimated',
            ]);
        }

        return view('admin.finance.tax.index', compact('config', 'assessments', 'currentAssessment', 'selectedMonth', 'statement', 'assessmentRange', 'taxYearShort'));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'tax_year' => ['required', 'string', 'max:20'],
            'standard_rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'threshold_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $config = TaxConfiguration::updateOrCreate(
            ['tax_year' => $validated['tax_year']],
            [
                'standard_rate_percent' => $validated['standard_rate_percent'],
                'threshold_amount' => $validated['threshold_amount'] ?? 0.00,
                'notes' => $validated['notes'] ?? null,
                'is_active' => true,
            ]
        );

        FinanceSetting::set('corporate_tax_rate', $validated['standard_rate_percent'], 'tax', 'Corporate income tax rate %');

        FinanceAuditLog::log(
            actionType: 'tax_configuration_updated',
            module: 'tax',
            recordId: $config->id,
            recordType: TaxConfiguration::class,
            newValue: $config->toArray(),
            reason: 'Corporate tax configuration updated'
        );

        return back()->with('success', 'Tax configuration updated successfully.');
    }

    public function recordPayment(Request $request, TaxAssessment $assessment): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'string', 'max:50'],
            'receipt_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = TaxPayment::create([
            'assessment_id' => $assessment->id,
            'payment_date' => $validated['payment_date'],
            'amount' => $validated['amount'],
            'payment_reference' => $validated['payment_reference'],
            'payment_method' => $validated['payment_method'],
            'receipt_number' => $validated['receipt_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $totalPaid = (float) $assessment->payments()->sum('amount');
        $outstanding = max(0.00, round($assessment->estimated_tax_payable - $totalPaid, 2));

        $assessment->update([
            'tax_payments' => $totalPaid,
            'outstanding_tax' => $outstanding,
            'status' => $outstanding <= 0.01 ? 'paid' : 'confirmed',
        ]);

        FinanceAuditLog::log(
            actionType: 'tax_payment_recorded',
            module: 'tax',
            recordId: $payment->id,
            recordType: TaxPayment::class,
            newValue: $payment->toArray(),
            reason: "Tax payment of Rs. {$validated['amount']} recorded"
        );

        return back()->with('success', 'Tax payment recorded successfully.');
    }
}
