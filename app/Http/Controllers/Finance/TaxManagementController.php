<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAuditLog;
use App\Models\PayrollPeriod;
use App\Models\ProfitLossStatement;
use App\Models\TaxCalculation;
use App\Models\TaxPayment;
use App\Models\TaxRule;
use App\Services\TaxCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxManagementController extends Controller
{
    /**
     * Display Tax Management Dashboard.
     */
    public function index(Request $request): View
    {
        $selectedPeriod = $request->input('period', Carbon::now()->format('Y-m'));

        // 1. Employee APIT calculation for period
        $periodPayroll = PayrollPeriod::where('year_month', $selectedPeriod)->first();
        $totalTaxablePayroll = $periodPayroll ? (float) $periodPayroll->records()->sum('gross_salary') : 0.0;
        $totalApitDeducted = $periodPayroll ? (float) $periodPayroll->records()->sum('employee_tax') : 0.0;

        // 2. Company Income Tax based on P&L
        $pnl = ProfitLossStatement::where('reporting_month', $selectedPeriod)->first();
        $pbt = $pnl ? (float) $pnl->profit_before_tax : 0.0;
        $corpTaxData = TaxCalculationService::calculateCompanyTax($pbt);

        // 3. VAT (Value Added Tax)
        $taxableSales = $pnl ? (float) $pnl->total_revenue : 0.0;
        $vatData = TaxCalculationService::calculateVat($taxableSales);

        // Active tax rules
        $taxRules = TaxRule::where('is_active', true)->get();

        // Historical recorded tax calculations
        $calculations = TaxCalculation::with(['taxRule', 'payments'])
            ->where('period', $selectedPeriod)
            ->latest()
            ->get();

        return view('finance.tax.index', [
            'selectedPeriod' => $selectedPeriod,
            'totalTaxablePayroll' => $totalTaxablePayroll,
            'totalApitDeducted' => $totalApitDeducted,
            'pbt' => $pbt,
            'corpTaxData' => $corpTaxData,
            'taxableSales' => $taxableSales,
            'vatData' => $vatData,
            'taxRules' => $taxRules,
            'calculations' => $calculations,
            'pnl' => $pnl,
        ]);
    }

    /**
     * Save/Finalize a formal tax calculation.
     */
    public function storeCalculation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tax_rule_id' => ['required', 'exists:tax_rules,id'],
            'tax_type' => ['required', 'in:employee_apit,company_income_tax,vat,other'],
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'taxable_amount' => ['required', 'numeric', 'min:0'],
            'applicable_rate' => ['nullable', 'numeric', 'min:0'],
            'calculated_tax' => ['required', 'numeric', 'min:0'],
            'adjustments' => ['nullable', 'numeric'],
            'final_tax_payable' => ['required', 'numeric', 'min:0'],
        ]);

        $calc = TaxCalculation::create([
            'tax_rule_id' => $validated['tax_rule_id'],
            'tax_type' => $validated['tax_type'],
            'period' => $validated['period'],
            'taxable_amount' => $validated['taxable_amount'],
            'applicable_rate' => $validated['applicable_rate'],
            'calculated_tax' => $validated['calculated_tax'],
            'adjustments' => $validated['adjustments'] ?? 0.00,
            'final_tax_payable' => $validated['final_tax_payable'],
            'status' => 'finalized',
            'created_by' => auth()->id(),
            'finalized_by' => auth()->id(),
            'finalized_at' => now(),
        ]);

        FinanceAuditLog::record(action: 'tax_calculation_saved', entityName: "Tax Calculation for {$calc->period}", model: $calc);

        return back()->with('success', 'Tax liability finalized and recorded successfully.');
    }

    /**
     * Record an official tax payment to the Inland Revenue Department.
     */
    public function recordPayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tax_calculation_id' => ['required', 'exists:tax_calculations,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_reference' => ['nullable', 'string', 'max:191'],
            'receipt_number' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $calc = TaxCalculation::findOrFail($validated['tax_calculation_id']);

        $payment = TaxPayment::create([
            'tax_calculation_id' => $calc->id,
            'payment_date' => $validated['payment_date'],
            'amount' => $validated['amount'],
            'payment_reference' => $validated['payment_reference'],
            'receipt_number' => $validated['receipt_number'],
            'notes' => $validated['notes'],
            'paid_by' => auth()->id(),
        ]);

        if ($calc->remaining_due <= 0) {
            $calc->update(['status' => 'paid']);
        }

        FinanceAuditLog::record(action: 'tax_payment_recorded', entityName: "Tax Payment for Calc ID {$calc->id}", model: $payment);

        return back()->with('success', 'Tax payment to Inland Revenue recorded successfully.');
    }

    /**
     * Display and manage configurable tax rules.
     */
    public function settings(): View
    {
        $rules = TaxRule::latest('effective_from')->get();

        return view('finance.tax.settings', [
            'rules' => $rules,
        ]);
    }

    /**
     * Update tax rule settings.
     */
    public function updateRule(Request $request, int $id): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'Only Administrators have permission to modify statutory tax rules.');
        }

        $rule = TaxRule::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'standard_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $rule->update([
            'title' => $validated['title'],
            'standard_rate_percent' => $validated['standard_rate_percent'] ?? $rule->standard_rate_percent,
            'effective_from' => $validated['effective_from'],
            'effective_to' => $validated['effective_to'],
            'description' => $validated['description'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        FinanceAuditLog::record(action: 'tax_rule_updated', entityName: "Tax Rule: {$rule->title}", model: $rule);

        return back()->with('success', "Tax rule '{$rule->title}' updated successfully.");
    }
}
